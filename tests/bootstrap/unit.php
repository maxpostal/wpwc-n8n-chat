<?php
/**
 * Entry point PHPUnit loads before any test.
 *
 * This file does not boot WordPress and does not open MySQL. It loads the
 * in-memory double that stands in for the few WordPress functions the tests call.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

$wpwc_n8n_chat_plugin_dir = dirname( __DIR__, 2 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $wpwc_n8n_chat_plugin_dir . '/' );
}

if ( ! defined( 'WPWC_N8N_CHAT_VERSION' ) ) {
	define( 'WPWC_N8N_CHAT_VERSION', '1.0.0' );
}

if ( ! defined( 'WPWC_N8N_CHAT_FILE' ) ) {
	define( 'WPWC_N8N_CHAT_FILE', $wpwc_n8n_chat_plugin_dir . '/wpwc-n8n-chat.php' );
}

if ( ! defined( 'WPWC_N8N_CHAT_PATH' ) ) {
	define( 'WPWC_N8N_CHAT_PATH', $wpwc_n8n_chat_plugin_dir . '/' );
}

if ( ! defined( 'WPWC_N8N_CHAT_URL' ) ) {
	define( 'WPWC_N8N_CHAT_URL', 'https://example.test/wp-content/plugins/wpwc-n8n-chat/' );
}

require_once __DIR__ . '/wordpress.php';
