<?php
/**
 * HTML 構造を保つ記法変換。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Markup;

use Foriba\RubyMarkupConverter\Markup\Rules\Transform_Rule;
use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Style;
use Foriba\RubyMarkupConverter\Markup\Value\Rule_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 呼び出し側が選択したルールを順番に適用する。
 *
 * 設定取得は行わず、HTML 出力のエスケープはレンダラーに委譲する。
 * WordPress HTML API と関連する値クラスは使用前に読み込むこと。
 */
final class Markup_Transformer {
	/**
	 * 記法変換から除外する要素の集合。
	 *
	 * @var array<string, bool>
	 */
	private const EXCLUDED_TAGS = array(
		'SCRIPT'   => true,
		'STYLE'    => true,
		'TEXTAREA' => true,
		'TITLE'    => true,
		'CODE'     => true,
		'PRE'      => true,
		'RUBY'     => true,
		'NOSCRIPT' => true,
		'TEMPLATE' => true,
	);

	/**
	 * HTML の生成担当。
	 *
	 * @var Markup_Renderer
	 */
	private Markup_Renderer $markup_renderer;

	/**
	 * 描画担当を受け取る。
	 *
	 * @param Markup_Renderer $markup_renderer HTML の生成担当.
	 */
	public function __construct( Markup_Renderer $markup_renderer ) {
		$this->markup_renderer = $markup_renderer;
	}

	/**
	 * ルール一覧を与えられた順序で適用する。
	 *
	 * 本文の HTML は 1 回だけ解析し、各テキストにすべてのルールを順に適用する。
	 * 後のルールは、前のルールが生成した HTML を対象にせず、変換されずに残った部分だけを対象にする。
	 * 正規表現とキャプチャ構造は検証済みの内部定義を前提とする。
	 *
	 * @param string           $content HTML を含む本文.
	 * @param Transform_Rule[] $rules 適用するルール一覧.
	 * @param Bouten_Style     $bouten_style 傍点スタイル.
	 * @return string 変換後の本文.
	 */
	public function transform(
		string $content,
		array $rules,
		Bouten_Style $bouten_style
	): string {
		$rules = $this->filter_rules( $rules );
		if ( array() === $rules ) {
			return $content;
		}

		return $this->transform_html(
			$content,
			$rules,
			function ( bool $is_ruby, string $base_text, string $ruby_text ) use ( $bouten_style ): string {
				return $is_ruby
					? $this->markup_renderer->render_ruby( $base_text, $ruby_text )
					: $this->markup_renderer->render_bouten( $base_text, $bouten_style );
			}
		);
	}

	/**
	 * ルール一覧に一致した記法を取り除き、親文字・傍点の対象文字だけを残す。
	 *
	 * 抜粋など、ルビ・傍点を表示できない場面に使用する。走査範囲と除外要素は transform() と同じ。
	 *
	 * @param string           $content HTML を含む本文.
	 * @param Transform_Rule[] $rules 適用するルール一覧.
	 * @return string 記法を取り除いた本文.
	 */
	public function strip( string $content, array $rules ): string {
		$rules = $this->filter_rules( $rules );
		if ( array() === $rules ) {
			return $content;
		}

		return $this->transform_html(
			$content,
			$rules,
			function ( bool $is_ruby, string $base_text ): string {
				unset( $is_ruby );
				return $this->markup_renderer->render_text( $base_text );
			}
		);
	}

	/**
	 * パターンが空のルールを除く。
	 *
	 * @param Transform_Rule[] $rules ルール一覧.
	 * @return Transform_Rule[] 空でないルール一覧.
	 */
	private function filter_rules( array $rules ): array {
		return array_values(
			array_filter(
				$rules,
				static function ( Transform_Rule $rule ): bool {
					return '' !== $rule->get_pattern();
				}
			)
		);
	}

	/**
	 * HTML の保護対象を除外し、各テキストにルール一覧を適用する。
	 *
	 * HTML API が処理を完了できない場合は、変換前の本文を返す。
	 *
	 * @param string           $content HTML を含む本文.
	 * @param Transform_Rule[] $rules 空でないルール一覧.
	 * @param callable         $render 一致した記法の HTML を返す処理.
	 * @phpstan-param callable(bool, string, string): string $render
	 * @return string 変換後の本文.
	 */
	private function transform_html( string $content, array $rules, callable $render ): string {
		// 有効な記法が含まれる可能性がなければ、HTML 解析を省く.
		if ( ! $this->may_contain_markup( $content, $rules ) ) {
			return $content;
		}

		$processor = \WP_HTML_Processor::create_fragment( $content );
		if ( null === $processor ) {
			return $content;
		}

		$protected_depth = null;
		$replacements    = array();
		$prefix          = 'rubymaco-html-token-';
		while ( str_contains( $content, $prefix ) ) {
			$prefix .= '_';
		}

		while ( $processor->next_token() ) {
			$depth = $processor->get_current_depth();
			if ( null !== $protected_depth ) {
				if ( $depth < $protected_depth || ( $processor->is_tag_closer() && $depth === $protected_depth ) ) {
					$protected_depth = null;
				} else {
					continue;
				}
			}
			// 投稿一覧テンプレートや別投稿の本文を外側の投稿設定で変換しない.
			if (
				'#tag' === $processor->get_token_type()
				&& ! $processor->is_tag_closer()
				&& (
					$processor->has_class( 'rubymaco-bouten' )
					|| $processor->has_class( 'wp-block-post-content' )
					|| $processor->has_class( 'wp-block-query' )
					|| $processor->has_class( 'wp-block-post-template' )
				)
			) {
				$protected_depth = $depth;
				continue;
			}
			if (
				'#text' !== $processor->get_token_type()
				|| 'html' !== $processor->get_namespace()
				|| $this->is_excluded( $processor->get_breadcrumbs() )
			) {
				continue;
			}

			$html = $this->transform_text( $processor->get_modifiable_text(), $rules, $render );
			if ( null === $html ) {
				continue;
			}

			// HTML API は置換内容をテキストとしてエスケープするため、一時トークンを使い、後で生成した HTML に戻す.
			$token = $prefix . count( $replacements ) . '-end';
			if ( $processor->set_modifiable_text( $token ) ) {
				$replacements[ $token ] = $html;
			}
		}

		if ( null !== $processor->get_last_error() ) {
			return $content;
		}
		return strtr( $processor->get_updated_html(), $replacements );
	}

