<?php
/**
 * Chat settings page.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

namespace WPWC\N8n_Chat\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the n8n chat settings page and sanitizes its option.
 */
class Settings {

	/**
	 * Option name.
	 */
	public const OPTION_NAME = 'wpwc_n8n_chat_settings';

	/**
	 * Settings group passed to settings_fields().
	 */
	public const OPTION_GROUP = 'wpwc_n8n_chat_settings_group';

	/**
	 * Admin page slug.
	 */
	public const PAGE_SLUG = 'wpwc-n8n-chat';

	/**
	 * Default launcher and user-bubble color.
	 */
	public const DEFAULT_PRIMARY = '#D61C3B';

	/**
	 * Default chat header color.
	 */
	public const DEFAULT_HEADER = '#1F2B44';

	/**
	 * Default desktop bottom offset, in pixels.
	 */
	public const DEFAULT_OFFSET_BOTTOM = 24;

	/**
	 * Default right offset, in pixels.
	 */
	public const DEFAULT_OFFSET_RIGHT = 20;

	/**
	 * Default mobile bottom offset, in pixels.
	 */
	public const DEFAULT_OFFSET_BOTTOM_MOBILE = 20;

	/**
	 * Largest accepted button offset, in pixels.
	 */
	private const MAX_OFFSET = 300;

	/**
	 * Maximum characters stored for each text field.
	 */
	private const TEXT_LIMITS = [
		'launcher_label'    => 60,
		'teaser_text'       => 60,
		'title'             => 80,
		'subtitle'          => 160,
		'welcome_messages'  => 2000,
		'input_placeholder' => 100,
	];

