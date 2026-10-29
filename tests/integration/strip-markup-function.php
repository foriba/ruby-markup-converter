<?php
/**
 * 公開関数 rubymaco_strip_markup() を検証する。
 *
 * @package RubyMarkupConverter
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride -- Simulate WordPress post contexts; restored in finally.
use Foriba\RubyMarkupConverter\Settings\Option_Keys;

require_once ABSPATH . WPINC . '/class-wp-post.php';

$strip_options_before = $GLOBALS['test_options'];
$strip_post_before    = $GLOBALS['post'] ?? null;
$strip_meta_before    = $GLOBALS['test_override_meta'] ?? null;
try {
	$GLOBALS['test_options']        = array( Option_Keys::CONVERSION_MODE => 'shortcode' );
	$GLOBALS['test_override_meta']  = array( 20 => 'none' );
	$GLOBALS['test_override_reads'] = array();
	$GLOBALS['post']                = null;

	// 抜粋と同じく、親文字・傍点の対象文字だけを残す.
	check_same( true, function_exists( 'rubymaco_strip_markup' ), 'Public strip function is defined' );
	check_same( '吾輩は猫である', rubymaco_strip_markup( '吾輩《わがはい》は《《猫》》である' ), 'Public function strips text without a post context' );
	check_same( '<p>吾輩は<strong>猫</strong>である</p>', rubymaco_strip_markup( '<p>吾輩《わがはい》は<strong>猫《ねこ》</strong>である</p>' ), 'Public function keeps HTML' );
	check_same( '<code>漢字《かんじ》</code>', rubymaco_strip_markup( '<code>漢字《かんじ》</code>' ), 'Public function skips code' );

	// ショートコードのタグを外し、ショートコードを削除する処理でも内側の文章を残す.
	check_same( '前東京後', rubymaco_strip_markup( '前[rubymaco]｜東京《とうきょう》[/rubymaco]後' ), 'Public function unwraps the shortcode' );
	check_same( '前東京後', strip_shortcodes( rubymaco_strip_markup( '前[rubymaco]｜東京《とうきょう》[/rubymaco]後' ) ), 'Unwrapped content survives strip_shortcodes' );
	check_same( '<p>漢字</p><p>強調</p>', rubymaco_strip_markup( '<p>[rubymaco]漢字《かんじ》[/rubymaco]</p><p>[rubymaco]《《強調》》[/rubymaco]</p>' ), 'Public function unwraps every shortcode' );
	check_same( '前後', rubymaco_strip_markup( '前[rubymaco /]後' ), 'Self-closing shortcode is removed' );
	check_same( '[[rubymaco]漢字[/rubymaco]]', rubymaco_strip_markup( '[[rubymaco]漢字《かんじ》[/rubymaco]]' ), 'Escaped shortcode is kept' );
	check_same( '[gallery]漢字', rubymaco_strip_markup( '[gallery][rubymaco]漢字《かんじ》[/rubymaco]' ), 'Other shortcodes are kept' );

	// 投稿 ID の指定、または表示中の投稿で、変換しない設定を判定する.
	check_same( '漢字《かんじ》', rubymaco_strip_markup( '漢字《かんじ》', 20 ), 'Public function keeps markup for posts set to none' );
	check_same( '漢字《かんじ》', rubymaco_strip_markup( '[rubymaco]漢字《かんじ》[/rubymaco]', 20 ), 'Posts set to none are unwrapped but keep markup' );
	check_same( '漢字', rubymaco_strip_markup( '漢字《かんじ》', 10 ), 'Public function strips the given post' );
	$GLOBALS['post'] = new WP_Post(
		(object) array(
			'ID'        => 20,
			'post_type' => 'post',
		)
	);
	check_same( '漢字《かんじ》', rubymaco_strip_markup( '漢字《かんじ》' ), 'Public function uses the global post' );
	check_same( '漢字', rubymaco_strip_markup( '漢字《かんじ》', 10 ), 'Explicit post ID takes precedence over the global post' );

	// 無効にした記法は取り除かない.
	$GLOBALS['test_options'] = array( Option_Keys::ENABLED_MARKUP_RULES => array() );
	check_same( '漢字《かんじ》', rubymaco_strip_markup( '漢字《かんじ》', 10 ), 'Public function keeps disabled markup' );
} finally {
	$GLOBALS['test_options'] = $strip_options_before;
	$GLOBALS['post']         = $strip_post_before;
	if ( null === $strip_meta_before ) {
		unset( $GLOBALS['test_override_meta'] );
	} else {
		$GLOBALS['test_override_meta'] = $strip_meta_before;
	}
}
