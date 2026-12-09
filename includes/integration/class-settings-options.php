<?php
/**
 * サイト全体の設定を WordPress 標準の設定 API に登録する。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Integration;

use Foriba\RubyMarkupConverter\Settings\Option_Keys;
use Foriba\RubyMarkupConverter\Settings\Settings_Identifiers;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Value\Conversion_Mode;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Rendering_Method;
use Foriba\RubyMarkupConverter\Resolver\Conversion_Mode_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Enabled_Markup_Rules_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Style_Resolver;
use Foriba\RubyMarkupConverter\Resolver\Bouten_Rendering_Method_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 各 option の型・初期値・保存値の補正を宣言する。
 *
 * 初期値は各リゾルバーの定義を使う。補正は管理画面以外の update_option() にも効く。
 * 不正な保存要求の拒否は Settings_Service が行う。REST API には公開しない。
 */
final class Settings_Options {
	/**
	 * 変換モードの取得元。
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
	 * @return self 設定の登録処理.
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
	 * 初期値と補正に使用する依存オブジェクトを受け取る。
	 *
	 * @param Conversion_Mode_Resolver         $conversion_mode_resolver 変換モードの取得元.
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
	 * 管理画面・REST・WP-CLI のいずれでも有効になるよう init で登録する。
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register_settings' ) );
	}

	/**
	 * 4つの option を登録する。
	 */
	public function register_settings(): void {
		$settings = array(
			Option_Keys::CONVERSION_MODE         => array( 'string', $this->conversion_mode_resolver->default_value()->get_value(), 'sanitize_conversion_mode' ),
			Option_Keys::ENABLED_MARKUP_RULES    => array( 'array', $this->enabled_markup_rules_resolver->default_value(), 'sanitize_enabled_markup_rules' ),
			Option_Keys::BOUTEN_STYLE            => array( 'string', $this->bouten_style_resolver->default_value()->get_value(), 'sanitize_bouten_style' ),
			Option_Keys::BOUTEN_RENDERING_METHOD => array( 'string', $this->bouten_rendering_method_resolver->default_value()->get_value(), 'sanitize_bouten_rendering_method' ),
		);
		foreach ( $settings as $option => list( $type, $default, $sanitize ) ) {
			register_setting(
				Settings_Identifiers::OPTION_GROUP,
				$option,
				array(
					'type'              => $type,
					'default'           => $default,
					'sanitize_callback' => array( $this, $sanitize ),
					'show_in_rest'      => false,
				)
			);
		}
	}

	/**
	 * 定義外の変換モードは保存せず、現在の値を維持する。
	 *
	 * @param mixed $value 保存しようとする値.
	 * @return string 保存する値.
	 */
	public function sanitize_conversion_mode( $value ): string {
		return is_string( $value ) && null !== Conversion_Mode::try_from( $value )
			? $value
			: $this->conversion_mode_resolver->get()->get_value();
	}

	/**
	 * 未登録 ID などを除いて保存する。配列以外は保存せず、現在の値を維持する。
	 *
	 * @param mixed $value 保存しようとする値.
	 * @return string[] 保存する値.
	 */
	public function sanitize_enabled_markup_rules( $value ): array {
		return is_array( $value )
			? $this->enabled_markup_rules_resolver->normalize( $value )
			: $this->enabled_markup_rules_resolver->get();
	}

	/**
	 * 定義外の傍点スタイルは保存せず、現在の値を維持する。
	 *
	 * @param mixed $value 保存しようとする値.
	 * @return string 保存する値.
	 */
	public function sanitize_bouten_style( $value ): string {
		return is_string( $value ) && null !== Bouten_Style::try_from( $value )
			? $value
			: $this->bouten_style_resolver->get()->get_value();
	}

	/**
	 * 定義外の傍点描画方法は保存せず、現在の値を維持する。
	 *
	 * @param mixed $value 保存しようとする値.
	 * @return string 保存する値.
	 */
	public function sanitize_bouten_rendering_method( $value ): string {
		return is_string( $value ) && null !== Bouten_Rendering_Method::try_from( $value )
			? $value
			: $this->bouten_rendering_method_resolver->get()->get_value();
	}
}
