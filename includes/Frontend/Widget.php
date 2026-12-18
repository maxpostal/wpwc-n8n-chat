<?php
/**
 * Front-end launcher.
 *
 * Prints the button and its stylesheet, then hands the click to the lazy loader.
 * The @n8n/chat bundle stays unloaded until that click, or until a later page
 * view in a tab that already opened the chat.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat\Frontend;

use WPWC\N8n_Chat\Admin\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the floating chat button when the widget is allowed on this request.
 */
class Widget {

	/**
	 * Stylesheet handle.
	 */
	private const STYLE_HANDLE = 'wpwc-n8n-chat-launcher';

	/**
	 * Lazy-loader handle.
	 */
	private const SCRIPT_HANDLE = 'wpwc-n8n-chat-loader';

	/**
	 * Resolved settings for this request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $settings = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'wp_footer', [ $this, 'render' ] );
	}

	/**
	 * Enqueues the launcher stylesheet, its variables, and the lazy loader.
	 *
	 * The vendor bundle is not a dependency. loader.js imports it on demand.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->should_render() ) {
			return;
		}

		$style_path = 'assets/css/launcher.css';

		wp_enqueue_style(
			self::STYLE_HANDLE,
			WPWC_N8N_CHAT_URL . $style_path,
			[],
			$this->asset_version( $style_path )
		);

		wp_add_inline_style( self::STYLE_HANDLE, $this->inline_css() );

		$script_path = 'assets/js/loader.js';

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			WPWC_N8N_CHAT_URL . $script_path,
			[],
			$this->asset_version( $script_path ),
			true
		);

		wp_add_inline_script(
			self::SCRIPT_HANDLE,
			'window.wpwcN8nChatConfig=' . wp_json_encode(
				$this->loader_config(),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Prints the empty chat mount and the launcher button.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! $this->should_render() ) {
			return;
		}

		$settings = $this->settings();
		$label    = isset( $settings['launcher_label'] ) && is_string( $settings['launcher_label'] ) && '' !== $settings['launcher_label']
			? $settings['launcher_label']
			: Settings::text_defaults()['launcher_label'];
		$teaser   = $this->text_setting( $settings, 'teaser_text' );

		echo '<div id="wpwc-n8n-chat"></div>';
		echo '<div class="wpwc-n8n-chat-dock">';
		$this->render_teaser( $teaser );
		printf(
			'<button type="button" class="wpwc-n8n-chat-launcher" aria-label="%1$s" title="%1$s">',
			esc_attr( $label )
		);
		echo '<svg class="wpwc-n8n-chat-launcher__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false">';
		echo '<path fill="currentColor" d="M12 3c5.5 0 10 3.58 10 8s-4.5 8-10 8c-1.24 0-2.43-.18-3.53-.5C5.55 21 2 21 2 21c2.33-2.33 2.7-3.9 2.75-4.5C3.05 15.07 2 13.13 2 11c0-4.42 4.5-8 10-8"/>';
		echo '</svg></button></div>';
	}

	/**
	 * Prints the one-time hint beside the launcher.
	 *
	 * An empty string prints nothing. The loader reveals the hint after a short delay.
	 *
	 * @param string $text Hint text.
	 * @return void
	 */
	private function render_teaser( string $text ): void {
		if ( '' === $text ) {
			return;
		}

		echo '<div class="wpwc-n8n-chat-teaser" hidden aria-live="polite">';
		printf(
			'<button type="button" class="wpwc-n8n-chat-teaser__open">%s</button>',
			esc_html( $text )
		);
		printf(
			'<button type="button" class="wpwc-n8n-chat-teaser__close" aria-label="%s">',
			esc_attr__( 'Dismiss chat hint', 'wpwc-n8n-chat' )
		);
		echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">';
		echo '<path fill="currentColor" d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19 12 13.4 17.6 19 19 17.6 13.4 12 19 6.4 17.6 5 12 10.6z"/>';
		echo '</svg></button></div>';
	}

