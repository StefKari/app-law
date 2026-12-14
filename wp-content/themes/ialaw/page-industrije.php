<?php
/**
 * Industrije (/industrije/): index of industry pages (services with role "industrija").
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$ialaw_items = ialaw_services_by_role( 'industrija' );
// The two financial-sector pages are shown once (brief 9. 12.); the second page stays reachable by URL.
$ialaw_items = array_values( array_filter( $ialaw_items, fn( $i ) => 'bankarstvo-i-osiguranje-finansije-trziste-kapitala-i-investicije' !== get_post_field( 'post_name', $i ) ) );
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
	<?php if ( $ialaw_items ) : ?>
		<section>
			<div class="grid">
				<?php foreach ( $ialaw_items as $ialaw_sid ) { ialaw_card( $ialaw_sid ); } ?>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
