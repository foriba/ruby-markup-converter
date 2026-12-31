<?php
/**
 * ルビ・傍点の HTML 生成。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Markup;

use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 未エスケープの文字列からルビ・傍点の HTML を生成する。
 *
 * HTML API のデコード済みテキスト、または通常の文字列を受け取る。
 * 文字参照のように見える入力も文字列として保持し、HTML として解釈しない。
 * 設定の取得や記法の解析は行わない。WordPress のエスケープ関数を使用する。
 *
 * タグと属性は固定の形で組み立て、可変の文字列はすべてエスケープするため、
 * 生成後に wp_kses() で検査しない。NUL 文字はエスケープ時に取り除く。
 */
final class Markup_Renderer {
	/**
	 * 未エスケープの通常テキストを HTML に戻す。
	 *
	 * @param string $text デコード済み、または通常の文字列.
	 * @return string エスケープ済みの HTML テキスト.
	 */
	public function render_text( string $text ): string {
		return $this->escape_text( $text );
	}

	/**
	 * ルビ用 HTML を生成する。
	 *
	 * @param string $base_text 未エスケープの親文字.
	 * @param string $ruby_text 未エスケープのルビ文字列.
	 * @return string ルビ HTML。
	 */
	public function render_ruby( string $base_text, string $ruby_text ): string {
		return // ルビ HTML.
			'<ruby class="rubymaco-ruby" data-rt="' . esc_attr( $this->preserve_references( $ruby_text ) ) . '">' .
				$this->escape_text( $base_text ) .
				'<rp>（</rp>' .
				'<rt>' . $this->escape_text( $ruby_text ) . '</rt>' .
				'<rp>）</rp>' .
			'</ruby>';
	}

	/**
	 * 標準の傍点描画用 HTML を生成する。
	 *
	 * @param string       $text 未エスケープの対象文字列.
	 * @param Bouten_Style $bouten_style 傍点の記号.
	 * @return string 傍点 HTML.
	 */
	public function render_bouten( string $text, Bouten_Style $bouten_style ): string {
		return // 傍点 HTML.
			'<span class="rubymaco-bouten rubymaco-bouten--text-emphasis rubymaco-bouten--' .
			esc_attr( $bouten_style->get_value() ) . '">' .
				$this->escape_text( $text ) .
			'</span>';
	}

	/**
	 * 文字参照そのものの表示を保ってテキストをエスケープする。
	 *
	 * @param string $text 未エスケープの文字列.
	 * @return string HTML テキスト用の文字列。
	 */
	private function escape_text( string $text ): string {
		return esc_html( $this->preserve_references( $text ) );
	}

	/**
	 * エスケープ関数が文字参照として扱わないよう & を先に変換し、NUL 文字を取り除く。
	 *
	 * @param string $text 未エスケープの文字列.
	 * @return string esc_html() または esc_attr() に渡す文字列.
	 */
	private function preserve_references( string $text ): string {
		return str_replace( array( "\0", '&' ), array( '', '&amp;' ), $text );
	}
}
