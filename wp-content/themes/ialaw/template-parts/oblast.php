<?php
/**
 * Area page layout (client concept 12/2026): hero with a steps box, support cards,
 * IA approach band, related services and guides, related articles, FAQ, contact band with the form.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

$id      = get_the_ID();
$h1      = ialaw_h1( $id );
$lead    = ialaw_field( 'kratki_odgovor', $id );
$steps   = array_filter( array_map( 'trim', explode( "\n", (string) ialaw_field( 'o_koraci', $id ) ) ) );
$support = ialaw_field( 'o_podrska', $id, array() );
$deeper  = ialaw_field( 'o_dublje', $id, array() );
$faq     = ialaw_field( 'faq', $id, array() );
$contact = ialaw_translated_page( 'kontakt' );

ialaw_breadcrumb_html();
?>
<main id="main" class="area-page">
	<div class="hero area-hero">
		<div class="wrap area-hero-grid">
			<div>
				<?php if ( ialaw_field( 'o_eyebrow', $id ) ) : ?>
					<p class="eyebrow"><?php echo esc_html( ialaw_field( 'o_eyebrow', $id ) ); ?></p>
				<?php endif; ?>
				<h1><?php echo esc_html( $h1 ); ?></h1>
				<?php if ( $lead ) : ?>
					<p class="lead"><?php echo esc_html( $lead ); ?></p>
				<?php endif; ?>
				<div class="actions">
					<a class="cta" href="#nasa-podrska"><?php echo esc_html( ialaw__( 'Pogledajte naše usluge' ) ); ?> <span aria-hidden="true">↗</span></a>
					<a class="btn ghost" href="#upit"><?php echo esc_html( ialaw__( 'Razgovarajmo o vašem pitanju' ) ); ?></a>
				</div>
			</div>
			<?php if ( $steps ) : ?>
				<div class="steps-box">
					<p class="eyebrow"><?php echo esc_html( ialaw__( 'Povezujemo poslovne i pravne odluke' ) ); ?></p>
					<p class="steps-title"><?php echo esc_html( ialaw_field( 'o_koraci_naslov', $id ) ); ?></p>
					<ol>
						<?php foreach ( $steps as $s ) : ?>
							<li><?php echo esc_html( $s ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $support ) : ?>
		<section id="nasa-podrska">
			<div class="wrap">
				<div class="sec-head">
					<div>
						<p class="eyebrow"><?php echo esc_html( ialaw__( 'Naša podrška' ) ); ?></p>
						<h2><?php echo esc_html( ialaw_field( 'o_podrska_naslov', $id ) ); ?></h2>
					</div>
					<?php if ( ialaw_field( 'o_podrska_uvod', $id ) ) : ?>
						<p><?php echo esc_html( ialaw_field( 'o_podrska_uvod', $id ) ); ?></p>
					<?php endif; ?>
				</div>
				<div class="grid two support-grid">
					<?php foreach ( $support as $n => $row ) : ?>
						<div class="card"<?php echo ! empty( $row['sidro'] ) ? ' id="' . esc_attr( sanitize_title( $row['sidro'] ) ) . '"' : ''; ?>>
							<p class="card-num"><?php echo esc_html( sprintf( '%02d', $n + 1 ) . ' / ' . ialaw__( 'Područje savjetovanja' ) ); ?></p>
							<h3><?php echo esc_html( $row['ime'] ); ?></h3>
							<p><?php echo esc_html( $row['opis'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="approach">
					<div>
						<p class="eyebrow"><?php echo esc_html( 'IA approach' ); ?></p>
						<p class="approach-title"><?php echo esc_html( ialaw_field( 'o_pristup_naslov', $id ) ?: ialaw__( 'Pravno savjetovanje koje prati poslovnu odluku.' ) ); ?></p>
					</div>
					<p><?php echo esc_html( ialaw_field( 'o_pristup_tekst', $id ) ?: ialaw__( 'Relevantna dokumentacija, poslovni rizik, regulatorni zahtjevi i realizacija projekta sagledavaju se kao povezane cjeline. Svaka usluga se prilagođava činjenicama i nadležnoj jurisdikciji.' ) ); ?></p>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $deeper ) : ?>
		<section class="bg-grey" id="povezane-usluge">
			<div class="wrap">
				<div class="sec-head">
					<div>
						<p class="eyebrow"><?php echo esc_html( ialaw__( 'Dublje u temu' ) ); ?></p>
						<h2><?php echo esc_html( ialaw_field( 'o_dublje_naslov', $id ) ?: ialaw__( 'Povezane usluge i vodiči' ) ); ?></h2>
					</div>
					<?php if ( ialaw_field( 'o_dublje_uvod', $id ) ) : ?>
						<p><?php echo esc_html( ialaw_field( 'o_dublje_uvod', $id ) ); ?></p>
					<?php endif; ?>
				</div>
				<div class="grid deeper-grid">
					<?php
					foreach ( $deeper as $row ) :
						$target = ialaw_published_path_id( (string) ( $row['url'] ?? '' ) );
						?>
						<div class="card<?php echo $target ? '' : ' is-planned'; ?>">
							<p class="card-num"><?php echo esc_html( ialaw__( 'Povezana usluga' ) ); ?></p>
							<h3>
								<?php if ( $target ) : ?>
									<a href="<?php echo esc_url( get_permalink( $target ) ); ?>"><?php echo esc_html( $row['naziv'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $row['naziv'] ); ?>
								<?php endif; ?>
							</h3>
							<?php if ( $target ) : ?>
								<span class="more-link" aria-hidden="true"><?php echo esc_html( ialaw__( 'Pogledajte stranicu' ) ); ?> ↗</span>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Related articles inside the page container (the helper renders a bare section).
	$related = ialaw_service_posts_html( $id );
	if ( $related ) {
		echo str_replace( array( '<section class="related-posts">', '</section>' ), array( '<section class="related-posts"><div class="wrap">', '</div></section>' ), $related ); // phpcs:ignore
	}
	?>

	<?php if ( $faq ) : ?>
		<section id="faq" class="faq area-faq">
			<div class="wrap area-faq-grid">
				<div>
					<p class="eyebrow"><?php echo esc_html( ialaw__( 'Praktična pitanja' ) ); ?></p>
					<h2><?php echo esc_html( ialaw_field( 'faq_naslov', $id ) ?: ialaw__( 'Šta klijenti najčešće žele razjasniti?' ) ); ?></h2>
				</div>
				<div>
					<?php foreach ( $faq as $row ) : ?>
						<details><summary><?php echo esc_html( $row['pitanje'] ); ?></summary><div class="faq-a"><?php echo wp_kses_post( $row['odgovor'] ); ?></div></details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="contact-band" id="upit">
		<div class="wrap contact-band-grid">
			<div>
				<p class="eyebrow"><?php echo esc_html( ialaw__( 'Kontakt' ) ); ?></p>
				<h2><?php echo esc_html( ialaw__( 'Razgovarajmo o vašem poslovanju.' ) ); ?></h2>
				<p><?php echo esc_html( ialaw__( 'Investicije, transakcije i kontinuirana pravna podrška kompanijama.' ) ); ?></p>
				<p class="contact-band-meta">
					<?php echo ialaw_phone_link(); // phpcs:ignore ?><br>
					<a href="mailto:<?php echo esc_attr( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?>"><?php echo esc_html( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?></a>
				</p>
				<?php if ( $contact ) : ?>
					<a class="cta" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php echo esc_html( ialaw__( 'Kontaktirajte nas' ) ); ?> <span aria-hidden="true">↗</span></a>
				<?php endif; ?>
			</div>
			<div class="form contact-band-form"><?php echo ialaw_form( 'forma_upit' ); // phpcs:ignore ?></div>
		</div>
	</section>
</main>
