<?php
/**
 * Sidebar box: confirmed topics of U fokusu (brief 9. 12.), sub-topics under employment law.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="box">
	<p class="h4"><?php echo esc_html( ialaw__( 'Teme' ) ); ?></p>
	<ul>
		<?php foreach ( array_keys( ialaw_teme() ) as $ialaw_s ) : ?>
			<li>
				<a href="<?php echo esc_url( ialaw_fokus_url( '', $ialaw_s ) ); ?>"><?php echo esc_html( ialaw_fokus_label( $ialaw_s ) ); ?></a>
				<?php if ( 'radno-pravo' === $ialaw_s ) : ?>
					<ul>
						<?php foreach ( array_keys( ialaw_podteme() ) as $ialaw_sub ) : ?>
							<?php if ( ialaw_fokus_count( '', $ialaw_sub ) ) : ?>
								<li><a href="<?php echo esc_url( ialaw_fokus_url( '', $ialaw_sub ) ); ?>"><?php echo esc_html( ialaw_fokus_label( $ialaw_sub ) ); ?></a></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
