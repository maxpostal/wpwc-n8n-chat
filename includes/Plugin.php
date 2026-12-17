<?php
/**
 * Plugin coordinator.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates plugin-wide hooks.
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Returns the shared instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers hooks shared by every screen.
	 */
	private function __construct() {
		add_action( 'init', [ $this, 'load_textdomain' ], 0 );

		require_once WPWC_N8N_CHAT_PATH . 'includes/Admin/Settings.php';

		if ( is_admin() ) {
			new Admin\Settings();
			return;
		}

		require_once WPWC_N8N_CHAT_PATH . 'includes/Frontend/Widget.php';
		new Frontend\Widget();
	}

	/**
	 * Loads translations before any other init callback can call a translation function.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'wpwc-n8n-chat',
			false,
			dirname( plugin_basename( WPWC_N8N_CHAT_FILE ) ) . '/languages'
		);
	}
}
