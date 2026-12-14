<?php
/**
 * Tim (/tim/): one card per person, name as H3 link, title as paragraph.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw_team_h1() ); ?></h1>
		<?php if ( 'bs' === ialaw_lang() && ialaw_opt( 'tim_uvod' ) ) : ?>
			<p class="lead"><?php echo esc_html( ialaw_opt( 'tim_uvod' ) ); ?></p>
		<?php endif; ?>
	</div>
</div>
<main id="main" class="wrap">
	<section>
		<h2 class="screen-reader-text"><?php echo esc_html( ialaw_t( 'Advokati i pravni savjetnici', 'Lawyers and legal advisors', 'Anwälte und Rechtsberater' ) ); ?></h2>
		<div class="grid four">
			<?php
			while ( have_posts() ) :
				the_post();
				$ialaw_t = ialaw_field( 'titula', get_the_ID() );
				?>
				<div class="card person">
					<?php the_post_thumbnail( 'ialaw-portrait', array( 'alt' => get_the_title() . ( $ialaw_t ? ', ' . $ialaw_t : '' ), 'loading' => 'lazy' ) ); ?>
					<div class="in">
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<p><?php echo esc_html( $ialaw_t ); ?></p>
					</div>
				</div>
			<?php endwhile; ?>
		</div>
	</section>
</main>
<?php
get_footer();
