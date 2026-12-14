<?php
/**
 * XML sitemap per page type and language (task K3, SEO plan #8).
 *
 * /sitemap.xml                 index
 * /sitemap-{type}-{lang}.xml   usluge | vodici | kategorije | tim | novosti | ostalo  ×  bs | en | de
 *
 * Only indexable, self-canonical URLs: no noindex items, redirects, pagination,
 * archives of authors/categories/tags, PDFs or parameters.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

// Core sitemaps are replaced by this implementation.
add_filter( 'wp_sitemaps_enabled', '__return_false' );

add_action( 'init', function () {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?ialaw_sitemap=index', 'top' );
	add_rewrite_rule( '^sitemap-([a-z]+)-([a-z]{2})\.xml$', 'index.php?ialaw_sitemap=$matches[1]&ialaw_sm_lang=$matches[2]', 'top' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'ialaw_sitemap';
	$vars[] = 'ialaw_sm_lang';
	return $vars;
} );

/**
 * Sitemap languages (Polylang languages, or bs only).
 */
function ialaw_sitemap_langs() {
	if ( function_exists( 'pll_languages_list' ) ) {
		$langs = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		return $langs ?: array( 'bs' );
	}
	return array( 'bs' );
}

/**
 * Whether a post is indexable and self-canonical.
 */
function ialaw_sitemap_post_ok( $id ) {
	if ( post_password_required( $id ) || 'publish' !== get_post_status( $id ) ) {
		return false;
	}
	if ( get_post_meta( $id, 'seo_noindex', true ) ) {
		return false;
	}
	$canonical = (string) get_post_meta( $id, 'seo_canonical', true );
	return '' === $canonical || untrailingslashit( $canonical ) === untrailingslashit( get_permalink( $id ) );
}

/**
 * URL entries for one sitemap group.
 *
 * @return array List of [loc, lastmod].
 */
