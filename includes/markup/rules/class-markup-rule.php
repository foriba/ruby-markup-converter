<?php
/**
 * 管理画面の表示・保存単位となる親ルール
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
 * 設定画面で選択する記法の ID、初期有効状態と変換ルール一覧を保持する。
 *
 * 保存する選択値には親ルールの ID を使う。
 * 生成時に、指定された種別と正規表現から変換ルールを組み立てる。
 */
final class Markup_Rule {
	/**
	 * 設定の保存・選択に使う親ルール ID。
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * 設定画面での分類に使うルール種別。
	 *
	 * @var Rule_Type
	 */
	private Rule_Type $type;

	/**
	 * 設定未保存時に有効とするか。
	 *
	 * @var bool
	 */
	private bool $enabled_by_default;

	/**
	 * この記法に属する、適用順に並べた変換ルール一覧。
	 *
	 * @var Transform_Rule[]
	 */
	private array $transform_rules;

	/**
	 * 保存 ID、種別、適用順の正規表現から親ルールを生成する。
	 *
	 * @param string                  $id 空文字ではない親ルール ID.
	 * @param Rule_Type               $type 記法の種別.
	 * @param bool                    $enabled_by_default 初期状態で有効とするか.
	 * @param array<array-key, mixed> $patterns 適用順の正規表現。空でない文字列を1件以上要求する.
	 * @param string                  $required_text すべての正規表現で、一致するテキストに必ず含まれる文字列。不明な場合は空文字.
	 * @throws \InvalidArgumentException ID またはパターン一覧が不正な場合.
	 */
	public function __construct(
		string $id,
		Rule_Type $type,
		bool $enabled_by_default,
		array $patterns,
		string $required_text = ''
	) {
		if ( '' === $id ) {
			throw new \InvalidArgumentException( 'MarkupRule id must not be empty.' );
		}

		if ( array() === $patterns ) {
			throw new \InvalidArgumentException( 'MarkupRule requires at least one pattern.' );
		}

		$rules = array();
		foreach ( $patterns as $pattern ) {
			if ( ! is_string( $pattern ) ) {
				throw new \InvalidArgumentException( 'MarkupRule requires string patterns.' );
			}
			$rules[] = new Transform_Rule( $type, $pattern, $required_text );
		}

		$this->id                 = $id;
		$this->type               = $type;
		$this->enabled_by_default = $enabled_by_default;
		$this->transform_rules    = $rules;
	}

	/**
	 * 設定の保存・選択に使う親ルール ID を取得する。
	 *
	 * @return string 空文字ではない ID.
	 */
	public function get_id(): string {
		return $this->id;
	}

	/**
	 * 記法の種別を取得する。
	 *
	 * @return Rule_Type 共通のルール種別.
	 */
	public function get_type(): Rule_Type {
		return $this->type;
	}

	/**
	 * 設定未保存時に有効とするかを取得する。
	 *
	 * @return bool 初期状態で有効な場合に true.
	 */
	public function is_enabled_by_default(): bool {
		return $this->enabled_by_default;
	}

	/**
	 * 適用順の子ルール一覧を取得する。
	 *
	 * @return Transform_Rule[] 変更不可の子ルールを含む一覧.
	 */
	public function get_transform_rules(): array {
		return $this->transform_rules;
	}
}
