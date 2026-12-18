<?php
/**
 * Settings::get() when the database has no saved option.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat\Tests;

use PHPUnit\Framework\TestCase;
use WPWC\N8n_Chat\Admin\Settings;

require_once dirname( __DIR__, 2 ) . '/includes/Admin/Settings.php';

/**
 * Checks the defaults returned for a missing option.
 */
class SettingsDefaultsTest extends TestCase {

	/**
	 * Clears parked options so this test does not see another test's data.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		wpwc_n8n_chat_test_reset_options();
	}

	/**
	 * An empty store resolves to the built-in colors, offsets, and English texts.
	 *
	 * @return void
	 */
	public function test_empty_option_returns_defaults(): void {
		$settings = Settings::get();

		$this->assertFalse( $settings['enabled'] );
		$this->assertSame( '', $settings['webhook_url'] );
		$this->assertSame( Settings::DEFAULT_PRIMARY, $settings['primary_color'] );
		$this->assertSame( Settings::DEFAULT_HEADER, $settings['header_bg_color'] );
		$this->assertSame( Settings::DEFAULT_OFFSET_BOTTOM, $settings['offset_bottom'] );
		$this->assertSame( Settings::DEFAULT_OFFSET_RIGHT, $settings['offset_right'] );
		$this->assertSame( Settings::DEFAULT_OFFSET_BOTTOM_MOBILE, $settings['offset_bottom_mobile'] );
		$this->assertSame( '', $settings['include_post_ids'] );
		$this->assertSame( '', $settings['exclude_post_ids'] );
		$this->assertSame( 'Online chat', $settings['launcher_label'] );
		$this->assertSame( 'Ask the AI agent', $settings['teaser_text'] );
		$this->assertSame( 'Online consultant', $settings['title'] );
		$this->assertSame( '', $settings['subtitle'] );
		$this->assertSame( 'Write your question...', $settings['input_placeholder'] );
		$this->assertSame( Settings::text_defaults()['welcome_messages'], $settings['welcome_messages'] );
	}
}
