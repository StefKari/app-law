<?php
/**
 * Prefooter (per page type, max 40 links) + footer.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

$ialaw_type = ialaw_page_type();
$ialaw_cols = 'default' !== $ialaw_type ? ialaw_opt( 'prefooter_' . $ialaw_type, array() ) : array();
if ( ! $ialaw_cols ) {
	$ialaw_cols = ialaw_opt( 'prefooter_default', array() );
}
$ialaw_offices = ialaw_offices();
?>
</div><!-- #content -->

<aside class="prefooter" aria-label="Brzi linkovi">
	<div class="wrap grid">
		<?php foreach ( (array) $ialaw_cols as $col ) : ?>
			<div>
				<?php if ( ! empty( $col['naslov'] ) ) : ?>
					<p class="h4"><?php echo esc_html( ialaw__( $col['naslov'] ) ); ?></p>
				<?php endif; ?>
				<ul>
					<?php
					// "Usluge" lists the five areas with the same names as the menu (brief 9. 12.).
					if ( 'Usluge' === ( $col['naslov'] ?? '' ) && ialaw_services_by_role( 'oblast' ) ) {
						foreach ( ialaw_services_by_role( 'oblast' ) as $ialaw_a ) {
							echo '<li><a href="' . esc_url( get_permalink( $ialaw_a ) ) . '">' . esc_html( ialaw_short_label( $ialaw_a ) ) . '</a></li>';
						}
						$col['linkovi'] = array();
					}
					?>
					<?php foreach ( (array) ( $col['linkovi'] ?? array() ) as $row ) : ?>
						<?php $ialaw_l = ialaw_localize_link( $row['link'] ?? null ); // EN/DE: link and title of the translation. ?>
						<?php if ( ! empty( $ialaw_l['url'] ) ) : ?>
							<li><?php echo ialaw_link( $ialaw_l ); // phpcs:ignore ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>

		<div>
			<?php
			// Column heading links to the contact page of the current language (Navigacija v2: Kancelarije → /kontakt/).
			$ialaw_kontakt = get_page_by_path( 'kontakt' );
			$ialaw_kontakt = $ialaw_kontakt && function_exists( 'pll_get_post' ) ? ( pll_get_post( $ialaw_kontakt->ID ) ?: $ialaw_kontakt->ID ) : ( $ialaw_kontakt->ID ?? 0 );
			?>
			<p class="h4"><?php if ( $ialaw_kontakt ) : ?><a href="<?php echo esc_url( get_permalink( $ialaw_kontakt ) ); ?>"><?php endif; ?><?php echo esc_html( ialaw_t( 'Kancelarije', 'Offices', 'Büros' ) ); ?><?php if ( $ialaw_kontakt ) : ?></a><?php endif; ?></p>
			<ul>
				<?php foreach ( $ialaw_offices as $o ) : ?>
					<li><?php echo esc_html( trim( $o['grad'] . ( $o['adresa'] ? ', ' . $o['adresa'] : '' ) ) ); ?></li>
				<?php endforeach; ?>
				<li><?php echo ialaw_phone_link( '' ); // phpcs:ignore ?></li>
				<li><a href="mailto:<?php echo esc_attr( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?>"><?php echo esc_html( ialaw_opt( 'email', 'info@ia-lawfirm.com' ) ); ?></a></li>
			</ul>
			<?php
			// International Desks under their own heading, separate from the offices (brief 9. 12.).
			$desks = array_filter( array_map( 'ialaw_localize_link', wp_list_pluck( (array) ialaw_opt( 'desk_linkovi', array() ), 'link' ) ) );
			if ( $desks ) :
				?>
				<p class="h4 desks-title">International Desks</p>
				<ul>
					<?php foreach ( $desks as $d ) : ?>
						<?php $d['title'] = preg_replace( '/\bdesk\b/', 'Desk', (string) ( $d['title'] ?? '' ) ); // Same spelling as in the menu. ?>
						<li><?php echo ialaw_link( $d ); // phpcs:ignore ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</aside>

<footer class="site">
	<div class="wrap frow">
		<div><?php echo esc_html( ialaw_opt( 'footer_copyright', '© Advokatsko društvo IBRAHIMOVIĆ & CO d.o.o.' ) ); ?></div>
		<?php
		if ( has_nav_menu( 'footer' ) ) {
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => 'nav',
					'container_attr' => array( 'aria-label' => 'Footer' ),
					'depth'          => 1,
				)
			);
		}
		?>
	</div>
</footer>
<script>
// Menu links to a section of the current page: close the mobile menu and the open dropdown.
(function () {
	var nav = document.querySelector('nav.main'), t = document.getElementById('nav-toggle');
	if (!nav || !t) { return; }
	nav.addEventListener('click', function (e) {
		var a = e.target.closest('a[href*="#"]');
		if (!a) { return; }
		t.checked = false;
		a.blur();
		nav.classList.add('is-closed');
		setTimeout(function () { nav.classList.remove('is-closed'); }, 600);
	});
}());
</script>
<?php wp_footer(); ?>
</body>
</html>
