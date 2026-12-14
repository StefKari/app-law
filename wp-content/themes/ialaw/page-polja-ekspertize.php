<?php
/**
 * Oblasti rada (/polja-ekspertize/): index of the business areas and their services.
 * The list is built automatically from services with role "oblast".
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$ialaw_areas = ialaw_services_by_role( 'oblast' );
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw_h1() ); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</div>
</div>
<main id="main" class="wrap">
	<?php if ( trim( get_the_content() ) ) : ?>
		<section class="entry"><?php the_content(); ?></section>
	<?php endif; ?>
	<?php
	$ialaw_used = array();
	foreach ( $ialaw_areas as $ialaw_area ) :
		$ialaw_used[] = $ialaw_area;
		?>
		<section class="area">
			<h2><a href="<?php echo esc_url( get_permalink( $ialaw_area ) ); ?>"><?php echo esc_html( ialaw_short_label( $ialaw_area ) ); ?></a></h2>
			<?php
			$ialaw_desc = ialaw_field( 'kartica_opis', $ialaw_area );
			if ( $ialaw_desc ) {
				echo '<p>' . esc_html( $ialaw_desc ) . '</p>';
			}
			// Services of the area (brief 9. 12.): linked when the service page exists.
			$ialaw_rows = ialaw_field( 'oblast_usluge', $ialaw_area, array() );
			if ( $ialaw_rows ) {
				echo '<ul class="area-list">';
				foreach ( $ialaw_rows as $ialaw_row ) {
					$ialaw_t = (int) ( $ialaw_row['stranica'] ?? 0 );
					if ( $ialaw_t && 'publish' === get_post_status( $ialaw_t ) && $ialaw_t !== $ialaw_area ) {
						$ialaw_used[] = $ialaw_t;
						echo '<li><a href="' . esc_url( get_permalink( $ialaw_t ) ) . '">' . esc_html( $ialaw_row['naziv'] ) . '</a></li>';
					} else {
						echo '<li>' . esc_html( $ialaw_row['naziv'] ) . '</li>';
					}
				}
				echo '</ul>';
			}
			?>
		</section>
	<?php endforeach; ?>
	<?php
	// Other existing services (separate from the five areas).
	$ialaw_other = array_values( array_diff( array_merge( ialaw_services_by_role( 'postojeca' ), ialaw_services_by_role( 'hub' ), ialaw_services_by_role( 'usluga' ) ), $ialaw_used ) );
	if ( $ialaw_other ) :
		?>
		<section>
			<h2><?php echo esc_html( ialaw__( 'Ostale usluge' ) ); ?></h2>
			<div class="grid">
				<?php
				foreach ( $ialaw_other as $ialaw_sid ) {
					ialaw_card( $ialaw_sid );
				}
				?>
			</div>
		</section>
	<?php endif; ?>
	<?php
	$ialaw_ind = ialaw_translated_page( 'industrije' );
	if ( $ialaw_ind && 'publish' === $ialaw_ind->post_status ) :
		?>
		<section>
			<h2><a href="<?php echo esc_url( get_permalink( $ialaw_ind ) ); ?>"><?php echo esc_html( get_the_title( $ialaw_ind ) ); ?></a></h2>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
