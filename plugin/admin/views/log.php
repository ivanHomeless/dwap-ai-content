<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page    = max( 1, absint( $_GET['paged'] ?? 1 ) );
$per_page = 20;
$offset  = ( $page - 1 ) * $per_page;
$logs    = \DWAP\Logger::get_recent( $per_page, $offset );
$total   = \DWAP\Logger::count();
$pages   = ceil( $total / $per_page );
?>
<div class="wrap dwap-wrap">
	<h1><?php esc_html_e( 'Generation Log', 'dwap-ai-content' ); ?></h1>

	<?php if ( empty( $logs ) ) : ?>
		<p><?php esc_html_e( 'No generation logs yet.', 'dwap-ai-content' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width:50px;"><?php esc_html_e( 'ID', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Status', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Text Provider', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Text Model', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Image Provider', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Image Model', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Tokens', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Post', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Error', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Raw', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Date', 'dwap-ai-content' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $logs as $log ) : ?>
					<tr>
						<td><?php echo esc_html( $log->id ); ?></td>
						<td>
							<span class="dwap-status-badge dwap-status-<?php echo esc_attr( $log->status ); ?>">
								<?php echo esc_html( ucfirst( $log->status ) ); ?>
							</span>
						</td>
						<td><?php echo esc_html( $log->text_provider ?: '—' ); ?></td>
						<td><?php echo esc_html( $log->text_model ?: '—' ); ?></td>
						<td><?php echo esc_html( $log->image_provider ?: '—' ); ?></td>
						<td><?php echo esc_html( $log->image_model ?: '—' ); ?></td>
						<td><?php echo esc_html( $log->tokens_used ?: '—' ); ?></td>
						<td>
							<?php if ( $log->post_id ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $log->post_id ) ); ?>">
									#<?php echo esc_html( $log->post_id ); ?>
								</a>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $log->error_message ) : ?>
								<span class="dwap-error-text" title="<?php echo esc_attr( $log->error_message ); ?>">
									<?php echo esc_html( mb_strimwidth( $log->error_message, 0, 50, '...' ) ); ?>
								</span>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! empty( $log->raw_response ) ) : ?>
								<button type="button" class="button button-small dwap-show-raw"
										data-raw="<?php echo esc_attr( $log->raw_response ); ?>">
									<?php esc_html_e( 'View', 'dwap-ai-content' ); ?>
								</button>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $log->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post( paginate_links( array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $page,
						'total'     => $pages,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					) ) );
					?>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<div id="dwap-raw-modal" style="display:none; position:fixed; top:5%; left:10%; right:10%; bottom:5%; background:#fff; border:1px solid #ccc; z-index:100000; padding:20px; overflow:auto; box-shadow:0 4px 24px rgba(0,0,0,.2);">
	<button type="button" id="dwap-raw-close" class="button" style="float:right;"><?php esc_html_e( 'Close', 'dwap-ai-content' ); ?></button>
	<h2 style="margin-top:0;"><?php esc_html_e( 'Raw AI response', 'dwap-ai-content' ); ?></h2>
	<pre id="dwap-raw-body" style="white-space:pre-wrap; word-break:break-word; background:#f5f5f5; padding:12px; max-height:80vh; overflow:auto;"></pre>
</div>

<script>
(function() {
	document.querySelectorAll('.dwap-show-raw').forEach(function(btn) {
		btn.addEventListener('click', function() {
			document.getElementById('dwap-raw-body').textContent = this.getAttribute('data-raw');
			document.getElementById('dwap-raw-modal').style.display = 'block';
		});
	});
	var closeBtn = document.getElementById('dwap-raw-close');
	if (closeBtn) {
		closeBtn.addEventListener('click', function() {
			document.getElementById('dwap-raw-modal').style.display = 'none';
		});
	}
})();
</script>
