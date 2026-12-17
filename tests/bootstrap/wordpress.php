<?php
/**
 * In-memory stand-in for the WordPress functions the current tests call.
 *
 * Nothing here talks to MySQL. A test parks an option with
 * wpwc_n8n_chat_test_set_option() before it calls plugin code.
 *
 * @package WPWC_N8n_Chat
 */

declare(strict_types=1);

/**
 * Option values parked by the current test, keyed by option name.
 *
 * @var array<string, mixed>
 */
$wpwc_n8n_chat_test_options = [];

/**
 * Environment returned by wp_get_environment_type().
 *
 * @var string
 */
$wpwc_n8n_chat_test_environment = 'production';

/**
 * Whether current_user_can( 'manage_options' ) passes.
 *
 * @var bool
 */
$wpwc_n8n_chat_test_can_manage = true;

/**
 * ID returned by get_queried_object_id().
 *
 * @var int
 */
$wpwc_n8n_chat_test_queried_id = 0;

/**
 * Style handles passed to wp_enqueue_style() since the last reset.
 *
 * @var array<int, string>
 */
$wpwc_n8n_chat_test_enqueued_styles = [];

/**
 * Parks one option for later get_option() calls.
 *
 * @param string $name Option name.
 * @param mixed  $value Stored value.
 * @return void
 */
function wpwc_n8n_chat_test_set_option( string $name, mixed $value ): void {
	global $wpwc_n8n_chat_test_options;

	$wpwc_n8n_chat_test_options[ $name ] = $value;
}

/**
 * Drops parked options and restores the front-end doubles.
 *
 * The environment returns to production, manage_options is allowed,
 * the queried ID is 0, and the style enqueue log is empty.
 *
 * @return void
 */
function wpwc_n8n_chat_test_reset_options(): void {
	global $wpwc_n8n_chat_test_options;
	global $wpwc_n8n_chat_test_environment;
	global $wpwc_n8n_chat_test_can_manage;
	global $wpwc_n8n_chat_test_queried_id;
	global $wpwc_n8n_chat_test_enqueued_styles;

	$wpwc_n8n_chat_test_options         = [];
	$wpwc_n8n_chat_test_environment     = 'production';
	$wpwc_n8n_chat_test_can_manage      = true;
	$wpwc_n8n_chat_test_queried_id      = 0;
	$wpwc_n8n_chat_test_enqueued_styles = [];
}

/**
 * Sets the environment later returned by wp_get_environment_type().
 *
 * @param string $environment Environment slug, for example production or local.
 * @return void
 */
function wpwc_n8n_chat_test_set_environment( string $environment ): void {
	global $wpwc_n8n_chat_test_environment;

	$wpwc_n8n_chat_test_environment = $environment;
}

/**
 * Sets whether the test user may manage options.
 *
 * @param bool $can_manage True when current_user_can( 'manage_options' ) should pass.
 * @return void
 */
function wpwc_n8n_chat_test_set_can_manage_options( bool $can_manage ): void {
	global $wpwc_n8n_chat_test_can_manage;

	$wpwc_n8n_chat_test_can_manage = $can_manage;
}

/**
 * Sets the ID later returned by get_queried_object_id().
 *
 * @param int $post_id Queried object ID.
 * @return void
 */
function wpwc_n8n_chat_test_set_queried_id( int $post_id ): void {
	global $wpwc_n8n_chat_test_queried_id;

	$wpwc_n8n_chat_test_queried_id = $post_id;
}

/**
 * Style handles recorded since the last reset.
 *
 * @return array<int, string>
 */
