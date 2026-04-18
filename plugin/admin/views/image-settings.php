<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$options = wp_parse_args( get_option( 'dwap_options', array() ), \DWAP\Admin::get_defaults() );
?>
<div class="wrap dwap-wrap">
	<h1><?php esc_html_e( 'Image Generation Settings', 'dwap-ai-content' ); ?></h1>

	<?php settings_errors( 'dwap_options' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'dwap_image_settings' ); ?>

		<?php // Per-provider API key storage. ?>
		<input type="hidden" name="dwap_options[image_api_key_pixazo]" id="dwap-image-api-key-pixazo"
			   value="<?php echo esc_attr( $options['image_api_key_pixazo'] ); ?>" />
		<input type="hidden" name="dwap_options[image_api_key_polza]" id="dwap-image-api-key-polza"
			   value="<?php echo esc_attr( $options['image_api_key_polza'] ); ?>" />
		<input type="hidden" name="dwap_options[image_api_key_custom]" id="dwap-image-api-key-custom"
			   value="<?php echo esc_attr( $options['image_api_key_custom'] ); ?>" />

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="dwap-image-provider"><?php esc_html_e( 'Provider', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<select name="dwap_options[image_provider]" id="dwap-image-provider" class="dwap-provider-select">
						<option value="pixazo" <?php selected( $options['image_provider'], 'pixazo' ); ?>>
							Pixazo (<?php esc_html_e( 'Free models', 'dwap-ai-content' ); ?>)
						</option>
						<option value="polza" <?php selected( $options['image_provider'], 'polza' ); ?>>
							Polza.ai
						</option>
						<option value="custom" <?php selected( $options['image_provider'], 'custom' ); ?>>
							<?php esc_html_e( 'Custom (OpenAI-compatible)', 'dwap-ai-content' ); ?>
						</option>
					</select>
					<span id="dwap-image-provider-link" style="margin-left:8px;">
						<?php
						$image_provider_links = array(
							'pixazo' => array( 'https://pixazo.ai', 'pixazo.ai' ),
							'polza'  => array( 'https://polza.ai/?referral=eiUcCxvPsa', 'polza.ai' ),
						);
						$current = $options['image_provider'];
						if ( isset( $image_provider_links[ $current ] ) ) :
							[ $href, $label ] = $image_provider_links[ $current ];
						?>
							<a href="<?php echo esc_url( $href ); ?>" target="_blank" rel="noopener" class="dwap-provider-link"><?php echo esc_html( $label ); ?> ↗</a>
						<?php endif; ?>
					</span>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="dwap-image-api-key"><?php esc_html_e( 'API Key', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<input type="password"
						   name="dwap_options[image_api_key]"
						   id="dwap-image-api-key"
						   value="<?php echo esc_attr( $options['image_api_key'] ); ?>"
						   class="regular-text"
						   autocomplete="off"
					/>
				</td>
			</tr>

			<tr class="dwap-custom-url-row" style="<?php echo 'custom' !== $options['image_provider'] ? 'display:none;' : ''; ?>">
				<th scope="row">
					<label for="dwap-image-custom-url"><?php esc_html_e( 'Custom API URL', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<input type="url"
						   name="dwap_options[image_custom_url]"
						   id="dwap-image-custom-url"
						   value="<?php echo esc_attr( $options['image_custom_url'] ); ?>"
						   class="regular-text"
						   placeholder="https://api.example.com/v1"
					/>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="dwap-image-model"><?php esc_html_e( 'Model', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<?php $is_pixazo = 'pixazo' === $options['image_provider']; ?>

					<div id="dwap-pixazo-models" style="<?php echo ! $is_pixazo ? 'display:none;' : ''; ?>">
						<select name="dwap_options[image_model]" id="dwap-image-model-pixazo"
							<?php echo ! $is_pixazo ? 'disabled' : ''; ?>>
							<?php foreach ( \DWAP\Providers\Pixazo_Image::get_available_models() as $model_id => $model_name ) : ?>
								<option value="<?php echo esc_attr( $model_id ); ?>"
									<?php selected( $options['image_model'], $model_id ); ?>>
									<?php echo esc_html( $model_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div id="dwap-other-image-model" style="<?php echo $is_pixazo ? 'display:none;' : ''; ?>">
						<input type="text"
							   name="dwap_options[image_model]"
							   id="dwap-image-model-text"
							   value="<?php echo esc_attr( $options['image_model'] ); ?>"
							   class="regular-text"
							   placeholder="e.g. dall-e-3"
							   <?php echo $is_pixazo ? 'disabled' : ''; ?>
						/>
					</div>
					<p class="description">
						<?php esc_html_e( 'Model to use for image generation.', 'dwap-ai-content' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'dwap-ai-content' ) ); ?>
	</form>
</div>
