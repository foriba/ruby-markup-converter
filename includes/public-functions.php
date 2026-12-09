<?php
/**
 * テーマ・他プラグイン向けの公開関数。
 *
 * ここで定義する関数は公開 API とし、互換性維持のため名前・引数・動作を変更しない。
 * 内部のクラスは公開 API ではないため、外部からは使用しない。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

use Foriba\RubyMarkupConverter\Integration\Post_Context;
use Foriba\RubyMarkupConverter\Service\Post_Markup_Stripper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ルビ・傍点の記法を取り除き、親文字・傍点の対象文字だけを残す。
 *
 * 独自の方法で抜粋や説明文を作るテーマ・プラグインで、標準の抜粋と同じ結果にするために使う。
 * 有効な記法だけを取り除き、変換しない設定の投稿では何もしない。
 * HTML タグの中・属性、code・pre などの中の記法は取り除かない。
 * HTML として扱うため、`&` などの文字がエスケープされて返る場合がある。
 *
 * @param string   $text    HTML を含む本文、またはテキスト.
 * @param int|null $post_id 設定を判定する投稿 ID。省略時は表示中の投稿.
 * @return string 記法を取り除いた文字列.
 */
function rubymaco_strip_markup( string $text, ?int $post_id = null ): string {
	return Post_Markup_Stripper::create_default()->strip( $text, $post_id ?? Post_Context::current_id() );
}
