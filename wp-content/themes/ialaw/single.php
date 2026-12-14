<?php
/**
 * Single news post (U fokusu).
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
		<?php
		$ialaw_author = ialaw_field( 'autor', get_the_ID() );
		if ( $ialaw_author ) {
			$ialaw_t = ialaw_field( 'titula', $ialaw_author );
			ialaw_person_box( $ialaw_author, ( $ialaw_t ? '<br><small>' . esc_html( $ialaw_t ) . '</small>' : '' ) . '<br><small>' . ialaw_dates_html( get_the_ID() ) . '</small>' );
		} else {
			echo '<p class="meta-line">' . ialaw_dates_html( get_the_ID() ) . '</p>'; // phpcs:ignore -- escaped in helper.
		}
		?>
	</div>
</div>
<div class="wrap cols">
	<main id="main">
		<?php
		if ( has_post_thumbnail() ) {
			echo '<p>' . get_the_post_thumbnail( null, 'large', array( 'alt' => get_the_title(), 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 900px) 100vw, 800px' ) ) . '</p>';
		}
		?>
		<div class="entry"><?php the_content(); ?></div>
		<?php echo ialaw_post_service_box( get_the_ID() ); // phpcs:ignore -- service box at the end of the article (brief 9. 12.). ?>
	</main>
	<aside class="side">
		<div class="box sticky">
			<p class="h4"><?php echo esc_html( 'bs' === ialaw_lang() ? ialaw_opt( 'vodic_sidebar_naslov', 'Konsultacija' ) : ialaw__( 'Konsultacija' ) ); ?></p>
			<p style="font-size:14px"><?php echo esc_html( 'bs' === ialaw_lang() ? ialaw_opt( 'vodic_sidebar_tekst' ) : ialaw__( 'Pitanje iz radnog ili privrednog prava? Kontaktirajte naš tim.' ) ); ?></p>
			<?php
			$ialaw_l = ialaw_localize_link( ialaw_opt( 'vodic_sidebar_link' ) ?: null );
			echo ! empty( $ialaw_l['url'] ) ? ialaw_link( $ialaw_l, 'cta small' ) : ialaw_phone_link( 'cta small' ); // phpcs:ignore
			?>
		</div>
	</aside>
</div>
<?php
get_footer();
