# WPWC n8n Chat

WordPress plugin that adds an n8n chat button to the site.

The heavy chat files stay unloaded until a visitor opens the chat. On the next page in that same tab, the plugin loads those files again and leaves the chat window closed. A new tab does not load them until the visitor clicks the button.

The bundled chat package is `@n8n/chat` 2.5.6. WordPress serves the copy in `assets/vendor/n8n-chat/`. It does not download that package on the live site.

![Chat button and an open chat window](assets/screenshots/widget.png)

*Example of the chat installed on a site.*

<a href="assets/screenshots/settings.png"><img alt="Plugin settings" src="assets/screenshots/settings.png" width="480" height="947"></a>

*Plugin settings page.*

## Requirements

- WordPress 6.0 or newer
- PHP 8.3 or newer
- An n8n Chat Trigger webhook that uses `https://`

`http://` is accepted only when the WordPress environment is `local` or `development`. On `production` and `staging` an `http://` address is rejected, and any previously saved `https://` address stays in place.

## Install

1. Copy this folder to `wp-content/plugins/wpwc-n8n-chat`.
2. In WordPress, open **Plugins** and activate **WPWC n8n Chat**.
3. Open **Settings → n8n Chat**.
4. Turn the widget on.
5. Paste the webhook URL from n8n.
6. Save the page.

Empty text fields (except the optional subtitle, which stays hidden when empty) use the built-in English text, or the translation for the current site language. A Russian translation is included.

## Set the webhook

In n8n, open the Chat Trigger node and copy its production webhook URL.

Use an address with this shape. This example is not a real server:

```text
https://chat.example.com/webhook/00000000-0000-0000-0000-000000000000/chat
```

The plugin checks the scheme and the host. It does not check the path.

The visitor's browser sends chat messages straight to that URL. The address is in the page source.

> [!WARNING]
> In the Chat Trigger node, set **Allowed Origin (CORS)** to the site origin, for example `https://example.com`. The chat on that site can call the webhook. A page on another site cannot call the webhook.

> [!CAUTION]
> Do not put a password in the URL. In the n8n workflow, decide what an unknown sender is allowed to trigger.

## Where the button appears

- **Show on pages** accepts comma-separated WordPress IDs, for example `12,45,98`. When this field is not empty, the button is shown only on those IDs.
- **Hide on pages** uses the same ID format. It is ignored while **Show on pages** is not empty.
- Each list keeps at most 100 IDs.

Search results, 404 pages, and other screens without a post ID match neither list. If **Show on pages** has any IDs, the button is hidden there. If only **Hide on pages** has IDs, the button is shown there.

## Limits

- The button is not printed in the admin, in feeds, in embeds, in previews, or during AJAX and REST requests.
- If a security plugin blocks inline scripts, the chat will not start. WordPress prints the widget settings in a small inline script.

> [!NOTE]
> Markdown links inside chat messages open in a new tab.

## Development

You do not need these tools to run the plugin on a site.

```bash
composer install
composer run lint
composer run analyse
composer run test:unit
```

## Update the bundled chat

`package.json` pins `@n8n/chat`. Do not run `npm install` for this plugin. The dependency tree is not used.

To copy a new version into `assets/vendor/n8n-chat/`:

1. Set an exact version in `package.json`, for example `2.5.6`. Do not use `^` or `~`.
2. Run this with Node.js 18 or newer:

```bash
node scripts/copy-n8n-chat.mjs
```

The script downloads that version with `npm pack` and copies the browser files. It leaves `index.php` and `.htaccess` in place. The `.htaccess` file tells Apache to serve `.mjs` as `application/javascript`. Commit the updated files in `assets/vendor/n8n-chat/`, including `LICENSE.md`, and update the version number near the top of this README.

## License

The plugin's own PHP, CSS, and `assets/js/loader.js` are released under the GNU General Public License, version 3 or any later version. The full text is in [LICENSE](LICENSE).

The files in `assets/vendor/n8n-chat/` come from `@n8n/chat` and keep their own license: [assets/vendor/n8n-chat/LICENSE.md](assets/vendor/n8n-chat/LICENSE.md) (n8n Sustainable Use License). That license is not the GPL. It allows use on your own site, and free sharing for non-commercial use. Read it before you sell a product that includes those files.

Publishing this repository on GitHub is separate from submitting it to the WordPress.org plugin directory. The directory asks for GPL-compatible code in the whole plugin, including bundled files. Do that check before a directory submission.

## Security reports

Report a security problem through **Security → Advisories**. Do not open a public issue that contains a live webhook URL, a password, an API key, or a copy of the plugin settings.
