<?php
/**
 * WordPress cleanup per SEO plan #8 / #10:
 * 301 redirects for archives and duplicates, editable redirect map,
 * sitemap per type, security headers, rel=noopener.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Redirect map (Podešavanja sajta > Redirekcije), always 301.
 * ---------------------------------------------------------------------- */
add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group(
		array(
			'key'        => 'group_ialaw_redirects',
			'title'      => 'Redirekcije (301)',
			'location'   => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'ialaw-settings' ) ) ),
			'menu_order' => 50,
			'fields'     => array(
				array(
					'key'          => 'field_ialaw_redirects',
					'name'         => 'redirekcije',
					'label'        => 'Redirekt mapa',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => 'Dodaj redirekciju',
					'instructions' => 'Stari URL (putanja, npr. /stari-slug/) → novi URL. Uvijek 301.',
					'sub_fields'   => array(
						array( 'key' => 'field_ialaw_redirects_od', 'name' => 'od', 'label' => 'Od (putanja)', 'type' => 'text' ),
						array( 'key' => 'field_ialaw_redirects_na', 'name' => 'na', 'label' => 'Na (URL ili putanja)', 'type' => 'text' ),
					),
				),
			),
		)
	);
} );

/**
 * Normalize a path for comparison.
 */
function ialaw_norm_path( $p ) {
	$p = wp_parse_url( $p, PHP_URL_PATH );
	return '/' . trim( rawurldecode( (string) $p ), '/' ) . '/';
}

