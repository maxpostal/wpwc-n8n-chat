<?php
/**
 * Removes stored settings when the plugin is deleted.
 *
 * The option lives in each site's options table. This file runs once,
 * so a network install has to visit every site.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes this plugin's option on the current site, or on every site in a network.
 *
 * A limit of zero asks for every site. The default limit is 100.
 *
 * @return void
 */
function wpwc_n8n_chat_uninstall(): void {
	if ( ! is_multisite() ) {
		delete_option( 'wpwc_n8n_chat_settings' );
		return;
	}

	$site_ids = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		delete_option( 'wpwc_n8n_chat_settings' );
		restore_current_blog();
	}
}

wpwc_n8n_chat_uninstall();
