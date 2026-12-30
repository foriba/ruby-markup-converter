<?php
/**
 * プラグインの配置情報とバージョンを保持する。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter;

use InvalidArgumentException;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * プラグインのメインファイルのパス、ディレクトリパス、公開 URL、バージョンを保持する。
 *
 * WordPress の読み込み後に from_file() で生成する。
 * メインファイルのヘッダーは生成時に一度だけ読み取る。
 */
final class Plugin_Info {
	/**
	 * メインファイルのパス。
	 *
	 * @var string
	 */
	private string $plugin_file_path;

	/**
	 * 末尾にスラッシュを含むディレクトリパス。
	 *
	 * @var string
	 */
	private string $plugin_directory_path;

	/**
	 * 末尾にスラッシュを含む公開 URL。
	 *
	 * @var string
	 */
	private string $plugin_directory_url;

	/**
	 * ヘッダーから取得したバージョン。
	 *
	 * @var string
	 */
	private string $plugin_version;

	/**
	 * 取得済みのプラグイン情報を保持する。
	 *
	 * @param string $plugin_file_path      メインファイルの絶対パス.
	 * @param string $plugin_directory_path 末尾にスラッシュを含むディレクトリパス.
	 * @param string $plugin_directory_url  末尾にスラッシュを含む公開 URL.
	 * @param string $plugin_version        プラグインのバージョン.
	 */
	private function __construct(
		string $plugin_file_path,
		string $plugin_directory_path,
		string $plugin_directory_url,
		string $plugin_version
	) {
		$this->plugin_file_path      = $plugin_file_path;
		$this->plugin_directory_path = $plugin_directory_path;
		$this->plugin_directory_url  = $plugin_directory_url;
		$this->plugin_version        = $plugin_version;
	}

	/**
	 * メインファイルからプラグイン情報を取得してインスタンスを生成する。
	 *
	 * 引数で受け取ったメインファイルのパスをそのまま保持する。
	 * 呼び出し元ではメインファイルの __FILE__ を渡す。
	 *
	 * @param string $plugin_file_path メインファイルの絶対パス.
	 * @return self プラグイン情報.
	 * @throws InvalidArgumentException ファイルを読み取れない場合.
	 * @throws RuntimeException プラグインの Version ヘッダーが空の場合.
	 */
	public static function from_file( string $plugin_file_path ): self {
		if ( ! is_file( $plugin_file_path ) || ! is_readable( $plugin_file_path ) ) {
			throw new InvalidArgumentException( 'The plugin main file must be readable.' );
		}

		$headers = get_file_data( $plugin_file_path, array( 'version' => 'Version' ) );
		if ( '' === $headers['version'] ) {
			throw new RuntimeException( 'The plugin Version header must not be empty.' );
		}

		return new self(
			$plugin_file_path,
			plugin_dir_path( $plugin_file_path ),
			plugin_dir_url( $plugin_file_path ),
			$headers['version'],
		);
	}

	/**
	 * メインファイルのパスを返す。
	 *
	 * @return string メインファイルのパス.
	 */
	public function get_file_path(): string {
		return $this->plugin_file_path;
	}

	/**
	 * プラグインのディレクトリパスを返す。
	 *
	 * @return string 末尾にスラッシュを含むディレクトリパス.
	 */
	public function get_directory_path(): string {
		return $this->plugin_directory_path;
	}

	/**
	 * プラグインの公開 URL を返す。
	 *
	 * @return string 末尾にスラッシュを含む URL.
	 */
	public function get_directory_url(): string {
		return $this->plugin_directory_url;
	}

	/**
	 * プラグインのバージョンを返す。
	 *
	 * @return string メインファイルのヘッダーに記載されたバージョン.
	 */
	public function get_version(): string {
		return $this->plugin_version;
	}
}