	/**
	 * Whether this request may show the launcher.
	 *
	 * @return bool
	 */
	private function should_render(): bool {
		if ( is_admin() || is_feed() || is_embed() || is_preview() || is_customize_preview() || wp_doing_ajax() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		$settings = $this->settings();
		$webhook  = isset( $settings['webhook_url'] ) && is_string( $settings['webhook_url'] ) ? $settings['webhook_url'] : '';

		if ( empty( $settings['enabled'] ) || ! Settings::is_allowed_webhook_url( $webhook ) ) {
			return false;
		}

		$included = isset( $settings['include_post_ids'] ) && is_string( $settings['include_post_ids'] ) ? $settings['include_post_ids'] : '';

		if ( '' !== $included ) {
			return $this->queried_id_in_list( $included );
		}

		$excluded = isset( $settings['exclude_post_ids'] ) && is_string( $settings['exclude_post_ids'] ) ? $settings['exclude_post_ids'] : '';

		return ! $this->queried_id_in_list( $excluded );
	}

	/**
	 * Saved settings, resolved once per request.
	 *
	 * @return array<string, mixed>
	 */
	private function settings(): array {
		if ( null === $this->settings ) {
			$this->settings = Settings::get();
		}

		return $this->settings;
	}

	/**
	 * Whether the current queried object is in a comma-separated ID list.
	 *
	 * Views without an object ID, such as search or a 404, never match.
	 *
	 * @param string $ids Comma-separated post IDs.
	 * @return bool
	 */
	private function queried_id_in_list( string $ids ): bool {
		if ( '' === $ids ) {
			return false;
		}

		$current = get_queried_object_id();

		if ( $current <= 0 ) {
			return false;
		}

		$list = array_map( 'absint', explode( ',', $ids ) );

		return in_array( $current, $list, true );
	}

	/**
	 * Custom properties for the launcher and, later, the chat window.
	 *
	 * Names match the variables published by @n8n/chat 2.5.6. html:root beats
	 * the bundle's :root rule when that stylesheet is added on click.
	 *
	 * @return string
	 */
	private function inline_css(): string {
		$settings  = $this->settings();
		$primary   = $this->hex_color(
			isset( $settings['primary_color'] ) && is_string( $settings['primary_color'] ) ? $settings['primary_color'] : '',
			Settings::DEFAULT_PRIMARY
		);
		$header    = $this->hex_color(
			isset( $settings['header_bg_color'] ) && is_string( $settings['header_bg_color'] ) ? $settings['header_bg_color'] : '',
			Settings::DEFAULT_HEADER
		);
		$shade_50  = $this->shade_hex( $primary, 0.92 );
		$shade_100 = $this->shade_hex( $primary, 0.84 );

		$declarations = [
			'--wpwc-chat-bottom:' . $this->offset_px( $settings, 'offset_bottom', Settings::DEFAULT_OFFSET_BOTTOM ),
			'--wpwc-chat-right:' . $this->offset_px( $settings, 'offset_right', Settings::DEFAULT_OFFSET_RIGHT ),
			'--wpwc-chat-bottom-mobile:' . $this->offset_px( $settings, 'offset_bottom_mobile', Settings::DEFAULT_OFFSET_BOTTOM_MOBILE ),
			'--chat--color--primary:' . $primary,
			'--chat--color--primary-shade-50:' . $shade_50,
			'--chat--color--primary--shade-100:' . $shade_100,
			'--chat--color-dark:' . $header,
			'--chat--header--background:' . $header,
			'--chat--header--color:#ffffff',
			'--chat--message--user--background:' . $primary,
			'--chat--message--user--color:#ffffff',
		];

		return 'html:root,#wpwc-n8n-chat{' . implode( ';', $declarations ) . ';}';
	}

	/**
	 * Reads a pixel offset and returns a CSS length.
	 *
	 * @param array<string, mixed> $settings Resolved settings.
	 * @param string               $key Offset key.
	 * @param int                  $fallback Offset used when the value is missing.
	 * @return string
	 */
	private function offset_px( array $settings, string $key, int $fallback ): string {
		$value = isset( $settings[ $key ] ) && is_numeric( $settings[ $key ] ) ? absint( $settings[ $key ] ) : $fallback;

		return (string) min( 300, $value ) . 'px';
	}

	/**
	 * Keeps a stored HEX color or substitutes the fallback.
	 *
	 * @param string $value Stored color.
	 * @param string $fallback Color used when the stored value is invalid.
	 * @return string
	 */
	private function hex_color( string $value, string $fallback ): string {
		$color = sanitize_hex_color( $value );

		if ( ! is_string( $color ) || '' === $color ) {
			return $fallback;
		}

		return $color;
	}

	/**
	 * Darkens a HEX color by multiplying each channel.
	 *
	 * @param string $hex Color in #RGB or #RRGGBB form.
	 * @param float  $factor Channel multiplier, from 0 to 1.
	 * @return string
	 */
	private function shade_hex( string $hex, float $factor ): string {
		$digits = ltrim( $hex, '#' );

		if ( 3 === strlen( $digits ) ) {
			$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
		}

		if ( 6 !== strlen( $digits ) || ! ctype_xdigit( $digits ) ) {
			return $hex;
		}

		$channels = [];

		foreach ( [ 0, 2, 4 ] as $offset ) {
			$channel    = (int) round( hexdec( substr( $digits, $offset, 2 ) ) * $factor );
			$channels[] = max( 0, min( 255, $channel ) );
		}

		return sprintf( '#%02x%02x%02x', $channels[0], $channels[1], $channels[2] );
	}

	/**
	 * File modification time, so a replaced asset busts caches.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	private function asset_version( string $relative ): string {
		$path  = WPWC_N8N_CHAT_PATH . $relative;
		$mtime = is_readable( $path ) ? filemtime( $path ) : false;

		return false === $mtime ? WPWC_N8N_CHAT_VERSION : (string) $mtime;
	}

	/**
	 * Public URL of a plugin file with a cache-busting query argument.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	private function asset_url( string $relative ): string {
		return add_query_arg( 'ver', $this->asset_version( $relative ), WPWC_N8N_CHAT_URL . $relative );
	}

	/**
	 * Configuration consumed by assets/js/loader.js.
	 *
	 * Colors are also printed as CSS variables. They are repeated here so the
	 * loader contract matches the widget settings without reading the DOM.
	 *
	 * @return array<string, mixed>
	 */
	private function loader_config(): array {
		$settings = $this->settings();
		$primary  = $this->hex_color( $this->setting_string( $settings, 'primary_color' ), Settings::DEFAULT_PRIMARY );
		$header   = $this->hex_color( $this->setting_string( $settings, 'header_bg_color' ), Settings::DEFAULT_HEADER );
		$welcome  = $this->setting_string( $settings, 'welcome_messages' );

		if ( '' === $welcome ) {
			$welcome = Settings::text_defaults()['welcome_messages'];
		}

		return [
			'webhookUrl'         => $this->setting_string( $settings, 'webhook_url' ),
			'allowHttpWebhook'   => Settings::allows_http_webhook(),
			'styleUrl'           => $this->asset_url( 'assets/vendor/n8n-chat/style.css' ),
			'bundleUrl'          => $this->asset_url( 'assets/vendor/n8n-chat/chat.bundle.es.js' ),
			'title'              => $this->text_setting( $settings, 'title' ),
			'subtitle'           => $this->text_setting( $settings, 'subtitle' ),
			'initialMessages'    => $this->initial_messages( $welcome ),
			'inputPlaceholder'   => $this->text_setting( $settings, 'input_placeholder' ),
			'launcherLabel'      => $this->text_setting( $settings, 'launcher_label' ),
			'primaryColor'       => $primary,
			'headerBgColor'      => $header,
			'getStarted'         => __( 'Start a conversation', 'wpwc-n8n-chat' ),
			'closeButtonTooltip' => __( 'Close chat', 'wpwc-n8n-chat' ),
		];
	}

	/**
	 * Reads a stored string setting.
	 *
	 * @param array<string, mixed> $settings Resolved settings.
	 * @param string               $key Setting key.
	 * @return string
	 */
	private function setting_string( array $settings, string $key ): string {
		return isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? $settings[ $key ] : '';
	}

	/**
	 * Reads a text setting, falling back to the translated default.
	 *
	 * @param array<string, mixed> $settings Resolved settings.
	 * @param string               $key Text setting key.
	 * @return string
	 */
	private function text_setting( array $settings, string $key ): string {
		$value = $this->setting_string( $settings, $key );

		if ( '' !== $value ) {
			return $value;
		}

		$defaults = Settings::text_defaults();

		return $defaults[ $key ] ?? '';
	}

	/**
	 * Splits welcome text into the messages shown on an empty session.
	 *
	 * @param string $welcome Stored or default welcome text.
	 * @return array<int, string>
	 */
	private function initial_messages( string $welcome ): array {
		$lines = preg_split( "/\r\n|\r|\n/", $welcome );

		if ( ! is_array( $lines ) ) {
			return [];
		}

		$messages = [];

		foreach ( $lines as $line ) {
			$line = trim( $line );

			if ( '' !== $line ) {
				$messages[] = $line;
			}
		}

		return $messages;
	}
}
