<?php
/**
 * URL structure from the "Struktura sajta" file (v2).
 *
 * Usluga:            /radno-pravo/, /osnivanje-firme/, /osnivanje-firme/doo/   (WP parent = URL parent)
 * Vodič:             /godisnji-odmor/ (root), /ugovori/ugovor-o-radu/ (under a category path)
 *                    or any custom prefix (/investiranje-u-bih/privreda-bih/).
 * Kategorija vodiča: /vodici/slug/ by default, or a custom root path per term (/ugovori/, /plate/).
 * Advokat:           /nas-tim/ime-prezime/ (registered in post-types.php).
 *
 * Resolution order for a request path: page > usluga > guide category > vodič > post.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current language prefix ("" for the default language) — Polylang aware.
 */
function ialaw_lang_prefix_of_path( $path ) {
	if ( function_exists( 'pll_languages_list' ) ) {
		foreach ( (array) pll_languages_list( array( 'fields' => 'slug' ) ) as $slug ) {
			if ( $slug !== pll_default_language() && ( $path === $slug || 0 === strpos( $path, $slug . '/' ) ) ) {
				return $slug;
			}
		}
	}
	return '';
}

/**
 * Custom root path of a guide category ("" when it uses the default /vodici/slug/).
 *
 * @param WP_Term|int $term Term.
 * @return string Path without slashes, e.g. "ugovori".
 */
function ialaw_term_path( $term ) {
	$term = get_term( $term, 'vodic_kategorija' );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$path = trim( (string) get_term_meta( $term->term_id, 'url_putanja', true ), '/ ' );
	return $path;
}

/**
 * URL prefix of a guide (without slashes; "" = root).
 *
 * Field "url_prefiks": empty = automatic (category custom path if it has one, else root),
 * "/" = root, anything else = custom prefix.
 */
function ialaw_guide_prefix( $post_id ) {
	$manual = trim( (string) get_post_meta( $post_id, 'url_prefiks', true ) );
	if ( '/' === $manual ) {
		return '';
	}
	if ( '' !== $manual ) {
		return trim( $manual, '/ ' );
	}
	// Prefix locked at first publication: a later category change does not change the URL.
	if ( metadata_exists( 'post', $post_id, '_ialaw_url_lock' ) ) {
		return trim( (string) get_post_meta( $post_id, '_ialaw_url_lock', true ), '/ ' );
	}
	$terms = get_the_terms( $post_id, 'vodic_kategorija' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return ialaw_term_path( $terms[0] );
	}
	return '';
}

/**
 * Remove CPT bases / apply custom paths in generated permalinks.
 */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'usluga' === $post->post_type ) {
		$link = preg_replace( '#/usluga/#', '/', $link, 1 );
	} elseif ( 'vodic' === $post->post_type && 'publish' === $post->post_status ) {
		$prefix = ialaw_guide_prefix( $post->ID );
		$link   = preg_replace( '#/vodic/' . preg_quote( $post->post_name, '#' ) . '/?$#', '/' . ( $prefix ? $prefix . '/' : '' ) . $post->post_name . '/', $link, 1 );
	}
	return $link;
}, 20, 2 );

add_filter( 'term_link', function ( $link, $term, $taxonomy ) {
	if ( 'vodic_kategorija' === $taxonomy ) {
		$path = ialaw_term_path( $term );
		if ( $path ) {
			$link = preg_replace( '#/vodici/' . preg_quote( $term->slug, '#' ) . '/?$#', '/' . $path . '/', $link, 1 );
		}
	}
	return $link;
}, 20, 3 );

/**
 * Find a guide category by its custom root path.
 */
function ialaw_term_by_path( $path ) {
	$found = get_terms(
		array(
			'taxonomy'   => 'vodic_kategorija',
			'hide_empty' => false,
			'meta_key'   => 'url_putanja',
			'meta_value' => $path,
			'number'     => 1,
			'lang'       => '',
		)
	);
	return ( $found && ! is_wp_error( $found ) ) ? $found[0] : null;
}

/**
 * Resolve request paths to services, guide categories and guides.
 *
 * @param array $vars Parsed query vars.
 * @return array
 */
