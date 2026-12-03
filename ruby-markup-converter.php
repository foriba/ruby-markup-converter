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
 * Version:           1.4.0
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

// 実行用オートローダーを読み込む。
// vendor/ の未生成などで読み込めない場合は、復旧方法を案内して起動を中止する.
if ( is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	add_action(
		'admin_notices',
		static function (): void {
			// プラグインを管理する権限のあるユーザーにのみ通知する.
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			wp_admin_notice(
				esc_html__(
					'Ruby Markup Converter could not start because required files are missing. Download the plugin ZIP from WordPress.org and use it to replace the installed plugin files. Do not delete the plugin first, as doing so removes its saved settings.',
					'ruby-markup-converter'
				),
				array( 'type' => 'error' )
			);
		}
	);
	return;
}

// テーマ・他プラグイン向けの公開関数を読み込む.
require_once __DIR__ . '/includes/public-functions.php';

( new Bootstrap( new Plugin_Info( __FILE__ ) ) )->boot();
