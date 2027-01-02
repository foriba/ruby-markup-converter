<?php
/**
 * 実際の preg 変換で使用するルール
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
 * 単一の正規表現による変換ルールを保持する。
 *
 * 生成時にパターンの空文字を拒否する。
 * 正規表現の構文やキャプチャ構造は検証しない。
 * 種別とパターンは生成後に変更しない。
 */
final class Transform_Rule {
	/**
	 * ルビまたは傍点の種別。
	 *
	 * @var Rule_Type
	 */
	private Rule_Type $type;

	/**
	 * 区切り文字と修飾子を含む正規表現。
	 *
	 * 変換側は、ルビでは第1キャプチャを親文字、第2キャプチャをルビ文字列、
	 * 傍点では第1キャプチャを対象文字列として扱う。
	 *
	 * @var string
	 */
	private string $pattern;

	/**
	 * 一致するテキストに必ず含まれる文字列。不明な場合は空文字。
	 *
	 * @var string
	 */
	private string $required_text;

	/**
	 * 種別・正規表現から変換ルールを生成する。
	 *
	 * パターンの前後の空白は除去せず、そのまま保持する。
	 *
	 * @param Rule_Type $type ルール種別.
	 * @param string    $pattern 空文字ではない正規表現.
	 * @param string    $required_text 一致するテキストに必ず含まれる文字列。不明な場合は空文字.
	 * @throws \InvalidArgumentException パターンが空文字の場合.
	 */
	public function __construct( Rule_Type $type, string $pattern, string $required_text = '' ) {
		if ( '' === $pattern ) {
			throw new \InvalidArgumentException( 'TransformRule requires a non-empty pattern.' );
		}

		$this->type          = $type;
		$this->pattern       = $pattern;
		$this->required_text = $required_text;
	}

	/**
	 * ルール種別を取得する。
	 *
	 * @return Rule_Type ルール種別.
	 */
	public function get_type(): Rule_Type {
		return $this->type;
	}

	/**
	 * 正規表現を取得する。
	 *
	 * @return string 正規表現.
	 */
	public function get_pattern(): string {
		return $this->pattern;
	}

	/**
	 * 一致するテキストに必ず含まれる文字列を取得する。
	 *
	 * 変換側は、この文字列がない本文の解析を省く。
	 *
	 * @return string 必須の文字列。不明な場合は空文字.
	 */
	public function get_required_text(): string {
		return $this->required_text;
	}
}
