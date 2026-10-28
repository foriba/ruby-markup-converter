<?php
/**
 * 抜粋から記法を取り除く。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Integration;

use Foriba\RubyMarkupConverter\Resolver\Conversion_Scope_Resolver;
use Foriba\RubyMarkupConverter\Service\Conversion_Scope_Policy;
use Foriba\RubyMarkupConverter\Service\Markup_Conversion_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 抜粋では記法を取り除き、親文字・傍点の対象文字だけを残す。
 *
 * 抜粋は HTML を使えない場面（説明文・フィードなど）でも使われるため、ルビ・傍点には変換しない。
 * 自動生成の抜粋は、文字数で切る前の本文で取り除くため、記法の途中で切れない。
 * ブロック・ショートコード内の文章も抜粋に含める。
 * 変換しない設定の投稿は対象外とし、それ以外は変換範囲にかかわらず取り除く。
 */
final class Excerpt_Filter {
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
	 * 抜粋を生成中の投稿 ID。入れ子の抜粋生成に備えて積み上げる。
	 *
	 * @var int[]
	 */
	private array $post_ids = array();

	/**
	 * 依存オブジェクトを受け取る。登録は行わない。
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
	 * 抜粋の生成前後と、生成中の本文処理にフックする。
	 */
	public function register_hooks(): void {
		add_filter( 'get_the_excerpt', array( $this, 'begin_excerpt' ), PHP_INT_MIN, 2 );
		add_filter( 'get_the_excerpt', array( $this, 'end_excerpt' ), PHP_INT_MAX );
		add_filter( 'strip_shortcodes_tagnames', array( $this, 'keep_shortcode' ) );
		add_filter( 'excerpt_allowed_wrapper_blocks', array( $this, 'allow_block' ) );
		// 本文全体の変換（優先度 8）より前に取り除く.
		add_filter( 'the_content', array( $this, 'filter_content' ), 7 );
	}

	/**
	 * 抜粋の生成を開始した投稿を記録する。
	 *
	 * @param string        $excerpt 抜粋.
	 * @param \WP_Post|null $post 対象の投稿.
	 * @return string 変更しない抜粋.
	 */
	public function begin_excerpt( string $excerpt, ?\WP_Post $post = null ): string {
		$this->post_ids[] = null !== $post ? $post->ID : Post_Context::current_id();
		return $excerpt;
	}

	/**
	 * 生成済みの抜粋から記法を取り除き、投稿の記録を終える。
	 *
	 * 手入力の抜粋は自動生成の処理を通らないため、ここで取り除く。
	 *
	 * @param string $excerpt 抜粋.
	 * @return string 記法を取り除いた抜粋.
	 */
	public function end_excerpt( string $excerpt ): string {
		$excerpt = $this->strip( $excerpt );
		array_pop( $this->post_ids );
		return $excerpt;
	}

	/**
	 * 抜粋の生成中は、ショートコード内の文章を削除しない。
	 *
	 * ショートコードはその後の本文処理で展開される。
	 *
	 * @param string[] $tags 削除するショートコード名.
	 * @return string[] 削除するショートコード名.
	 */
	public function keep_shortcode( array $tags ): array {
		if ( array() === $this->post_ids ) {
			return $tags;
		}
		return array_values( array_diff( $tags, array( 'rubymaco' ) ) );
	}

	/**
	 * 抜粋の生成中は、ブロック内の文章を抜粋に含める。
	 *
	 * @param string[] $blocks 内側の文章を抜粋に含めるブロック名.
	 * @return string[] 内側の文章を抜粋に含めるブロック名.
	 */
	public function allow_block( array $blocks ): array {
		if ( array() === $this->post_ids ) {
			return $blocks;
		}
		$blocks[] = 'rubymaco/content';
		return $blocks;
	}

	/**
	 * 抜粋の生成中だけ、文字数で切る前の本文から記法を取り除く。
	 *
	 * @param string $content 本文.
	 * @return string 記法を取り除いた本文.
	 */
	public function filter_content( string $content ): string {
		if ( array() === $this->post_ids ) {
			return $content;
		}
		return $this->strip( $content );
	}

	/**
	 * 生成中の投稿が変換対象なら記法を取り除く。
	 *
	 * @param string $content 本文または抜粋.
	 * @return string 記法を取り除いた本文または抜粋.
	 */
	private function strip( string $content ): string {
		$post_id = end( $this->post_ids );
		if ( false === $post_id || Conversion_Scope_Policy::NONE === $this->conversion_scope_resolver->get( $post_id ) ) {
			return $content;
		}
		return $this->markup_conversion_service->strip( $content );
	}
}
