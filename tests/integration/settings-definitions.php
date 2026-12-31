<?php
/**
 * 設定の表示定義の回帰テスト。
 *
 * @package RubyMarkupConverter
 */

use Foriba\RubyMarkupConverter\Settings\Settings_Definitions;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Display_Definitions;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Value\Conversion_Mode;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;

$definitions_options_before = $GLOBALS['test_options'];
$settings_definitions       = Settings_Definitions::create_default();
$definitions_data           = $settings_definitions->get();
check_same( array( 'apply_modes', 'markup_rules', 'bouten_styles' ), array_keys( $definitions_data ), 'definition response keys' );
foreach ( array(
	'apply_modes'   => Conversion_Mode::values(),
	'bouten_styles' => Bouten_Style::values(),
) as $definition_key => $definition_values ) {
	check_same( $definition_values, array_column( $definitions_data[ $definition_key ], 'value' ), 'choices match allowed values' );
	foreach ( $definitions_data[ $definition_key ] as $definition_choice ) {
		$choice_keys = array( 'value', 'label', 'description' );
		if ( 'apply_modes' === $definition_key && Conversion_Mode::SELECTED === $definition_choice['value'] ) {
			$choice_keys = array_merge( $choice_keys, array( 'description_items', 'description_note' ) );
			check_same( 3, count( $definition_choice['description_items'] ), 'selected scope explains three ways to enable conversion' );
			check_same( true, '' !== $definition_choice['description_note'], 'selected scope explains the per-post override' );
		} elseif ( 'apply_modes' === $definition_key && Conversion_Mode::ALL === $definition_choice['value'] ) {
			$choice_keys[] = 'description_note';
			check_same( true, '' !== $definition_choice['description_note'], 'full scope explains the per-post override' );
		}
		check_same( $choice_keys, array_keys( $definition_choice ), 'choice has no selected state' );
		check_same( true, is_string( $definition_choice['label'] ) && '' !== $definition_choice['label'], 'choice has a label' );
		check_same( true, is_string( $definition_choice['description'] ), 'choice has a text description' );
	}
}
check_same( array( '', '' ), array_column( $definitions_data['bouten_styles'], 'description' ), 'optional descriptions are empty strings' );
check_same( Markup_Rule_Registry::instance()->ids(), array_column( $definitions_data['markup_rules'], 'id' ), 'rule order and IDs preserved' );
$display_definitions = Markup_Rule_Display_Definitions::get();
check_same( array(), array_diff( Markup_Rule_Registry::instance()->ids(), array_keys( $display_definitions ) ), 'display definitions cover all saved rule IDs' );
foreach ( Markup_Rule_Registry::instance()->all() as $definition_index => $definition_rule ) {
	check_same(
		array(
			'id'          => $definition_rule->get_id(),
			'type'        => $definition_rule->get_type()->get_value(),
			'titles'      => $display_definitions[ $definition_rule->get_id() ]['titles'],
			'description' => $display_definitions[ $definition_rule->get_id() ]['description'],
			'examples'    => $display_definitions[ $definition_rule->get_id() ]['examples'],
		),
		$definitions_data['markup_rules'][ $definition_index ],
		'rule contains only display metadata'
	);
}
foreach ( array( 'rubymaco_get_apply_mode_definitions', 'rubymaco_get_bouten_style_definitions', 'rubymaco_get_bouten_renderer_definitions' ) as $removed_function ) {
	check_same( false, function_exists( $removed_function ), 'legacy definition functions removed' );
}
check_same( $definitions_options_before, $GLOBALS['test_options'], 'definition lookup does not save settings' );
// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Verify plain data serialization without WordPress runtime helpers.
check_same( $definitions_data, json_decode( json_encode( $definitions_data, JSON_THROW_ON_ERROR ), true ), 'definitions JSON round trip' );
