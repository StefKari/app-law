<?php
/**
 * Home page (client concept 12/2026): hero, proof bar, areas of work, client testimonials (only when
 * approved ones exist), team band, international desks, U fokusu, contact band.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();

$hid     = (int) get_option( 'page_on_front' ) ?: get_queried_object_id();
$hid     = function_exists( 'pll_get_post' ) ? ( pll_get_post( $hid ) ?: $hid ) : $hid;
$h1      = ialaw_field( 'hero_h1', $hid, get_the_title( $hid ) );
$lead    = ialaw_field( 'hero_lead', $hid );
$areas   = ialaw_services_by_role( 'oblast' );
$members = ialaw_field( 'clanstva', $hid, array() );
$awards  = ialaw_field( 'priznanja', $hid, array() );
$quotes  = array_filter( (array) ialaw_field( 'preporuke', $hid, array() ), fn( $q ) => ! empty( $q['tekst'] ) );
$fokus   = array_slice( array_filter( (array) ialaw_field( 'fokus_clanci', $hid, array() ), fn( $p ) => 'publish' === get_post_status( $p ) ), 0, 3 );
if ( ! $fokus ) {
	$fokus = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 3, 'fields' => 'ids' ) );
}
$fokus_page = (int) get_option( 'page_for_posts' );
$fokus_page = function_exists( 'pll_get_post' ) ? ( pll_get_post( $fokus_page ) ?: $fokus_page ) : $fokus_page;
$german     = ialaw_translated_page( 'odjel-za-poslovanje-sa-njemackom-german-desk' );
$turkish    = ialaw_translated_page( 'odjel-za-poslovanje-sa-turskom' );
$team_url   = home_url( 'en' === ialaw_lang() ? '/en/our-team/' : '/nas-tim/' );
$contact    = ialaw_translated_page( 'kontakt' );
$poster     = content_url( '/uploads/2021/09/puzzle-poster-960.webp' );
$video      = content_url( '/uploads/2021/09/Puzzle-Sub-1.m4v' );
?>
<main id="main" class="home-v2">
	<div class="hero home-hero">
		<div class="wrap">
			<div class="home-hero-text">
				<?php if ( ialaw_field( 'hero_eyebrow', $hid ) ) : ?>
					<p class="eyebrow"><?php echo esc_html( ialaw_field( 'hero_eyebrow', $hid ) ); ?></p>
				<?php endif; ?>
				<h1><?php echo esc_html( $h1 ); ?></h1>
				<?php if ( $lead ) : ?>
					<p class="lead"><?php echo esc_html( $lead ); ?></p>
				<?php endif; ?>
				<div class="actions">
					<a class="cta" href="#oblasti-rada"><?php echo esc_html( ialaw__( 'Naše oblasti rada' ) ); ?> <span aria-hidden="true">↗</span></a>
					<?php if ( $contact ) : ?>
						<a class="btn ghost" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php echo esc_html( ialaw__( 'Kontaktirajte nas' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<figure class="home-hero-media">
				<?php // The puzzle animation of the existing site; loaded only after the page, on larger screens. ?>
				<video muted playsinline preload="none" width="960" height="540" poster="<?php echo esc_url( $poster ); ?>" data-src="<?php echo esc_url( $video ); ?>" aria-hidden="true"></video>
			</figure>
		</div>
	</div>

	<?php
	// Proof bar: confirmed awards/rankings; until IA sends them, the memberships from the live site.
	$proofs = $awards ? $awards : array_map( fn( $m ) => array( 'naziv' => $m['naziv'], 'opis' => '', 'url' => $m['url'] ), (array) $members );
	if ( $proofs ) :
		?>
		<div class="proof-bar">
			<div class="wrap">
				<?php foreach ( $proofs as $pr ) : ?>
					<div class="proof">
						<?php
						$inner = '<b>' . esc_html( $pr['naziv'] ) . '</b>' . ( ! empty( $pr['opis'] ) ? '<span>' . esc_html( $pr['opis'] ) . '</span>' : '' );
						echo ! empty( $pr['url'] ) ? '<a href="' . esc_url( $pr['url'] ) . '" target="_blank" rel="noopener">' . $inner . '</a>' : $inner; // phpcs:ignore
						?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $areas ) : ?>
		<section id="oblasti-rada">
			<div class="wrap">
				<div class="sec-head">
					<div>
						<p class="eyebrow">Expertise</p>
						<h2><?php echo esc_html( ialaw__( 'Oblasti rada' ) ); ?></h2>
					</div>
					<p><?php echo esc_html( ialaw__( 'Pravna podrška kompanijama kroz cijeli poslovni ciklus — od ulaska na tržište do kompleksnih transakcija.' ) ); ?></p>
				</div>
				<div class="grid areas">
					<?php foreach ( array_values( $areas ) as $n => $aid ) : ?>
						<div class="card">
							<p class="card-num"><?php echo esc_html( sprintf( '%02d', $n + 1 ) . ' / ' . ialaw__( 'Oblast rada' ) ); ?></p>
							<h3><a href="<?php echo esc_url( get_permalink( $aid ) ); ?>"><?php echo esc_html( ialaw_short_label( $aid ) ); ?></a></h3>
							<p><?php echo esc_html( ialaw_field( 'kartica_opis', $aid ) ); ?></p>
							<a class="more-link" href="<?php echo esc_url( get_permalink( $aid ) ); ?>" aria-hidden="true" tabindex="-1"><?php echo esc_html( ialaw__( 'Saznajte više' ) ); ?> ↗</a>
						</div>
					<?php endforeach; ?>
					<?php if ( $contact ) : ?>
						<div class="card cta-card">
							<p class="card-num"><?php echo esc_html( ialaw__( 'Razgovor o poslovnom pitanju' ) ); ?></p>
							<h3><?php echo esc_html( ialaw__( 'Potrebna vam je pravna podrška?' ) ); ?></h3>
							<p><?php echo esc_html( ialaw__( 'Razgovarajmo o investiciji, transakciji ili pravnim pitanjima vašeg poslovanja.' ) ); ?></p>
							<a class="more-link" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php echo esc_html( ialaw__( 'Kontaktirajte nas' ) ); ?> ↗</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $quotes ) : ?>
		<section>
			<div class="wrap testimonials">
				<div>
					<p class="eyebrow"><?php echo esc_html( ialaw__( 'Iskustva klijenata' ) ); ?></p>
					<h2><?php echo esc_html( ialaw__( 'Riječi kompanija s kojima sarađujemo.' ) ); ?></h2>
				</div>
				<div>
					<?php foreach ( $quotes as $q ) : ?>
						<blockquote><?php echo esc_html( trim( $q['tekst'] ) ); ?><?php echo $q['autor'] ? '<cite>' . esc_html( $q['autor'] ) . '</cite>' : ''; ?></blockquote>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="team-section">
		<div class="wrap">
			<div class="team-band">
				<div>
					<p class="eyebrow"><?php echo esc_html( ialaw__( 'Naši ljudi' ) ); ?></p>
					<h2><?php echo esc_html( ialaw__( 'Naš tim' ) ); ?></h2>
					<p><?php echo esc_html( ialaw__( 'Upoznajte advokate i pravne savjetnike IA Law Firm.' ) ); ?></p>
				</div>
				<a class="btn ghost" href="<?php echo esc_url( $team_url ); ?>"><?php echo esc_html( ialaw__( 'Upoznajte naš tim' ) ); ?> ↗</a>
			</div>
		</div>
	</section>

	<?php if ( $german || $turkish ) : ?>
		<section class="bg-grey">
			<div class="wrap">
				<p class="eyebrow">International Desks</p>
				<h2><?php echo esc_html( ialaw__( 'Podrška međunarodnom poslovanju' ) ); ?></h2>
				<div class="grid two desks">
					<?php
					$desks = array(
						array( $german, 'German Desk', ialaw__( 'Pravna podrška kompanijama s njemačkog govornog područja pri ulasku na tržište, investiranju i poslovanju u Bosni i Hercegovini.' ), ialaw__( 'Upoznajte German Desk' ) ),
						array( $turkish, 'Turkish Desk', ialaw__( 'Pravna podrška turskim investitorima i kompanijama u poslovnim odnosima i ulaganjima u Bosni i Hercegovini.' ), ialaw__( 'Upoznajte Turkish Desk' ) ),
					);
					foreach ( $desks as $d ) :
						if ( ! $d[0] ) {
							continue;
						}
						?>
						<div class="card desk">
							<h3><?php echo esc_html( $d[1] ); ?></h3>
							<p><?php echo esc_html( $d[2] ); ?></p>
							<a class="more-link" href="<?php echo esc_url( get_permalink( $d[0] ) ); ?>"><?php echo esc_html( $d[3] ); ?> ↗</a>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $fokus ) : ?>
		<section>
			<div class="wrap">
				<div class="sec-head">
					<div>
						<p class="eyebrow">Insights</p>
						<h2><?php echo esc_html( ialaw__( 'U fokusu' ) ); ?></h2>
					</div>
					<p><?php echo esc_html( ialaw__( 'Urednički odabrani stručni tekstovi iz naših oblasti rada.' ) ); ?></p>
				</div>
				<div class="grid">
					<?php
					foreach ( $fokus as $pid ) {
						echo ialaw_post_card( $pid ); // phpcs:ignore
					}
					?>
				</div>
				<p class="more"><a class="btn ghost" href="<?php echo esc_url( get_permalink( $fokus_page ) ); ?>"><?php echo esc_html( ialaw__( 'Sve objave' ) ); ?></a></p>
			</div>
		</section>
	<?php endif; ?>

	<section class="contact-band contact-band-plain" id="kontakt">
		<div class="wrap contact-band-grid">
			<div>
				<p class="eyebrow"><?php echo esc_html( ialaw__( 'Kontakt' ) ); ?></p>
				<h2><?php echo esc_html( ialaw__( 'Razgovarajmo o vašem poslovanju.' ) ); ?></h2>
				<p><?php echo esc_html( ialaw__( 'Investicije, transakcije i kontinuirana pravna podrška kompanijama.' ) ); ?></p>
				<p class="contact-band-meta">
					<?php echo esc_html( implode( ' · ', wp_list_pluck( ialaw_offices(), 'grad' ) ) ); ?><br>
					<?php echo ialaw_phone_link(); // phpcs:ignore ?> · <a href="mailto:<?php echo esc_attr( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?>"><?php echo esc_html( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?></a>
				</p>
			</div>
			<?php if ( $contact ) : ?>
				<a class="cta" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php echo esc_html( ialaw__( 'Kontaktirajte nas' ) ); ?> <span aria-hidden="true">↗</span></a>
			<?php endif; ?>
		</div>
	</section>
</main>
<script>
// Start the puzzle animation after the page has loaded (desktop/tablet only, respects reduced motion).
addEventListener('load', function () {
	var v = document.querySelector('.home-hero-media video');
	if (!v || innerWidth < 768 || matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	setTimeout(function () { v.src = v.dataset.src; v.play().catch(function () {}); }, 600);
});
</script>
<?php
get_footer();
