<?php
/**
 * Usluga (transactional page; wireframe: usluga.html).
 * Breadcrumb, H1, short answer, ATF CTA + phone, TOC, sections, FAQ, sidebar form.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

// Area pages with the concept content use their own layout (template-parts/oblast.php).
if ( 'oblast' === ialaw_field( 'tip_stranice', get_the_ID() ) && ialaw_field( 'o_podrska', get_the_ID() ) ) {
	get_template_part( 'template-parts/oblast' );
	get_footer();
	return;
}

$id    = get_the_ID();
$h1    = ialaw_h1( $id );
$short = ialaw_field( 'kratki_odgovor', $id );
list( $hub, $family ) = ialaw_service_family( $id );

/* ---- Build main content first so the TOC can be generated from its H2s. ---- */
ob_start();

// Area overview page (brief 9. 12.): services of the area as cards, linked when the service page exists.
$area_rows = 'oblast' === ialaw_field( 'tip_stranice', $id ) ? ialaw_field( 'oblast_usluge', $id, array() ) : array();
if ( $area_rows ) {
	echo '<section class="area-services"><h2>' . esc_html( ialaw_field( 'oblast_usluge_naslov', $id ) ?: ialaw__( 'Usluge u okviru oblasti' ) ) . '</h2><div class="grid">';
	foreach ( $area_rows as $row ) {
		$target = (int) ( $row['stranica'] ?? 0 );
		$linked = $target && $target !== $id && 'publish' === get_post_status( $target );
		echo '<div class="card"' . ( ! empty( $row['sidro'] ) ? ' id="' . esc_attr( sanitize_title( $row['sidro'] ) ) . '"' : '' ) . '>';
		echo '<h3>' . ( $linked ? '<a href="' . esc_url( get_permalink( $target ) ) . '">' . esc_html( $row['naziv'] ) . '</a>' : esc_html( $row['naziv'] ) ) . '</h3>';
		if ( ! empty( $row['opis'] ) ) {
			echo '<p>' . esc_html( $row['opis'] ) . '</p>';
		}
		echo '</div>';
	}
	echo '</div></section>';
}

// Šta obuhvata (main editor).
$content = apply_filters( 'the_content', get_the_content() );
if ( trim( wp_strip_all_tags( $content ) ) ) {
	echo '<section class="entry">';
	if ( ialaw_field( 'obuhvata_naslov', $id ) ) {
		echo '<h2>' . esc_html( ialaw_field( 'obuhvata_naslov', $id ) ) . '</h2>';
	}
	echo $content; // phpcs:ignore
	echo '</section>';
}

// Procedura.
$steps = ialaw_field( 'koraci', $id, array() );
if ( $steps || ialaw_field( 'procedura_uvod', $id ) ) {
	echo '<section class="entry">';
	echo '<h2>' . esc_html( ialaw_field( 'procedura_naslov', $id, ialaw__( 'Procedura korak po korak' ) ) ) . '</h2>';
	echo wp_kses_post( ialaw_field( 'procedura_uvod', $id ) );
	if ( $steps ) {
		echo '<ol class="steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s['naslov'] ) . '</h3>' . wp_kses_post( $s['tekst'] ) . '</li>';
		}
		echo '</ol>';
	}
	echo '</section>';
}

