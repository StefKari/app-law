<?php
/**
 * Stranica advokata (wireframe: advokat.html).
 * Name = H1, title/contact as paragraph, biography, areas, author's guides, qualifications.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$id      = get_the_ID();
$titula  = ialaw_field( 'titula', $id );
$oblasti = array_filter( wp_list_pluck( (array) ialaw_field( 'oblasti', $id, array() ), 'naziv' ) );
$email   = ialaw_field( 'email', $id );
$tel     = ialaw_field( 'telefon', $id );
$li      = ialaw_field( 'linkedin', $id );
$guides  = get_posts(
	array(
		'post_type'      => 'vodic',
		'posts_per_page' => 20,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'autor', 'value' => $id ) ),
	)
);
$meta_bits = array_filter( array( ialaw_field( 'komora', $id ), ialaw_field( 'kancelarija', $id ), ialaw_field( 'jezici', $id ) ? 'Jezici: ' . ialaw_field( 'jezici', $id ) : '' ) );
?>
<?php ialaw_breadcrumb_html(); ?>
<div class="hero">
	<div class="wrap hero-person">
		<div>
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'ialaw-portrait', array( 'alt' => get_the_title() . ( $titula ? ', ' . $titula : '' ), 'loading' => 'eager', 'fetchpriority' => 'high' ) );
			}
			?>
		</div>
		<div>
			<h1><?php the_title(); ?></h1>
			<p class="lead meta"><b><?php echo esc_html( $titula ); ?></b><?php echo $meta_bits ? ' · ' . esc_html( implode( ' · ', $meta_bits ) ) : ''; ?></p>
			<?php if ( $oblasti ) : ?>
				<p><?php foreach ( $oblasti as $o ) { echo '<span class="pill">' . esc_html( $o ) . '</span>'; } ?></p>
			<?php endif; ?>
			<p class="actions">
				<?php if ( $email ) : ?>
					<a class="cta" href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
				<?php endif; ?>
				<?php if ( $tel ) : ?>
					<?php echo ialaw_phone_link( 'phone', $tel ); // phpcs:ignore ?>
				<?php endif; ?>
				<?php if ( $li ) : ?>
					<a class="btn ghost" href="<?php echo esc_url( $li ); ?>" target="_blank" rel="noopener">LinkedIn</a>
				<?php endif; ?>
			</p>
		</div>
	</div>
</div>

<div class="wrap cols">
	<main id="main">
		<?php if ( trim( get_the_content() ) ) : ?>
			<section class="entry">
				<h2><?php echo esc_html( ialaw_t( 'Biografija', 'Biography', 'Biografie' ) ); ?></h2>
				<?php the_content(); ?>
			</section>
		<?php endif; ?>

		<?php
		$services = ialaw_field( 'usluge', $id, array() );
		if ( ! $services ) {
			// Fallback: services that list this person under "Advokati za uslugu".
			$services = get_posts(
				array(
					'post_type'      => 'usluga',
					'posts_per_page' => 12,
					'fields'         => 'ids',
					'meta_query'     => array( array( 'key' => 'advokati', 'value' => '"' . $id . '"', 'compare' => 'LIKE' ) ),
				)
			);
		}
		if ( $services ) :
			?>
			<section>
				<h2><?php echo esc_html( ialaw_t( 'Oblasti rada', 'Practice areas', 'Tätigkeitsbereiche' ) ); ?></h2>
				<div class="grid"><?php foreach ( $services as $sid ) { ialaw_card( $sid, '' ); } ?></div>
			</section>
		<?php endif; ?>

		<?php if ( $guides ) : ?>
			<section>
				<h2><?php echo esc_html( ialaw_t( 'Vodiči i članci autora', 'Guides and articles by the author', 'Ratgeber und Artikel' ) ); ?></h2>
				<div class="list-articles">
					<?php foreach ( $guides as $gid ) : $t = ialaw_primary_term( $gid ); ?>
						<article class="no-thumb"><div>
							<h3><a href="<?php echo esc_url( get_permalink( $gid ) ); ?>"><?php echo esc_html( ialaw_h1( $gid ) ); ?></a></h3>
							<?php if ( $t ) : ?><small><?php echo esc_html( $t->name ); ?></small><?php endif; ?>
						</div></article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$kv = array_filter( wp_list_pluck( (array) ialaw_field( 'kvalifikacije', $id, array() ), 'stavka' ) );
		if ( $kv ) :
			?>
			<section class="entry">
				<h2><?php echo esc_html( ialaw_t( 'Obrazovanje, članstva i priznanja', 'Education, memberships and recognitions', 'Ausbildung, Mitgliedschaften und Auszeichnungen' ) ); ?></h2>
				<ul><?php foreach ( $kv as $k ) { echo '<li>' . esc_html( $k ) . '</li>'; } ?></ul>
			</section>
		<?php endif; ?>
	</main>

	<aside class="side">
		<div class="box">
			<p class="h4"><?php echo esc_html( ialaw__( 'Zakažite konsultaciju' ) ); ?></p>
			<div class="form"><?php echo ialaw_form( 'forma_konsultacija' ); // phpcs:ignore ?></div>
		</div>
		<div class="box">
			<p class="h4"><?php echo esc_html( ialaw__( 'Tim' ) ); ?></p>
			<ul>
				<?php foreach ( ialaw_team() as $pid ) : ?>
					<li><?php echo $pid === $id ? '<b>' . esc_html( get_the_title( $pid ) ) . '</b>' : '<a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a>'; ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</aside>
</div>
<?php
get_footer();