add_filter( 'request', function ( $vars ) {
	if ( is_admin() ) {
		return $vars;
	}

	$candidate_keys = array( 'pagename', 'name', 'attachment', 'error', 'category_name', 'page', 'paged' );
	if ( ! empty( $vars ) && ! array_intersect( array_keys( $vars ), $candidate_keys ) ) {
		return $vars;
	}

	global $wp;
	$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
	if ( '' === $path || preg_match( '#^(wp-|feed|comments|sitemap)#', $path ) ) {
		return $vars;
	}
	$path = rawurldecode( $path );

	// Strip the language prefix (Polylang adds it back through the lang query var).
	$lang = ialaw_lang_prefix_of_path( $path );
	if ( $lang ) {
		$path = trim( substr( $path, strlen( $lang ) ), '/' );
		if ( '' === $path ) {
			return $vars;
		}
	}
	$extra = $lang ? array( 'lang' => $lang ) : array();

	// Pagination suffix (/page/N/).
	$paged = 0;
	if ( preg_match( '#^(.+)/page/([0-9]+)$#', $path, $pm ) ) {
		$path  = $pm[1];
		$paged = (int) $pm[2];
	}

	// Real pages keep priority.
	if ( ! $paged && get_page_by_path( $path, OBJECT, 'page' ) ) {
		return $vars;
	}

	if ( ! $paged ) {
		$service = get_page_by_path( $path, OBJECT, 'usluga' );
		if ( $service ) {
			return array_merge( array( 'p' => $service->ID, 'post_type' => 'usluga' ), $extra );
		}
	}

	// Guide category with a custom root path (/ugovori/, /plate/page/2/).
	$term = ialaw_term_by_path( $path );
	if ( $term ) {
		$q = array_merge( array( 'vodic_kategorija' => $term->slug ), $extra );
		if ( $paged ) {
			$q['paged'] = $paged;
		}
		return $q;
	}
	if ( $paged ) {
		return $vars;
	}

	// Guide: last segment is the slug, the rest must match its prefix.
	$parts  = explode( '/', $path );
	$slug   = array_pop( $parts );
	$prefix = implode( '/', $parts );
	if ( '' === $prefix && get_page_by_path( $slug, OBJECT, 'post' ) ) {
		return $vars;
	}
	$guides = get_posts(
		array(
			'post_type'      => 'vodic',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'posts_per_page' => 5,
			'lang'           => '',
		)
	);
	foreach ( $guides as $g ) {
		if ( ialaw_guide_prefix( $g->ID ) === $prefix ) {
			return array_merge( array( 'p' => $g->ID, 'post_type' => 'vodic' ), $extra );
		}
	}

	return $vars;
} );

/**
 * Canonical-URL redirects for the custom structures (always one 301 hop).
 */
add_action( 'template_redirect', function () {
	if ( is_singular( array( 'usluga', 'vodic' ) ) || is_tax( 'vodic_kategorija' ) ) {
		$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = '/' . trim( (string) wp_parse_url( $req, PHP_URL_PATH ), '/' ) . '/';
		if ( is_tax() ) {
			$target = get_term_link( get_queried_object() );
			$paged  = (int) get_query_var( 'paged' );
			if ( $paged > 1 ) {
				$target = trailingslashit( $target ) . 'page/' . $paged . '/';
			}
		} else {
			// Drafts/previews have no final URL yet.
			if ( 'publish' !== get_post_status( get_queried_object_id() ) ) {
				return;
			}
			$target = get_permalink( get_queried_object_id() );
		}
		if ( is_string( $target ) && rawurldecode( $path ) !== rawurldecode( (string) wp_parse_url( $target, PHP_URL_PATH ) ) ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
}, 1 );

/**
 * Guides: lock the URL prefix at first publication and remember every earlier path,
 * so an intentional URL change (manual prefix, slug) answers the old address with a 301.
 */
add_action(
	'wp_after_insert_post',
	function ( $post_id, $post ) {
		if ( 'vodic' !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		if ( ! metadata_exists( 'post', $post_id, '_ialaw_url_lock' ) ) {
			update_post_meta( $post_id, '_ialaw_url_lock', '/' . ialaw_guide_prefix( $post_id ) );
		}
		$path = (string) wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH );
		$last = (string) get_post_meta( $post_id, '_ialaw_last_path', true );
		if ( $last && $last !== $path && ! in_array( $last, get_post_meta( $post_id, '_ialaw_old_path' ), true ) ) {
			add_post_meta( $post_id, '_ialaw_old_path', $last );
		}
		delete_post_meta( $post_id, '_ialaw_old_path', $path );
		update_post_meta( $post_id, '_ialaw_last_path', $path );
	},
	20,
	2
);

add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		global $wpdb;
		$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = '/' . trim( (string) wp_parse_url( $req, PHP_URL_PATH ), '/' ) . '/';
		$id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_ialaw_old_path' AND m.meta_value = %s AND p.post_status = 'publish' LIMIT 1", $path ) );
		if ( $id ) {
			wp_safe_redirect( get_permalink( $id ), 301 );
			exit;
		}
	},
	0
);

// WordPress "guessing" redirects send unknown URLs to random content (task V8).
add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
