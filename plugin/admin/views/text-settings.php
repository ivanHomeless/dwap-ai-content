<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$options = wp_parse_args( get_option( 'dwap_options', array() ), \DWAP\Admin::get_defaults() );
$is_openrouter = 'openrouter' === $options['text_provider'];
?>
<div class="wrap dwap-wrap">
	<h1><?php esc_html_e( 'Text Generation Settings', 'dwap-ai-content' ); ?></h1>

	<?php settings_errors( 'dwap_options' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'dwap_text_settings' ); ?>

		<?php // Per-provider API key storage. ?>
		<input type="hidden" name="dwap_options[text_api_key_openrouter]" id="dwap-text-api-key-openrouter"
			   value="<?php echo esc_attr( $options['text_api_key_openrouter'] ); ?>" />
		<input type="hidden" name="dwap_options[text_api_key_polza]" id="dwap-text-api-key-polza"
			   value="<?php echo esc_attr( $options['text_api_key_polza'] ); ?>" />
		<input type="hidden" name="dwap_options[text_api_key_custom]" id="dwap-text-api-key-custom"
			   value="<?php echo esc_attr( $options['text_api_key_custom'] ); ?>" />

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="dwap-text-provider"><?php esc_html_e( 'Provider', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<select name="dwap_options[text_provider]" id="dwap-text-provider" class="dwap-provider-select">
						<option value="openrouter" <?php selected( $options['text_provider'], 'openrouter' ); ?>>
							OpenRouter
						</option>
						<option value="polza" <?php selected( $options['text_provider'], 'polza' ); ?>>
							Polza.ai
						</option>
						<option value="custom" <?php selected( $options['text_provider'], 'custom' ); ?>>
							<?php esc_html_e( 'Custom (OpenAI-compatible)', 'dwap-ai-content' ); ?>
						</option>
					</select>
					<span id="dwap-text-provider-link" style="margin-left:8px;">
						<?php
						$text_provider_links = array(
							'openrouter' => array( 'https://openrouter.ai', 'openrouter.ai' ),
							'polza'      => array( 'https://polza.ai/?referral=eiUcCxvPsa', 'polza.ai' ),
						);
						$current = $options['text_provider'];
						if ( isset( $text_provider_links[ $current ] ) ) :
							[ $href, $label ] = $text_provider_links[ $current ];
						?>
							<a href="<?php echo esc_url( $href ); ?>" target="_blank" rel="noopener" class="dwap-provider-link"><?php echo esc_html( $label ); ?> ↗</a>
						<?php endif; ?>
					</span>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="dwap-text-api-key"><?php esc_html_e( 'API Key', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<input type="password"
						   name="dwap_options[text_api_key]"
						   id="dwap-text-api-key"
						   value="<?php echo esc_attr( $options['text_api_key'] ); ?>"
						   class="regular-text"
						   autocomplete="off"
					/>
					<p class="description">
						<?php esc_html_e( 'Your API key for the selected provider.', 'dwap-ai-content' ); ?>
					</p>
				</td>
			</tr>

			<tr class="dwap-custom-url-row" style="<?php echo 'custom' !== $options['text_provider'] ? 'display:none;' : ''; ?>">
				<th scope="row">
					<label for="dwap-text-custom-url"><?php esc_html_e( 'Custom API URL', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<input type="url"
						   name="dwap_options[text_custom_url]"
						   id="dwap-text-custom-url"
						   value="<?php echo esc_attr( $options['text_custom_url'] ); ?>"
						   class="regular-text"
						   placeholder="https://api.example.com/v1"
					/>
					<p class="description">
						<?php esc_html_e( 'Base URL for OpenAI-compatible API (e.g. https://api.example.com/v1).', 'dwap-ai-content' ); ?>
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="dwap-text-model"><?php esc_html_e( 'Model', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<div class="dwap-model-field">
						<input type="text"
							   name="dwap_options[text_model]"
							   id="dwap-text-model"
							   value="<?php echo esc_attr( $options['text_model'] ); ?>"
							   class="regular-text"
							   placeholder="e.g. google/gemma-3-27b-it"
						/>
						<button type="button" class="button dwap-openrouter-only" id="dwap-fetch-text-models"
							style="<?php echo ! $is_openrouter ? 'display:none;' : ''; ?>">
							<?php esc_html_e( 'Fetch Models', 'dwap-ai-content' ); ?>
						</button>
					</div>
					<div id="dwap-text-models-list" style="display:none; margin-top:10px;">
						<select id="dwap-text-models-select" size="10" style="width:100%; max-width:500px;"></select>
					</div>
					<p class="description">
						<?php esc_html_e( 'Model ID to use for text generation.', 'dwap-ai-content' ); ?>
					</p>
					<p class="description dwap-openrouter-only" style="<?php echo ! $is_openrouter ? 'display:none;' : ''; ?>">
						<?php esc_html_e( 'Recommended free models for articles in Russian:', 'dwap-ai-content' ); ?>
						<code>google/gemma-3-27b-it:free</code> (<?php esc_html_e( 'stable, universal', 'dwap-ai-content' ); ?>),
						<code>openai/gpt-oss-120b:free</code> (<?php esc_html_e( 'deep reasoning', 'dwap-ai-content' ); ?>),
						<code>stepfun/step-3.5-flash:free</code> (<?php esc_html_e( 'fast', 'dwap-ai-content' ); ?>),
						<code>nvidia/nemotron-3-super-120b-a12b:free</code> (<?php esc_html_e( 'long context', 'dwap-ai-content' ); ?>),
						<code>z-ai/glm-4.5-air:free</code> (<?php esc_html_e( 'best style, may be rate-limited', 'dwap-ai-content' ); ?>)
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Tag Handling', 'dwap-ai-content' ); ?></th>
				<td>
					<label>
						<input type="hidden" name="dwap_options[tags_auto_create]" value="0" />
						<input type="checkbox" name="dwap_options[tags_auto_create]" value="1"
							<?php checked( ! empty( $options['tags_auto_create'] ), true ); ?> />
						<?php esc_html_e( 'Auto-create missing tags', 'dwap-ai-content' ); ?>
					</label>
					<p class="description">
						<?php esc_html_e( 'When enabled, tags suggested by the AI that do not yet exist will be created automatically. When disabled (default), unknown tags are ignored.', 'dwap-ai-content' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'dwap-ai-content' ) ); ?>
	</form>
</div>
