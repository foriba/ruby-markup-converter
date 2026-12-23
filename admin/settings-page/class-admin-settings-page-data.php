<?php
/**
 * 設定画面の初期データの組み立て。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Admin;

use Foriba\RubyMarkupConverter\Markup\Markup_Renderer;
use Foriba\RubyMarkupConverter\Markup\Rules\Markup_Rule_Registry;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Rendering_Method;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;
use Foriba\RubyMarkupConverter\Service\Markup_Conversion_Service;
use Foriba\RubyMarkupConverter\Settings\Settings_Service;
use Foriba\RubyMarkupConverter\Settings\Settings_Definitions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 設定・表示定義・変換例をまとめて提供する。
 *
 * 保存、フック登録、HTML の出力、権限確認は行わない。
 * 認可とユーザー言語の準備は呼び出し側が担当する。
 * 文字列は表示側でエスケープする。定義の翻訳キャッシュは取得元に従う。
 *
 * @phpstan-type Page_Data array{
 *     settings:array{apply_mode:string, enabled_rule_ids:string[], bouten_style:string, bouten_rendering_method:string},
 *     definitions:array{
 *         apply_modes:array<int, array{value:string, label:string, description:string}>,
 *         markup_rules:array<int, array{id:string, type:string, titles:string[], description:string, examples:string[]}>,
 *         bouten_styles:array<int, array{value:string, label:string, description:string}>,
 *         bouten_rendering_methods:array<int, array{value:string, label:string, description:string}>
 *     },
 *     previews:array<string, array<int, list<array{style:string, method:string, html:string}>>>
 * }
 */
final class Admin_Settings_Page_Data {
	/**
	 * 設定の取得元。
	 *
	 * @var Settings_Service
	 */
	private Settings_Service $settings_service;

	/**
	 * 表示定義の取得元。
	 *
	 * @var Settings_Definitions
	 */
	private Settings_Definitions $settings_definitions;

	/**
	 * 標準の依存オブジェクトで生成する。
	 *
	 * @return self 初期データの取得担当.
	 */
	public static function create_default(): self {
		return new self(
			Settings_Service::create_default(),
			Settings_Definitions::create_default()
		);
	}

	/**
	 * 設定値と定義の取得元を受け取る。
	 *
	 * @param Settings_Service     $settings_service 設定の取得元.
	 * @param Settings_Definitions $settings_definitions 表示定義の取得元.
	 */
	public function __construct(
		Settings_Service $settings_service,
		Settings_Definitions $settings_definitions
	) {
		$this->settings_service     = $settings_service;
		$this->settings_definitions = $settings_definitions;
	}

	/**
	 * 画面の初期データを返す。取得結果をキャッシュしない。
	 *
	 * @return array 設定画面の初期データ.
	 * @phpstan-return Page_Data
	 */
	public function get(): array {
		$settings    = $this->settings_service->get();
		$definitions = $this->settings_definitions->get();
		$renderer    = new Markup_Renderer();
		$converter   = Markup_Conversion_Service::create_default();
		$registry    = Markup_Rule_Registry::instance();
		$previews    = array();

		foreach ( $definitions['markup_rules'] as $rule ) {
			$transform_rules = $registry->transform_rules_for( array( $rule['id'] ) );
			$styles          = 'bouten' === $rule['type'] ? array_column( $definitions['bouten_styles'], 'value' ) : array( $settings['bouten_style'] );
			$methods         = 'bouten' === $rule['type'] ? array_column( $definitions['bouten_rendering_methods'], 'value' ) : array( $settings['bouten_rendering_method'] );
			foreach ( $rule['examples'] as $index => $example ) {
				$sample = $renderer->render_text( $example );
				foreach ( $styles as $style ) {
					foreach ( $methods as $method ) {
						$previews[ $rule['id'] ][ $index ][] = array(
							'style'  => $style,
							'method' => $method,
							'html'   => $converter->convert_with_rules(
								$sample,
								$transform_rules,
								Bouten_Style::from( $style ),
								Bouten_Rendering_Method::from( $method )
							),
						);
					}
				}
			}
		}

		return array(
			'settings'    => $settings,
			'definitions' => $definitions,
			'previews'    => $previews,
		);
	}
}
