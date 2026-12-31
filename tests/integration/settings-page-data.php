<?php
/**
 * 管理画面の初期データの回帰テスト。
 *
 * @package RubyMarkupConverter
 */

use Foriba\RubyMarkupConverter\Admin\Admin_Settings_Page_Data;
use Foriba\RubyMarkupConverter\Service\Markup_Conversion_Service;
use Foriba\RubyMarkupConverter\Settings\Settings_Service;
use Foriba\RubyMarkupConverter\Settings\Settings_Definitions;
use Foriba\RubyMarkupConverter\Settings\Option_Keys;

$page_options_before = $GLOBALS['test_options'];
$page_hooks_before   = array_keys( $GLOBALS['wp_filter'] );
try {
	$GLOBALS['test_options'] = array();
	$page_data_provider      = Admin_Settings_Page_Data::create_default();
	$page_data               = $page_data_provider->get();
	check_same( array( 'settings', 'definitions', 'previews' ), array_keys( $page_data ), 'page data sections' );
	check_same( Settings_Service::create_default()->get(), $page_data['settings'], 'settings delegation' );
	check_same( Settings_Definitions::create_default()->get(), $page_data['definitions'], 'definitions delegation' );
	foreach ( $page_data['definitions']['markup_rules'] as $defined_rule ) {
		$examples = $page_data['previews'][ $defined_rule['id'] ];
		check_same( count( $defined_rule['examples'] ), count( $examples ), 'each example has a preview' );
		foreach ( $examples as $variants ) {
			if ( 'bouten' === $defined_rule['type'] ) {
				check_same( array( 'dot', 'sesame' ), array_column( $variants, 'style' ), 'bouten style variants' );
				foreach ( $variants as $variant ) {
					check_same( true, false !== strpos( $variant['html'], 'rubymaco-bouten--text-emphasis rubymaco-bouten--' . $variant['style'] ), 'standard bouten preview uses the selected mark style' );
				}
			} else {
				check_same( 1, count( $variants ), 'ruby needs only one preview' );
				check_same( true, false !== strpos( $variants[0]['html'], '<ruby ' ), 'ruby preview includes annotation markup' );
			}
		}
	}
	check_same( array(), $GLOBALS['test_options'], 'page data does not save defaults' );
	$GLOBALS['test_options'] = array(
		Option_Keys::CONVERSION_MODE      => 'all',
		Option_Keys::ENABLED_MARKUP_RULES => array(),
	);
	$page_changed            = $page_data_provider->get();
	check_same( 'all', $page_changed['settings']['apply_mode'], 'page does not cache settings' );
	check_same( array(), $page_changed['settings']['enabled_rule_ids'], 'all disabled preserved' );
	$unconverted = '<p>｜漢字《かんじ》と《《強調》》</p>';
	$conversion  = Markup_Conversion_Service::create_default();
	check_same( $unconverted, $conversion->convert( $unconverted ), 'all disabled leaves content unchanged' );
	check_same( $unconverted, $conversion->strip( $unconverted ), 'all disabled leaves excerpt markup unchanged' );
	check_same( $page_data['definitions'], $page_changed['definitions'], 'definitions do not include selection state' );
	check_same( $page_data['previews'], $page_changed['previews'], 'disabled rules still have previews' );
	$GLOBALS['test_options'] = array(
		'rubymaco_bouten_renderer' => 'custom',
		Option_Keys::BOUTEN_STYLE  => 'sesame',
	);
	check_same(
		'<span class="rubymaco-bouten rubymaco-bouten--text-emphasis rubymaco-bouten--sesame">A&amp;amp;B</span>',
		$conversion->convert( '《《A&amp;amp;B》》' ),
		'legacy custom option uses standard rendering and preserves a literal entity'
	);
	$legacy_page = $page_data_provider->get();
	check_same( $page_data['previews']['bouten_double_bracket'], $legacy_page['previews']['bouten_double_bracket'], 'legacy custom option uses standard previews' );
	check_same( 'custom', $GLOBALS['test_options']['rubymaco_bouten_renderer'], 'legacy option is retained until uninstall' );
	check_same( $page_hooks_before, array_keys( $GLOBALS['wp_filter'] ), 'page provider registers no hooks' );
} finally {
	$GLOBALS['test_options'] = $page_options_before;
}
