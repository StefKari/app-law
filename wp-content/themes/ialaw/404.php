<?php
/**
 * 404.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="hero">
	<div class="wrap">
		<h1><?php echo esc_html( ialaw__( 'Stranica nije pronađena' ) ); ?></h1>
		<p class="lead"><?php echo esc_html( ialaw__( 'Stranica koju tražite ne postoji ili je premještena.' ) ); ?></p>
		<div class="actions">
			<a class="cta" href="<?php echo esc_url( ialaw_home_url() ); ?>"><?php echo esc_html( ialaw__( 'Početna' ) ); ?></a>
			<a class="btn ghost" href="<?php echo esc_url( get_post_type_archive_link( 'vodic' ) ); ?>"><?php echo esc_html( ialaw__( 'Vodiči' ) ); ?></a>
		</div>
	</div>
</div>
<?php
get_footer();
