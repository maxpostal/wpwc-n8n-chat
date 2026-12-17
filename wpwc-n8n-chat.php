<?php
/**
 * Plugin Name:       WPWC n8n Chat
 * Plugin URI:        https://wpwc.app
 * Description:       Embeds a local n8n chat widget and loads it only after the visitor opens it.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.3
 * Author:            WPWC
 * Author URI:        https://wpwc.app
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       wpwc-n8n-chat
 * Domain Path:       /languages
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

! defined( 'WPWC_N8N_CHAT_VERSION' ) && define( 'WPWC_N8N_CHAT_VERSION', '1.0.0' );
! defined( 'WPWC_N8N_CHAT_FILE' ) && define( 'WPWC_N8N_CHAT_FILE', __FILE__ );
! defined( 'WPWC_N8N_CHAT_PATH' ) && define( 'WPWC_N8N_CHAT_PATH', plugin_dir_path( __FILE__ ) );
! defined( 'WPWC_N8N_CHAT_URL' ) && define( 'WPWC_N8N_CHAT_URL', plugin_dir_url( __FILE__ ) );

require_once WPWC_N8N_CHAT_PATH . 'includes/Plugin.php';

WPWC\N8n_Chat\Plugin::instance();
