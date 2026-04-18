<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_new = 'new' === ( $_GET['edit'] ?? '' );
$prompt = $is_new ? null : \DWAP\Prompt_Manager::get( absint( $_GET['edit'] ) );

// Handle save.
if ( isset( $_POST['dwap_save_prompt'] ) && check_admin_referer( 'dwap_save_prompt' ) ) {
	$data = array(
		'name'                    => wp_unslash( $_POST['prompt_name'] ?? '' ),
		'system_prompt'           => wp_unslash( $_POST['system_prompt'] ?? '' ),
		'article_prompt_template' => wp_unslash( $_POST['article_prompt_template'] ?? '' ),
		'image_prompt_template'   => wp_unslash( $_POST['image_prompt_template'] ?? '' ),
		'image_prompt_simplify'   => isset( $_POST['image_prompt_simplify'] ) ? 1 : 0,
		'is_default'              => isset( $_POST['is_default'] ) ? 1 : 0,
		'settings'                => array(
			'max_tokens'  => absint( $_POST['max_tokens'] ?? 2000 ),
			'temperature' => (float) ( $_POST['temperature'] ?? 0.7 ),
		),
	);

	if ( $is_new ) {
		$new_id = \DWAP\Prompt_Manager::insert( $data );
		if ( $new_id ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Prompt created.', 'dwap-ai-content' ) . '</p></div>';
			$prompt = \DWAP\Prompt_Manager::get( $new_id );
			$is_new = false;
		}
	} else {
		\DWAP\Prompt_Manager::update( $prompt->id, $data );
		$prompt = \DWAP\Prompt_Manager::get( $prompt->id );
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Prompt updated.', 'dwap-ai-content' ) . '</p></div>';
	}
}

$settings = $prompt ? json_decode( $prompt->settings ?? '{}', true ) : array();
$settings = wp_parse_args( $settings, array( 'max_tokens' => 4000, 'temperature' => 0.7 ) );
?>

<h2><?php echo $is_new ? esc_html__( 'New Prompt Template', 'dwap-ai-content' ) : esc_html__( 'Edit Prompt Template', 'dwap-ai-content' ); ?></h2>

<form method="post">
	<?php wp_nonce_field( 'dwap_save_prompt' ); ?>

	<table class="form-table">
		<tr>
			<th scope="row">
				<label for="prompt-name"><?php esc_html_e( 'Name', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<input type="text" name="prompt_name" id="prompt-name"
					   value="<?php echo esc_attr( $prompt->name ?? '' ); ?>"
					   class="regular-text" required />
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="system-prompt"><?php esc_html_e( 'System Prompt', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<textarea name="system_prompt" id="system-prompt" rows="5" class="large-text code"
				><?php echo esc_textarea( $prompt->system_prompt ?? '' ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'Instructions for the AI about its role and writing style.', 'dwap-ai-content' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="article-prompt"><?php esc_html_e( 'Article Prompt Template', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<textarea name="article_prompt_template" id="article-prompt" rows="8" class="large-text code"
				><?php echo esc_textarea( $prompt->article_prompt_template ?? '' ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'Available variables: {topic}, {keywords}, {language}', 'dwap-ai-content' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="image-prompt"><?php esc_html_e( 'Image Prompt Template', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<textarea name="image_prompt_template" id="image-prompt" rows="5" class="large-text code"
				><?php echo esc_textarea( $prompt->image_prompt_template ?? '' ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'Template for generating image prompt from article. Variable: {title}', 'dwap-ai-content' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Options', 'dwap-ai-content' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="image_prompt_simplify" value="1"
						   <?php checked( $prompt->image_prompt_simplify ?? 1, 1 ); ?> />
					<?php esc_html_e( 'Simplify image prompt for free models (SD, Flux Schnell)', 'dwap-ai-content' ); ?>
				</label>
				<br><br>
				<label>
					<input type="checkbox" name="is_default" value="1"
						   <?php checked( $prompt->is_default ?? 0, 1 ); ?> />
					<?php esc_html_e( 'Set as default prompt', 'dwap-ai-content' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="max-tokens"><?php esc_html_e( 'Max Tokens', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<input type="number" name="max_tokens" id="max-tokens"
					   value="<?php echo esc_attr( $settings['max_tokens'] ); ?>"
					   min="100" max="32000" step="100" class="small-text" />
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="temperature"><?php esc_html_e( 'Temperature', 'dwap-ai-content' ); ?></label>
			</th>
			<td>
				<input type="number" name="temperature" id="temperature"
					   value="<?php echo esc_attr( $settings['temperature'] ); ?>"
					   min="0" max="2" step="0.1" class="small-text" />
			</td>
		</tr>
	</table>

	<?php submit_button( __( 'Save Prompt', 'dwap-ai-content' ), 'primary', 'dwap_save_prompt' ); ?>
</form>

<p>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=dwap-prompts' ) ); ?>">
		&larr; <?php esc_html_e( 'Back to Prompts', 'dwap-ai-content' ); ?>
	</a>
</p>
