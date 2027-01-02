<?php
/**
 * 投稿の変換範囲に応じて記法を取り除く。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Service;

use Foriba\RubyMarkupConverter\Integration\Shortcode;
use Foriba\RubyMarkupConverter\Resolver\Conversion_Scope_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 変換しない設定の投稿を除き、記法を取り除いて親文字・傍点の対象文字だけを残す。
 * ショートコード rubymaco のタグは外し、内側の文章を残す。
 *
 * 抜粋のフィルターと公開関数 rubymaco_strip_markup() で共通に使い、両者の結果を揃える。
 * 投稿 ID の特定とフック登録は呼び出し元が行う。
 */
final class Post_Markup_Stripper {
	/**
	 * 記法の変換サービス。
	 *
	 * @var Markup_Conversion_Service
	 */
	private Markup_Conversion_Service $markup_conversion_service;

	/**
	 * 変換範囲の取得元。
	 *
	 * @var Conversion_Scope_Resolver
	 */
	private Conversion_Scope_Resolver $conversion_scope_resolver;

	/**
	 * 依存オブジェクトを受け取る。
	 *
	 * @param Markup_Conversion_Service $markup_conversion_service 記法の変換サービス.
	 * @param Conversion_Scope_Resolver $conversion_scope_resolver 変換範囲の取得元.
	 */
	public function __construct(
		Markup_Conversion_Service $markup_conversion_service,
		Conversion_Scope_Resolver $conversion_scope_resolver
	) {
		$this->markup_conversion_service = $markup_conversion_service;
		$this->conversion_scope_resolver = $conversion_scope_resolver;
	}

	/**
	 * プラグイン標準の依存オブジェクトで生成する。
	 *
	 * @return self 標準の除去処理.
	 */
	public static function create_default(): self {
		return new self(
			Markup_Conversion_Service::create_default(),
			Conversion_Scope_Resolver::create_default()
		);
	}

	/**
	 * ショートコード rubymaco のタグを外し、投稿が変換対象なら記法も取り除く。
	 *
	 * タグは、ショートコードを削除する処理で内側の文章ごと消えないよう、どの投稿でも外す。
	 * 記法は、変換範囲にかかわらず、変換しない設定の投稿以外で取り除く。
	 *
	 * @param string $content HTML を含む本文、またはテキスト.
	 * @param int    $post_id 投稿 ID。投稿文脈がない場合は 0.
	 * @return string 記法を取り除いた本文.
	 */
	public function strip( string $content, int $post_id ): string {
		$content          = Shortcode::unwrap( $content );
		$conversion_scope = $this->conversion_scope_resolver->get( $post_id );
		if ( Conversion_Scope_Policy::NONE === $conversion_scope ) {
			return $content;
		}
		return $this->markup_conversion_service->strip( $content );
	}
}
