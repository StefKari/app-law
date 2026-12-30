<?php
/**
 * Kontakt page: content + contact form, offices and map from options.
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
<main id="main" class="wrap page-contact">
	<?php if ( trim( get_the_content() ) ) : ?>
		<section class="entry"><?php the_content(); ?></section>
	<?php endif; ?>
	<section>
		<?php get_template_part( 'template-parts/contact-block' ); ?>
	</section>
</main>
<?php
get_footer();
