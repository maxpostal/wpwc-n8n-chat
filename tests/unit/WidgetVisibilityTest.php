<?php
/**
 * Page lists: an empty include leaves exclude in force; a non-empty include is the allow list.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat\Tests;

use PHPUnit\Framework\TestCase;
use WPWC\N8n_Chat\Admin\Settings;
use WPWC\N8n_Chat\Frontend\Widget;

require_once dirname( __DIR__, 2 ) . '/includes/Admin/Settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/Frontend/Widget.php';

/**
 * Checks which pages enqueue the launcher stylesheet.
 */
class WidgetVisibilityTest extends TestCase {

	/**
	 * Style handle enqueued when the widget is allowed on this request.
	 *
	 * @var string
	 */
	private const STYLE_HANDLE = 'wpwc-n8n-chat-launcher';

	/**
	 * Clears parked options before each page check.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		wpwc_n8n_chat_test_reset_options();
	}

	/**
	 * An empty include list does not disable the exclude list.
	 *
	 * @return void
	 */
	public function test_empty_include_still_hides_an_excluded_page(): void {
		$this->enqueue_for( '', '42', 42 );

		$this->assertSame( [], wpwc_n8n_chat_test_enqueued_styles() );
	}

	/**
	 * An empty include list still shows a page that is not excluded.
	 *
	 * @return void
	 */
	public function test_empty_include_shows_a_page_outside_the_exclude_list(): void {
		$this->enqueue_for( '', '42', 7 );

		$this->assertContains( self::STYLE_HANDLE, wpwc_n8n_chat_test_enqueued_styles() );
	}

	/**
	 * A non-empty include list shows that page even when the same ID is excluded.
	 *
	 * @return void
	 */
	public function test_non_empty_include_is_an_allow_list(): void {
		$this->enqueue_for( '7', '7', 7 );

		$this->assertContains( self::STYLE_HANDLE, wpwc_n8n_chat_test_enqueued_styles() );
	}

	/**
	 * A non-empty include list hides every page that is not in it.
	 *
	 * @return void
	 */
	public function test_non_empty_include_hides_other_pages(): void {
		$this->enqueue_for( '7', '', 8 );

		$this->assertSame( [], wpwc_n8n_chat_test_enqueued_styles() );
	}

	/**
	 * Parks a visible widget and asks it to enqueue assets for one queried ID.
	 *
	 * @param string $include_ids Include list.
	 * @param string $exclude_ids Exclude list.
	 * @param int    $queried_id  Queried object ID.
	 * @return void
	 */
	private function enqueue_for( string $include_ids, string $exclude_ids, int $queried_id ): void {
		wpwc_n8n_chat_test_set_queried_id( $queried_id );
		wpwc_n8n_chat_test_set_option(
			Settings::OPTION_NAME,
			[
				'enabled'          => true,
				'webhook_url'      => 'https://n8n.example/webhook/chat',
				'include_post_ids' => $include_ids,
				'exclude_post_ids' => $exclude_ids,
			]
		);

		( new Widget() )->enqueue_assets();
	}
}