	/**
	 * 有効な記法が含まれる可能性を返す。
	 *
	 * 目印が不明なルールがある場合や、本文に NUL 文字がある場合も true を返す。
	 * 目印は code 要素の内側などにも現れるため、true でも変換されるとは限らない。
	 *
	 * @param string           $content HTML を含む本文.
	 * @param Transform_Rule[] $rules 空でないルール一覧.
	 * @return bool 一致する可能性がある場合に true.
	 */
	private function may_contain_markup( string $content, array $rules ): bool {
		if ( str_contains( $content, "\0" ) ) {
			return true;
		}

		// HTML API と同じ順序で、判定用の改行と文字参照を処理する.
		$text = str_replace( array( "\r\n", "\r" ), "\n", $content );
		if ( str_contains( $text, '&' ) ) {
			$text = \WP_HTML_Decoder::decode_text_node( $text );
		}
		foreach ( $rules as $rule ) {
			$required_text = $rule->get_required_text();
			if ( '' === $required_text || str_contains( $text, $required_text ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * 現在位置の要素階層に除外対象が含まれるか判定する。
	 *
	 * @param string[] $breadcrumbs HTML API が返す要素階層.
	 * @return bool 除外対象が含まれる場合に true.
	 */
	private function is_excluded( array $breadcrumbs ): bool {
		foreach ( $breadcrumbs as $tag ) {
			if ( isset( self::EXCLUDED_TAGS[ $tag ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * デコード済みテキストの記法を、ルール一覧の順に HTML へ変換する。
	 *
	 * テキストを未変換の文字列と生成済みの HTML に分けて保持し、
	 * 各ルールは未変換の文字列だけを検索する。
	 *
	 * @param string           $text デコード済みテキスト.
	 * @param Transform_Rule[] $rules 適用するルール一覧.
	 * @param callable         $render 一致した記法の HTML を返す処理.
	 * @phpstan-param callable(bool, string, string): string $render
	 * @return string|null 生成した HTML。どのルールにも一致しない場合と正規表現エラー時は null.
	 */
	private function transform_text( string $text, array $rules, callable $render ): ?string {
		/**
		 * 未変換の文字列（is_html が false）と生成済みの HTML の並び。
		 *
		 * @var array<int, array{is_html: bool, value: string}> $segments
		 */
		$segments = array(
			array(
				'is_html' => false,
				'value'   => $text,
			),
		);
		$changed  = false;
		foreach ( $rules as $rule ) {
			$is_ruby       = $rule->get_type()->equals( Rule_Type::ruby() );
			$next_segments = array();
			foreach ( $segments as $segment ) {
				if (
					$segment['is_html']
					|| ! preg_match_all(
						$rule->get_pattern(),
						$segment['value'],
						$matches,
						PREG_SET_ORDER | PREG_OFFSET_CAPTURE
					)
				) {
					$next_segments[] = $segment;
					continue;
				}
				$changed = true;
				$offset  = 0;
				foreach ( $matches as $match ) {
					$next_segments[] = array(
						'is_html' => false,
						'value'   => substr( $segment['value'], $offset, $match[0][1] - $offset ),
					);
					$next_segments[] = array(
						'is_html' => true,
						'value'   => $render( $is_ruby, $match[1][0], $is_ruby ? $match[2][0] : '' ),
					);
					$offset          = $match[0][1] + strlen( $match[0][0] );
				}
				$next_segments[] = array(
					'is_html' => false,
					'value'   => substr( $segment['value'], $offset ),
				);
			}
			$segments = $next_segments;
		}
		if ( ! $changed ) {
			return null;
		}

		$html = '';
		foreach ( $segments as $segment ) {
			// HTML API がデコードしたテキストを再エスケープする際、文字参照そのものの表示を保つ.
			$html .= $segment['is_html'] ? $segment['value'] : $this->markup_renderer->render_text( $segment['value'] );
		}

		return $html;
	}
}
