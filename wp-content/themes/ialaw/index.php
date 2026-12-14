<?php
/**
 * Fallback + blog index (U fokusu): list with SSR pagination.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_home() && ialaw_fokus_filters()['vrsta'] ) {
	$ialaw_title = ialaw_fokus_label( ialaw_fokus_filters()['vrsta'] );
} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
	$ialaw_title = get_the_title( (int) get_option( 'page_for_posts' ) );
} elseif ( is_search() ) {
	$ialaw_title = ialaw__( 'Pretraga' ) . ': ' . get_search_query();
} elseif ( is_archive() ) {
	$ialaw_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$ialaw_title = ialaw__( 'Novosti' );
}
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( $ialaw_title ); ?></h1>
		<?php if ( is_home() ) : ?>
			<p class="lead fokus-intro"><?php echo esc_html( ialaw_fokus_type_page() ? ialaw_vrsta_intro( ialaw_fokus_type_page() ) : ialaw__( 'Pravne analize, praktični vodiči i novosti za kompanije i investitore koji posluju u Bosni i Hercegovini.' ) ); ?></p>
		<?php endif; ?>
	</div>
</div>
<main id="main" class="wrap">
	<?php
	// U fokusu (brief 9. 12.): intro, three featured posts on the unfiltered first page, then filters.
	if ( is_home() ) {
		$ialaw_f = ialaw_fokus_filters();
		if ( ! $ialaw_f['vrsta'] && ! $ialaw_f['tema'] && ! is_paged() ) {
			$ialaw_home = (int) get_option( 'page_on_front' );
			$ialaw_home = function_exists( 'pll_get_post' ) ? ( pll_get_post( $ialaw_home ) ?: $ialaw_home ) : $ialaw_home;
			$ialaw_feat = array_filter( (array) ialaw_field( 'fokus_clanci', $ialaw_home, array() ), fn( $p ) => 'publish' === get_post_status( $p ) );
			if ( $ialaw_feat ) {
				echo '<section class="featured"><h2>' . esc_html( ialaw__( 'Izdvojeno' ) ) . '</h2><div class="grid">';
				foreach ( $ialaw_feat as $ialaw_pid ) {
					echo ialaw_post_card( $ialaw_pid ); // phpcs:ignore
				}
				echo '</div></section>';
			}
		}
		echo '<h2 class="all-posts">' . esc_html( ialaw__( 'Sve objave' ) ) . '</h2>';
		echo ialaw_fokus_filters_html(); // phpcs:ignore
	}
	?>
	<?php if ( have_posts() ) : ?>
		<div class="list-articles">
			<?php
			while ( have_posts() ) :
				the_post();
				$ialaw_thumb = get_the_post_thumbnail( get_the_ID(), 'ialaw-card', array( 'alt' => get_the_title(), 'loading' => 'lazy' ) );
				?>
				<article class="<?php echo $ialaw_thumb ? '' : 'no-thumb'; ?>">
					<?php if ( $ialaw_thumb ) : ?>
						<div class="th"><?php echo $ialaw_thumb; // phpcs:ignore ?></div>
					<?php endif; ?>
					<div>
						<?php if ( ialaw_post_vrsta( get_the_ID() ) ) : ?>
							<p class="eyebrow"><?php echo esc_html( ialaw_fokus_label( ialaw_post_vrsta( get_the_ID() ) ) ); ?></p>
						<?php endif; ?>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						<small><?php echo esc_html( ialaw_date( (int) get_post_time( 'U', true ) ) ); ?></small>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		$ialaw_pag = paginate_links( array( 'prev_text' => ialaw__( 'Prethodna' ), 'next_text' => ialaw__( 'Sljedeća' ) ) );
		if ( $ialaw_pag ) {
			echo '<nav class="pagination" aria-label="Paginacija">' . $ialaw_pag . '</nav>'; // phpcs:ignore
		}
		?>
	<?php else : ?>
		<section><p><?php echo esc_html( ialaw__( 'Nema sadržaja.' ) ); ?></p></section>
	<?php endif; ?>
</main>
<?php
get_footer();
