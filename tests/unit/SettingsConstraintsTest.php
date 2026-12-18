<?php
/**
 * Settings constraints: webhook scheme, offsets, ID lists, text length, capability.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat\Tests;

use PHPUnit\Framework\TestCase;
use WPWC\N8n_Chat\Admin\Settings;

require_once dirname( __DIR__, 2 ) . '/includes/Admin/Settings.php';

/**
 * Checks sanitize_options() and the clamps Settings::get() applies on read.
 */
class SettingsConstraintsTest extends TestCase {

	/**
	 * Saved webhook used when a posted URL is rejected.
	 *
	 * @var string
	 */
	private const KEPT_WEBHOOK = 'https://kept.example/webhook/chat';

	/**
	 * Clears parked options and restores production with manage_options.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		wpwc_n8n_chat_test_reset_options();
	}

	/**
	 * An http URL on production does not replace a saved https URL.
	 *
	 * @return void
	 */
	public function test_http_webhook_on_production_keeps_saved_https(): void {
		wpwc_n8n_chat_test_set_option(
			Settings::OPTION_NAME,
			[
				'webhook_url' => self::KEPT_WEBHOOK,
			]
		);

		$saved = $this->sanitized(
			[
				'webhook_url' => 'http://replaced.example/webhook/chat',
			]
		);

		$this->assertSame( self::KEPT_WEBHOOK, $saved['webhook_url'] );
	}

	/**
	 * An http URL is stored when the environment is local.
	 *
	 * @return void
	 */
	public function test_http_webhook_on_local_is_saved(): void {
		wpwc_n8n_chat_test_set_environment( 'local' );

		$saved = $this->sanitized(
			[
				'webhook_url' => 'http://local.example/webhook/chat',
			]
		);

		$this->assertSame( 'http://local.example/webhook/chat', $saved['webhook_url'] );
	}

	/**
	 * A value that is not an http(s) URL does not replace a saved https URL.
	 *
	 * @return void
	 */
	public function test_invalid_webhook_keeps_saved_https(): void {
		wpwc_n8n_chat_test_set_option(
			Settings::OPTION_NAME,
			[
				'webhook_url' => self::KEPT_WEBHOOK,
			]
		);

		$saved = $this->sanitized(
			[
				'webhook_url' => 'not a url',
			]
		);

		$this->assertSame( self::KEPT_WEBHOOK, $saved['webhook_url'] );
	}

	/**
	 * Posted offsets are forced into 0…300.
	 *
	 * @return void
	 */
	public function test_offsets_are_clamped_when_saved(): void {
		$saved = $this->sanitized(
			[
				'offset_bottom'        => 400,
				'offset_right'         => -5,
				'offset_bottom_mobile' => 0,
			]
		);

		$this->assertSame( 300, $saved['offset_bottom'] );
		$this->assertSame( 5, $saved['offset_right'] );
		$this->assertSame( 0, $saved['offset_bottom_mobile'] );
	}

	/**
	 * Stored offsets are forced into 0…300 when the option is read.
	 *
	 * @return void
	 */
	public function test_offsets_are_clamped_when_read(): void {
		wpwc_n8n_chat_test_set_option(
			Settings::OPTION_NAME,
			[
				'offset_bottom'        => 500,
				'offset_right'         => -3,
				'offset_bottom_mobile' => 0,
			]
		);

		$settings = Settings::get();

		$this->assertSame( 300, $settings['offset_bottom'] );
		$this->assertSame( 3, $settings['offset_right'] );
		$this->assertSame( 0, $settings['offset_bottom_mobile'] );
	}

	/**
	 * An include list keeps the first 100 positive IDs.
	 *
	 * @return void
	 */
	public function test_post_ids_keep_at_most_100(): void {
		$saved = $this->sanitized(
			[
				'include_post_ids' => implode( ',', range( 1, 101 ) ),
			]
		);

		$this->assertSame( implode( ',', range( 1, 100 ) ), $saved['include_post_ids'] );
	}

	/**
	 * Launcher label and the hint stop at 60 characters. Welcome text stops at 2000.
	 *
	 * @return void
	 */
	public function test_text_fields_are_cut_to_their_limits(): void {
		$saved = $this->sanitized(
			[
				'launcher_label'   => str_repeat( 'a', 61 ),
				'teaser_text'      => str_repeat( 'c', 61 ),
				'welcome_messages' => str_repeat( 'b', 2001 ),
			]
		);

		$this->assertSame( str_repeat( 'a', 60 ), $saved['launcher_label'] );
		$this->assertSame( str_repeat( 'c', 60 ), $saved['teaser_text'] );
		$this->assertSame( 2000, mb_strlen( $saved['welcome_messages'] ) );
	}

	/**
	 * Without manage_options the posted form is ignored and the stored option is returned.
	 *
	 * @return void
	 */
	public function test_sanitize_without_manage_options_returns_stored_option(): void {
		$stored = [
			'enabled'     => true,
			'webhook_url' => self::KEPT_WEBHOOK,
		];

		wpwc_n8n_chat_test_set_can_manage_options( false );
		wpwc_n8n_chat_test_set_option( Settings::OPTION_NAME, $stored );

		$saved = $this->sanitized(
			[
				'enabled'     => '',
				'webhook_url' => 'https://other.example/webhook/chat',
			]
		);

		$this->assertSame( $stored, $saved );
	}

	/**
	 * Without manage_options a non-array option becomes an empty array.
	 *
	 * @return void
	 */
	public function test_sanitize_without_manage_options_returns_empty_array_for_non_array_option(): void {
		wpwc_n8n_chat_test_set_can_manage_options( false );
		wpwc_n8n_chat_test_set_option( Settings::OPTION_NAME, 'broken' );

		$saved = $this->sanitized(
			[
				'webhook_url' => self::KEPT_WEBHOOK,
			]
		);

		$this->assertSame( [], $saved );
	}

	/**
	 * Runs the sanitizer as an administrator unless a test turned the capability off.
	 *
	 * @param array<string, mixed> $input Posted settings.
	 * @return array<string, mixed>
	 */
	private function sanitized( array $input ): array {
		return ( new Settings() )->sanitize_options( $input );
	}
}
