<?php
/**
 * ルビ・傍点記法のルール定義と参照
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Markup\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 記法の定義を保持し、設定表示や変換に必要なルールを取得する。
 *
 * 初回取得時に記法一覧を生成し、インスタンス内に保持する。
 * 返すルールオブジェクトは共有されるため、呼び出し側で変更しないこと。
 */
final class Markup_Rule_Registry {
	/**
	 * 共通の取得窓口で使用するインスタンス。
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * 初回取得時に生成する記法一覧。
	 *
	 * @var Markup_Rule[]|null
	 */
	private $rules = null;

	/**
	 * 共通のレジストリを取得する。
	 *
	 * @return self レジストリ。
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * 共通のインスタンスを解除し、次回取得時に再生成する。
	 *
	 * 既に取得されたインスタンスやルールは変更しない。
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$instance = null;
	}

	/**
	 * すべての記法を定義順に取得する。
	 *
	 * @return Markup_Rule[] 記法一覧。
	 */
	public function all(): array {
		if ( null === $this->rules ) {
			$this->rules = Markup_Rule_Definitions::create_all();
		}

		return $this->rules;
	}

	/**
	 * すべての親ルールの ID を定義順に取得する。
	 *
	 * @return string[] 親ルールの ID 一覧。
	 */
	public function ids(): array {
		$ids = array();

		foreach ( $this->all() as $rule ) {
			$ids[] = $rule->get_id();
		}

		return $ids;
	}

	/**
	 * 初期状態で有効な記法の ID を定義順に取得する。
	 *
	 * @return string[] 親ルールの ID 一覧。
	 */
	public function default_enabled_ids(): array {
		$ids = array();

		foreach ( $this->all() as $rule ) {
			if ( $rule->is_enabled_by_default() ) {
				$ids[] = $rule->get_id();
			}
		}

		return $ids;
	}

	/**
	 * 指定された記法に属する変換ルールを取得する。
	 *
	 * 親ルールの定義順、および transform_rules の定義順を維持する。
	 * 空文字列と未登録の ID は無視し、重複した ID は一度だけ扱う。
	 * 入力は文字列の一覧を前提とし、任意の値の検証は行わない。
	 *
	 * @param string[] $rule_ids 親ルールの ID 一覧.
	 * @return Transform_Rule[] 選択された変換ルール一覧。
	 */
	public function transform_rules_for( array $rule_ids ): array {
		$wanted = array();

		foreach ( $rule_ids as $rule_id ) {
			$rule_id = (string) $rule_id;
			if ( '' !== $rule_id ) {
				$wanted[ $rule_id ] = true;
			}
		}

		$transform_rules = array();

		foreach ( $this->all() as $rule ) {
			if ( ! isset( $wanted[ $rule->get_id() ] ) ) {
				continue;
			}

			foreach ( $rule->get_transform_rules() as $transform_rule ) {
				$transform_rules[] = $transform_rule;
			}
		}

		return $transform_rules;
	}
}
