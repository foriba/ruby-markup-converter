<?php
/**
 * PHP 設定画面の起動とアセット読み込み。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Admin;

use Foriba\RubyMarkupConverter\Plugin_Info;
use Foriba\RubyMarkupConverter\Settings\Settings_Identifiers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 既存の設定ページスラッグを維持し、PHP 設定画面を提供する。
 */
final class Admin_Settings_Page {
	/**
	 * プラグイン情報。
	 *
	 * @var Plugin_Info
	 */
	private Plugin_Info $plugin_info;

	/**
	 * 登録されたページのフック名。
	 *
	 * @var string
	 */
	private string $page_hook = '';

	/**
	 * 配置情報を受け取る。
	 *
	 * @param Plugin_Info $plugin_info プラグイン情報.
	 */
	public function __construct( Plugin_Info $plugin_info ) {
		$this->plugin_info = $plugin_info;
	}

	/** 起動フックを登録する。 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/** 「設定」メニューに管理者用ページを登録する。 */
	public function register_page(): void {
		$hook            = add_options_page(
			__( 'Ruby Markup Converter', 'ruby-markup-converter' ),
			__( 'Ruby Markup Converter', 'ruby-markup-converter' ),
			Settings_Identifiers::CAPABILITY,
			Settings_Identifiers::PAGE_SLUG,
			array( $this, 'render_page' )
		);
		$this->page_hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * この画面だけにビルド済みアセットを読み込む。
	 *
	 * @param string $hook_suffix 現在のページ.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if (
			'' === $this->page_hook
			|| $hook_suffix !== $this->page_hook
			|| ! current_user_can( Settings_Identifiers::CAPABILITY )
		) {
			return;
		}
		$directory     = $this->plugin_info->get_directory_path() . 'admin/settings-page/build/';
		$directory_url = $this->plugin_info->get_directory_url();
		$asset_url     = $directory_url . 'admin/settings-page/build/';
		$version       = $this->plugin_info->get_version();

		if ( is_file( $directory . 'admin-settings-page.js' ) ) {
			$modified = filemtime( $directory . 'admin-settings-page.js' );
			wp_enqueue_script(
				'rubymaco-admin-settings-page',
				$asset_url . 'admin-settings-page.js',
				array(),
				false === $modified ? $version : (string) $modified,
				true
			);
		}
		if ( is_file( $directory . 'admin-settings-page.css' ) ) {
			$modified = filemtime( $directory . 'admin-settings-page.css' );
			wp_enqueue_style(
				'rubymaco-admin-settings-page',
				$asset_url . 'admin-settings-page.css',
				array(),
				false === $modified ? $version : (string) $modified
			);
			wp_style_add_data( 'rubymaco-admin-settings-page', 'rtl', 'replace' );
		}
		// 投稿と同じ傍点をプレビューするための描画用スタイルは維持する.
		wp_enqueue_style(
			'rubymaco-admin-settings-page-preview',
			$directory_url . 'public/css/ruby-markup-converter.css',
			array(),
			$version
		);
	}

	/** 設定フォームを描画する。 */
	public function render_page(): void {
		if ( ! current_user_can( Settings_Identifiers::CAPABILITY ) ) {
			return;
		}
		$settings_page_data = Admin_Settings_Page_Data::create_default()->get();
		( new Admin_Settings_Page_View() )->render( $settings_page_data );
	}
}
