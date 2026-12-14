<?php
/**
 * Sidebar box: offices + desks.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

$ialaw_cities = array_filter( wp_list_pluck( ialaw_offices(), 'grad' ) );
$ialaw_desks  = array_filter( array_map( 'ialaw_localize_link', wp_list_pluck( (array) ialaw_opt( 'desk_linkovi', array() ), 'link' ) ) );
if ( ! $ialaw_cities && ! $ialaw_desks ) {
	return;
}
?>
<div class="box">
	<p class="h4"><?php echo esc_html( ialaw_t( 'Kancelarije', 'Offices', 'Büros' ) ); ?></p>
	<ul>
		<?php if ( $ialaw_cities ) : ?>
			<li><?php echo esc_html( implode( ' · ', $ialaw_cities ) ); ?></li>
		<?php endif; ?>
		<?php if ( $ialaw_desks ) : ?>
			<li class="inline-links"><?php foreach ( $ialaw_desks as $d ) { echo ialaw_link( $d ); } // phpcs:ignore ?></li>
		<?php endif; ?>
		<li><?php echo ialaw_phone_link( '' ); // phpcs:ignore ?></li>
	</ul>
</div>
