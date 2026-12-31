<?php
/**
 * ルビ・傍点記法のルール定義
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Markup\Rules;

use Foriba\RubyMarkupConverter\Markup\Value\Rule_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 対応するルビ・傍点記法を定義する。
 */
final class Markup_Rule_Definitions {
	/**
	 * 親文字を明示しない記法で、親文字として扱う漢字の連続。
	 *
	 * 統合漢字・拡張 A・互換漢字・第 2〜3 面の拡張漢字と 々〆〇〤 を対象にし、
	 * 漢字ごとに直後の異体字セレクタを 1 つまで含める。
	 * \p{Han} は PCRE2 10.40 以降で《 や 「 などの記号も含むため使わない。
	 * ヶ は含めない。必要な場合は親文字を明示する記法で書く。
	 *
	 * @var string
	 */
	private const IMPLICIT_BASE_TEXT = '((?:[\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}\x{20000}-\x{3FFFF}々〆〇〤][\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}]?)+)';

	/**
	 * 変換ルールを含む記法一覧を生成する。
	 *
	 * 配列の順序は設定画面の表示順と変換の適用順を兼ねる。
	 * 互換性維持のため、記法 ID（option に保存）は変更不可。
	 *
	 * @return Markup_Rule[] 定義順の記法一覧。
	 */
	public static function create_all(): array {
		return array_merge( self::ruby_rules(), self::bouten_rules() );
	}

	/**
	 * ルビ記法を定義順に生成する。
	 *
	 * @return Markup_Rule[] ルビ記法の定義一覧。
	 */
	private static function ruby_rules(): array {
		return array(
			new Markup_Rule(
				'ruby_double_angle',
				true,
				array(
					new Transform_Rule(
						Rule_Type::ruby(),
						'/[|｜]([^<>|｜《》]+?)《([^<>《》]+?)》/u'
					),
					new Transform_Rule(
						Rule_Type::ruby(),
						'/' . self::IMPLICIT_BASE_TEXT . '《([^<>《》]+?)》/u'
					),
				)
			),

			new Markup_Rule(
				'ruby_parenthesis',
				false,
				array(
					new Transform_Rule(
						Rule_Type::ruby(),
						'/' . self::IMPLICIT_BASE_TEXT . '\(([ぁ-ゖァ-ヺー・]+)\)/u'
					),
				)
			),

			new Markup_Rule(
				'ruby_rb',
				false,
				array(
					new Transform_Rule(
						Rule_Type::ruby(),
						'/\[\[rb:([^>\[\]]+?)\s*>\s*([^\[\]]+?)\]\]/u'
					),
				)
			),

			new Markup_Rule(
				'ruby_double_underscore',
				false,
				array(
					new Transform_Rule(
						Rule_Type::ruby(),
						'/#(.+?)__(.+?)__#/u'
					),
				)
			),

			new Markup_Rule(
				'ruby_mediawiki',
				false,
				array(
					new Transform_Rule(
						Rule_Type::ruby(),
						'/\{\{ruby\|(.+?)\|(.+?)\}\}/u'
					),
				)
			),
		);
	}

	/**
	 * 傍点記法を定義順に生成する。
	 *
	 * @return Markup_Rule[] 傍点記法の定義一覧。
	 */
	private static function bouten_rules(): array {
		return array(
			new Markup_Rule(
				'bouten_double_bracket',
				true,
				array(
					new Transform_Rule(
						Rule_Type::bouten(),
						'/《《([^<>]+?)》》/u'
					),
				)
			),
		);
	}
}
