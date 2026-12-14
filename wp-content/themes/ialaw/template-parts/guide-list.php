<?php
/**
 * Guide list for the main query + SSR pagination.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

// Empty lists render nothing (task K4: no "u pripremi" placeholder).
if ( ! have_posts() ) {
	return;
}
?>
<div class="list-articles">
	<?php
	while ( have_posts() ) :
		the_post();
		$ialaw_author = ialaw_field( 'autor', get_the_ID() );
		$ialaw_thumb  = get_the_post_thumbnail( get_the_ID(), 'ialaw-card', array( 'alt' => get_the_title(), 'loading' => 'lazy' ) );
		?>
		<article class="<?php echo $ialaw_thumb ? '' : 'no-thumb'; ?>">
			<?php if ( $ialaw_thumb ) : ?>
				<div class="th"><?php echo $ialaw_thumb; // phpcs:ignore ?></div>
			<?php endif; ?>
			<div>
				<h3><a href="<?php the_permalink(); ?>"><?php echo esc_html( ialaw_h1( get_the_ID() ) ); ?></a></h3>
				<p><?php echo esc_html( ialaw_field( 'kratki_odgovor', get_the_ID() ) ?: get_the_excerpt() ); ?></p>
				<small>
					<?php
					if ( $ialaw_author ) {
						echo 'Autor: ' . esc_html( get_the_title( $ialaw_author ) ) . ' · ';
					}
					echo esc_html( ialaw_reading_time( get_the_ID() ) ) . ' min čitanja';
					?>
				</small>
			</div>
		</article>
	<?php endwhile; ?>
</div>
<?php
$ialaw_pag = paginate_links(
	array(
		'prev_text' => ialaw__( 'Prethodna' ),
		'next_text' => ialaw__( 'Sljedeća' ),
		'type'      => 'plain',
	)
);
if ( $ialaw_pag ) {
	echo '<nav class="pagination" aria-label="Paginacija">' . $ialaw_pag . '</nav>'; // phpcs:ignore
}
