<?php
/**
 * Generic page (O nama, Kontakt, pravne stranice, desk-ovi, postojeća polja ekspertize).
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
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
<div class="wrap cols">
	<main id="main" class="entry">
		<?php the_content(); ?>
	</main>
	<aside class="side">
		<div class="box sticky">
			<p class="h4"><?php echo esc_html( ialaw__( 'Kontaktirajte nas' ) ); ?></p>
			<p><?php echo ialaw_phone_link(); // phpcs:ignore ?><br><a href="mailto:<?php echo esc_attr( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?>"><?php echo esc_html( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?></a></p>
		</div>
		<?php get_template_part( 'template-parts/sidebar-offices' ); ?>
	</aside>
</div>
<?php
get_footer();
