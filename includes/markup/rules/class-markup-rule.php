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
 * 種別は子ルールから導出する。レジストリが共有するため、すべての値を生成後に変更できない。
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
	 * 保存 ID と変換ルールから親ルールを生成する。
	 *
	 * 空の ID、空の子ルール一覧、子ルールの型違いと種別の混在を拒否する。
	 *
	 * @param string                  $id 空文字ではない親ルール ID.
	 * @param bool                    $enabled_by_default 初期状態で有効とするか.
	 * @param array<array-key, mixed> $transform_rules 検証対象の一覧。すべて同種の Transform_Rule を要求する.
	 * @throws \InvalidArgumentException 親ルール ID、または子ルール一覧が不正な場合.
	 */
	public function __construct(
		string $id,
		bool $enabled_by_default,
		array $transform_rules
	) {
		if ( '' === $id ) {
			throw new \InvalidArgumentException( 'MarkupRule id must not be empty.' );
		}

		if ( array() === $transform_rules ) {
			throw new \InvalidArgumentException( 'MarkupRule requires at least one transform rule.' );
		}

		$type  = null;
		$rules = array();
		foreach ( $transform_rules as $rule ) {
			if ( ! $rule instanceof Transform_Rule ) {
				throw new \InvalidArgumentException( 'MarkupRule requires Transform_Rule objects.' );
			}
			if ( null !== $type && ! $type->equals( $rule->get_type() ) ) {
				throw new \InvalidArgumentException( 'MarkupRule transform rules must have the same type.' );
			}
			$type    = $rule->get_type();
			$rules[] = $rule;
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
	 * 子ルールから導出した種別を取得する。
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