function ialaw_sitemap_entries( $group, $lang ) {
	$entries = array();
	$lang_q  = function_exists( 'pll_languages_list' ) ? array( 'lang' => $lang ) : array();

	$posts = function ( $type, $extra = array() ) use ( $lang_q ) {
		return get_posts(
			array_merge(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'posts_per_page'   => -1,
					'orderby'          => 'modified',
					'order'            => 'DESC',
					'suppress_filters' => false,
				),
				$lang_q,
				$extra
			)
		);
	};
	$add = function ( $p ) use ( &$entries ) {
		if ( ialaw_sitemap_post_ok( $p->ID ) ) {
			$entries[] = array( get_permalink( $p ), get_post_modified_time( 'c', true, $p ) );
		}
	};

	switch ( $group ) {
		case 'usluge':
			array_map( $add, $posts( 'usluga' ) );
			break;

		case 'vodici':
			array_map( $add, $posts( 'vodic' ) );
			if ( $entries ) { // Archive only while real guides exist (brief 9. 12.).
				$archive = get_post_type_archive_link( 'vodic' );
				if ( $archive && 'bs' === $lang ) {
					array_unshift( $entries, array( $archive, '' ) );
				}
			}
			break;

		case 'kategorije':
			$terms = get_terms( array_merge( array( 'taxonomy' => 'vodic_kategorija', 'hide_empty' => false ), $lang_q ) );
			foreach ( (array) $terms as $t ) {
				if ( $t instanceof WP_Term ) {
					$entries[] = array( get_term_link( $t ), '' );
				}
			}
			break;

		case 'tim':
			$archive = get_post_type_archive_link( 'advokat' );
			if ( function_exists( 'ialaw_team_archive_url' ) ) {
				$archive = ialaw_team_archive_url( $lang );
			}
			$team = $posts( 'advokat', array( 'orderby' => 'menu_order', 'order' => 'ASC' ) );
			if ( $team && $archive ) {
				$entries[] = array( $archive, '' );
			}
			array_map( $add, $team );
			break;

		case 'novosti':
			// Type pages of U fokusu (real, indexable pages), then the posts.
			if ( function_exists( 'ialaw_vrste' ) && ialaw_fokus_page_id( $lang ) && ( ! function_exists( 'pll_get_post_language' ) || pll_get_post_language( ialaw_fokus_page_id( $lang ) ) === $lang ) ) {
				foreach ( array_keys( ialaw_vrste() ) as $v ) {
					if ( ialaw_fokus_count_lang( $v, '', $lang ) ) {
						$entries[] = array( ialaw_fokus_url( $v, '', $lang ), '' );
					}
				}
			}
			array_map( $add, $posts( 'post' ) );
			break;

		case 'ostalo':
			$front = (int) get_option( 'page_on_front' );
			$blog  = (int) get_option( 'page_for_posts' );
			foreach ( $posts( 'page', array( 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $p ) {
				if ( function_exists( 'pll_get_post' ) ) {
					// Front page and posts page of every language.
					if ( pll_get_post( $front, $lang ) === $p->ID ) {
						if ( ialaw_sitemap_post_ok( $p->ID ) ) {
							array_unshift( $entries, array( function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' ), get_post_modified_time( 'c', true, $p ) ) );
						}
						continue;
					}
				} elseif ( $p->ID === $front ) {
					array_unshift( $entries, array( home_url( '/' ), get_post_modified_time( 'c', true, $p ) ) );
					continue;
				}
				$add( $p );
			}
			break;
	}

	// Remove duplicates and URLs with parameters.
	$seen = array();
	return array_values(
		array_filter(
			$entries,
			function ( $e ) use ( &$seen ) {
				if ( ! is_string( $e[0] ) || false !== strpos( $e[0], '?' ) || isset( $seen[ $e[0] ] ) ) {
					return false;
				}
				$seen[ $e[0] ] = true;
				return true;
			}
		)
	);
}

/**
 * Sitemap groups in output order.
 */
function ialaw_sitemap_groups() {
	return array( 'usluge', 'vodici', 'kategorije', 'tim', 'novosti', 'ostalo' );
}

add_action( 'template_redirect', function () {
	$req = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( in_array( $req, array( '/wp-sitemap.xml', '/sitemap_index.xml' ), true ) ) {
		wp_safe_redirect( home_url( '/sitemap.xml' ), 301 );
		exit;
	}

	$which = get_query_var( 'ialaw_sitemap' );
	if ( ! $which ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow', true );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

	if ( 'index' === $which ) {
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( ialaw_sitemap_langs() as $lang ) {
			foreach ( ialaw_sitemap_groups() as $group ) {
				$entries = ialaw_sitemap_entries( $group, $lang );
				if ( ! $entries ) {
					continue;
				}
				$last = max( array_map( fn( $e ) => (string) $e[1], $entries ) );
				echo "\t<sitemap><loc>" . esc_url( home_url( "/sitemap-{$group}-{$lang}.xml" ) ) . '</loc>' . ( $last ? '<lastmod>' . esc_html( $last ) . '</lastmod>' : '' ) . "</sitemap>\n";
			}
		}
		echo '</sitemapindex>';
		exit;
	}

	$lang = (string) get_query_var( 'ialaw_sm_lang' );
	if ( ! in_array( $which, ialaw_sitemap_groups(), true ) || ! in_array( $lang, ialaw_sitemap_langs(), true ) ) {
		status_header( 404 );
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
		exit;
	}
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( ialaw_sitemap_entries( $which, $lang ) as $e ) {
		echo "\t<url><loc>" . esc_url( $e[0] ) . '</loc>' . ( $e[1] ? '<lastmod>' . esc_html( $e[1] ) . '</lastmod>' : '' ) . "</url>\n";
	}
	echo '</urlset>';
	exit;
}, 0 );

// Sitemap index in robots.txt.
add_filter( 'robots_txt', function ( $output, $public ) {
	if ( false === strpos( $output, 'Sitemap:' ) ) {
		$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
	}
	return $output;
}, 20, 2 );

// No canonical redirect for sitemap URLs (would add a trailing slash).
add_filter( 'redirect_canonical', function ( $redirect ) {
	return get_query_var( 'ialaw_sitemap' ) ? false : $redirect;
} );
