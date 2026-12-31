<?php
/**
 * 設定とルールを組み合わせる記法変換サービス。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Service;

use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Markup_Transformer;
use Foriba\RubyMarkupConverter\Markup\Markup_Renderer;
use Foriba\RubyMarkupConverter\Markup\Rules\Transform_Rule;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Rendering_Method;
use Foriba\RubyMarkupConverter\Resolver\Enabled_Markup_Rules_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Style_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Rendering_Method_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 保存設定から変換条件を揃え、変換本体へ渡す。
 *
 * HTML 走査やエスケープ、フック登録、適用範囲の判定は担当しない。
 * 使用前に WordPress、設定キー、依存クラスを読み込むこと。
 */
final class Markup_Conversion_Service {
	/**
	 * ルールの取得元。
	 *
	 * @var Markup_Rule_Registry
	 */
	private Markup_Rule_Registry $markup_rule_registry;

	/**
	 * 変換本体。
	 *
	 * @var Markup_Transformer
	 */
	private Markup_Transformer $markup_transformer;

	/**
	 * 有効な記法の取得元。
	 *
	 * @var Enabled_Markup_Rules_Resolver
	 */
	private Enabled_Markup_Rules_Resolver $enabled_markup_rules_resolver;

	/**
	 * スタイル設定の取得元。
	 *
	 * @var Bouten_Style_Resolver
	 */
	private Bouten_Style_Resolver $bouten_style_resolver;

	/**
	 * 描画方式設定の取得元。
	 *
	 * @var Bouten_Rendering_Method_Resolver
	 */
	private Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver;

	/**
	 * 変換に必要な依存オブジェクトを受け取る。
	 *
	 * @param Markup_Rule_Registry             $markup_rule_registry             ルールの取得元.
	 * @param Markup_Transformer               $markup_transformer               変換本体.
	 * @param Enabled_Markup_Rules_Resolver    $enabled_markup_rules_resolver    有効な記法の取得元.
	 * @param Bouten_Style_Resolver            $bouten_style_resolver            スタイル設定の取得元.
	 * @param Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver 描画方式設定の取得元.
	 */
	public function __construct(
		Markup_Rule_Registry $markup_rule_registry,
		Markup_Transformer $markup_transformer,
		Enabled_Markup_Rules_Resolver $enabled_markup_rules_resolver,
		Bouten_Style_Resolver $bouten_style_resolver,
		Bouten_Rendering_Method_Resolver $bouten_rendering_method_resolver
	) {
		$this->markup_rule_registry             = $markup_rule_registry;
		$this->markup_transformer               = $markup_transformer;
		$this->enabled_markup_rules_resolver    = $enabled_markup_rules_resolver;
		$this->bouten_style_resolver            = $bouten_style_resolver;
		$this->bouten_rendering_method_resolver = $bouten_rendering_method_resolver;
	}

	/**
	 * プラグイン標準の依存オブジェクトでサービスを生成する。
	 *
	 * 保存設定はここでは取得せず、convert() の呼び出し時に取得する。
	 *
	 * @return self 標準の変換サービス.
	 */
	public static function create_default(): self {
		return new self(
			Markup_Rule_Registry::instance(),
			new Markup_Transformer( new Markup_Renderer() ),
			new Enabled_Markup_Rules_Resolver( Markup_Rule_Registry::instance() ),
			new Bouten_Style_Resolver(),
			new Bouten_Rendering_Method_Resolver()
		);
	}

	/**
	 * 保存済みの有効ルールと描画設定で本文を変換する。
	 *
	 * 不正な保存値の補正は各リゾルバーに任せる。保存値は変更しない。
	 *
	 * @param string $content HTML を含む本文.
	 * @return string 変換後の本文.
	 */
	public function convert( string $content ): string {
		$rules = $this->markup_rule_registry->transform_rules_for( $this->enabled_markup_rules_resolver->get() );
		if ( array() === $rules ) {
			return $content;
		}

		return $this->convert_with_rules(
			$content,
			$rules,
			$this->bouten_style_resolver->get(),
			$this->bouten_rendering_method_resolver->get()
		);
	}

	/**
	 * 保存済みの有効ルールに一致した記法を取り除き、親文字・傍点の対象文字だけを残す。
	 *
	 * 抜粋など、ルビ・傍点を表示できない場面に使用する。保存値は変更しない。
	 *
	 * @param string $content HTML を含む本文.
	 * @return string 記法を取り除いた本文.
	 */
	public function strip( string $content ): string {
		return $this->markup_transformer->strip(
			$content,
			$this->markup_rule_registry->transform_rules_for( $this->enabled_markup_rules_resolver->get() )
		);
	}

	/**
	 * 明示された条件で変換する。プレビューなどに使用し、保存設定は取得しない。
	 *
	 * @param string                  $content                 HTML を含む本文.
	 * @param Transform_Rule[]        $rules                   適用順の変換ルール一覧.
	 * @param Bouten_Style            $bouten_style            傍点スタイル.
	 * @param Bouten_Rendering_Method $bouten_rendering_method 傍点描画方式.
	 * @return string 変換後の本文.
	 */
	public function convert_with_rules(
		string $content,
		array $rules,
		Bouten_Style $bouten_style,
		Bouten_Rendering_Method $bouten_rendering_method
	): string {
		return $this->markup_transformer->transform( $content, $rules, $bouten_style, $bouten_rendering_method );
	}
}
