<?php
/**
 * Vodiči index (/vodici/): all guide categories + latest guides (only when guides exist).
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
$ialaw_terms = ialaw_guide_terms();
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw_opt( 'vodici_h1', 'Vodiči za poslodavce i investitore' ) ); ?></h1>
		<?php if ( ! is_paged() && ialaw_opt( 'vodici_uvod' ) ) : ?>
			<div class="lead entry"><?php echo wp_kses_post( ialaw_opt( 'vodici_uvod' ) ); ?></div>
		<?php endif; ?>
	</div>
</div>

<div class="wrap">
	<?php if ( ! is_paged() && $ialaw_terms ) : ?>
		<section>
			<h2><?php echo esc_html( ialaw_t( 'Grupe vodiča', 'Guide categories', 'Ratgeber' ) ); ?></h2>
			<div class="grid">
				<?php foreach ( $ialaw_terms as $t ) : ?>
					<div class="card">
						<h3><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></h3>
						<?php
						$ialaw_area = (int) get_term_meta( $t->term_id, 'oblast', true );
						if ( $t->count > 0 ) {
							/* translators: %d: number of guides. */
							echo '<p>' . esc_html( sprintf( _n( '%d vodič', '%d vodiča', $t->count, 'ialaw' ), $t->count ) ) . '</p>';
						} elseif ( $ialaw_area && 'publish' === get_post_status( $ialaw_area ) ) {
							echo '<p>' . esc_html( ialaw_short_label( $ialaw_area ) ) . '</p>';
						}
						?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<section>
			<h2><?php echo esc_html( ialaw_t( 'Najnoviji vodiči', 'Latest guides', 'Neueste Ratgeber' ) ); ?></h2>
			<?php get_template_part( 'template-parts/guide-list' ); ?>
		</section>
	<?php endif; ?>
</div>
<?php
get_footer();
