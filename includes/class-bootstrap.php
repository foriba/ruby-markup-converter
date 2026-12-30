<?php
/**
 * プラグインの起動処理。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter;

use Foriba\RubyMarkupConverter\Admin\Admin_Category_Controller;
use Foriba\RubyMarkupConverter\Admin\Admin_Settings_Page;
use Foriba\RubyMarkupConverter\Admin\Post_Conversion_Settings;
use Foriba\RubyMarkupConverter\Integration\Blocks;
use Foriba\RubyMarkupConverter\Integration\Category_Conversion_Meta;
use Foriba\RubyMarkupConverter\Integration\Excerpt_Filter;
use Foriba\RubyMarkupConverter\Integration\Frontend_Assets;
use Foriba\RubyMarkupConverter\Integration\Post_Content_Filter;
use Foriba\RubyMarkupConverter\Integration\Post_Conversion_Meta;
use Foriba\RubyMarkupConverter\Integration\Settings_Options;
use Foriba\RubyMarkupConverter\Integration\Shortcode;
use Foriba\RubyMarkupConverter\Resolver\Conversion_Scope_Resolver;
use Foriba\RubyMarkupConverter\Service\Markup_Conversion_Service;
use Foriba\RubyMarkupConverter\Service\Post_Markup_Stripper;
use Foriba\RubyMarkupConverter\Settings\Category_Conversion_Scope_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress フックの登録を取りまとめる.
 *
 * メインファイルでプラグイン情報とオートローダーを準備した後に起動する。
 * 変換処理、設定の正規化、プラグイン情報の定義は担当しない。
 */
final class Bootstrap {
	/**
	 * プラグインの配置情報とバージョン.
	 *
	 * @var Plugin_Info
	 */
	private Plugin_Info $plugin_info;

	/**
	 * このインスタンスで起動済みかどうか.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * 起動に必要なプラグイン情報を受け取る.
	 *
	 * @param Plugin_Info $plugin_info プラグイン情報.
	 */
	public function __construct( Plugin_Info $plugin_info ) {
		$this->plugin_info = $plugin_info;
	}

	/**
	 * 必要な機能を生成し、WordPress に処理を登録する.
	 *
	 * 同じインスタンスでは、フックの登録が完了した後の呼び出しをスキップする.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->register_content_hooks();
		$this->register_frontend_asset_hooks();
		$this->register_settings_hooks();

		// カテゴリー設定欄のフックは上の register_settings_hooks() で登録済み.
		// 投稿編集画面とプラグイン設定画面のフックは is_admin() が true の場合に登録する.
		if ( is_admin() ) {
			$this->register_admin_hooks();
		}

		$this->booted = true;
	}

	/**
	 * 本文・ブロック・ショートコードの変換と、抜粋からの記法除去を登録する.
	 */
	private function register_content_hooks(): void {
		$markup_conversion_service = Markup_Conversion_Service::create_default();
		$conversion_scope_resolver = Conversion_Scope_Resolver::create_default();

		( new Post_Content_Filter(
			$markup_conversion_service,
			$conversion_scope_resolver
		) )->register_hooks();

		( new Blocks(
			$markup_conversion_service,
			$conversion_scope_resolver,
			$this->plugin_info->get_directory_path()
		) )->register_hooks();

		( new Shortcode(
			$markup_conversion_service,
			$conversion_scope_resolver
		) )->register_hooks();

		( new Excerpt_Filter(
			new Post_Markup_Stripper(
				$markup_conversion_service,
				$conversion_scope_resolver
			)
		) )->register_hooks();
	}

	/**
	 * 公開画面でルビ・傍点用 CSS を読み込むフックを登録する.
	 */
	private function register_frontend_asset_hooks(): void {
		( new Frontend_Assets(
			$this->plugin_info->get_directory_url(),
			$this->plugin_info->get_version()
		) )->register_hooks();
	}

	/**
	 * サイト全体・投稿・カテゴリーの設定と、カテゴリー設定欄のフックを登録する.
	 */
	private function register_settings_hooks(): void {
		// 設定の登録先は、サイト全体が Settings API、投稿とカテゴリーがメタデータ.
		Settings_Options::create_default()->register_hooks();
		( new Post_Conversion_Meta() )->register_hooks();
		( new Category_Conversion_Meta() )->register_hooks();

		// カテゴリー設定欄の表示と保存を登録する.
		( new Admin_Category_Controller(
			new Category_Conversion_Scope_Settings()
		) )->register_hooks();
	}

	/**
	 * 投稿別設定とプラグイン設定画面のフックを登録する.
	 */
	private function register_admin_hooks(): void {
		( new Post_Conversion_Settings( $this->plugin_info ) )->register_hooks();
		( new Admin_Settings_Page( $this->plugin_info ) )->register_hooks();
	}
}
