<?php
/**
 * Theme supports, menus, assets.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'ialaw', IALAW_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );

	// Portrait 600x600 (SEO plan #10), card thumbnails.
	add_image_size( 'ialaw-portrait', 600, 600, array( 'center', 'top' ) );
	add_image_size( 'ialaw-card', 480, 320, true );

	register_nav_menus(
		array(
			'primary' => 'Glavni meni (header)',
			'footer'  => 'Footer (pravne stranice, desk-ovi, mreže)',
		)
	);
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ialaw', get_stylesheet_uri(), array(), filemtime( IALAW_DIR . '/style.css' ) );

	// No front-end JS is needed: menu, mobile nav, FAQ and TOC are pure HTML/CSS.
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}, 20 );

// Contact Form 7 assets are loaded on demand (inc/cleanup.php).
add_filter( 'wpcf7_autop_or_not', '__return_false' );

// Classic editor experience for CPTs with structured ACF content.
add_filter( 'use_block_editor_for_post_type', function ( $use, $post_type ) {
	return in_array( $post_type, array( 'usluga', 'vodic', 'advokat', 'page', 'post' ), true ) ? false : $use;
}, 10, 2 );

// Excerpt length for cards.
add_filter( 'excerpt_length', fn() => 26 );
add_filter( 'excerpt_more', fn() => '…' );

/* -------------------------------------------------------------------------
 * Images (task N1): sub-sizes as WebP, sensible quality, capped originals.
 * ---------------------------------------------------------------------- */
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp'; // PNG stays PNG (palette PNGs cannot be converted by GD).
	return $formats;
} );
add_filter( 'wp_editor_set_quality', fn() => 78 );
add_filter( 'big_image_size_threshold', fn() => 1920 );

/**
 * Content images: point <img class="wp-image-ID"> to the current "large" size so
 * core adds srcset/sizes (originals and stale JPEG sizes are never served).
 */
add_filter( 'the_content', function ( $html ) {
	return preg_replace_callback(
		'#<img\b[^>]*>#i',
		function ( $m ) {
			$tag = $m[0];
			if ( ! preg_match( '#wp-image-([0-9]+)#', $tag, $id ) ) {
				return $tag;
			}
			$src = wp_get_attachment_image_src( (int) $id[1], 'large' );
			if ( ! $src ) {
				return $tag;
			}
			$tag = preg_replace( '#\ssrc="[^"]*"#', ' src="' . esc_url( $src[0] ) . '"', $tag );
			$tag = preg_replace( '#\s(width|height|srcset|sizes)="[^"]*"#', '', $tag );
			return str_replace( '<img ', '<img width="' . (int) $src[1] . '" height="' . (int) $src[2] . '" ', $tag );
		},
		$html
	);
}, 9 );
