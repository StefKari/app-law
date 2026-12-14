<?php
/**
 * Contact form + offices + lazy map.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

$ialaw_map = trim( (string) ialaw_opt( 'mapa_embed' ) );
?>
<div class="grid two">
	<div class="form">
		<?php if ( ! empty( $args['text'] ) ) : ?>
			<p><?php echo esc_html( $args['text'] ); ?></p>
		<?php endif; ?>
		<?php echo ialaw_form( 'forma_kontakt' ); // phpcs:ignore ?>
		<?php
		// Privacy policy link, shown once the page is published (brief 9. 12.).
		$ialaw_pp = get_page_by_path( 'politika-privatnosti' );
		$ialaw_pp = $ialaw_pp && function_exists( 'pll_get_post' ) ? ( pll_get_post( $ialaw_pp->ID ) ?: 0 ) : ( $ialaw_pp->ID ?? 0 );
		if ( $ialaw_pp && 'publish' === get_post_status( $ialaw_pp ) ) :
			?>
			<p class="privacy-note"><a href="<?php echo esc_url( get_permalink( $ialaw_pp ) ); ?>"><?php echo esc_html( ialaw__( 'Politika privatnosti' ) ); ?></a></p>
		<?php endif; ?>
	</div>
	<div class="offices">
		<?php foreach ( ialaw_offices() as $o ) : ?>
			<p>
				<b><?php echo esc_html( $o['grad'] ); ?></b><?php echo ! empty( $o['sjediste'] ) ? ' (' . ialaw_t( 'sjedište', 'head office', 'Hauptsitz' ) . ')' : ''; ?><br>
				<?php echo esc_html( trim( $o['adresa'] . ( $o['postanski_broj'] ? ', ' . $o['postanski_broj'] . ' ' . $o['grad'] : '' ) ) ); ?>
				<?php if ( ! empty( $o['email'] ) ) : ?>
					<br><a href="mailto:<?php echo esc_attr( $o['email'] ); ?>"><?php echo esc_html( $o['email'] ); ?></a>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
		<p>
			<?php echo ialaw_phone_link(); // phpcs:ignore ?><br>
			<a href="mailto:<?php echo esc_attr( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?>"><?php echo esc_html( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?></a>
		</p>
		<?php if ( $ialaw_map ) : ?>
			<div class="map"><iframe src="<?php echo esc_url( $ialaw_map ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Mapa kancelarija"></iframe></div>
		<?php endif; ?>
	</div>
</div>
