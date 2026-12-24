<?php
/**
 * 設定画面のフォームを描画する。
 *
 * @package RubyMarkupConverter
 */

declare(strict_types=1);

namespace Foriba\RubyMarkupConverter\Admin;

use Foriba\RubyMarkupConverter\Markup\Value\Bouten_Rendering_Method;
use Foriba\RubyMarkupConverter\Settings\Option_Keys;
use Foriba\RubyMarkupConverter\Settings\Settings_Identifiers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 表示用データを受け取って、設定フォームと変換例を描画する。
 *
 * @phpstan-import-type Page_Data from Admin_Settings_Page_Data
 */
final class Admin_Settings_Page_View {
	/**
	 * 設定画面を描画する。
	 *
	 * @param array $settings_page_data 設定、表示定義、変換例.
	 * @phpstan-param Page_Data $settings_page_data
	 */
	public function render( array $settings_page_data ): void {
		$settings   = $settings_page_data['settings'];
		$page_title = __( 'Ruby Markup Converter', 'ruby-markup-converter' );
		// translators: URL of the user guide for the current language.
		$guide_url         = _x(
			'https://github.com/foriba/ruby-markup-converter/blob/main/docs/en-US/user-guide.md',
			'user guide URL',
			'ruby-markup-converter'
		);
		$basic_tab         = __( 'Basic Settings', 'ruby-markup-converter' );
		$compatibility_tab = __( 'Compatibility Settings', 'ruby-markup-converter' );
		?>
		<div class="wrap" id="rubymaco-admin-settings-page">
			<div class="rubymaco-page-header">
				<h1><?php echo esc_html( $page_title ); ?></h1>
			</div>
			<div class="rubymaco-settings">
				<div class="rubymaco-guide">
					<a
						href="<?php echo esc_url( $guide_url ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php echo esc_html__( 'Ruby Markup Converter User Guide', 'ruby-markup-converter' ); ?><span class="rubymaco-guide-icon" aria-hidden="true"></span>
						<span class="screen-reader-text"> <?php echo esc_html__( '(opens in a new tab)', 'ruby-markup-converter' ); ?></span>
					</a>
				</div>
				<p class="rubymaco-page-description"><?php echo esc_html__( 'This plugin converts ruby and bouten markup into a format WordPress can display. Your theme controls the line spacing and layout of the content. If lines with ruby or bouten are too close together, adjust the spacing in your site’s CSS as needed.', 'ruby-markup-converter' ); ?></p>
				<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr( $page_title ); ?>">
					<a
						class="nav-tab nav-tab-active"
						href="#rubymaco-basic"
					>
						<?php echo esc_html( $basic_tab ); ?>
					</a>
					<a
						class="nav-tab"
						href="#rubymaco-compatibility"
					>
						<?php echo esc_html( $compatibility_tab ); ?>
					</a>
				</nav>
				<form method="post" action="options.php">
					<?php settings_fields( Settings_Identifiers::OPTION_GROUP ); ?>
					<section
						id="rubymaco-basic"
						class="rubymaco-settings-panel"
						aria-label="<?php echo esc_attr( $basic_tab ); ?>"
					>
						<?php $this->render_conversion_scope( $settings['apply_mode'], $settings_page_data['definitions']['apply_modes'] ); ?>
						<?php $this->render_markup_rules( $settings_page_data ); ?>
					</section>
					<?php $this->render_compatibility( $settings['bouten_rendering_method'] ); ?>
					<?php submit_button(); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * 適用範囲の選択肢を描画する。
	 *
	 * @param string                                                                                                                   $apply_mode 現在の適用範囲.
	 * @param array<int, array{value:string, label:string, description:string, description_items?:string[], description_note?:string}> $apply_modes 適用範囲の選択肢.
	 */
	private function render_conversion_scope( string $apply_mode, array $apply_modes ): void {
		?>
		<section class="rubymaco-section" aria-labelledby="rubymaco-scope">
			<h2 id="rubymaco-scope">
				<?php echo esc_html__( 'Conversion Scope', 'ruby-markup-converter' ); ?>
			</h2>
			<fieldset class="rubymaco-scope-choices" aria-labelledby="rubymaco-scope">
				<?php foreach ( $apply_modes as $choice ) : ?>
					<?php $choice_id = 'rubymaco-scope-' . $choice['value']; ?>
					<div class="rubymaco-choice">
						<input
							id="<?php echo esc_attr( $choice_id ); ?>"
							aria-describedby="<?php echo esc_attr( $choice_id ); ?>-description"
							type="radio"
							name="<?php echo esc_attr( Option_Keys::CONVERSION_MODE ); ?>"
							value="<?php echo esc_attr( $choice['value'] ); ?>"
							<?php checked( $apply_mode, $choice['value'] ); ?>
						>
						<div>
							<label class="rubymaco-choice-title" for="<?php echo esc_attr( $choice_id ); ?>"><?php echo esc_html( $choice['label'] ); ?></label>
							<?php if ( isset( $choice['description_items'] ) || isset( $choice['description_note'] ) ) : ?>
								<div class="description rubymaco-scope-details" id="<?php echo esc_attr( $choice_id ); ?>-description">
									<p><?php echo esc_html( $choice['description'] ); ?></p>
									<?php if ( ! empty( $choice['description_items'] ) ) : ?>
										<ul>
											<?php foreach ( $choice['description_items'] as $item ) : ?>
												<li><?php echo esc_html( $item ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
									<?php if ( isset( $choice['description_note'] ) ) : ?>
										<p><?php echo esc_html( $choice['description_note'] ); ?></p>
									<?php endif; ?>
								</div>
							<?php else : ?>
								<p class="description" id="<?php echo esc_attr( $choice_id ); ?>-description">
									<?php echo esc_html( $choice['description'] ); ?>
								</p>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</fieldset>
			<?php $this->render_conversion_scope_tip(); ?>
			<?php $this->render_conversion_scope_exclusions(); ?>
		</section>
		<?php
	}

	/**
	 * はじめて使う方への案内を描画する。
	 */
	private function render_conversion_scope_tip(): void {
		?>
		<div class="notice notice-info inline rubymaco-scope-details rubymaco-scope-tip">
			<h3><?php echo esc_html__( 'Getting started', 'ruby-markup-converter' ); ?></h3>
			<p><?php echo esc_html__( 'To get started, keep “Apply Only Within Selected Areas” selected and choose how to specify the content you want to convert.', 'ruby-markup-converter' ); ?></p>
			<ul>
				<li><?php echo esc_html__( 'If you want to convert only a few posts or pages, we recommend choosing “Convert the full text of this post” or “Convert the full text of this page” in the Ruby Markup Converter panel in the editor.', 'ruby-markup-converter' ); ?></li>
				<li><?php echo esc_html__( 'If you want to convert all posts in a category such as Novels, edit the category under Posts > Categories and check “Convert the full text of posts in this category and its descendants.” in the Ruby Markup Converter section.', 'ruby-markup-converter' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * 変換対象外の箇所を描画する。
	 */
	private function render_conversion_scope_exclusions(): void {
		?>
		<div class="notice inline rubymaco-scope-details rubymaco-scope-exclusions">
			<h3><?php echo esc_html__( 'Where markup is not converted', 'ruby-markup-converter' ); ?></h3>
			<p><?php echo esc_html__( 'The following content is excluded from conversion in both modes.', 'ruby-markup-converter' ); ?></p>
			<ul>
				<li>
					<span class="rubymaco-scope-exclusion-label"><?php echo esc_html__( 'Existing ruby', 'ruby-markup-converter' ); ?></span>
					&mdash;
					<?php
					printf(
						/* translators: %s: <ruby> element. */
						esc_html__( 'Markup inside %s is not converted.', 'ruby-markup-converter' ),
						'<code>&lt;ruby&gt;</code>'
					);
					?>
				</li>
				<li>
					<span class="rubymaco-scope-exclusion-label"><?php echo esc_html__( 'Code and preformatted text', 'ruby-markup-converter' ); ?></span>
					&mdash;
					<?php
					printf(
						/* translators: 1: <code> element, 2: <pre> element. */
						esc_html__( 'Markup inside %1$s or %2$s is not converted to preserve code examples and preformatted text. This includes WordPress Code and Preformatted blocks.', 'ruby-markup-converter' ),
						'<code>&lt;code&gt;</code>',
						'<code>&lt;pre&gt;</code>'
					);
					?>
				</li>
				<li>
					<span class="rubymaco-scope-exclusion-label"><?php echo esc_html__( 'Scripts, styles, and related elements', 'ruby-markup-converter' ); ?></span>
					&mdash;
					<?php
					printf(
						/* translators: 1: <script>, 2: <style>, 3: <textarea>, 4: <title>, 5: <noscript>, 6: <template>. */
						esc_html__( 'Markup inside %1$s, %2$s, %3$s, %4$s, %5$s, or %6$s is not converted to avoid affecting how the page works or looks, or changing the contents of input fields.', 'ruby-markup-converter' ),
						'<code>&lt;script&gt;</code>',
						'<code>&lt;style&gt;</code>',
						'<code>&lt;textarea&gt;</code>',
						'<code>&lt;title&gt;</code>',
						'<code>&lt;noscript&gt;</code>',
						'<code>&lt;template&gt;</code>'
					);
					?>
				</li>
			</ul>
		</div>
		<?php
	}

	/**
	 * 記法ルールと変換例を描画する。
	 *
	 * @param array $settings_page_data 設定、表示定義、変換例.
	 * @phpstan-param Page_Data $settings_page_data
	 */
	private function render_markup_rules( array $settings_page_data ): void {
		$settings    = $settings_page_data['settings'];
		$definitions = $settings_page_data['definitions'];
		?>
		<section class="rubymaco-section" aria-labelledby="rubymaco-rules">
			<h2 id="rubymaco-rules"><?php echo esc_html__( 'Markup Rules', 'ruby-markup-converter' ); ?></h2>
			<div class="notice notice-warning inline">
				<p><strong><?php echo esc_html__( 'Notes', 'ruby-markup-converter' ); ?></strong></p>
				<p><?php echo esc_html__( 'Ruby and bouten markup can be used in separate parts of the same sentence. Nesting one notation inside another is unsupported, and some markup may appear as written. If the output differs from what you intended, check what you wrote and how you combined the notations.', 'ruby-markup-converter' ); ?></p>
			</div>
			<?php // 空の要素は既存の正規化で除外され、全解除でも空配列を保存できる. ?>
			<input
				type="hidden"
				name="<?php echo esc_attr( Option_Keys::ENABLED_MARKUP_RULES ); ?>[]"
				value=""
			>
			<?php foreach ( array( 'ruby', 'bouten' ) as $rule_type ) : ?>
				<section
					class="rubymaco-rule-group"
					aria-labelledby="rubymaco-<?php echo esc_attr( $rule_type ); ?>"
				>
					<h3 id="rubymaco-<?php echo esc_attr( $rule_type ); ?>">
						<?php echo esc_html( 'ruby' === $rule_type ? __( 'Ruby', 'ruby-markup-converter' ) : __( 'Bouten', 'ruby-markup-converter' ) ); ?>
					</h3>
					<?php foreach ( $definitions['markup_rules'] as $rule ) : ?>
						<?php
						if ( $rule_type !== $rule['type'] ) {
							continue;
						}
						?>
						<?php $this->render_markup_rule( $rule, $settings_page_data['previews'][ $rule['id'] ], $settings, $definitions['bouten_styles'] ); ?>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
		</section>
		<?php
	}

	/**
	 * 傍点の種類の選択肢を描画する。
	 *
	 * @param string                                                            $bouten_style 現在の傍点の種類.
	 * @param array<int, array{value:string, label:string, description:string}> $bouten_styles 傍点の種類の選択肢.
	 */
	private function render_bouten_style( string $bouten_style, array $bouten_styles ): void {
		?>
		<fieldset class="rubymaco-bouten-style">
			<legend>
				<?php echo esc_html__( 'Bouten Mark', 'ruby-markup-converter' ); ?>
			</legend>
			<?php foreach ( $bouten_styles as $style ) : ?>
				<label class="rubymaco-choice">
					<input
						type="radio"
						name="<?php echo esc_attr( Option_Keys::BOUTEN_STYLE ); ?>"
						value="<?php echo esc_attr( $style['value'] ); ?>"
						data-bouten-style-choice
						<?php checked( $bouten_style, $style['value'] ); ?>
					>
					<span><?php echo esc_html( $style['label'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	/**
	 * 記法1件の選択欄、説明、変換例を描画する。
	 *
	 * @param array $rule 記法の定義.
	 * @param array $previews 例文ごとの変換例.
	 * @param array $settings 選択されている設定.
	 * @param array $bouten_styles 傍点の種類の選択肢.
	 * @phpstan-param array<int, array{value:string, label:string, description:string}> $bouten_styles
	 * @phpstan-param array{id:string, type:string, titles:string[], description:string, examples:string[]} $rule
	 * @phpstan-param array<int, list<array{style:string, method:string, html:string}>> $previews
	 * @phpstan-param array{enabled_rule_ids:string[], bouten_style:string, bouten_rendering_method:string, ...} $settings
	 */
	private function render_markup_rule( array $rule, array $previews, array $settings, array $bouten_styles ): void {
		$enabled   = in_array( $rule['id'], $settings['enabled_rule_ids'], true );
		$choice_id = 'rubymaco-rule-' . $rule['id'];
		?>
		<div class="rubymaco-rule">
			<div class="rubymaco-choice">
				<input
					id="<?php echo esc_attr( $choice_id ); ?>"
					aria-describedby="<?php echo esc_attr( $choice_id ); ?>-description"
					type="checkbox"
					name="<?php echo esc_attr( Option_Keys::ENABLED_MARKUP_RULES ); ?>[]"
					value="<?php echo esc_attr( $rule['id'] ); ?>"
					<?php checked( $enabled ); ?>
				>
				<div>
					<label class="rubymaco-choice-title" for="<?php echo esc_attr( $choice_id ); ?>"><?php echo esc_html( implode( "\n", $rule['titles'] ) ); ?></label>
					<p class="description" id="<?php echo esc_attr( $choice_id ); ?>-description"><?php echo esc_html( $rule['description'] ); ?></p>
				</div>
			</div>
			<?php if ( 'bouten' === $rule['type'] ) : ?>
				<?php $this->render_bouten_style( $settings['bouten_style'], $bouten_styles ); ?>
			<?php endif; ?>
			<div class="rubymaco-examples">
				<div class="rubymaco-example-head" aria-hidden="true">
					<span><?php echo esc_html__( 'Markup Example', 'ruby-markup-converter' ); ?></span>
					<span><?php echo esc_html__( 'Output Result', 'ruby-markup-converter' ); ?></span>
				</div>
				<?php foreach ( $rule['examples'] as $index => $example ) : ?>
					<?php $this->render_rule_example( $example, $previews[ $index ], 'bouten' === $rule['type'], $settings ); ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * 例文1件の記法例と出力結果を描画する。
	 *
	 * @param string $example 変換前の例文.
	 * @param array  $variants 描画方式ごとの変換結果.
	 * @param bool   $is_bouten 傍点の例文かどうか.
	 * @param array  $settings 選択されている設定.
	 * @phpstan-param list<array{style:string, method:string, html:string}> $variants
	 * @phpstan-param array{bouten_style:string, bouten_rendering_method:string, ...} $settings
	 */
	private function render_rule_example( string $example, array $variants, bool $is_bouten, array $settings ): void {
		$preview_tags = array(
			'ruby' => array(
				'class'   => true,
				'data-rt' => true,
			),
			'rt'   => array(),
			'rp'   => array(),
			'span' => array( 'class' => true ),
		);
		?>
		<div class="rubymaco-example">
			<div>
				<span class="rubymaco-example-label">
					<?php echo esc_html__( 'Markup Example', 'ruby-markup-converter' ); ?>
				</span>
				<code><?php echo esc_html( $example ); ?></code>
			</div>
			<div class="rubymaco-output">
				<span class="rubymaco-example-label">
					<?php echo esc_html__( 'Output Result', 'ruby-markup-converter' ); ?>
				</span>
				<?php if ( $is_bouten ) : ?>
					<?php foreach ( $variants as $variant ) : ?>
						<?php
						$selected = $settings['bouten_style'] === $variant['style']
							&& $settings['bouten_rendering_method'] === $variant['method'];
						?>
						<span
							data-bouten-style="<?php echo esc_attr( $variant['style'] ); ?>"
							data-bouten-method="<?php echo esc_attr( $variant['method'] ); ?>"
							<?php echo $selected ? '' : 'hidden'; ?>
						>
							<?php echo wp_kses( $variant['html'], $preview_tags ); ?>
						</span>
					<?php endforeach; ?>
				<?php else : ?>
					<?php echo wp_kses( $variants[0]['html'], $preview_tags ); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * 傍点の互換描画設定を描画する。
	 *
	 * @param string $rendering_method 現在の描画方式.
	 */
	private function render_compatibility( string $rendering_method ): void {
		?>
		<section
			id="rubymaco-compatibility"
			class="rubymaco-section rubymaco-settings-panel"
			aria-labelledby="rubymaco-rendering"
		>
			<h2 id="rubymaco-rendering">
				<?php echo esc_html__( 'Bouten Rendering Method', 'ruby-markup-converter' ); ?>
			</h2>
			<?php // チェックを外した場合も標準の描画方式を送信する. ?>
			<input
				type="hidden"
				name="<?php echo esc_attr( Option_Keys::BOUTEN_RENDERING_METHOD ); ?>"
				value="<?php echo esc_attr( Bouten_Rendering_Method::TEXT_EMPHASIS ); ?>"
			>
			<div class="rubymaco-choice">
				<input
					id="rubymaco-custom-rendering"
					aria-describedby="rubymaco-custom-rendering-description"
					type="checkbox"
					name="<?php echo esc_attr( Option_Keys::BOUTEN_RENDERING_METHOD ); ?>"
					value="<?php echo esc_attr( Bouten_Rendering_Method::CUSTOM ); ?>"
					data-bouten-custom
					data-default-method="<?php echo esc_attr( Bouten_Rendering_Method::TEXT_EMPHASIS ); ?>"
					<?php checked( $rendering_method, Bouten_Rendering_Method::CUSTOM ); ?>
				>
				<div>
					<label class="rubymaco-choice-title" for="rubymaco-custom-rendering"><?php echo esc_html__( 'Use custom rendering (deprecated)', 'ruby-markup-converter' ); ?></label>
					<p class="description" id="rubymaco-custom-rendering-description">
						<?php echo esc_html__( 'Render bouten using a custom method. Normally, leave this disabled. This method may be removed in a future version.', 'ruby-markup-converter' ); ?>
					</p>
				</div>
			</div>
		</section>
		<?php
	}
}
