<?php
/**
 * Gravity Forms entry detail meta box.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsFreeScout
 *
 * @var array<string, mixed>             $entry            Entry.
 * @var int                              $conversation_id  FreeScout conversation ID.
 * @var string                           $conversation_url FreeScout conversation URL.
 * @var array<int, array<string, mixed>> $feeds            Feeds.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<p>
	<?php if ( $conversation_id > 0 ) : ?>

		<?php esc_html_e( 'Conversation:', 'solvebeam-connector-for-gravity-forms-and-freescout' ); ?>

		<a href="<?php echo esc_url( $conversation_url ); ?>" target="_blank" rel="noopener noreferrer">#<?php echo esc_html( (string) $conversation_id ); ?></a>

	<?php else : ?>

		<?php esc_html_e( 'This entry has not been sent to FreeScout.', 'solvebeam-connector-for-gravity-forms-and-freescout' ); ?>

	<?php endif; ?>
</p>

<hr>

<p>
	<?php esc_html_e( 'Send this entry to FreeScout again, this creates a new conversation:', 'solvebeam-connector-for-gravity-forms-and-freescout' ); ?>
</p>

<ul>
	<?php foreach ( $feeds as $solvebeam_gravityformsfreescout_feed ) : ?>

		<li>
			<label>
				<input type="checkbox" name="solvebeam_freescout_feed_ids[]" value="<?php echo esc_attr( (string) $solvebeam_gravityformsfreescout_feed['id'] ); ?>" />

				<?php echo esc_html( (string) ( $solvebeam_gravityformsfreescout_feed['meta']['feed_name'] ?? $solvebeam_gravityformsfreescout_feed['id'] ) ); ?>
			</label>
		</li>

	<?php endforeach; ?>
</ul>

<input type="hidden" name="solvebeam_freescout_entry_id" value="<?php echo esc_attr( (string) $entry['id'] ); ?>" />

<?php

wp_nonce_field( 'solvebeam_freescout_resend', 'solvebeam_freescout_resend_nonce' );

submit_button( __( 'Send to FreeScout', 'solvebeam-connector-for-gravity-forms-and-freescout' ), 'secondary', 'solvebeam_freescout_resend', false );
