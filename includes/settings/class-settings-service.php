<?php
/**
 * 設定値の取得。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Settings;

use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Resolver\Conversion_Mode_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Enabled_Markup_Rules_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Style_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Rendering_Method_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 保存値を表示・編集用の配列として提供する。
 *
 * 読み取り時の不正値の補正は各リゾルバーに任せる。
 */
final class Settings_Service {
	/**
	 * 適用範囲の取得元。
	 *
	 * @var Conversion_Mode_Resolver
	 */
	private Conversion_Mode_Resolver $conversion_mode_resolver;

	/**
	 * 有効な記法の取得元。
	 *
	 * @var Enabled_Markup_Rules_Resolver
	 */
	private Enabled_Markup_Rules_Resolver $enabled_markup_rules_resolver;

	/**
	 * 傍点スタイルの取得元。
	 *
	 * @var Bouten_Style_Resolver
	 */
	private Bouten_Style_Resolver $bouten_style_resolver;

	/**
	 * 傍点描画方法の取得元。
	 *
	 * @var Bouten_Rendering_Method_Resolver
	 */
	private Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver;

	/**
	 * 標準の依存オブジェクトで生成する。
	 *
	 * @return self 設定サービス.
	 */
	public static function create_default(): self {
		return new self(
			new Conversion_Mode_Resolver(),
			new Enabled_Markup_Rules_Resolver( Markup_Rule_Registry::instance() ),
			new Bouten_Style_Resolver(),
			new Bouten_Rendering_Method_Resolver()
		);
	}

	/**
	 * 設定の取得に使用する依存オブジェクトを受け取る。
	 *
	 * @param Conversion_Mode_Resolver         $conversion_mode_resolver 適用範囲の取得元.
	 * @param Enabled_Markup_Rules_Resolver    $enabled_markup_rules_resolver 有効な記法の取得元.
	 * @param Bouten_Style_Resolver            $bouten_style_resolver 傍点スタイルの取得元.
	 * @param Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver 傍点描画方法の取得元.
	 */
	public function __construct(
		Conversion_Mode_Resolver $conversion_mode_resolver,
		Enabled_Markup_Rules_Resolver $enabled_markup_rules_resolver,
		Bouten_Style_Resolver $bouten_style_resolver,
		Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver
	) {
		$this->conversion_mode_resolver         = $conversion_mode_resolver;
		$this->enabled_markup_rules_resolver    = $enabled_markup_rules_resolver;
		$this->bouten_style_resolver            = $bouten_style_resolver;
		$this->bouten_rendering_method_resolver = $bouten_rendering_method_resolver;
	}

	/**
	 * 現在の設定を取得する。
	 *
	 * 結果はキャッシュしない。返すキーは受け渡し用であり、保存キーではない。
	 * 不正な保存値の補正は各リゾルバーに任せる。
	 *
	 * @return array{
	 *     apply_mode:string,
	 *     enabled_rule_ids:string[],
	 *     bouten_style:string,
	 *     bouten_rendering_method:string
	 * } 画面表示用の設定値.
	 */
	public function get(): array {
		return array(
			'apply_mode'              => $this->conversion_mode_resolver->get()->get_value(),
			'enabled_rule_ids'        => $this->enabled_markup_rules_resolver->get(),
			'bouten_style'            => $this->bouten_style_resolver->get()->get_value(),
			'bouten_rendering_method' => $this->bouten_rendering_method_resolver->get()->get_value(),
		);
	}
}