add_action( 'template_redirect', function () {
	$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$path = ialaw_norm_path( $req );

	// Manual map first.
	$map = function_exists( 'get_field' ) ? (array) get_field( 'redirekcije', 'option' ) : array();
	foreach ( $map as $row ) {
		if ( ! empty( $row['od'] ) && ! empty( $row['na'] ) && ialaw_norm_path( $row['od'] ) === $path ) {
			$to = 0 === strpos( $row['na'], 'http' ) ? $row['na'] : home_url( $row['na'] );
			wp_redirect( $to, 301 ); // phpcs:ignore -- target is admin-defined.
			exit;
		}
	}

	// Duplicate home (BA and EN).
	if ( '/home/' === $path ) {
		wp_safe_redirect( trailingslashit( get_option( 'home' ) ), 301 ); // Untranslated BA home (Polylang may treat /home/ as EN).
		exit;
	}
	if ( '/en/home/' === $path || preg_match( '#^/en/page/[0-9]+/$#', $path ) ) {
		wp_safe_redirect( home_url( '/en/' ), 301 );
		exit;
	}

	// Team moved to /nas-tim/ (structure v2): old /tim/ URLs from the first build.
	if ( preg_match( '#^/tim/(.*)$#', $path, $m ) ) {
		$rest = preg_replace( '#^page/[0-9]+/$#', '', $m[1] );
		wp_safe_redirect( home_url( '/nas-tim/' . $rest ), 301 );
		exit;
	}

	// Author archives (any user, with pagination): 301 to the team index of the language.
	if ( preg_match( '#^/(en/)?author/[^/]+/(page/[0-9]+/)?$#', $path, $m ) || is_author() ) {
		$target = ! empty( $m[1] ) ? home_url( '/en/our-team/' ) : home_url( '/nas-tim/' );
		wp_safe_redirect( $target, 301 );
		exit;
	}

	// EN category archive duplicates the EN news index.
	if ( preg_match( '#^/en/category/focus/#', $path ) ) {
		wp_safe_redirect( home_url( '/en/in-focus/' ), 301 );
		exit;
	}

	// Old pagination format: /u-fokusu/N/ -> /u-fokusu/page/N/ (task N3).
	if ( preg_match( '#^/(u-fokusu|en/in-focus)/([0-9]+)/$#', $path, $m ) ) {
		wp_safe_redirect( home_url( '/' . $m[1] . '/page/' . $m[2] . '/' ), 301 );
		exit;
	}

	// Pages without pagination: /page/N/ on the home page and the team index return 404 (task S10).
	if ( is_paged() && ( is_front_page() || is_post_type_archive( 'advokat' ) ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return;
	}

	// Category archives duplicate the blog index.
	if ( is_category() ) {
		$blog = (int) get_option( 'page_for_posts' );
		wp_safe_redirect( $blog ? get_permalink( $blog ) : home_url( '/' ), 301 );
		exit;
	}

	// Attachment pages: 301 to parent (or file).
	if ( is_attachment() ) {
		$att    = get_queried_object();
		$target = $att->post_parent ? get_permalink( $att->post_parent ) : wp_get_attachment_url( $att->ID );
		wp_safe_redirect( $target, 301 );
		exit;
	}

	// Date archives are not used.
	if ( is_date() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 5 );

// Comments are not used on this site.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

/* -------------------------------------------------------------------------
 * Security headers (SEO plan #10).
 * ---------------------------------------------------------------------- */
add_action( 'send_headers', function () {
	if ( is_admin() ) {
		return;
	}
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	// The production/staging server already sends nosniff (task N2: it was sent twice).
	header_remove( 'X-Powered-By' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}
} );

/* -------------------------------------------------------------------------
 * rel="noopener" on target=_blank links in content.
 * ---------------------------------------------------------------------- */
function ialaw_noopener( $html ) {
	return preg_replace_callback(
		'#<a\s[^>]*target=("|\')_blank\1[^>]*>#i',
		function ( $m ) {
			$tag = $m[0];
			if ( preg_match( '#\srel=("|\')([^"\']*)\1#i', $tag, $r ) ) {
				if ( false === stripos( $r[2], 'noopener' ) ) {
					$tag = str_replace( $r[0], ' rel="' . trim( $r[2] . ' noopener' ) . '"', $tag );
				}
				return $tag;
			}
			return substr( $tag, 0, -1 ) . ' rel="noopener">';
		},
		$html
	);
}
add_filter( 'the_content', 'ialaw_noopener', 99 );
add_filter( 'acf/format_value/type=wysiwyg', 'ialaw_noopener', 99 );

/* -------------------------------------------------------------------------
 * Head cleanup.
 * ---------------------------------------------------------------------- */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

// Images: always lazy + async decoding below the fold (core handles width/height).
add_filter( 'wp_img_tag_add_decoding_attr', fn() => 'async' );

/* -------------------------------------------------------------------------
 * Heading hierarchy: imported articles use H4-H6 as section titles.
 * Shift levels so the highest heading in the content becomes H2 (page H1 is the title).
 * ---------------------------------------------------------------------- */
function ialaw_normalize_headings( $html ) {
	if ( ! preg_match_all( '#<h([2-6])[\s>]#i', $html, $m ) ) {
		return $html;
	}
	// Map used levels to consecutive levels starting at H2 (e.g. h4,h6 -> h2,h3).
	$levels = array_values( array_unique( array_map( 'intval', $m[1] ) ) );
	sort( $levels );
	$map = array();
	foreach ( $levels as $i => $lvl ) {
		$map[ $lvl ] = min( 6, 2 + $i );
	}
	if ( array_keys( $map ) === array_values( $map ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<(/?)h([2-6])([\s>])#i',
		fn( $x ) => '<' . $x[1] . 'h' . $map[ (int) $x[2] ] . $x[3],
		$html
	);
}
add_filter( 'the_content', 'ialaw_normalize_headings', 20 );


/* -------------------------------------------------------------------------
 * Feeds (task S11): comment and per-page feeds 404, the main feed gets X-Robots-Tag: noindex.
 * ---------------------------------------------------------------------- */
remove_action( 'wp_head', 'feed_links', 2 );
add_action( 'template_redirect', function () {
	if ( ! is_feed() ) {
		return;
	}
	$req     = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$is_main = (bool) preg_match( '#^/(en/)?feed/?(\?.*)?$#', $req );
	if ( ! $is_main ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}
	header( 'X-Robots-Tag: noindex, follow', true );
}, 1 );

/* -------------------------------------------------------------------------
 * REST users endpoint is closed for visitors (task N2).
 * ---------------------------------------------------------------------- */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\\d]+)'] );
	}
	return $endpoints;
} );

/* -------------------------------------------------------------------------
 * Contact Form 7 assets only on pages that render a form (task N10).
 * ---------------------------------------------------------------------- */
add_filter( 'wpcf7_load_js', '__return_false' );
add_filter( 'wpcf7_load_css', '__return_false' );
add_filter( 'do_shortcode_tag', function ( $output, $tag ) {
	if ( 'contact-form-7' === $tag && function_exists( 'wpcf7_enqueue_scripts' ) ) {
		wpcf7_enqueue_scripts();
		wpcf7_enqueue_styles();
	}
	return $output;
}, 10, 2 );
