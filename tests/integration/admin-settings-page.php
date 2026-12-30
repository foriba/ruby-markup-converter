<?php
/**
 * 設定画面用アセットのページ制限とビルド成果物を検証する。
 *
 * @package RubyMarkupConverter
 */

namespace Foriba\RubyMarkupConverter\Admin;

use Foriba\RubyMarkupConverter\Plugin_Info;

/**
 * 管理画面の権限判定の代替実装。
 *
 * @param string $capability 権限名.
 * @param mixed  ...$args 対象オブジェクト ID などの追加引数.
 * @return bool 許可状態.
 */
function current_user_can( $capability, ...$args ) {
	unset( $args );
	return $GLOBALS['test_admin_capabilities'][ $capability ] ?? false;
}

/**
 * 管理ページ登録の代替実装。
 *
 * @param string   $title タイトル.
 * @param string   $menu メニュー名.
 * @param string   $capability 権限.
 * @param string   $slug スラッグ.
 * @param callable $callback 描画処理.
 * @return string 登録フック.
 */
function add_options_page( $title, $menu, $capability, $slug, $callback ) {
	\check_same( 'manage_options', $capability, 'Settings page requires management capability' );
	\check_same( 'rubymaco-settings', $slug, 'Settings page slug' );
	\check_same( true, is_callable( $callback ), 'render callback callable' );
	return 'settings_page_rubymaco-settings';
}

/**
 * スタイルの追加情報登録の代替実装。
 *
 * @param string $handle ハンドル名.
 * @param string $key 情報の種類.
 * @param mixed  $value 値.
 * @return bool 登録結果.
 */
function wp_style_add_data( $handle, $key, $value ) {
	$GLOBALS['test_style_data'][ $handle ][ $key ] = $value;
	return true;
}

$settings_page                    = new Admin_Settings_Page( Plugin_Info::from_file( dirname( __DIR__, 2 ) . '/ruby-markup-converter.php' ) );
$GLOBALS['test_enqueued_scripts'] = array();
$GLOBALS['test_enqueued_styles']  = array();
$settings_page->enqueue_assets( 'unrelated' );
\check_same( array(), $GLOBALS['test_enqueued_scripts'], 'unregistered page does not enqueue' );
$settings_page->register_page();
$settings_page->enqueue_assets( 'settings_page_unrelated' );
\check_same( array(), $GLOBALS['test_enqueued_scripts'], 'unrelated settings page does not enqueue assets' );
$GLOBALS['test_admin_capabilities'] = array();
$settings_page->enqueue_assets( 'settings_page_rubymaco-settings' );
\check_same( array(), $GLOBALS['test_enqueued_scripts'], 'unauthorized request does not enqueue assets' );
ob_start();
$settings_page->render_page();
\check_same( '', ob_get_clean(), 'unauthorized request has no root element' );
unset( $GLOBALS['test_admin_capabilities'] );
$admin_build_dir = dirname( __DIR__, 2 ) . '/admin/settings-page/build/';
foreach ( array( 'admin-settings-page.js', 'admin-settings-page.css' ) as $admin_file ) {
	\check_same( true, is_file( $admin_build_dir . $admin_file ), 'admin build output exists' );
}
\check_same( false, is_file( $admin_build_dir . 'admin-settings-page.asset.php' ), 'admin build does not require asset metadata' );

$GLOBALS['test_admin_capabilities'] = array( 'manage_options' => true );
$settings_page->enqueue_assets( 'settings_page_rubymaco-settings' );
unset( $GLOBALS['test_admin_capabilities'] );
list( $admin_script )                = $GLOBALS['test_enqueued_scripts'];
list( $admin_style, $preview_style ) = $GLOBALS['test_enqueued_styles'];
\check_same( 'rubymaco-admin-settings-page', $admin_script[0], 'admin JavaScript uses the settings page handle' );
\check_same( 'rubymaco-admin-settings-page', $admin_style[0], 'admin stylesheet uses the settings page handle' );
\check_same( 'rubymaco-admin-settings-page-preview', $preview_style[0], 'preview stylesheet uses the settings page preview handle' );
\check_same( true, str_ends_with( $preview_style[1], '/public/css/ruby-markup-converter.css' ), 'preview uses the public stylesheet' );
\check_same( 'admin-settings-page.js', basename( $admin_script[1] ), 'admin JavaScript is enqueued directly' );
\check_same( array(), $admin_script[2], 'admin JavaScript has no script dependencies' );
\check_same( (string) filemtime( $admin_build_dir . 'admin-settings-page.js' ), $admin_script[3], 'JavaScript uses its file modification time' );
\check_same( 'admin-settings-page.css', basename( $admin_style[1] ), 'admin stylesheet is enqueued directly' );
\check_same( (string) filemtime( $admin_build_dir . 'admin-settings-page.css' ), $admin_style[3], 'stylesheet uses its file modification time' );
\check_same( 'replace', $GLOBALS['test_style_data']['rubymaco-admin-settings-page']['rtl'] ?? null, 'admin stylesheet is replaced by its RTL version' );
\check_same( true, is_file( $admin_build_dir . 'admin-settings-page-rtl.css' ), 'RTL stylesheet exists' );
// phpcs:disable WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local build output in the CLI test suite.
foreach ( array( 'admin-settings-page.css', 'admin-settings-page-rtl.css', 'admin-settings-page.js' ) as $admin_file ) {
	$admin_asset = file_get_contents( $admin_build_dir . $admin_file );
	\check_same( true, is_string( $admin_asset ) && str_contains( $admin_asset, 'rubymaco-admin-settings-page' ), $admin_file . ' targets the settings page root' );
}
// phpcs:enable WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
