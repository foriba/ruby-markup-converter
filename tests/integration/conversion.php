<?php
/**
 * 記法変換と HTML 保護の回帰テスト。
 *
 * @package RubyMarkupConverter
 */

use Foriba\RubyMarkupConverter\Service\Markup_Conversion_Service;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Display_Definitions;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Rules\Transform_Rule;
use Foriba\RubyMarkupConverter\Markup\Markup_Renderer;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;
use Foriba\RubyMarkupConverter\Markup\Value\Rule_Type;
$service  = Markup_Conversion_Service::create_default();
$registry = Markup_Rule_Registry::instance();
$rules    = $registry->transform_rules_for( $registry->ids() );
$ruby     = '<ruby class="rubymaco-ruby" data-rt="かんじ">漢字<rp>（</rp><rt>かんじ</rt><rp>）</rp></ruby>';
$convert  = static function ( $input ) use ( $service, $rules ) {
	return $service->convert_with_rules( $input, $rules, Bouten_Style::dot() );
};
foreach ( array( '漢字《かんじ》', '｜漢字《かんじ》', '|漢字《かんじ》', '漢字(かんじ)', '[[rb:漢字 > かんじ]]', '#漢字__かんじ__#', '{{ruby|漢字|かんじ}}' ) as $input ) {
	check_same( $ruby, $convert( $input ), 'ruby syntax: ' . $input );
}
$ruby_html = static function ( $base, $annotation ) {
	return '<ruby class="rubymaco-ruby" data-rt="' . $annotation . '">' . $base . '<rp>（</rp><rt>' . $annotation . '</rt><rp>）</rp></ruby>';
};
$ivs_base  = "葛\u{E0100}城";
foreach ( array(
	'extension B'           => array( '𠮟責', 'しっせき', '' ),
	'compatibility kanji'   => array( '髙﨑', 'たかさき', '' ),
	'extension A'           => array( '㐂', 'き', '' ),
	'kanji zero'            => array( '〇号', 'ぜろごう', '' ),
	'iteration mark'        => array( '佐々木', 'ささき', '' ),
	'shime'                 => array( '〆切', 'しめきり', '' ),
	'variation selector'    => array( $ivs_base, 'かつらぎ', '' ),
	'small ke is not kanji' => array( '関', 'かすみがせき', '霞ヶ' ),
) as $implicit_label => $implicit_case ) {
	list( $implicit_base, $implicit_annotation, $implicit_prefix ) = $implicit_case;
	$implicit_expected = $implicit_prefix . $ruby_html( $implicit_base, $implicit_annotation );
	check_same( $implicit_expected, $convert( $implicit_prefix . $implicit_base . '《' . $implicit_annotation . '》' ), 'implicit base text with angle brackets: ' . $implicit_label );
	check_same( $implicit_expected, $convert( $implicit_prefix . $implicit_base . '(' . $implicit_annotation . ')' ), 'implicit base text with parentheses: ' . $implicit_label );
}
check_same( 'かな《かな》', $convert( 'かな《かな》' ), 'kana is not implicit base text' );
check_same( '「' . $ruby, $convert( '「漢字《かんじ》' ), 'CJK punctuation is not implicit base text' );
check_same( '、' . $ruby, $convert( '、漢字(かんじ)' ), 'CJK comma is not implicit base text' );
check_same( $ruby_html( '霞ヶ関', 'かすみがせき' ), $convert( '｜霞ヶ関《かすみがせき》' ), 'explicit base text accepts small ke' );
$bouten = '<span class="rubymaco-bouten rubymaco-bouten--text-emphasis rubymaco-bouten--dot">強調</span>';
check_same( $bouten, $convert( '《《強調》》' ), 'bouten' );
check_same( $ruby . $bouten, $convert( '漢字《かんじ》《《強調》》' ), 'rule ordering' );
check_same( '前' . $bouten, $convert( '前《《強調》》' ), 'bouten is not ruby' );
check_same( '<a title="漢字《かんじ》" href="/《《強調》》">' . $ruby . '</a>', $convert( '<a title="漢字《かんじ》" href="/《《強調》》">漢字《かんじ》</a>' ), 'attributes' );
check_same( '<!--漢字《かんじ》-->' . $ruby, $convert( '<!--漢字《かんじ》-->漢字《かんじ》' ), 'comments' );
foreach ( array( 'pre', 'code', 'script', 'style', 'textarea', 'title', 'noscript', 'template' ) as $protected_tag ) {
	$protected = '<' . $protected_tag . '>漢字《かんじ》《《強調》》</' . $protected_tag . '>';
	check_same( $protected . $ruby, $convert( $protected . '漢字《かんじ》' ), 'protected ' . $protected_tag );
}
check_same( $ruby . $bouten, $convert( $ruby . $bouten ), 'idempotent' );
// 解析を省く事前判定で、変換すべき本文を取りこぼさず、対象外の本文は変更しない.
check_same( '<p>' . $ruby . '</p>', $convert( '<p>漢字&#12298;かんじ&#x300B;</p>' ), 'markup written with character references' );
check_same( '<p>' . $ruby . '</p>', $convert( '<p>漢字&lpar;かんじ&rpar;</p>' ), 'markup written with named character references' );
check_same( $ruby, $convert( "漢字\0《かんじ》" ), 'markup interrupted by a NUL character' );
foreach ( array( '', '<p>本文 &amp; &nbsp;<br>閉じない<b>タグ', '漢字<b>《かんじ》</b>' ) as $unmarked ) {
	check_same( $unmarked, $convert( $unmarked ), 'content without convertible markup is unchanged: ' . $unmarked );
}
// 目印が不明なルールでは解析を省かず、タグの内側のテキストだけを正規表現の対象にする.
foreach ( array( '/^(漢字)《(.+?)》$/u', '/(?<!>)(漢字)《(.+?)》/u', '/(漢字)《(.+?)》(?!<)/u' ) as $context_pattern ) {
	foreach ( array( '', '《' ) as $required_text ) {
		$context_rule = new Transform_Rule( Rule_Type::ruby(), $context_pattern, $required_text );
		check_same( '<p>' . $ruby . '</p>', $service->convert_with_rules( '<p>漢字《かんじ》</p>', array( $context_rule ), Bouten_Style::dot() ), 'context-dependent pattern: ' . $context_pattern . $required_text );
	}
}
// HTML 解析で CR と CRLF が LF に正規化される.
$newline_rule = new Transform_Rule( Rule_Type::ruby(), '/(漢字)\n《(かんじ)》/u', "字\n《" );
foreach ( array( "\r", "\r\n" ) as $line_break ) {
	check_same(
		'<p>' . $ruby . '</p>',
		$service->convert_with_rules( '<p>漢字' . $line_break . '《かんじ》</p>', array( $newline_rule ), Bouten_Style::dot() ),
		'custom pattern with a normalized newline in its required text'
	);
}
// 組み込みの記法はすべて目印を持ち、設定画面の例文にも目印が含まれる.
$rule_displays = Markup_Rule_Display_Definitions::get();
foreach ( $registry->all() as $markup_rule ) {
	foreach ( $markup_rule->get_transform_rules() as $transform_rule ) {
		$required_text = $transform_rule->get_required_text();
		check_same( false, '' === $required_text, 'built-in rule has required text: ' . $markup_rule->get_id() );
		foreach ( $rule_displays[ $markup_rule->get_id() ]['examples'] as $rule_example ) {
			check_same( true, str_contains( $rule_example, $required_text ), 'example contains required text: ' . $rule_example );
		}
	}
}
foreach ( array( 'pre', 'code', 'ruby', 'noscript', 'template' ) as $protected_tag ) {
	$protected = '<' . $protected_tag . '><span>漢字《かんじ》《《強調》》</span></' . $protected_tag . '>';
	check_same( $protected . $ruby . $bouten, $convert( $protected . '漢字《かんじ》《《強調》》' ), 'excluded ancestor and following sibling ' . $protected_tag );
}
check_same( '<div><span>' . $ruby . $bouten . '</span></div>', $convert( '<div><span>漢字《かんじ》《《強調》》</span></div>' ), 'ordinary ancestors allow conversion' );
check_same( 'rubymaco-html-token-0-end ' . $ruby, $convert( 'rubymaco-html-token-0-end 漢字《かんじ》' ), 'token collision' );
check_same( '&amp;lt; ' . $ruby, $convert( '&amp;lt; 漢字《かんじ》' ), 'literal entity in plain text' );
$renderer = new Markup_Renderer();
check_same( '&amp;lt;&lt;&amp;', $renderer->render_text( '&lt;<&' ), 'plain escaping' );
foreach ( array( 'dot', 'sesame' ) as $style ) {
	$sv = Bouten_Style::from( $style );
	check_same( '<span class="rubymaco-bouten rubymaco-bouten--text-emphasis rubymaco-bouten--' . $style . '">A&amp;</span>', $renderer->render_bouten( 'A&', $sv ), 'renderer HTML' );
	foreach ( array(
		'A&amp;B'           => 'A&B',
		'A&amp;amp;B'       => 'A&amp;B',
		'&lt;img src=x&gt;' => '《《<img src=x>》》',
		'𠮷'                 => '𠮷',
	) as $input => $visible ) {
		$html = $service->convert_with_rules( '《《' . $input . '》》', $rules, $sv );
		check_same( $visible, html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'visible text' );
		check_same( false, strpos( $html, '<img' ), 'no injected tag' );
	}
}
check_same( '漢字《かんじ》', $service->convert_with_rules( '漢字《かんじ》', array(), Bouten_Style::dot() ), 'empty rules' );
// wp_kses() を通さなくても、同じ許可リストで検査した結果と変わらない HTML を生成する.
$kses_allowed = array(
	'ruby' => array(
		'class'   => true,
		'data-rt' => true,
	),
	'rt'   => array(),
	'rp'   => array(),
	'span' => array( 'class' => true ),
);
$kses_inputs  = array( '漢字', 'A&B', 'A&amp;B', '&lt;script&gt;', '<script>alert(1)</script>', '"onmouseover="x', "'quote'", 'javascript:alert(1)', "改\n行", '&#x41;&#65;&nbsp;&copy;', '&amp;#x3C;', '&&&', '>', '𠮷', "葛\u{E0100}", '', '&unknown;', '&#0;', "漢\0字" );
foreach ( $kses_inputs as $kses_index => $kses_base ) {
	$kses_outputs = array();
	foreach ( $kses_inputs as $kses_annotation ) {
		$kses_outputs[] = $renderer->render_ruby( $kses_base, $kses_annotation );
	}
	foreach ( Bouten_Style::cases() as $kses_style ) {
		$kses_outputs[] = $renderer->render_bouten( $kses_base, $kses_style );
	}
	foreach ( $kses_outputs as $kses_html ) {
		// wp_kses() は属性値の &#039; を &apos; と書くだけで、意味は同じ.
		check_same( $kses_html, str_replace( '&apos;', '&#039;', wp_kses( $kses_html, $kses_allowed ) ), 'renderer output needs no kses: input #' . $kses_index );
		check_same( false, strpos( $kses_html, "\0" ), 'renderer removes NUL characters' );
	}
}
