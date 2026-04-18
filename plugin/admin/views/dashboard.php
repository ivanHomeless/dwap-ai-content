<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$options       = wp_parse_args( get_option( 'dwap_options', array() ), \DWAP\Admin::get_defaults() );
$recent_logs   = \DWAP\Logger::get_recent( 5 );
$total_logs    = \DWAP\Logger::count();
$prompts       = \DWAP\Prompt_Manager::get_all();
$prompts_count = count( $prompts );
?>
<div class="wrap dwap-wrap">
	<h1><?php esc_html_e( 'DWAP AI Content — Dashboard', 'dwap-ai-content' ); ?></h1>

	<div class="dwap-dashboard-cards">
		<div class="dwap-card">
			<h2><?php esc_html_e( 'Quick Generate', 'dwap-ai-content' ); ?></h2>
			<p><?php esc_html_e( 'Generate an article using the default prompt template.', 'dwap-ai-content' ); ?></p>
			<select id="dwap-prompt-select">
				<?php foreach ( $prompts as $prompt ) : ?>
					<option value="<?php echo esc_attr( $prompt->id ); ?>" <?php selected( $prompt->is_default, 1 ); ?>>
						<?php echo esc_html( $prompt->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<br><br>
			<label for="dwap-manual-topic" style="display:block; margin-bottom:4px;">
				<?php esc_html_e( 'Topic (optional)', 'dwap-ai-content' ); ?>
			</label>
			<input type="text" id="dwap-manual-topic" class="regular-text"
				placeholder="<?php esc_attr_e( 'Leave empty to let the model pick', 'dwap-ai-content' ); ?>"
				style="width:100%; max-width:480px;">
			<br><br>
			<button type="button" class="button button-primary" id="dwap-generate-btn">
				<?php esc_html_e( 'Generate Article', 'dwap-ai-content' ); ?>
			</button>
			<span id="dwap-generate-status" class="dwap-status"></span>
		</div>

		<div class="dwap-card">
			<h2><?php esc_html_e( 'Status', 'dwap-ai-content' ); ?></h2>
			<table class="dwap-status-table">
				<tr>
					<td><?php esc_html_e( 'Text Provider:', 'dwap-ai-content' ); ?></td>
					<td><strong><?php echo esc_html( ucfirst( $options['text_provider'] ) ); ?></strong></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Image Provider:', 'dwap-ai-content' ); ?></td>
					<td><strong><?php echo esc_html( ucfirst( $options['image_provider'] ) ); ?></strong></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Prompts:', 'dwap-ai-content' ); ?></td>
					<td><strong><?php echo esc_html( $prompts_count ); ?></strong></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Total Generations:', 'dwap-ai-content' ); ?></td>
					<td><strong><?php echo esc_html( $total_logs ); ?></strong></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Schedule:', 'dwap-ai-content' ); ?></td>
					<td>
						<strong>
							<?php echo $options['schedule_enabled']
								? esc_html( ucfirst( $options['schedule_frequency'] ) )
								: esc_html__( 'Disabled', 'dwap-ai-content' ); ?>
						</strong>
					</td>
				</tr>
			</table>
		</div>
	</div>

	<?php if ( ! empty( $recent_logs ) ) : ?>
		<h2><?php esc_html_e( 'Recent Generations', 'dwap-ai-content' ); ?></h2>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Status', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Text Model', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Image Model', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Post', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Date', 'dwap-ai-content' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $recent_logs as $log ) : ?>
					<tr>
						<td><?php echo esc_html( $log->id ); ?></td>
						<td>
							<span class="dwap-status-badge dwap-status-<?php echo esc_attr( $log->status ); ?>">
								<?php echo esc_html( ucfirst( $log->status ) ); ?>
							</span>
						</td>
						<td><?php echo esc_html( $log->text_model ?: '—' ); ?></td>
						<td><?php echo esc_html( $log->image_model ?: '—' ); ?></td>
						<td>
							<?php if ( $log->post_id ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $log->post_id ) ); ?>">
									#<?php echo esc_html( $log->post_id ); ?>
								</a>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $log->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<div class="dwap-footer">
		<p>
			<?php esc_html_e( 'Made by', 'dwap-ai-content' ); ?> <strong>Dmitry  Ilyin</strong> —
			<a href="https://dzen.ru/dmitra_ai" target="_blank" rel="noopener">Dzen</a> ·
			<a href="https://t.me/dmitra_ai" target="_blank" rel="noopener">Telegram</a> ·
			<a href="https://github.com/ivanHomeless/" target="_blank" rel="noopener">GitHub</a> ·
			<a href="mailto:double0fork@gmail.com">double0fork@gmail.com</a>
		</p>
	</div>
</div>