function wpwc_n8n_chat_test_enqueued_styles(): array {
	global $wpwc_n8n_chat_test_enqueued_styles;

	return $wpwc_n8n_chat_test_enqueued_styles;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- These names stand in for WordPress core functions.

/**
 * Returns a parked option, or $default_value when this test did not park it.
 *
 * @param string $option Option name.
 * @param mixed  $default_value Value used when nothing was parked.
 * @return mixed
 */
function get_option( string $option, mixed $default_value = false ): mixed {
	global $wpwc_n8n_chat_test_options;

	if ( array_key_exists( $option, $wpwc_n8n_chat_test_options ) ) {
		return $wpwc_n8n_chat_test_options[ $option ];
	}

	return $default_value;
}

/**
 * Returns the source string. Tests do not load translation files.
 *
 * @param string $text Text to translate.
 * @param string $domain Text domain. Unused: no catalog is loaded.
 * @return string
 */
function __( string $text, string $domain = 'default' ): string {
	unset( $domain );

	return $text;
}

/**
 * Keeps a #RGB or #RRGGBB color and rejects anything else.
 *
 * Mirrors the check in WordPress core so color defaults can be read without core.
 *
 * @param string $color Candidate color.
 * @return string|null Sanitized color, an empty string, or null when the value is invalid.
 */
function sanitize_hex_color( string $color ): ?string {
	if ( '' === $color ) {
		return '';
	}

	if ( preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ) {
		return $color;
	}

	return null;
}

/**
 * Casts a value to a non-negative integer.
 *
 * @param mixed $maybeint Value to cast.
 * @return int
 */
function absint( mixed $maybeint ): int {
	return abs( (int) $maybeint );
}

/**
 * Returns the environment set for this test.
 *
 * @return string
 */
function wp_get_environment_type(): string {
	global $wpwc_n8n_chat_test_environment;

	return $wpwc_n8n_chat_test_environment;
}

/**
 * Whether the test user has the given capability.
 *
 * Only manage_options is consulted. Any other capability is denied.
 *
 * @param string $capability Capability name.
 * @return bool
 */
function current_user_can( string $capability ): bool {
	global $wpwc_n8n_chat_test_can_manage;

	return 'manage_options' === $capability && $wpwc_n8n_chat_test_can_manage;
}

/**
 * Returns one URL component, or null when that component is absent.
 *
 * @param string $url       URL to inspect.
 * @param int    $component PHP_URL_* constant. -1 returns the whole parse_url() array.
 * @return mixed
 */
function wp_parse_url( string $url, int $component = -1 ): mixed {
	if ( -1 === $component ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- This double is the stand-in for wp_parse_url.
		$parts = parse_url( $url );

		return false === $parts ? false : $parts;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- This double is the stand-in for wp_parse_url.
	$value = parse_url( $url, $component );

	if ( false === $value || null === $value ) {
		return null;
	}

	return $value;
}

/**
 * Keeps an absolute http(s) URL and drops anything else.
 *
 * @param string $url Candidate URL.
 * @return string
 */
function esc_url_raw( string $url ): string {
	$url = trim( $url );

	if ( 1 === preg_match( '#^https?://#i', $url ) ) {
		return $url;
	}

	return '';
}

/**
 * Strips tags and collapses whitespace the way a single-line field does.
 *
 * @param string $text Raw text.
 * @return string
 */
function sanitize_text_field( string $text ): string {
	$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Test double; wp_strip_all_tags() is not loaded.
	$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );

	return trim( is_string( $text ) ? $text : '' );
}

/**
 * Strips tags and keeps line breaks.
 *
 * @param string $text Raw textarea value.
 * @return string
 */
function sanitize_textarea_field( string $text ): string {
	return trim( strip_tags( $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Test double; wp_strip_all_tags() is not loaded.
}

/**
 * Accepts a settings error. Tests assert the option returned to the caller.
 *
 * @param string $setting Setting slug.
 * @param string $code    Error code.
 * @param string $message Error message.
 * @return void
 */
function add_settings_error( string $setting, string $code, string $message ): void {
	unset( $setting, $code, $message );
}

/**
 * Records a style handle. The test reads the list back.
 *
 * @param string             $handle Style handle.
 * @param string             $src    Stylesheet URL. Unused: the test only needs the handle.
 * @param array<int, string> $deps   Dependencies. Unused: nothing is printed.
 * @param string|false       $ver    Version. Unused: nothing is printed.
 * @return void
 */
function wp_enqueue_style( string $handle, string $src = '', array $deps = [], string|false $ver = false ): void {
	global $wpwc_n8n_chat_test_enqueued_styles;

	unset( $src, $deps, $ver );

	$wpwc_n8n_chat_test_enqueued_styles[] = $handle;
}

/**
 * Accepts a script registration. Visibility tests do not inspect scripts.
 *
 * @param string             $handle    Script handle.
 * @param string             $src       Script URL.
 * @param array<int, string> $deps Dependencies.
 * @param string|false       $ver       Version.
 * @param bool               $in_footer Whether the script prints in the footer.
 * @return void
 */
function wp_enqueue_script( string $handle, string $src = '', array $deps = [], string|false $ver = false, bool $in_footer = false ): void {
	unset( $handle, $src, $deps, $ver, $in_footer );
}

/**
 * Accepts inline CSS. Visibility tests do not inspect it.
 *
 * @param string $handle Style handle.
 * @param string $data   CSS text.
 * @return void
 */
function wp_add_inline_style( string $handle, string $data ): void {
	unset( $handle, $data );
}

/**
 * Accepts an inline script. Visibility tests do not inspect it.
 *
 * @param string $handle   Script handle.
 * @param string $data     JavaScript text.
 * @param string $position after or before.
 * @return void
 */
function wp_add_inline_script( string $handle, string $data, string $position = 'after' ): void {
	unset( $handle, $data, $position );
}

/**
 * Encodes a value the way wp_json_encode() does for this test.
 *
 * @param mixed $data    Value to encode.
 * @param int   $options JSON encode flags.
 * @param int   $depth   Recursion depth. Unused: the config is a flat array.
 * @return string|false
 */
function wp_json_encode( mixed $data, int $options = 0, int $depth = 512 ): string|false {
	unset( $depth );

	$encoded = json_encode( $data, $options ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- This double is wp_json_encode().

	return false === $encoded ? false : $encoded;
}

/**
 * Appends one query argument.
 *
 * @param string $key   Argument name.
 * @param string $value Argument value.
 * @param string $url   URL to extend.
 * @return string
 */
function add_query_arg( string $key, string $value, string $url ): string {
	$separator = str_contains( $url, '?' ) ? '&' : '?';

	return $url . $separator . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

/**
 * Accepts an action registration. These tests call the methods directly.
 *
 * @param string   $hook_name     Hook name.
 * @param callable $callback      Callback.
 * @param int      $priority      Priority. Unused: the hook is not fired.
 * @param int      $accepted_args Accepted args. Unused: the hook is not fired.
 * @return bool
 */
function add_action( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	unset( $hook_name, $callback, $priority, $accepted_args );

	return true;
}

/**
 * Accepts a filter registration. These tests call the methods directly.
 *
 * @param string   $hook_name     Hook name.
 * @param callable $callback      Callback.
 * @param int      $priority      Priority. Unused: the hook is not fired.
 * @param int      $accepted_args Accepted args. Unused: the hook is not fired.
 * @return bool
 */
function add_filter( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	unset( $hook_name, $callback, $priority, $accepted_args );

	return true;
}

/**
 * Returns the trailing plugin path segment.
 *
 * @param string $file Plugin file path.
 * @return string
 */
function plugin_basename( string $file ): string {
	return basename( $file );
}

/**
 * Returns the queried object ID set for this test.
 *
 * @return int
 */
function get_queried_object_id(): int {
	global $wpwc_n8n_chat_test_queried_id;

	return $wpwc_n8n_chat_test_queried_id;
}

/**
 * Always reports the public side of the site.
 *
 * @return bool
 */
function is_admin(): bool {
	return false;
}

/**
 * Always reports a normal page view.
 *
 * @return bool
 */
function is_feed(): bool {
	return false;
}

/**
 * Always reports a normal page view.
 *
 * @return bool
 */
function is_embed(): bool {
	return false;
}

/**
 * Always reports a normal page view.
 *
 * @return bool
 */
function is_preview(): bool {
	return false;
}

/**
 * Always reports a normal page view.
 *
 * @return bool
 */
function is_customize_preview(): bool {
	return false;
}

/**
 * Always reports a normal page view.
 *
 * @return bool
 */
function wp_doing_ajax(): bool {
	return false;
}

// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- End of the WordPress core stand-ins.
