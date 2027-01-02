<?php
/**
 * 設定の選択肢と記法の表示情報。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Settings;

use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Display_Definitions;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Value\Conversion_Mode;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 設定画面に表示する選択肢と記法の定義を配列で返す。
 *
 * 現在値・保存処理・HTML・正規表現は含めない。
 * 選択肢の表示文言をここで定義し、HTML エスケープは表示側に委ねる。
 * このクラスでは翻訳結果をキャッシュしない。レジストリの翻訳済み文言は
 * レジストリの寿命に従うため、ロケール変更時はレジストリも再生成すること。
 */
final class Settings_Definitions {
	/**
	 * 記法の取得元。
	 *
	 * @var Markup_Rule_Registry
	 */
	private Markup_Rule_Registry $markup_rule_registry;

	/**
	 * 記法の取得元を受け取る。
	 *
	 * @param Markup_Rule_Registry $markup_rule_registry 記法の取得元.
	 */
	public function __construct( Markup_Rule_Registry $markup_rule_registry ) {
		$this->markup_rule_registry = $markup_rule_registry;
	}

	/**
	 * 標準のレジストリで生成する。
	 *
	 * @return self 表示定義の取得担当.
	 */
	public static function create_default(): self {
		return new self( Markup_Rule_Registry::instance() );
	}

	/**
	 * 選択肢と記法を定義順の一覧で返す。
	 *
	 * @return array{
	 *     apply_modes:array<int, array{value:string, label:string, description:string, description_items?:string[], description_note?:string}>,
	 *     markup_rules:array<int, array{id:string, type:string, titles:string[], description:string, examples:string[]}>,
	 *     bouten_styles:array<int, array{value:string, label:string, description:string}>
	 * } definitions の中身。文言は取得時の言語に従う.
	 */
	public function get(): array {
		$display_definitions = Markup_Rule_Display_Definitions::get();
		$markup_rules        = array();
		foreach ( $this->markup_rule_registry->all() as $rule ) {
			$rule_id            = $rule->get_id();
			$display_definition = $display_definitions[ $rule_id ];
			$markup_rules[]     = array(
				'id'          => $rule_id,
				'type'        => $rule->get_type()->get_value(),
				'titles'      => $display_definition['titles'],
				'description' => $display_definition['description'],
				'examples'    => $display_definition['examples'],
			);
		}

		return array(
			'apply_modes'   => $this->prepare_choices( $this->get_apply_modes() ),
			'markup_rules'  => $markup_rules,
			'bouten_styles' => $this->prepare_choices( $this->get_bouten_styles() ),
		);
	}

	/**
	 * 変換モードの定義一覧を返す。
	 *
	 * 配列キーは保存値として使用する変換モードID。
	 *
	 * @return array<string, array{
	 *     label:string,
	 *     description:string,
	 *     description_items?:string[],
	 *     description_note?:string
	 * }>
	 */
	public function get_apply_modes(): array {
		return array(
			Conversion_Mode::SELECTED => array(
				'label'             => __( 'Apply Only Within Selected Areas', 'ruby-markup-converter' ), // ja-jp: '指定範囲内のみ適用'.
				'description'       => __(
					'Only enabled ruby and bouten markup in areas selected for conversion is converted.',
					// ja-jp: '変換対象に指定した範囲にある有効なルビ・傍点の記法だけが変換されます。'.
					'ruby-markup-converter'
				),
				'description_items' => array(
					__( 'If you select “Convert the full text of this post” or “Convert the full text of this page” in the Ruby Markup Converter panel in the editor, markup throughout that post or page is converted.', 'ruby-markup-converter' ),
					__( 'If you edit a category under Posts > Categories and check “Convert the full text of posts in this category and its descendants.” in the Ruby Markup Converter section, markup throughout posts in that category and its child categories is converted.', 'ruby-markup-converter' ),
					__( 'If you put text in a Ruby Markup Converter block or wrap it in [rubymaco]...[/rubymaco] shortcode tags, that text is converted.', 'ruby-markup-converter' ),
				),
				'description_note'  => __( 'However, if you select “Do not convert this post” or “Do not convert this page” in the Ruby Markup Converter panel in the editor, that choice takes precedence. Even if the post belongs to a category selected for conversion, its markup is displayed as written without conversion. The same applies to markup inside a Ruby Markup Converter block or wrapped in [rubymaco]...[/rubymaco].', 'ruby-markup-converter' ),
			),
			Conversion_Mode::ALL      => array(
				'label'            => __( 'Apply to Entire Post Content', 'ruby-markup-converter' ), // ja-jp: '投稿本文全体に適用'.
				'description'      => __( 'Enabled ruby and bouten markup is converted throughout the content of all posts and pages.', 'ruby-markup-converter' ),
				'description_note' => __( 'However, if you select “Do not convert this post” or “Do not convert this page” in the Ruby Markup Converter panel in the editor, the markup in that post or page is displayed as written without conversion. The same applies to markup inside a Ruby Markup Converter block or wrapped in [rubymaco]...[/rubymaco].', 'ruby-markup-converter' ),
			),
		);
	}

	/**
	 * 傍点スタイルの定義一覧を返す。
	 *
	 * 配列キーは保存値として使用する傍点スタイルID。
	 *
	 * @return array<string, array{
	 *     label:string,
	 * }>
	 */
	public function get_bouten_styles(): array {
		return array(
			Bouten_Style::DOT    => array(
				'label' => __( 'dot', 'ruby-markup-converter' ), // ja-jp: '点'.
			),
			Bouten_Style::SESAME => array(
				'label' => __( 'sesame', 'ruby-markup-converter' ), // ja-jp: 'ゴマ点'.
			),
		);
	}

	/**
	 * 保存値をキーとした定義を、統一した項目を持つ連番配列にする。
	 *
	 * @param array<string, array{label:string, description?:string, description_items?:string[], description_note?:string}> $definitions 表示定義.
	 * @return array<int, array{value:string, label:string, description:string, description_items?:string[], description_note?:string}> 表示順の選択肢.
	 */
	private function prepare_choices( array $definitions ): array {
		$choices = array();
		foreach ( $definitions as $value => $definition ) {
			$choices[] = array_merge(
				array(
					'value'       => $value,
					'label'       => $definition['label'],
					'description' => '',
				),
				$definition
			);
		}
		return $choices;
	}
}
