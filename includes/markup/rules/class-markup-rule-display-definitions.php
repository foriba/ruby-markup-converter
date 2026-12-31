<?php
/**
 * ルビ・傍点記法の表示情報の定義
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Markup\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 保存 ID ごとに記法の表示名、説明、例文を定義する。
 */
final class Markup_Rule_Display_Definitions {
	/**
	 * 静的メソッドのみを使用するため、インスタンス化を禁止する。
	 */
	private function __construct() {}

	/**
	 * 現在のロケールで表示情報を取得する。
	 *
	 * @return array<string, array{titles:string[], examples:string[], description:string}> 保存 ID をキーとした表示情報.
	 */
	public static function get(): array {
		return array(
			'ruby_double_angle'      => array(
				'titles'      => array(
					__( '｜BaseText《RubyAnnotation》 Markup', 'ruby-markup-converter' ), // ja-jp: '｜親文字《ルビ》 記法'.
					__( 'BaseText《RubyAnnotation》 Markup', 'ruby-markup-converter' ), // ja-jp: '親文字《ルビ》 記法'.
				),
				'examples'    => array(
					'それが｜真実の愛《トゥルーラブ》です。',
					'それが真実《しんじつ》の愛《あい》です。',
				),
				'description' => __(
					'Supports both the "｜BaseText《RubyAnnotation》" and "BaseText《RubyAnnotation》" markup styles. The former explicitly specifies both the base text and ruby annotation, with no restrictions on character types. Both full-width and half-width vertical bars are supported. The latter automatically treats the preceding kanji characters as the base text, so the base text is limited to kanji.',
					'ruby-markup-converter'
				), // ja-jp: '「｜親文字《ルビ》」および「親文字《ルビ》」の2つの形式に対応します。前者は親文字とルビを明示的に指定する形式で、親文字・ルビともに文字種の制約はありません。縦棒は全角・半角のいずれにも対応します。後者は《ルビ》の直前の漢字を自動的に親文字として扱うため、親文字は漢字限定となります。'.
			),

			'ruby_parenthesis'       => array(
				'titles'      => array(
					__( 'BaseText(RubyAnnotation) Markup', 'ruby-markup-converter' ), // ja-jp: '親文字(ルビ) 記法'.
				),
				'examples'    => array(
					'それが真実(しんじつ)の愛(あい)です。',
				),
				'description' => __(
					'Uses the "BaseText(RubyAnnotation)" markup style. Parentheses must be half-width characters. The kanji characters immediately preceding "(RubyAnnotation)" are automatically treated as the base text, so the base text is limited to kanji. Ruby annotation supports hiragana, katakana, prolonged sound marks, and middle dots.',
					'ruby-markup-converter'
				), // ja-jp: '「親文字(ルビ)」の形式で指定します。()は半角限定です。(ルビ)の直前の漢字を自動的に親文字として扱うため、親文字は漢字限定となります。ルビはひらがな・カタカナ・長音符・中点に対応しています。'.
			),

			'ruby_rb'                => array(
				'titles'      => array(
					__( '[[rb:BaseText > RubyAnnotation]] Markup', 'ruby-markup-converter' ), // ja-jp: '[[rb:親文字 > ルビ]] 記法'.
				),
				'examples'    => array(
					'それが[[rb:真実の愛 > トゥルーラブ]]です。',
				),
				'description' => __(
					'Uses the "[[rb:BaseText > RubyAnnotation]]" markup style to explicitly specify both the base text and ruby annotation. There are no character type restrictions for either the base text or the ruby annotation.',
					'ruby-markup-converter'
				), // ja-jp; '「[[rb:親文字 > ルビ]]」の形式で、親文字とルビを明示的に指定します。親文字・ルビともに文字種の制約はありません。'.
			),

			'ruby_double_underscore' => array(
				'titles'      => array(
					__( '#BaseText__RubyAnnotation__# Markup', 'ruby-markup-converter' ), // ja-jp: '#親文字__ルビ__# 記法'.
				),
				'examples'    => array(
					'それが#真実の愛__トゥルーラブ__#です。',
				),
				'description' => __(
					'Uses the "#BaseText__RubyAnnotation__#" markup style to explicitly specify both the base text and ruby annotation. There are no character type restrictions for either the base text or the ruby annotation.',
					'ruby-markup-converter'
				), // ja-jp: '「#親文字__ルビ__#」の形式で、親文字とルビを明示的に指定します。親文字・ルビともに文字種の制約はありません。'.
			),

			'ruby_mediawiki'         => array(
				'titles'      => array(
					__( '{{ruby|BaseText|RubyAnnotation}} Markup', 'ruby-markup-converter' ), // ja-jp: '{{ruby|親文字|ルビ}} 記法'.
				),
				'examples'    => array(
					'それが{{ruby|真実の愛|トゥルーラブ}}です。',
				),
				'description' => __(
					'Uses the "{{ruby|BaseText|RubyAnnotation}}" markup style to explicitly specify both the base text and ruby annotation. There are no character type restrictions for either the base text or the ruby annotation.',
					'ruby-markup-converter'
				), // ja-jp: '「{{ruby|親文字|ルビ}}」の形式で、親文字とルビを明示的に指定します。親文字・ルビともに文字種の制約はありません。'.
			),

			'bouten_double_bracket'  => array(
				'titles'      => array(
					__( '《《Emphasis》》 Markup', 'ruby-markup-converter' ), // ja-jp: '《《強調》》 記法'.
				),
				'examples'    => array(
					'この部分が《《強調》》されます。',
				),
				'description' => __(
					'Adds bouten marks to each character enclosed by "《《" and "》》".',
					'ruby-markup-converter'
				), // ja-jp: '「《《」と「》》」で囲まれた文字列に対して、各文字に傍点を付与します。'.
			),
		);
	}
}
