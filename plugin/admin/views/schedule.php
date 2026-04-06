<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$options = wp_parse_args( get_option( 'dwap_options', array() ), \DWAP\Admin::get_defaults() );
$prompts = \DWAP\Prompt_Manager::get_all();
$next    = wp_next_scheduled( 'dwap_scheduled_generation' );
?>
<div class="wrap dwap-wrap">
	<h1><?php esc_html_e( 'Schedule Settings', 'dwap-ai-content' ); ?></h1>

	<?php settings_errors( 'dwap_options' ); ?>

	<?php if ( $next ) : ?>
		<div class="notice notice-info">
			<p>
				<?php
				printf(
					/* translators: %s: next scheduled time */
					esc_html__( 'Next scheduled generation: %s', 'dwap-ai-content' ),
					esc_html( wp_date( 'Y-m-d H:i:s', $next ) )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'dwap_schedule_settings' ); ?>

		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Schedule', 'dwap-ai-content' ); ?></th>
				<td>
					<label>
						<input type="hidden" name="dwap_options[schedule_enabled]" value="0" />
						<input type="checkbox" name="dwap_options[schedule_enabled]" value="1"
							   <?php checked( $options['schedule_enabled'], 1 ); ?> />
						<?php esc_html_e( 'Automatically generate articles on schedule', 'dwap-ai-content' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="dwap-frequency"><?php esc_html_e( 'Frequency', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<select name="dwap_options[schedule_frequency]" id="dwap-frequency">
						<option value="hourly" <?php selected( $options['schedule_frequency'], 'hourly' ); ?>>
							<?php esc_html_e( 'Hourly', 'dwap-ai-content' ); ?>
						</option>
						<option value="twicedaily" <?php selected( $options['schedule_frequency'], 'twicedaily' ); ?>>
							<?php esc_html_e( 'Twice Daily', 'dwap-ai-content' ); ?>
						</option>
						<option value="daily" <?php selected( $options['schedule_frequency'], 'daily' ); ?>>
							<?php esc_html_e( 'Daily', 'dwap-ai-content' ); ?>
						</option>
						<option value="weekly" <?php selected( $options['schedule_frequency'], 'weekly' ); ?>>
							<?php esc_html_e( 'Weekly', 'dwap-ai-content' ); ?>
						</option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="dwap-count"><?php esc_html_e( 'Articles per Run', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<input type="number" name="dwap_options[schedule_count]" id="dwap-count"
						   value="<?php echo esc_attr( $options['schedule_count'] ); ?>"
						   min="1" max="10" class="small-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="dwap-prompt-id"><?php esc_html_e( 'Prompt Template', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<select name="dwap_options[schedule_prompt_id]" id="dwap-prompt-id">
						<?php foreach ( $prompts as $prompt ) : ?>
							<option value="<?php echo esc_attr( $prompt->id ); ?>"
								<?php selected( $options['schedule_prompt_id'], $prompt->id ); ?>>
								<?php echo esc_html( $prompt->name ); ?>
								<?php echo $prompt->is_default ? '(' . esc_html__( 'default', 'dwap-ai-content' ) . ')' : ''; ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="dwap-publish-status"><?php esc_html_e( 'Publish Status', 'dwap-ai-content' ); ?></label>
				</th>
				<td>
					<select name="dwap_options[publish_status]" id="dwap-publish-status">
						<option value="draft" <?php selected( $options['publish_status'], 'draft' ); ?>>
							<?php esc_html_e( 'Draft', 'dwap-ai-content' ); ?>
						</option>
						<option value="publish" <?php selected( $options['publish_status'], 'publish' ); ?>>
							<?php esc_html_e( 'Publish Immediately', 'dwap-ai-content' ); ?>
						</option>
					</select>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Schedule', 'dwap-ai-content' ) ); ?>
	</form>
</div>
