<?php
/**
 * Sidebar boxes: offices, and International Desks under their own heading (client request 30. 12.).
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

$ialaw_cities = array_filter( wp_list_pluck( ialaw_offices(), 'grad' ) );
$ialaw_desks  = array_filter( array_map( 'ialaw_localize_link', wp_list_pluck( (array) ialaw_opt( 'desk_linkovi', array() ), 'link' ) ) );
?>
<div class="box">
	<p class="h4"><?php echo esc_html( ialaw_t( 'Kancelarije', 'Offices', 'Büros' ) ); ?></p>
	<ul>
		<?php if ( $ialaw_cities ) : ?>
			<li><?php echo esc_html( implode( ' · ', $ialaw_cities ) ); ?></li>
		<?php endif; ?>
		<li><?php echo ialaw_phone_link( '' ); // phpcs:ignore ?></li>
	</ul>
</div>
<?php if ( $ialaw_desks ) : ?>
	<div class="box">
		<p class="h4">International Desks</p>
		<ul>
			<?php foreach ( $ialaw_desks as $d ) : ?>
				<?php $d['title'] = preg_replace( '/\bdesk\b/', 'Desk', (string) ( $d['title'] ?? '' ) ); // Same spelling as in the menu. ?>
				<li><?php echo ialaw_link( $d ); // phpcs:ignore ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>
