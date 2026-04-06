<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Handle delete action.
if ( isset( $_GET['action'], $_GET['prompt_id'], $_GET['_wpnonce'] )
	&& 'delete' === $_GET['action']
	&& wp_verify_nonce( $_GET['_wpnonce'], 'dwap_delete_prompt_' . $_GET['prompt_id'] )
) {
	\DWAP\Prompt_Manager::delete( absint( $_GET['prompt_id'] ) );
	echo '<div class="notice notice-success"><p>' . esc_html__( 'Prompt deleted.', 'dwap-ai-content' ) . '</p></div>';
}

$prompts = \DWAP\Prompt_Manager::get_all();
$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
?>
<div class="wrap dwap-wrap">
	<h1>
		<?php esc_html_e( 'Prompt Templates', 'dwap-ai-content' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=dwap-prompts&edit=new' ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Add New', 'dwap-ai-content' ); ?>
		</a>
	</h1>

	<?php if ( $edit_id || 'new' === ( $_GET['edit'] ?? '' ) ) : ?>
		<?php include DWAP_DIR . 'admin/views/prompt-edit.php'; ?>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Default', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Simplify Image Prompt', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Created', 'dwap-ai-content' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'dwap-ai-content' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $prompts ) ) : ?>
					<tr>
						<td colspan="5"><?php esc_html_e( 'No prompts found. Create one to get started.', 'dwap-ai-content' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $prompts as $prompt ) : ?>
						<tr>
							<td>
								<strong>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=dwap-prompts&edit=' . $prompt->id ) ); ?>">
										<?php echo esc_html( $prompt->name ); ?>
									</a>
								</strong>
							</td>
							<td><?php echo $prompt->is_default ? '&#9733;' : '—'; ?></td>
							<td><?php echo $prompt->image_prompt_simplify ? esc_html__( 'Yes', 'dwap-ai-content' ) : esc_html__( 'No', 'dwap-ai-content' ); ?></td>
							<td><?php echo esc_html( $prompt->created_at ); ?></td>
							<td>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=dwap-prompts&edit=' . $prompt->id ) ); ?>">
									<?php esc_html_e( 'Edit', 'dwap-ai-content' ); ?>
								</a>
								|
								<a href="<?php echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=dwap-prompts&action=delete&prompt_id=' . $prompt->id ),
									'dwap_delete_prompt_' . $prompt->id
								) ); ?>"
								   onclick="return confirm('<?php esc_attr_e( 'Are you sure?', 'dwap-ai-content' ); ?>');"
								   class="dwap-delete-link">
									<?php esc_html_e( 'Delete', 'dwap-ai-content' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
