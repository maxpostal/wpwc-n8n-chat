/**
 * Loads @n8n/chat on the first click, then again after window.load
 * when this tab already opened the chat. The vendor files are not
 * requested before that.
 *
 * On the first page of a tab the launcher plays a short attention
 * sequence. A later page in that tab, and a tab that already opened
 * the chat, leaves the button still.
 */
(function () {
	'use strict';

	var config = window.wpwcN8nChatConfig;
	var storageKey = 'wpwc_n8n_chat_loaded';
	var attentionKey = 'wpwc_n8n_chat_attention';
	var teaserDelayMs = 2400;
	var teaserVisibleMs = 8000;
	var root = document.getElementById('wpwc-n8n-chat');
	var button = document.querySelector('.wpwc-n8n-chat-launcher');
	var teaser = document.querySelector('.wpwc-n8n-chat-teaser');
	var teaserShowTimer = 0;
	var teaserHideTimer = 0;
	var pending = null;
	var openAfterLoad = false;
	var state = 'idle';

	/**
	 * Accepts plugin asset URLs: absolute http(s), or a root-relative path.
	 *
	 * Protocol-relative URLs are rejected so a tampered config cannot point at another host.
	 *
	 * @param {string} url Candidate stylesheet or bundle URL.
	 * @return {boolean}
	 */
	function isFetchableUrl(url) {
		if (typeof url !== 'string' || url.indexOf('//') === 0) {
			return false;
		}

		return /^https?:\/\//i.test(url) || url.charAt(0) === '/';
	}

	/**
	 * Accepts a webhook only when it matches the server rule.
	 *
	 * The address must be absolute http(s) and include a host. http is accepted
	 * only when PHP set allowHttpWebhook for a local or development site.
	 * A root-relative path is not a webhook. Userinfo in the address is kept.
	 *
	 * @param {string} url Candidate webhook URL.
	 * @return {boolean}
	 */
	function isWebhookUrl(url) {
		var match;
		var scheme;
		var host;
		var at;

		if (typeof url !== 'string' || url.indexOf('//') === 0) {
			return false;
		}

		match = url.match(/^(https?):\/\/([^\/?#\s]+)(?:[\/?#]|$)/i);

		if (!match) {
			return false;
		}

		scheme = match[1].toLowerCase();
		host = match[2];
		at = host.lastIndexOf('@');

		if (at !== -1) {
			host = host.slice(at + 1);
		}

		if (host === '') {
			return false;
		}

		if (scheme === 'https') {
			return true;
		}

		if (config.allowHttpWebhook === true) {
			return true;
		}

		// A cached page from before this flag existed has no value here.
		// An http page may still call an http webhook. An https page may not.
		return typeof config.allowHttpWebhook === 'undefined' && window.location.protocol === 'http:';
	}

	if (!config || !isWebhookUrl(config.webhookUrl)) {
		return;
	}

	if (!root || !isFetchableUrl(config.bundleUrl) || !isFetchableUrl(config.styleUrl)) {
		return;
	}

	/**
	 * Adds the vendor stylesheet once. A missing load event must not block the bundle forever.
	 *
	 * @param {string} href Stylesheet URL.
	 * @return {Promise<void>}
	 */
	function loadStyle(href) {
		var existing = document.querySelector('link[data-wpwc-n8n-chat-style]');

		if (existing) {
			return Promise.resolve();
		}

		return new Promise(function (resolve, reject) {
			var link = document.createElement('link');
			var settled = false;
			var timer = window.setTimeout(function () {
				finish(true);
			}, 4000);

			function finish(ok) {
				if (settled) {
					return;
				}

				settled = true;
				window.clearTimeout(timer);

				if (ok) {
					resolve();
					return;
				}

				reject(new Error('Failed to load the chat stylesheet.'));
			}

			link.rel = 'stylesheet';
			link.href = href;
			link.setAttribute('data-wpwc-n8n-chat-style', '');
			link.onload = function () {
				finish(true);
			};
			link.onerror = function () {
				finish(false);
			};
			document.head.appendChild(link);
		});
	}

	/**
	 * @return {boolean} Whether the n8n window is currently visible.
	 */
	function isWindowOpen() {
		var chatWindow = root.querySelector('.chat-window');

		return !!chatWindow && chatWindow.style.display !== 'none';
	}

	/**
	 * Clicks the bundle toggle when the window is still closed.
	 *
	 * @return {boolean} Whether the toggle exists.
	 */
	function openWindow() {
		var toggle = root.querySelector('.chat-window-toggle');

		if (!toggle) {
			return false;
		}

		if (!isWindowOpen()) {
			toggle.click();
		}

		return true;
	}

	/**
	 * Vue mounts the toggle on the next frames. Give it a short chance.
	 *
	 * @return {Promise<void>}
	 */
	function waitForToggle() {
		return new Promise(function (resolve) {
			var attempts = 30;

			function tick() {
				if (openWindow() || attempts <= 0) {
					resolve();
					return;
				}

				attempts -= 1;
				window.requestAnimationFrame(tick);
			}

			tick();
		});
	}

	/**
	 * @param {string} key sessionStorage key.
	 * @return {string} Stored value, or an empty string when storage is blocked.
	 */
	function readStorage(key) {
		try {
			return window.sessionStorage.getItem(key) || '';
		} catch (error) {
			return '';
		}
	}

	/**
	 * @param {string} key sessionStorage key.
	 * @param {string} value Value to store.
	 * @return {void}
	 */
	function writeStorage(key, value) {
		try {
			window.sessionStorage.setItem(key, value);
		} catch (error) {
			// Private mode can reject storage. The chat and the hint still run on this page.
		}
	}

	/**
	 * Hides the hint and cancels its timers. Focus stays where it is.
	 *
	 * @return {void}
	 */
	function hideTeaser() {
		window.clearTimeout(teaserShowTimer);
		window.clearTimeout(teaserHideTimer);
		teaserShowTimer = 0;
		teaserHideTimer = 0;

		if (!teaser) {
			return;
		}

		teaser.classList.remove('is-visible');
		teaser.hidden = true;
	}

	/**
	 * Reveals the hint once, then hides it. A click on the text opens the chat.
	 *
	 * @return {void}
	 */
	function bindTeaser() {
		var openControl;
		var closeControl;

		if (!teaser) {
			return;
		}

		openControl = teaser.querySelector('.wpwc-n8n-chat-teaser__open');
		closeControl = teaser.querySelector('.wpwc-n8n-chat-teaser__close');

		if (openControl) {
			openControl.addEventListener('click', function () {
				hideTeaser();

				if (button) {
					button.click();
				}
			});
		}

		if (closeControl) {
			closeControl.addEventListener('click', function () {
				hideTeaser();
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape' || !teaser || teaser.hidden) {
				return;
			}

			hideTeaser();
		});
	}

	/**
	 * Plays the entrance and two rings once per tab, then the hint.
	 *
	 * Skipped when this tab already opened the chat or already played the sequence.
	 *
	 * @return {void}
	 */
	function playAttention() {
		if (!button) {
			return;
		}

		if (readStorage(storageKey) === '1' || readStorage(attentionKey) === '1') {
			return;
		}

		writeStorage(attentionKey, '1');
		button.classList.add('is-attention');

		if (!teaser) {
			return;
		}

		teaserShowTimer = window.setTimeout(function () {
			teaser.hidden = false;
			teaser.classList.add('is-visible');
			teaserHideTimer = window.setTimeout(hideTeaser, teaserVisibleMs);
		}, teaserDelayMs);
	}

	/**
	 * @return {void}
	 */
	function hideLauncher() {
		hideTeaser();

		if (!button) {
			return;
		}

		button.classList.remove('is-loading', 'is-attention');
		button.classList.add('is-hidden');
		button.disabled = true;
	}

	/**
	 * @return {void}
	 */
	function resetLauncher() {
		if (!button) {
			return;
		}

		button.classList.remove('is-loading');
		button.disabled = false;
	}

	/**
	 * @param {boolean} shouldOpen Whether this call should reveal the chat window.
	 * @return {Promise<void>}
	 */
	function start(shouldOpen) {
		if (shouldOpen) {
			openAfterLoad = true;
		}

		if (state === 'ready') {
			return shouldOpen ? waitForToggle() : Promise.resolve();
		}

		if (pending) {
			return pending.then(function () {
				if (state === 'ready' && shouldOpen) {
					return waitForToggle();
				}
			});
		}

		state = 'loading';

		if (button) {
			button.classList.add('is-loading');
			button.disabled = true;
		}

		pending = loadStyle(config.styleUrl)
			.then(function () {
				return import(config.bundleUrl);
			})
			.then(function (mod) {
				if (!mod || typeof mod.createChat !== 'function') {
					throw new Error('The chat bundle did not export createChat.');
				}

				mod.createChat({
					webhookUrl: config.webhookUrl,
					target: '#wpwc-n8n-chat',
					mode: 'window',
					loadPreviousSession: true,
					showWelcomeScreen: false,
					defaultLanguage: 'en',
					initialMessages: Array.isArray(config.initialMessages) ? config.initialMessages : [],
					i18n: {
						en: {
							title: typeof config.title === 'string' ? config.title : '',
							subtitle: typeof config.subtitle === 'string' ? config.subtitle : '',
							footer: '',
							getStarted: typeof config.getStarted === 'string' ? config.getStarted : '',
							inputPlaceholder: typeof config.inputPlaceholder === 'string' ? config.inputPlaceholder : '',
							closeButtonTooltip: typeof config.closeButtonTooltip === 'string' ? config.closeButtonTooltip : ''
						}
					}
				});

				writeStorage(storageKey, '1');

				state = 'ready';
				hideLauncher();

				if (openAfterLoad) {
					return waitForToggle();
				}
			})
			.catch(function (error) {
				state = 'idle';
				pending = null;
				openAfterLoad = false;
				resetLauncher();
				window.console.error('Failed to load the n8n chat widget.', error);
			});

		return pending;
	}

	if (button) {
		button.addEventListener('click', function () {
			button.classList.remove('is-attention');
			hideTeaser();
			start(true);
		});
	}

	/**
	 * Restores an already opened chat after the page load event.
	 *
	 * @return {void}
	 */
	function resume() {
		if (readStorage(storageKey) === '1') {
			start(false);
		}
	}

	bindTeaser();
	playAttention();

	if (document.readyState === 'complete') {
		resume();
	} else {
		window.addEventListener('load', resume);
	}
}());
