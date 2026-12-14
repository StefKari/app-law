<?php
/**
 * Kategorija vodiča (wireframe: kategorija.html).
 * H1, intro, list (one link per guide), SSR pagination (10/page), CTA, sidebar.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();

$term     = get_queried_object();
$is_first = ! is_paged();
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw_term_h1( $term ) ); ?></h1>
		<?php if ( $is_first && ( ialaw_field( 'uvod', $term ) || $term->description ) ) : ?>
			<div class="lead entry"><?php echo wp_kses_post( ialaw_field( 'uvod', $term ) ?: wpautop( $term->description ) ); ?></div>
		<?php endif; ?>
	</div>
</div>

<div class="wrap cols">
	<main id="main">
		<?php if ( have_posts() ) : ?>
			<h2><?php echo esc_html( ialaw_t( 'Vodiči', 'Guides', 'Ratgeber' ) ); ?></h2>
			<?php get_template_part( 'template-parts/guide-list' ); ?>
		<?php endif; ?>

		<?php
		// Articles on the same topic (brief 9. 12.): sub-topic with the same slug, or the mapped main topic.
		$ialaw_topic = ialaw_guide_term_topic( $term->slug );
		$ialaw_posts = $is_first ? ialaw_relevant_posts( ialaw_field( 'povezani_tekstovi', $term, array() ), $ialaw_topic ? array( 'tax_query' => array( array( 'taxonomy' => 'tema', 'field' => 'slug', 'terms' => $ialaw_topic ) ) ) : array(), ialaw_lang(), 6 ) : array();
		if ( $ialaw_posts ) :
			?>
			<section>
				<h2><?php echo esc_html( ialaw__( 'Analize i vodiči na temu' ) ); ?></h2>
				<div class="grid two">
					<?php
					foreach ( $ialaw_posts as $ialaw_pid ) {
						echo ialaw_post_card( $ialaw_pid ); // phpcs:ignore
					}
					?>
				</div>
				<p class="more"><a class="btn ghost" href="<?php echo esc_url( ialaw_fokus_url( '', $ialaw_topic ) ); ?>"><?php echo esc_html( ialaw__( 'Sve objave na temu' ) ); ?></a></p>
			</section>
		<?php endif; ?>

		<?php
		$cta = ialaw_field( 'cta_usluga', $term );
		if ( $cta ) :
			?>
			<aside class="service-box">
				<p class="h4"><?php echo esc_html( ialaw_field( 'cta_naslov', $term ) ?: ialaw_short_label( $cta ) ); ?></p>
				<?php if ( ialaw_field( 'cta_tekst', $term ) ) : ?>
					<p><?php echo esc_html( ialaw_field( 'cta_tekst', $term ) ); ?></p>
				<?php endif; ?>
				<a class="cta" href="<?php echo esc_url( get_permalink( $cta ) ); ?>"><?php echo esc_html( ialaw_short_label( $cta ) ); ?></a>
			</aside>
		<?php endif; ?>
	</main>

	<aside class="side">
		<?php get_template_part( 'template-parts/sidebar-guide-groups', null, array( 'current' => $term->term_id ) ); ?>
		<?php
		$services = ialaw_field( 'povezane_usluge', $term, array() );
		if ( $services ) :
			?>
			<div class="box">
				<p class="h4"><?php echo esc_html( ialaw__( 'Povezane usluge' ) ); ?></p>
				<ul>
					<?php foreach ( $services as $sid ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $sid ) ); ?>"><?php echo esc_html( ialaw_short_label( $sid ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</aside>
</div>
<?php
get_footer();
