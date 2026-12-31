<?php
/**
 * Ruby Markup Converter
 *
 * @package           RubyMarkupConverter
 * @author            Foriba
 * @copyright         2026 Foriba
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Ruby Markup Converter
 * Plugin URI:        https://github.com/foriba/ruby-markup-converter/
 * Description:       Converts ruby and emphasis mark notation from Japanese novel-sharing sites for WordPress, without modifying the original text.
 * Version:           1.5.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Foriba
 * Author URI:        https://github.com/foriba/
 * Text Domain:       ruby-markup-converter
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

use Foriba\RubyMarkupConverter\Bootstrap;
use Foriba\RubyMarkupConverter\Plugin_Info;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	// 実行用オートローダーを読み込む。
	// vendor/autoload.php を読み込めない場合は、起動を中止する。
	// 例として、GitHub から取得したソースで vendor/ が未生成の場合がある.
	$autoload_path = __DIR__ . '/vendor/autoload.php';

	if ( is_readable( $autoload_path ) ) {
		require_once $autoload_path;
	} else {
		$missing_autoloader_notice = static function (): void {
			// 管理画面に応じたプラグイン管理権限を確認する.
			$capability = is_network_admin() ? 'manage_network_plugins' : 'activate_plugins';
			if ( current_user_can( $capability ) ) {
				wp_admin_notice(
					esc_html__(
						'Ruby Markup Converter could not start because required files are missing. Download the plugin ZIP from WordPress.org and use it to replace the installed plugin files. Do not delete the plugin first, as doing so removes its saved settings.',
						'ruby-markup-converter'
					),
					array( 'type' => 'error' )
				);
			}
		};
		add_action( 'admin_notices', $missing_autoloader_notice );
		add_action( 'network_admin_notices', $missing_autoloader_notice );
		return;
	}

	// テーマ・他プラグイン向けの公開関数を読み込む.
	require_once __DIR__ . '/includes/public-functions.php';

	( new Bootstrap( Plugin_Info::from_file( __FILE__ ) ) )->boot();
} )();