// Rok i cijena (FBiH / RS / Brčko table).
$rows = ialaw_field( 'tabela', $id, array() );
if ( $rows || ialaw_field( 'cijena_uvod', $id ) ) {
	echo '<section class="entry">';
	echo '<h2>' . esc_html( ialaw_field( 'cijena_naslov', $id, ialaw__( 'Koliko traje i koliko košta' ) ) ) . '</h2>';
	echo wp_kses_post( ialaw_field( 'cijena_uvod', $id ) );
	if ( $rows ) {
		$cols = array_map( 'trim', explode( '|', ialaw_field( 'tabela_kolone', $id, 'Stavka|FBiH|Republika Srpska|Brčko distrikt' ) ) );
		$n    = max( 2, min( 4, count( $cols ) ) );
		echo '<div class="table-scroll"><table class="spec"><thead><tr>';
		for ( $i = 0; $i < $n; $i++ ) {
			echo '<th scope="col">' . esc_html( $cols[ $i ] ?? '' ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r['c1'] ) . '</td>';
			$vals   = array( $r['c2'], $r['c3'], $r['c4'] );
			$vals   = array_slice( $vals, 0, $n - 1 );
			$filled = array_filter( $vals, 'strlen' );
			if ( 1 === count( $filled ) && '' !== $vals[0] && $n > 2 ) {
				echo '<td colspan="' . ( $n - 1 ) . '">' . esc_html( $vals[0] ) . '</td>';
			} else {
				foreach ( $vals as $v ) {
					echo '<td>' . esc_html( $v ) . '</td>';
				}
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}
	echo '</section>';
}

// Dokumentacija + PDF checklist.
$pdf = ialaw_field( 'checklist_pdf', $id );
if ( ialaw_field( 'dokumenti', $id ) || $pdf ) {
	echo '<section class="entry">';
	echo '<h2>' . esc_html( ialaw_field( 'dokumenti_naslov', $id, ialaw__( 'Potrebna dokumentacija' ) ) ) . '</h2>';
	echo wp_kses_post( ialaw_field( 'dokumenti', $id ) );
	if ( ! empty( $pdf['url'] ) ) {
		echo '<p class="download"><a class="btn ghost" href="' . esc_url( $pdf['url'] ) . '">' . esc_html( ialaw_field( 'checklist_label', $id, 'Preuzmite checklist (PDF)' ) ) . '</a></p>';
	}
	echo '</section>';
}

// Povezane usluge (manual, or children on a hub).
$related = ialaw_field( 'povezane_usluge', $id, array() );
if ( ! $related && $hub === $id ) {
	$related = $family;
}
if ( $related ) {
	echo '<section><h2>' . esc_html( ialaw_field( 'povezane_naslov', $id, ialaw__( 'Povezane usluge' ) ) ) . '</h2><div class="grid">';
	foreach ( $related as $rid ) {
		ialaw_card( $rid );
	}
	echo '</div></section>';
}

// Povezane analize i vodiči (brief 9. 12.): max 3 posts linked to this service; hidden when none.
echo ialaw_service_posts_html( $id ); // phpcs:ignore

// Advokati / kontakt osobe za uslugu (name, title, e-mail, phone, LinkedIn — as on the live site).
$lawyers = ialaw_field( 'advokati', $id, array() );
if ( $lawyers ) {
	$heading = ialaw_field( 'advokati_naslov', $id ) ?: ialaw_t( 'Kontakt osobe', 'Contact persons', 'Ansprechpartner' );
	echo '<section class="contacts"><h2>' . esc_html( $heading ) . '</h2>';
	foreach ( $lawyers as $lid ) {
		ialaw_contact_card( $lid );
	}
	echo '</section>';
}

// FAQ.
echo ialaw_faq_html( $id, 'Česta pitanja: ' . mb_strtolower( get_the_title( $id ) ) ); // phpcs:ignore

// Vodiči na temu.
$guides = ialaw_field( 'vodici', $id, array() );
if ( $guides ) {
	echo '<section><h2>' . esc_html( ialaw_field( 'vodici_naslov', $id, ialaw__( 'Vodiči na temu' ) ) ) . '</h2><p class="inline-links">';
	foreach ( $guides as $gid ) {
		echo '<a href="' . esc_url( get_permalink( $gid ) ) . '">' . esc_html( ialaw_short_label( $gid ) ) . '</a>';
	}
	echo '</p></section>';
}

$main_html = ob_get_clean();
$toc       = array();
$main_html = ialaw_toc_prepare( $main_html, $toc );
$toc       = array_values( array_filter( $toc, fn( $t ) => 2 === $t[0] ) );
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( $h1 ); ?></h1>
		<?php if ( $short ) : ?>
			<p class="lead"><?php echo esc_html( $short ); ?></p>
		<?php endif; ?>
		<div class="actions">
			<a class="cta" href="#upit"><?php echo esc_html( ialaw_field( 'cta_label', $id, ialaw__( 'Zatražite ponudu' ) ) ); ?></a>
			<?php echo ialaw_phone_link(); // phpcs:ignore ?>
		</div>
	</div>
</div>

<div class="wrap cols">
	<main id="main">
		<?php echo ialaw_toc_html( $toc ); // phpcs:ignore ?>
		<?php echo $main_html; // phpcs:ignore ?>
	</main>

	<aside class="side">
		<div class="box" id="upit">
			<p class="h4"><?php echo esc_html( ialaw_field( 'cta_label', $id, ialaw__( 'Zatražite ponudu' ) ) ); ?></p>
			<div class="form"><?php echo ialaw_form( 'forma_upit' ); // phpcs:ignore ?></div>
		</div>

		<?php if ( $family ) : ?>
			<div class="box">
				<p class="h4"><?php echo esc_html( ialaw_short_label( $hub ) ); ?></p>
				<ul>
					<?php foreach ( array_merge( array( $hub ), $family ) as $fid ) : ?>
						<li>
							<?php if ( $fid === $id ) : ?>
								<b><?php echo esc_html( ialaw_short_label( $fid ) ); ?></b>
							<?php else : ?>
								<a href="<?php echo esc_url( get_permalink( $fid ) ); ?>"><?php echo esc_html( ialaw_short_label( $fid ) ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/sidebar-offices' ); ?>
	</aside>
</div>
<?php
get_footer();
