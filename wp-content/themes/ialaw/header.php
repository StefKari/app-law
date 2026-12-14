<?php
/**
 * Site header: one SSR menu, CSS-only mobile toggle.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php echo esc_html( ialaw_t( 'Preskoči na sadržaj', 'Skip to content', 'Zum Inhalt springen' ) ); ?></a>
<header class="site">
	<div class="wrap topbar">
		<a class="logo" href="<?php echo esc_url( ialaw_home_url() ); ?>">
			<img src="<?php echo esc_url( ialaw_logo_url() ); ?>" alt="<?php echo esc_attr( ialaw_opt( 'logo_alt', 'IA Law Firm - Advokatsko društvo Ibrahimović & Co' ) ); ?>" width="286" height="40">
		</a>

		<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">
		<nav class="main" aria-label="<?php echo esc_attr( ialaw_t( 'Glavni meni', 'Main menu', 'Hauptmenü' ) ); ?>">
			<?php
			// Mobile: the language switcher sits at the top of the menu (tasks R6, R17), visible without scrolling.
			echo '<div class="lang-mobile">' . ialaw_language_switcher() . '</div>'; // phpcs:ignore -- escaped in the function.
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'items_wrap'     => '<ul>%3$s</ul>',
						'walker'         => new Ialaw_Menu_Walker(),
						'depth'          => 3,
					)
				);
			}
			?>
		</nav>

		<div class="head-actions">
			<?php
			echo ialaw_phone_link(); // phpcs:ignore
			echo ialaw_language_switcher(); // phpcs:ignore -- escaped in the function.
			$cta = ialaw_opt( 'header_cta_link' );
			if ( ! empty( $cta['url'] ) ) {
				echo ialaw_link( array_merge( $cta, array( 'title' => ialaw_opt( 'header_cta_label', $cta['title'] ) ) ), 'cta small' ); // phpcs:ignore
			}
			?>
			<label for="nav-toggle" class="nav-toggle-label"><span></span><?php echo esc_html( ialaw_t( 'Meni', 'Menu', 'Menü' ) ); ?></label>
		</div>
	</div>
</header>
<div id="content">
