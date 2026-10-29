<?php
/**
 * 抜粋から記法を取り除く処理を検証する。
 *
 * @package RubyMarkupConverter
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride -- Simulate WordPress post contexts; restored in finally.
use Foriba\RubyMarkupConverter\Integration\Excerpt_Filter;
use Foriba\RubyMarkupConverter\Markup\Markup_Renderer;
use Foriba\RubyMarkupConverter\Markup\Markup_Transformer;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Service\Post_Markup_Stripper;
use Foriba\RubyMarkupConverter\Settings\Option_Keys;

require_once ABSPATH . WPINC . '/class-wp-post.php';

// 記法の除去は変換と同じ範囲を走査し、親文字・傍点の対象文字だけを残す.
$excerpt_transformer = new Markup_Transformer( new Markup_Renderer() );
$excerpt_rules       = Markup_Rule_Registry::instance()->transform_rules_for( Markup_Rule_Registry::instance()->ids() );
foreach ( array(
	array( '漢字《かんじ》のテスト', '漢字のテスト' ),
	array( '｜東京特許許可局《とうきょうとっきょきょかきょく》', '東京特許許可局' ),
	array( 'これは《《強調》》です', 'これは強調です' ),
	array( '<p>吾輩《わがはい》は<strong>猫《ねこ》</strong>である</p>', '<p>吾輩は<strong>猫</strong>である</p>' ),
	array( '<code>漢字《かんじ》</code>', '<code>漢字《かんじ》</code>' ),
	array( '&lt;漢字《かんじ》&amp;', '&lt;漢字&amp;' ),
	array( '記法なし', '記法なし' ),
) as list( $excerpt_input, $excerpt_expected ) ) {
	check_same( $excerpt_expected, $excerpt_transformer->strip( $excerpt_input, $excerpt_rules ), 'Strip markup keeps base text' );
}
check_same( '漢字《かんじ》', $excerpt_transformer->strip( '漢字《かんじ》', array() ), 'Strip without rules keeps content' );

$excerpt_options_before = $GLOBALS['test_options'];
$excerpt_post_before    = $GLOBALS['post'] ?? null;
$excerpt_meta_before    = $GLOBALS['test_override_meta'] ?? null;
$excerpt_filter         = new Excerpt_Filter( Post_Markup_Stripper::create_default() );
$excerpt_post           = static fn( int $id ): WP_Post => new WP_Post(
	(object) array(
		'ID'        => $id,
		'post_type' => 'post',
	)
);
try {
	$GLOBALS['test_options']        = array( Option_Keys::CONVERSION_MODE => 'shortcode' );
	$GLOBALS['test_override_meta']  = array( 20 => 'none' );
	$GLOBALS['test_override_reads'] = array();
	$GLOBALS['post']                = $excerpt_post( 10 );

	// 抜粋の生成中でなければ、本文・ショートコード・ブロックの扱いを変えない.
	check_same( '漢字《かんじ》', $excerpt_filter->filter_content( '漢字《かんじ》' ), 'Content outside excerpts is unchanged' );
	check_same( array( 'rubymaco', 'gallery' ), $excerpt_filter->keep_shortcode( array( 'rubymaco', 'gallery' ) ), 'Shortcodes outside excerpts are stripped as usual' );
	check_same( array( 'core/group' ), $excerpt_filter->allow_block( array( 'core/group' ) ), 'Blocks outside excerpts are unchanged' );

	// 自動生成：切る前の本文で取り除き、ショートコードとブロックの文章を残す.
	check_same( '', $excerpt_filter->begin_excerpt( '', $excerpt_post( 10 ) ), 'Begin keeps the excerpt' );
	check_same( array( 'gallery' ), $excerpt_filter->keep_shortcode( array( 'rubymaco', 'gallery' ) ), 'Shortcode content is kept in excerpts' );
	check_same( array( 'core/group', 'rubymaco/content' ), $excerpt_filter->allow_block( array( 'core/group' ) ), 'Block content is included in excerpts' );
	check_same( '吾輩は猫である', $excerpt_filter->filter_content( '吾輩《わがはい》は《《猫》》である' ), 'Content is stripped before trimming' );
	add_filter( 'strip_shortcodes_tagnames', array( $excerpt_filter, 'keep_shortcode' ) );
	check_same( '[rubymaco]漢字《かんじ》[/rubymaco]', strip_shortcodes( '[rubymaco]漢字《かんじ》[/rubymaco]' ), 'Core keeps the shortcode while generating excerpts' );
	check_same( '東京', $excerpt_filter->filter_content( '[rubymaco]｜東京《とうきょう》[/rubymaco]' ), 'Shortcode is unwrapped before trimming' );
	check_same( '吾輩は猫である', $excerpt_filter->end_excerpt( '吾輩《わがはい》は《《猫》》である' ), 'Manual excerpt is stripped' );
	check_same( '', strip_shortcodes( '[rubymaco]漢字《かんじ》[/rubymaco]' ), 'Core strips the shortcode after excerpts' );
	remove_filter( 'strip_shortcodes_tagnames', array( $excerpt_filter, 'keep_shortcode' ) );
	check_same( '漢字《かんじ》', $excerpt_filter->filter_content( '漢字《かんじ》' ), 'End leaves the excerpt context' );

	// 「変換しない」投稿は取り除かない。対象は引数の投稿で判断し、入れ子にも対応する.
	$excerpt_filter->begin_excerpt( '', $excerpt_post( 20 ) );
	check_same( '漢字《かんじ》', $excerpt_filter->filter_content( '漢字《かんじ》' ), 'Posts set to none keep markup' );
	$excerpt_filter->begin_excerpt( '', $excerpt_post( 10 ) );
	check_same( '漢字', $excerpt_filter->filter_content( '漢字《かんじ》' ), 'Nested excerpt uses its own post' );
	check_same( '漢字', $excerpt_filter->end_excerpt( '漢字《かんじ》' ), 'Nested excerpt ends' );
	check_same( '漢字《かんじ》', $excerpt_filter->end_excerpt( '漢字《かんじ》' ), 'Outer excerpt resumes its post' );
	$excerpt_filter->begin_excerpt( '' );
	check_same( '漢字', $excerpt_filter->end_excerpt( '漢字《かんじ》' ), 'Missing post falls back to the global post' );

	// 全文変換の投稿でも、抜粋はルビにせず親文字だけにする.
	$GLOBALS['test_options'] = array( Option_Keys::CONVERSION_MODE => 'all' );
	$excerpt_filter->begin_excerpt( '', $excerpt_post( 10 ) );
	check_same( '漢字', $excerpt_filter->filter_content( '漢字《かんじ》' ), 'Full content posts are stripped in excerpts' );
	$excerpt_filter->end_excerpt( '' );
	$GLOBALS['test_options'] = array( Option_Keys::ENABLED_MARKUP_RULES => array() );
	$excerpt_filter->begin_excerpt( '', $excerpt_post( 10 ) );
	check_same( '漢字《かんじ》', $excerpt_filter->end_excerpt( '漢字《かんじ》' ), 'Disabled rules are not stripped' );

	// 起動時の登録.
	foreach ( array(
		array( 'get_the_excerpt', 'begin_excerpt', PHP_INT_MIN ),
		array( 'get_the_excerpt', 'end_excerpt', PHP_INT_MAX ),
		array( 'the_content', 'filter_content', 7 ),
		array( 'strip_shortcodes_tagnames', 'keep_shortcode', 10 ),
		array( 'excerpt_allowed_wrapper_blocks', 'allow_block', 10 ),
	) as list( $excerpt_hook, $excerpt_method, $excerpt_priority ) ) {
		$excerpt_registered = array_filter(
			$GLOBALS['wp_filter'][ $excerpt_hook ]->callbacks[ $excerpt_priority ] ?? array(),
			static fn( array $entry ): bool => is_array( $entry['function'] ) && $entry['function'][0] instanceof Excerpt_Filter && $excerpt_method === $entry['function'][1]
		);
		check_same( true, count( $excerpt_registered ) >= 1, 'Bootstrap registers excerpt hook' );
	}
} finally {
	$GLOBALS['test_options'] = $excerpt_options_before;
	$GLOBALS['post']         = $excerpt_post_before;
	if ( null === $excerpt_meta_before ) {
		unset( $GLOBALS['test_override_meta'] );
	} else {
		$GLOBALS['test_override_meta'] = $excerpt_meta_before;
	}
}
