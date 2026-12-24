<?php
/**
 * サイト全体の設定の登録・初期値・保存値の補正を検証する。
 *
 * @package RubyMarkupConverter
 */

namespace Foriba\RubyMarkupConverter\Integration;

use Foriba\RubyMarkupConverter\Settings\Option_Keys;
use Foriba\RubyMarkupConverter\Settings\Settings_Identifiers;

/**
 * 設定の登録内容を記録する。
 *
 * @param string $option_group 設定グループ名.
 * @param string $option_name option 名.
 * @param array  $args 登録引数.
 * @return void
 */
function register_setting( $option_group, $option_name, $args ) {
	\check_same( Settings_Identifiers::OPTION_GROUP, $option_group, 'Settings option group' );
	$GLOBALS['test_registered_settings'][ $option_name ] = $args;
}

$settings_options_callbacks = array_values(
	array_filter(
		$GLOBALS['wp_filter']['init']->callbacks[10],
		static fn( array $entry ): bool => is_array( $entry['function'] ) && $entry['function'][0] instanceof Settings_Options
	)
);
\check_same( true, count( $settings_options_callbacks ) >= 1, 'Bootstrap connects settings registration' );
\check_same( 'register_settings', $settings_options_callbacks[0]['function'][1], 'Settings registration callback' );
$settings_options_integration        = $settings_options_callbacks[0]['function'][0];
$settings_options_before             = $GLOBALS['test_options'];
$GLOBALS['test_registered_settings'] = array();
try {
	$GLOBALS['test_options'] = array();
	$settings_options_integration->register_settings();
	$settings_options_names = array_keys( $GLOBALS['test_registered_settings'] );
	$settings_options_keys  = Option_Keys::values();
	sort( $settings_options_names );
	sort( $settings_options_keys );
	\check_same( $settings_options_keys, $settings_options_names, 'All options registered' );
	\check_same( array(), $GLOBALS['test_options'], 'Registration does not write options' );

	$settings_options_cases = array(
		Option_Keys::CONVERSION_MODE         => array( 'string', 'shortcode', array( 'shortcode', 'all' ), 'all' ),
		Option_Keys::BOUTEN_STYLE            => array( 'string', 'dot', array( 'dot', 'sesame' ), 'sesame' ),
		Option_Keys::BOUTEN_RENDERING_METHOD => array( 'string', 'text_emphasis', array( 'text_emphasis', 'custom' ), 'custom' ),
	);
	foreach ( $settings_options_cases as $option => list( $expected_type, $default, $valid, $stored ) ) {
		$args = $GLOBALS['test_registered_settings'][ $option ];
		\check_same( $expected_type, $args['type'], 'Option type' );
		\check_same( $default, $args['default'], 'Option default comes from its resolver' );
		\check_same( false, $args['show_in_rest'], 'Option is not exposed in REST' );
		foreach ( $valid as $value ) {
			$GLOBALS['test_options'] = array( $option => $stored );
			\check_same( $value, call_user_func( $args['sanitize_callback'], $value ), 'Sanitizer keeps a valid value' );
		}
		foreach ( array( '', 'unknown', 'ALL', ' dot ', null, false, 1, array() ) as $invalid ) {
			$GLOBALS['test_options'] = array( $option => $stored );
			\check_same( $stored, call_user_func( $args['sanitize_callback'], $invalid ), 'Invalid value keeps the saved value' );
			\check_same( array( $option => $stored ), $GLOBALS['test_options'], 'Sanitizer does not write options' );
			$GLOBALS['test_options'] = array();
			\check_same( $default, call_user_func( $args['sanitize_callback'], $invalid ), 'Invalid first value falls back to the default' );
		}
	}

	$args = $GLOBALS['test_registered_settings'][ Option_Keys::ENABLED_MARKUP_RULES ];
	\check_same( 'array', $args['type'], 'Enabled rules type' );
	\check_same( array( 'ruby_double_angle', 'bouten_double_bracket' ), $args['default'], 'Enabled rules default comes from the registry' );
	\check_same( false, $args['show_in_rest'], 'Enabled rules are not exposed in REST' );
	foreach ( array(
		array( array(), array() ),
		array( array( '' ), array() ), // フォームで記法をすべて解除した場合.
		array( array( '', 'ruby_rb' ), array( 'ruby_rb' ) ),
		array( array( 'ruby_rb' ), array( 'ruby_rb' ) ),
		array( array( 'bouten_double_bracket', 'ruby_rb', 'ruby_rb', 'unknown', null, 1, array() ), array( 'ruby_rb', 'bouten_double_bracket' ) ),
		array(
			array(
				'id' => 'ruby_rb',
				5    => 'bouten_double_bracket',
			),
			array( 'ruby_rb', 'bouten_double_bracket' ),
		),
	) as list( $input, $expected ) ) {
		$GLOBALS['test_options'] = array( Option_Keys::ENABLED_MARKUP_RULES => array( 'ruby_double_angle' ) );
		\check_same( $expected, call_user_func( $args['sanitize_callback'], $input ), 'Enabled rules are normalized on save' );
	}
	foreach ( array( null, false, 1, 'ruby_rb', new \stdClass() ) as $invalid ) {
		$GLOBALS['test_options'] = array( Option_Keys::ENABLED_MARKUP_RULES => array( 'ruby_rb' ) );
		\check_same( array( 'ruby_rb' ), call_user_func( $args['sanitize_callback'], $invalid ), 'Non-array value keeps the saved rules' );
		$GLOBALS['test_options'] = array( Option_Keys::ENABLED_MARKUP_RULES => array() );
		\check_same( array(), call_user_func( $args['sanitize_callback'], $invalid ), 'Non-array value keeps all rules disabled' );
		$GLOBALS['test_options'] = array();
		\check_same( $args['default'], call_user_func( $args['sanitize_callback'], $invalid ), 'Non-array first value falls back to the default' );
	}
} finally {
	unset( $GLOBALS['test_registered_settings'] );
	$GLOBALS['test_options'] = $settings_options_before;
}
