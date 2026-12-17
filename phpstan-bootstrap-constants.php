<?php
/**
 * Constants for PHPStan. The plugin bootstrap defines the same names at runtime.
 *
 * @package WPWC_N8n_Chat
 */

if ( ! defined( 'WPWC_N8N_CHAT_VERSION' ) ) {
	define( 'WPWC_N8N_CHAT_VERSION', '1.0.0' );
}

if ( ! defined( 'WPWC_N8N_CHAT_FILE' ) ) {
	define( 'WPWC_N8N_CHAT_FILE', __DIR__ . '/wpwc-n8n-chat.php' );
}

if ( ! defined( 'WPWC_N8N_CHAT_PATH' ) ) {
	define( 'WPWC_N8N_CHAT_PATH', __DIR__ . '/' );
}

if ( ! defined( 'WPWC_N8N_CHAT_URL' ) ) {
	define( 'WPWC_N8N_CHAT_URL', 'https://example.test/wp-content/plugins/wpwc-n8n-chat/' );
}
