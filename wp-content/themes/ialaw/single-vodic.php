<?php
/**
 * Vodič (informational page; wireframe: vodic.html).
 * Breadcrumb, H1, author box, short answer, TOC, content, form template, FAQ, CTA, related guides.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$id     = get_the_ID();
$author = ialaw_field( 'autor', $id );
$term   = ialaw_primary_term( $id );
$short  = ialaw_field( 'kratki_odgovor', $id );

ob_start();

echo '<div class="entry">' . apply_filters( 'the_content', get_the_content() ) . '</div>'; // phpcs:ignore

// Obrazac (PDF + Word) as lead magnet, with indexable HTML preview.
$pdf  = ialaw_field( 'obrazac_pdf', $id );
$word = ialaw_field( 'obrazac_word', $id );
$lead = ialaw_field( 'obrazac_lead_url', $id );
if ( ialaw_field( 'obrazac_naziv', $id ) || $pdf || $word ) {
	echo '<section class="entry"><h2>' . esc_html( ialaw_field( 'obrazac_naslov_sekcije', $id, ialaw__( 'Obrazac za preuzimanje' ) ) ) . '</h2><div class="card">';
	if ( ialaw_field( 'obrazac_naziv', $id ) ) {
		echo '<h3>' . esc_html( ialaw_field( 'obrazac_naziv', $id ) ) . '</h3>';
	}
	echo wp_kses_post( ialaw_field( 'obrazac_pregled', $id ) );
	echo '<p class="download">';
	if ( $lead ) {
		echo '<a class="btn ghost" href="' . esc_url( $lead ) . '">' . esc_html( ialaw__( 'Preuzmi obrazac' ) ) . '</a>';
	} else {
		if ( ! empty( $pdf['url'] ) ) {
			echo '<a class="btn ghost" href="' . esc_url( $pdf['url'] ) . '">' . esc_html( ialaw__( 'Preuzmi PDF' ) ) . '</a>';
		}
		if ( ! empty( $word['url'] ) ) {
			echo '<a class="btn ghost" href="' . esc_url( $word['url'] ) . '">' . esc_html( ialaw__( 'Preuzmi Word' ) ) . '</a>';
		}
	}
	echo '</p></div></section>';
}

// FAQ.
echo ialaw_faq_html( $id, ialaw__( 'Česta pitanja' ) ); // phpcs:ignore

// CTA to the matching service.
$cta_service = ialaw_field( 'cta_usluga', $id );
if ( $cta_service ) {
	echo '<section class="cta-box"><h2>' . esc_html( ialaw_field( 'cta_naslov', $id ) ?: get_the_title( $cta_service ) ) . '</h2>';
	if ( ialaw_field( 'cta_tekst', $id ) ) {
		echo '<p>' . esc_html( ialaw_field( 'cta_tekst', $id ) ) . '</p>';
	}
	echo '<a class="cta" href="' . esc_url( get_permalink( $cta_service ) ) . '">' . esc_html( ialaw_field( 'cta_label', $id ) ?: 'Pogledajte uslugu ' . get_the_title( $cta_service ) ) . '</a></section>';
}

// Related guides (manual or same category).
$related = ialaw_field( 'povezani', $id, array() );
if ( ! $related && $term ) {
	$related = get_posts(
		array(
			'post_type'      => 'vodic',
			'posts_per_page' => 4,
			'post__not_in'   => array( $id ),
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => 'vodic_kategorija', 'terms' => $term->term_id ) ),
		)
	);
}
if ( $related ) {
	echo '<section><h2>' . esc_html( ialaw_field( 'povezani_naslov', $id, ialaw__( 'Povezani vodiči' ) ) ) . '</h2><p class="inline-links">';
	foreach ( $related as $rid ) {
		echo '<a href="' . esc_url( get_permalink( $rid ) ) . '">' . esc_html( ialaw_short_label( $rid ) ) . '</a>';
	}
	echo '</p></section>';
}

$main_html = ob_get_clean();
$toc       = array();
$main_html = ialaw_toc_prepare( $main_html, $toc );

$published = (int) get_post_time( 'U', true, $id );
$modified  = ialaw_modified_ts( $id );
$meta      = '<br><small>' . ialaw_dates_html( $id, $modified ) . '</small>';
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw_h1( $id ) ); ?></h1>
		<?php
		if ( $author ) {
			$t = ialaw_field( 'titula', $author );
			ialaw_person_box( $author, ( $t ? ', <span>' . esc_html( mb_strtolower( $t ) ) . '</span>' : '' ) . $meta );
		} else {
			echo '<p class="meta-line">' . wp_kses_post( preg_replace( '#^<br>#', '', $meta ) ) . '</p>';
		}
		?>
		<?php if ( $short ) : ?>
			<p class="lead"><?php echo esc_html( $short ); ?></p>
		<?php endif; ?>
	</div>
</div>

<div class="wrap cols">
	<main id="main">
		<?php
		if ( ialaw_field( 'toc', $id, true ) ) {
			echo ialaw_toc_html( $toc ); // phpcs:ignore
		}
		echo $main_html; // phpcs:ignore
		?>
	</main>

	<aside class="side">
		<?php if ( $term ) : ?>
			<?php
			$siblings = get_posts(
				array(
					'post_type'      => 'vodic',
					'posts_per_page' => 15,
					'fields'         => 'ids',
					'orderby'        => 'title',
					'order'          => 'ASC',
					'tax_query'      => array( array( 'taxonomy' => 'vodic_kategorija', 'terms' => $term->term_id ) ),
				)
			);
			?>
			<div class="box">
				<p class="h4">Vodiči: <a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></p>
				<ul>
					<?php foreach ( $siblings as $sid ) : ?>
						<li><?php echo $sid === $id ? '<b>' . esc_html( ialaw_short_label( $sid ) ) . '</b>' : '<a href="' . esc_url( get_permalink( $sid ) ) . '">' . esc_html( ialaw_short_label( $sid ) ) . '</a>'; ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<div class="box sticky">
			<p class="h4"><?php echo esc_html( 'bs' === ialaw_lang() ? ialaw_opt( 'vodic_sidebar_naslov', 'Konsultacija' ) : ialaw__( 'Konsultacija' ) ); ?></p>
			<p style="font-size:14px"><?php echo esc_html( 'bs' === ialaw_lang() ? ialaw_opt( 'vodic_sidebar_tekst' ) : ialaw__( 'Pitanje iz radnog ili privrednog prava? Kontaktirajte naš tim.' ) ); ?></p>
			<?php
			$l = ialaw_localize_link( ialaw_opt( 'vodic_sidebar_link' ) ?: null );
			echo ! empty( $l['url'] ) ? ialaw_link( $l, 'cta small' ) : ialaw_phone_link( 'cta small' ); // phpcs:ignore
			?>
		</div>
	</aside>
</div>
<?php
get_footer();