	/**
	 * Maximum number of post IDs stored in an include or exclude list.
	 */
	private const MAX_POST_IDS = 100;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( WPWC_N8N_CHAT_FILE ), [ $this, 'action_links' ] );
	}

	/**
	 * Saved settings with translated text defaults filled in.
	 *
	 * Call this after init. Empty text fields stay empty in the database and
	 * receive the translated default here. Pass false on the settings screen
	 * so an empty field is not saved back as the current translation.
	 *
	 * @param bool $resolve_texts Whether empty text fields receive their translated default.
	 * @return array<string, mixed>
	 */
	public static function get( bool $resolve_texts = true ): array {
		$stored = get_option( self::OPTION_NAME, [] );

		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		$settings = [
			'enabled'              => ! empty( $stored['enabled'] ),
			'webhook_url'          => self::stored_string( $stored, 'webhook_url' ),
			'primary_color'        => self::stored_color( $stored, 'primary_color', self::DEFAULT_PRIMARY ),
			'header_bg_color'      => self::stored_color( $stored, 'header_bg_color', self::DEFAULT_HEADER ),
			'offset_bottom'        => self::stored_offset( $stored, 'offset_bottom', self::DEFAULT_OFFSET_BOTTOM ),
			'offset_right'         => self::stored_offset( $stored, 'offset_right', self::DEFAULT_OFFSET_RIGHT ),
			'offset_bottom_mobile' => self::stored_offset( $stored, 'offset_bottom_mobile', self::DEFAULT_OFFSET_BOTTOM_MOBILE ),
			'exclude_post_ids'     => self::normalize_post_ids( self::stored_string( $stored, 'exclude_post_ids' ) ),
			'include_post_ids'     => self::normalize_post_ids( self::stored_string( $stored, 'include_post_ids' ) ),
		];

		foreach ( self::text_defaults() as $key => $default ) {
			$limit            = self::TEXT_LIMITS[ $key ] ?? 0;
			$value            = self::limit_chars( self::stored_string( $stored, $key ), $limit );
			$settings[ $key ] = ( $resolve_texts && '' === $value ) ? $default : $value;
		}

		return $settings;
	}

	/**
	 * Translated text used when a field is left empty.
	 *
	 * Call this after init, once the text domain has loaded.
	 *
	 * @return array<string, string>
	 */
	public static function text_defaults(): array {
		return [
			'launcher_label'    => __( 'Online chat', 'wpwc-n8n-chat' ),
			'teaser_text'       => __( 'Ask the AI agent', 'wpwc-n8n-chat' ),
			'title'             => __( 'Online consultant', 'wpwc-n8n-chat' ),
			// Empty on purpose: the header shows no subtitle unless one is saved.
			'subtitle'          => '',
			'welcome_messages'  => __( 'Hello! I am an AI assistant. Ask a question, and I will do my best to help.', 'wpwc-n8n-chat' ),
			'input_placeholder' => __( 'Write your question...', 'wpwc-n8n-chat' ),
		];
	}

	/**
	 * Adds the page under Settings.
	 *
	 * @return void
	 */
	public function register_page(): void {
		add_options_page(
			__( 'n8n Chat', 'wpwc-n8n-chat' ),
			__( 'n8n Chat', 'wpwc-n8n-chat' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Registers the option, sections, and fields.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_options' ],
				'show_in_rest'      => false,
			]
		);

		add_settings_section(
			'wpwc_n8n_chat_connection',
			esc_html__( 'Connection', 'wpwc-n8n-chat' ),
			[ $this, 'render_connection_section' ],
			self::PAGE_SLUG
		);

		add_settings_section(
			'wpwc_n8n_chat_texts',
			esc_html__( 'Texts & Localization', 'wpwc-n8n-chat' ),
			[ $this, 'render_texts_section' ],
			self::PAGE_SLUG
		);

		add_settings_section(
			'wpwc_n8n_chat_appearance',
			esc_html__( 'Appearance & Visibility', 'wpwc-n8n-chat' ),
			[ $this, 'render_appearance_section' ],
			self::PAGE_SLUG
		);

		foreach ( $this->fields() as $id => $field ) {
			add_settings_field(
				$id,
				esc_html( $field['label'] ),
				[ $this, 'render_field' ],
				self::PAGE_SLUG,
				$field['section'],
				[
					'id'          => $id,
					'label_for'   => 'wpwc-n8n-chat-' . $id,
					'type'        => $field['type'],
					'description' => $field['description'],
					'maxlength'   => $field['maxlength'] ?? 0,
				]
			);
		}
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public function action_links( array $links ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wpwc-n8n-chat' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Explains when the widget is printed.
	 *
	 * @return void
	 */
	public function render_connection_section(): void {
		echo '<p>' . esc_html__( 'The widget stays hidden until it is enabled and a webhook URL is saved.', 'wpwc-n8n-chat' ) . '</p>';
	}

	/**
	 * Explains empty text fields.
	 *
	 * @return void
	 */
	public function render_texts_section(): void {
		echo '<p>' . esc_html__( 'Leave a text field empty to use its translated default.', 'wpwc-n8n-chat' ) . '</p>';
	}

	/**
	 * Explains the appearance fields.
	 *
	 * @return void
	 */
	public function render_appearance_section(): void {
		echo '<p>' . esc_html__( 'Colors and offsets apply to the launcher. The chat bundle loads after the visitor opens it, and again on later pages of the same browser tab. A non-empty show list limits the widget to those pages.', 'wpwc-n8n-chat' ) . '</p>';
	}

	/**
	 * Renders the settings form.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		// Core prints settings notices from options-head.php on options-general.php children.
		echo '<form action="options.php" method="post">';
		settings_fields( self::OPTION_GROUP );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Renders one settings field.
	 *
	 * @param array<string, mixed> $args Field arguments from add_settings_field().
	 * @return void
	 */
	public function render_field( array $args ): void {
		$id   = isset( $args['id'] ) && is_string( $args['id'] ) ? $args['id'] : '';
		$type = isset( $args['type'] ) && is_string( $args['type'] ) ? $args['type'] : 'text';

		if ( '' === $id ) {
			return;
		}

		$values      = self::get( false );
		$value       = $values[ $id ] ?? '';
		$description = isset( $args['description'] ) && is_string( $args['description'] ) ? $args['description'] : '';
		$maxlength   = isset( $args['maxlength'] ) ? absint( $args['maxlength'] ) : 0;
		$name        = self::OPTION_NAME . '[' . $id . ']';
		$input_id    = 'wpwc-n8n-chat-' . $id;

		switch ( $type ) {
			case 'checkbox':
				printf(
					'<input type="checkbox" name="%1$s" id="%2$s" value="1" %3$s />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					checked( ! empty( $value ), true, false )
				);
				break;

			case 'url':
				printf(
					'<input type="url" class="large-text code" name="%1$s" id="%2$s" value="%3$s" placeholder="%4$s" />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					esc_attr( is_string( $value ) ? $value : '' ),
					esc_attr( 'https://chat.example.ru/webhook/.../chat' )
				);
				break;

			case 'textarea':
				printf(
					'<textarea name="%1$s" id="%2$s" rows="4" class="large-text" placeholder="%3$s">%4$s</textarea>',
					esc_attr( $name ),
					esc_attr( $input_id ),
					esc_attr( self::text_defaults()['welcome_messages'] ?? '' ),
					esc_textarea( is_string( $value ) ? $value : '' )
				);
				break;

			case 'color':
				printf(
					'<input type="text" class="regular-text code" name="%1$s" id="%2$s" value="%3$s" maxlength="7" placeholder="%4$s" />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					esc_attr( is_string( $value ) ? $value : '' ),
					esc_attr( 'primary_color' === $id ? self::DEFAULT_PRIMARY : self::DEFAULT_HEADER )
				);
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" name="%1$s" id="%2$s" value="%3$d" min="0" max="%4$d" step="1" />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					absint( $value ),
					absint( self::MAX_OFFSET )
				);
				break;

			case 'ids':
				printf(
					'<input type="text" class="large-text code" name="%1$s" id="%2$s" value="%3$s" />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					esc_attr( is_string( $value ) ? $value : '' )
				);
				break;

			default:
				$placeholder     = self::text_defaults()[ $id ] ?? '';
				$field_maxlength = max( 1, $maxlength );

				printf(
					'<input type="text" class="regular-text" name="%1$s" id="%2$s" value="%3$s" maxlength="%4$d" placeholder="%5$s" />',
					esc_attr( $name ),
					esc_attr( $input_id ),
					esc_attr( is_string( $value ) ? $value : '' ),
					absint( $field_maxlength ),
					esc_attr( $placeholder )
				);
				break;
		}

		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
	}

	/**
	 * Sanitizes the posted option.
	 *
	 * @param mixed $input Raw settings value.
	 * @return array<string, mixed>
	 */
	public function sanitize_options( $input ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			$stored = get_option( self::OPTION_NAME, [] );

			return is_array( $stored ) ? $stored : [];
		}

		if ( ! is_array( $input ) ) {
			$input = [];
		}

		return [
			'enabled'              => ! empty( $input['enabled'] ),
			'webhook_url'          => $this->sanitize_webhook_url( $input ),
			'launcher_label'       => $this->sanitize_limited_text( $input, 'launcher_label' ),
			'teaser_text'          => $this->sanitize_limited_text( $input, 'teaser_text' ),
			'title'                => $this->sanitize_limited_text( $input, 'title' ),
			'subtitle'             => $this->sanitize_limited_text( $input, 'subtitle' ),
			'welcome_messages'     => $this->sanitize_welcome_messages( $input ),
			'input_placeholder'    => $this->sanitize_limited_text( $input, 'input_placeholder' ),
			'primary_color'        => $this->sanitize_color( $input, 'primary_color', self::DEFAULT_PRIMARY ),
			'header_bg_color'      => $this->sanitize_color( $input, 'header_bg_color', self::DEFAULT_HEADER ),
			'offset_bottom'        => $this->sanitize_offset( $input, 'offset_bottom', self::DEFAULT_OFFSET_BOTTOM ),
			'offset_right'         => $this->sanitize_offset( $input, 'offset_right', self::DEFAULT_OFFSET_RIGHT ),
			'offset_bottom_mobile' => $this->sanitize_offset( $input, 'offset_bottom_mobile', self::DEFAULT_OFFSET_BOTTOM_MOBILE ),
			'exclude_post_ids'     => $this->sanitize_post_ids( $input, 'exclude_post_ids' ),
			'include_post_ids'     => $this->sanitize_post_ids( $input, 'include_post_ids' ),
		];
	}

	/**
	 * Field labels and descriptions, in form order.
	 *
	 * @return array<string, array{label: string, description: string, section: string, type: string, maxlength?: int}>
	 */
	private function fields(): array {
		return [
			'enabled'              => [
				'section'     => 'wpwc_n8n_chat_connection',
				'type'        => 'checkbox',
				'label'       => __( 'Enable the chat widget on the site', 'wpwc-n8n-chat' ),
				'description' => __( 'While this is off, or the webhook URL is empty, the plugin prints nothing on the front end.', 'wpwc-n8n-chat' ),
			],
			'webhook_url'          => [
				'section'     => 'wpwc_n8n_chat_connection',
				'type'        => 'url',
				'label'       => __( 'n8n chat webhook URL', 'wpwc-n8n-chat' ),
				'description' => __( 'https is always allowed. http is allowed only when the site environment is local or development. The browser applies the same scheme rule. Do not put a username or password in the address: visitors can read the saved URL in the page source.', 'wpwc-n8n-chat' ),
			],
			'launcher_label'       => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'text',
				'maxlength'   => self::TEXT_LIMITS['launcher_label'],
				'label'       => __( 'Chat button label (aria-label / tooltip)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'teaser_text'          => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'text',
				'maxlength'   => self::TEXT_LIMITS['teaser_text'],
				'label'       => __( 'Chat button hint', 'wpwc-n8n-chat' ),
				'description' => __( 'Shown once beside the button on the first page of a browser tab, then it closes. Leave empty to use the translated default.', 'wpwc-n8n-chat' ),
			],
			'title'                => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'text',
				'maxlength'   => self::TEXT_LIMITS['title'],
				'label'       => __( 'Chat window title', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'subtitle'             => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'text',
				'maxlength'   => self::TEXT_LIMITS['subtitle'],
				'label'       => __( 'Window subtitle', 'wpwc-n8n-chat' ),
				'description' => __( 'Leave empty to hide the line under the title.', 'wpwc-n8n-chat' ),
			],
			'welcome_messages'     => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'textarea',
				'label'       => __( 'Welcome messages (one per line)', 'wpwc-n8n-chat' ),
				'description' => __( 'Each non-empty line becomes a separate opening message. Text longer than 2000 characters is shortened.', 'wpwc-n8n-chat' ),
			],
			'input_placeholder'    => [
				'section'     => 'wpwc_n8n_chat_texts',
				'type'        => 'text',
				'maxlength'   => self::TEXT_LIMITS['input_placeholder'],
				'label'       => __( 'Input placeholder', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'primary_color'        => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'color',
				'label'       => __( 'Primary accent color (HEX)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'header_bg_color'      => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'color',
				'label'       => __( 'Chat window header color (HEX)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'offset_bottom'        => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'number',
				'label'       => __( 'Desktop bottom offset (px)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'offset_right'         => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'number',
				'label'       => __( 'Right offset (px)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'offset_bottom_mobile' => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'number',
				'label'       => __( 'Mobile bottom offset (px)', 'wpwc-n8n-chat' ),
				'description' => '',
			],
			'exclude_post_ids'     => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'ids',
				'label'       => __( 'Hide on pages (post IDs, comma-separated)', 'wpwc-n8n-chat' ),
				'description' => __( 'Saved as a normalized list of positive IDs, for example 12,45,98. At most 100 IDs are kept. Ignored while Show on pages is not empty.', 'wpwc-n8n-chat' ),
			],
			'include_post_ids'     => [
				'section'     => 'wpwc_n8n_chat_appearance',
				'type'        => 'ids',
				'label'       => __( 'Show on pages (post IDs, comma-separated)', 'wpwc-n8n-chat' ),
				'description' => __( 'When this list is not empty, the widget is shown only on these IDs. Hide on pages is ignored. At most 100 IDs are kept.', 'wpwc-n8n-chat' ),
			],
		];
	}

	/**
	 * Keeps a valid webhook URL.
	 *
	 * An empty value is valid and turns the widget off. An invalid value keeps
	 * the previously saved URL when that URL is still valid.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @return string
	 */
	private function sanitize_webhook_url( array $input ): string {
		$raw = isset( $input['webhook_url'] ) && is_string( $input['webhook_url'] ) ? trim( $input['webhook_url'] ) : '';

		if ( '' === $raw ) {
			return '';
		}

		$url = esc_url_raw( $raw );

		if ( ! self::is_allowed_webhook_url( $url ) ) {
			add_settings_error(
				self::OPTION_NAME,
				'wpwc_n8n_chat_webhook_url',
				__( 'The webhook URL was rejected. Use https. http is allowed only on local and development sites.', 'wpwc-n8n-chat' )
			);

			return $this->previous_webhook_url();
		}

		return $url;
	}

	/**
	 * Whether a webhook URL may be called from the browser on this site.
	 *
	 * Empty strings are not allowed. http is allowed only on local and development sites.
	 *
	 * @param string $url Candidate webhook URL.
	 * @return bool
	 */
	public static function is_allowed_webhook_url( string $url ): bool {
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		$scheme = is_string( $scheme ) ? strtolower( $scheme ) : '';

		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}

		if ( 'https' === $scheme ) {
			return true;
		}

		return 'http' === $scheme && self::allows_http_webhook();
	}

	/**
	 * Whether this environment may call an http webhook.
	 *
	 * Production and staging stay on https. Local and development may use http.
	 * The browser reads the same decision from allowHttpWebhook.
	 *
	 * @return bool
	 */
	public static function allows_http_webhook(): bool {
		return in_array( wp_get_environment_type(), [ 'local', 'development' ], true );
	}

	/**
	 * Previously saved webhook URL, when it is still a non-empty string.
	 *
	 * @return string
	 */
	private function previous_webhook_url(): string {
		$stored = get_option( self::OPTION_NAME, [] );

		if ( ! is_array( $stored ) || ! isset( $stored['webhook_url'] ) || ! is_string( $stored['webhook_url'] ) ) {
			return '';
		}

		return self::is_allowed_webhook_url( $stored['webhook_url'] ) ? $stored['webhook_url'] : '';
	}

	/**
	 * Sanitizes a single-line text field and enforces its length limit.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @param string               $key Field key.
	 * @return string
	 */
	private function sanitize_limited_text( array $input, string $key ): string {
		$limit = self::TEXT_LIMITS[ $key ] ?? 0;
		$raw   = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';

		return self::limit_chars( sanitize_text_field( $raw ), $limit );
	}

	/**
	 * Sanitizes the welcome-message textarea.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @return string
	 */
	private function sanitize_welcome_messages( array $input ): string {
		$raw = isset( $input['welcome_messages'] ) && is_string( $input['welcome_messages'] ) ? $input['welcome_messages'] : '';

		return self::limit_chars( sanitize_textarea_field( $raw ), self::TEXT_LIMITS['welcome_messages'] );
	}

	/**
	 * Sanitizes a HEX color and falls back when the value is empty or invalid.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @param string               $key Field key.
	 * @param string               $fallback Color used when the posted value is invalid.
	 * @return string
	 */
	private function sanitize_color( array $input, string $key, string $fallback ): string {
		$raw   = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		$color = sanitize_hex_color( $raw );

		if ( ! is_string( $color ) || '' === $color ) {
			return $fallback;
		}

		return $color;
	}

	/**
	 * Sanitizes a pixel offset into the accepted range.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @param string               $key Field key.
	 * @param int                  $fallback Offset used when the posted value is missing.
	 * @return int
	 */
	private function sanitize_offset( array $input, string $key, int $fallback ): int {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return $fallback;
		}

		return min( self::MAX_OFFSET, absint( $input[ $key ] ) );
	}

	/**
	 * Normalizes a comma-separated list of post IDs.
	 *
	 * @param array<string, mixed> $input Raw settings value.
	 * @param string               $key Field key, either include_post_ids or exclude_post_ids.
	 * @return string
	 */
	private function sanitize_post_ids( array $input, string $key ): string {
		$raw = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';

		return self::normalize_post_ids( $raw );
	}

	/**
	 * Normalizes a comma-separated ID list and keeps at most MAX_POST_IDS values.
	 *
	 * @param string $raw Raw ID list.
	 * @return string
	 */
	private static function normalize_post_ids( string $raw ): string {
		if ( strlen( $raw ) > 2000 ) {
			$raw   = substr( $raw, 0, 2000 );
			$comma = strrpos( $raw, ',' );

			if ( false !== $comma ) {
				$raw = substr( $raw, 0, $comma );
			}
		}

		$ids   = [];
		$parts = preg_split( '/\s*,\s*/', $raw );

		if ( ! is_array( $parts ) ) {
			return '';
		}

		foreach ( $parts as $part ) {
			if ( count( $ids ) >= self::MAX_POST_IDS ) {
				break;
			}

			$id = absint( $part );

			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}

		return implode( ',', $ids );
	}

	/**
	 * Shortens a string to a character limit.
	 *
	 * A limit of zero or less leaves the string unchanged.
	 *
	 * @param string $value Text to limit.
	 * @param int    $limit Maximum number of characters.
	 * @return string
	 */
	private static function limit_chars( string $value, int $limit ): string {
		if ( $limit > 0 && mb_strlen( $value ) > $limit ) {
			return mb_substr( $value, 0, $limit );
		}

		return $value;
	}

	/**
	 * Reads a stored string field.
	 *
	 * @param array<string, mixed> $stored Saved option.
	 * @param string               $key Field key.
	 * @return string
	 */
	private static function stored_string( array $stored, string $key ): string {
		if ( ! isset( $stored[ $key ] ) || ! is_string( $stored[ $key ] ) ) {
			return '';
		}

		return $stored[ $key ];
	}

	/**
	 * Reads a stored HEX color.
	 *
	 * @param array<string, mixed> $stored Saved option.
	 * @param string               $key Field key.
	 * @param string               $fallback Color used when the stored value is invalid.
	 * @return string
	 */
	private static function stored_color( array $stored, string $key, string $fallback ): string {
		$value = self::stored_string( $stored, $key );
		$color = sanitize_hex_color( $value );

		if ( ! is_string( $color ) || '' === $color ) {
			return $fallback;
		}

		return $color;
	}

	/**
	 * Reads a stored pixel offset.
	 *
	 * @param array<string, mixed> $stored Saved option.
	 * @param string               $key Field key.
	 * @param int                  $fallback Offset used when the stored value is missing.
	 * @return int
	 */
	private static function stored_offset( array $stored, string $key, int $fallback ): int {
		if ( ! isset( $stored[ $key ] ) || ! is_numeric( $stored[ $key ] ) ) {
			return $fallback;
		}

		return min( self::MAX_OFFSET, absint( $stored[ $key ] ) );
	}
}
