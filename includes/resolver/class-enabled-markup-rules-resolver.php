<?php
/**
 * 有効な記法 ID 一覧の設定取得と正規化。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Resolver;

use Foriba\RubyMarkupConverter\Settings\Option_Keys;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 保存済みの有効な記法 ID 一覧を、登録済み ID だけの定義順の一覧として提供する。
 *
 * 設定の登録・保存、保存要求の拒否は行わない。
 * 使用前に WordPress、設定キーの定義、Markup_Rule_Registry を読み込むこと。
 */
final class Enabled_Markup_Rules_Resolver {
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
	 * 保存済みの設定を取得する。
	 *
	 * 未保存・配列以外の場合は初期値、空配列は全解除として扱う。保存済みデータは変更しない。
	 * 結果はキャッシュせず、呼び出しごとに WordPress から取得する。
	 *
	 * @return string[] 有効な記法 ID 一覧.
	 */
	public function get(): array {
		$ids = get_option( Option_Keys::ENABLED_MARKUP_RULES, $this->default_value() );

		return is_array( $ids )
			? $this->normalize( $ids )
			: $this->default_value();
	}

	/**
	 * 未保存時や配列以外の場合に使用する初期値を返す。
	 *
	 * @return string[] 初期状態で有効な記法 ID 一覧.
	 */
	public function default_value(): array {
		return $this->markup_rule_registry->default_enabled_ids();
	}

	/**
	 * 文字列以外・未登録 ID・重複を除き、定義順の連番配列にする。
	 *
	 * @param array<mixed> $ids 記法 ID の保存値または入力値.
	 * @return string[] 有効な記法 ID 一覧.
	 */
	public function normalize( array $ids ): array {
		$string_ids = array_filter( $ids, 'is_string' );
		return array_values( array_intersect( $this->markup_rule_registry->ids(), $string_ids ) );
	}
}
