<?php
/**
 * SEO head output: title, meta description, robots, canonical, Open Graph.
 * (SEO plan #3 and #8; no SEO plugin is required.)
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plain text: decode entities, strip tags with a space so words never merge.
 */
function ialaw_plain( $html ) {
	$text = preg_replace( '#<[^>]+>#', ' ', (string) $html );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Build a title from an H1 using the plan's rule (task S9):
 * H1 + " | Brand" (14 chars) only when the H1 has at most 46 characters,
 * counted on the decoded text, so an automatic title never exceeds 60.
 */
function ialaw_title_from_h1( $h1 ) {
	$h1    = ialaw_plain( $h1 );
	$brand = ialaw_opt( 'seo_brand', 'IA Law Firm' );
	if ( mb_strlen( $h1 . ' | ' . $brand ) > 60 ) {
		return $h1;
	}
	return $h1 . ' | ' . $brand;
}

/**
 * Meta description from free text: whole sentences up to 155 characters (task V13).
 * Never ends with an ellipsis; a single over-long sentence is cut at a word boundary.
 */
function ialaw_md_from_text( $html, $max = 155 ) {
	$text = ialaw_plain( $html );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$sentences = ialaw_split_sentences( $text );
	$out       = '';
	foreach ( $sentences as $sent ) {
		$cand = '' === $out ? $sent : $out . ' ' . $sent;
		if ( mb_strlen( $cand ) > $max ) {
			// Too short so far (task R5): fill up to the limit with the next sentence, cut at a word.
			if ( mb_strlen( $out ) < 70 ) {
				$cut = mb_substr( $cand, 0, $max );
				$pos = mb_strrpos( $cut, ' ' );
				$out = rtrim( $pos ? mb_substr( $cut, 0, $pos ) : $cut, ' ,;:–-' );
				// Task R15: a word cut must not end on a number or abbreviation with a period ("10.03.2022.", "No.").
				$stop = array( 'i', 'u', 'na', 'za', 'sa', 's', 'o', 'od', 'do', 'je', 'se', 'te', 'ili', 'a', 'an', 'the', 'to', 'of', 'and', 'in', 'on', 'for', 'or', 'by', 'with', 'und', 'der', 'die', 'das' );
				while ( preg_match( '/\s(\S+)$/u', $out, $m ) && ( ialaw_is_inner_period( $m[1] ) || in_array( mb_strtolower( $m[1] ), $stop, true ) ) ) {
					$out = rtrim( mb_substr( $out, 0, mb_strlen( $out ) - mb_strlen( $m[1] ) ), ' ,;:–-' );
				}
			}
			break;
		}
		$out = $cand;
	}
	return $out;
}

/**
 * Abbreviations whose trailing period does not end a sentence.
 *
 * @return string[]
 */
function ialaw_md_abbreviations() {
	return array( 'd.o.o', 'o.d', 'br', 'broj', 'čl', 'tzv', 'npr', 'tj', 'dr', 'mr', 'sl', 'st', 'str', 'god', 'gđa', 'g', 'prof', 'ul', 'tel', 'ca', 'cca', 'vs', 'resp', 'no', 'art', 'para', 'etc', 'e.g', 'i.e' );
}

/**
 * Whether a word starts with a month name (BA/EN/DE, any case or grammatical form).
 */
function ialaw_is_month( $word ) {
	return (bool) preg_match( '/^(januar|februar|mart|april|maj|jun|jul|august|avgust|septemb|oktob|novemb|decemb|january|february|march|may|june|july|october|december|jänner|märz|juni|juli|dezember)/iu', $word );
}

/**
 * Whether a token ends with a period that does not end a sentence (number, date or abbreviation).
 */
function ialaw_is_inner_period( $token ) {
	$low = mb_strtolower( $token );
	return (bool) preg_match( '/^\(?[0-9][0-9.\/]*\.$/u', $low ) || ( '.' === mb_substr( $low, -1 ) && in_array( rtrim( $low, '.' ), ialaw_md_abbreviations(), true ) );
}

/**
 * Split text into sentences. A period after a number (dates, ordinals, "čl. 5.")
 * or after a common abbreviation/initial does not end a sentence.
 *
 * @return string[]
 */
function ialaw_split_sentences( $text ) {
	$abbr  = ialaw_md_abbreviations();
	$parts = preg_split( '/(?<=[.!?])\s+/u', $text );
	$out   = array();
	$buf   = '';
	foreach ( $parts as $i => $p ) {
		$buf       = '' === $buf ? $p : $buf . ' ' . $p;
		$raw_last  = (string) preg_replace( '/^.*\s/u', '', $buf );
		$last_word = mb_strtolower( $raw_last );
		$stem      = rtrim( $last_word, '.' );
		$next      = $parts[ $i + 1 ] ?? '';
		$next_low  = '' !== $next && ( preg_match( '/^[\p{Ll}0-9(]/u', $next ) || ialaw_is_month( $next ) );
		// "2022. godine", "4. novembra", "10.03.2022. godine", "23. Maja": a number + period continues
		// when the next word is lowercase or a month name (task R15).
		$continues = ( preg_match( '/^\(?[0-9][0-9.\/]*\.$/u', $last_word ) && $next_low )
			|| preg_match( '/^[\p{Lu}]\.$/u', $raw_last ) // initials "A."
			|| in_array( $stem, $abbr, true );
		if ( ! $continues ) {
			$out[] = $buf;
			$buf   = '';
		}
	}
	if ( '' !== $buf ) {
		$out[] = $buf;
	}
	return $out;
}

/**
 * Compute the document title for the current request.
 */
function ialaw_seo_title() {
	$brand = ialaw_opt( 'seo_brand', 'IA Law Firm' );
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$title = '';

	if ( is_front_page() ) {
		$id    = (int) get_option( 'page_on_front' );
		$title = $id ? ialaw_field( 'seo_title', $id ) : '';
		if ( ! $title ) {
			$title = ialaw_title_from_h1( $id ? ialaw_field( 'hero_h1', $id, get_bloginfo( 'name' ) ) : get_bloginfo( 'name' ) );
		}
	} elseif ( is_home() && function_exists( 'ialaw_fokus_type_page' ) && ialaw_fokus_type_page() ) {
		$title = ialaw_title_from_h1( ialaw_fokus_label( ialaw_fokus_type_page() ) );
	} elseif ( is_home() ) {
		$id    = (int) get_option( 'page_for_posts' );
		$title = $id ? ( ialaw_field( 'seo_title', $id ) ?: ialaw_title_from_h1( get_the_title( $id ) ) ) : $brand;
	} elseif ( is_singular() ) {
		$id    = get_queried_object_id();
		$title = ialaw_field( 'seo_title', $id );
		if ( ! $title ) {
			if ( is_singular( 'advokat' ) ) {
				$title = ialaw_lawyer_title( $id );
			} else {
				$title = ialaw_title_from_h1( ialaw_h1( $id ) );
			}
		}
	} elseif ( is_tax( 'vodic_kategorija' ) ) {
		$term  = get_queried_object();
		$title = ialaw_field( 'seo_title', $term );
		if ( ! $title ) {
			$title = ialaw_title_from_h1( ialaw_term_h1( $term ) );
		}
	} elseif ( is_post_type_archive( 'vodic' ) ) {
		$title = ialaw_opt( 'vodici_seo_title' ) ?: ialaw_title_from_h1( ialaw_opt( 'vodici_h1', 'Vodiči za poslodavce' ) );
	} elseif ( is_post_type_archive( 'advokat' ) ) {
		$title = ( 'bs' === ialaw_lang() ? ialaw_opt( 'tim_seo_title' ) : '' ) ?: ialaw_title_from_h1( ialaw_team_h1() );
	} elseif ( is_search() ) {
		$title = ialaw__( 'Pretraga' ) . ': ' . get_search_query() . ' | ' . $brand;
	} elseif ( is_404() ) {
		$title = ialaw__( 'Stranica nije pronađena' ) . ' | ' . $brand;
	} else {
		$title = wp_strip_all_tags( get_the_archive_title() ) . ' | ' . $brand;
	}

	if ( $paged > 1 ) {
		$title .= ' – strana ' . $paged;
	}
	return $title;
}

/**
 * Lawyer title pattern: "[Ime Prezime], advokat i [pozicija] | IA Law Firm" (task N9).
 */
function ialaw_lawyer_title( $id ) {
	$brand  = ialaw_opt( 'seo_brand', 'IA Law Firm' );
	$name   = ialaw_plain( get_the_title( $id ) );
	$titula = trim( ialaw_plain( ialaw_field( 'titula', $id ) ) );
	$lc     = function ( $t ) {
		// English job titles keep their capitalisation.
		return 'en' === ialaw_lang() ? $t : mb_strtolower( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
	};
	if ( preg_match( '/^(Advokat|Attorney at Law|Rechtsanwalt|Rechtsanwältin)\s*[,|│]\s*(.+)$/u', $titula, $m ) ) {
		$joiner = ialaw_t( ' i ', ' and ', ' und ' );
		$cand   = $name . ', ' . $lc( $m[1] ) . $joiner . $lc( $m[2] );
	} elseif ( $titula ) {
		$cand = $name . ', ' . $lc( $titula );
	} else {
		$cand = $name;
	}
	return mb_strlen( $cand . ' | ' . $brand ) <= 60 ? $cand . ' | ' . $brand : $cand;
}

/**
 * H1 for a guide category.
 */
function ialaw_term_h1( $term ) {
	$h1 = ialaw_field( 'h1', $term );
	return $h1 ?: $term->name . ': vodiči za poslodavce';
}

add_filter( 'pre_get_document_title', 'ialaw_seo_title', 20 );

/**
 * Meta description for the current request.
 */
function ialaw_seo_description() {
	$desc = '';
	if ( is_front_page() ) {
		$id   = (int) get_option( 'page_on_front' );
		$desc = ( $id ? ialaw_field( 'seo_description', $id ) : '' ) ?: ialaw_opt( 'seo_home_description' );
	} elseif ( is_home() && function_exists( 'ialaw_fokus_type_page' ) && ialaw_fokus_type_page() ) {
		$desc = ialaw_vrsta_intro( ialaw_fokus_type_page() );
	} elseif ( is_home() ) {
		$id   = (int) get_option( 'page_for_posts' );
		$desc = $id ? ialaw_field( 'seo_description', $id ) : '';
		if ( ! $desc ) {
			$desc = ialaw_t( 'U fokusu: novosti, analize i komentari propisa advokatskog društva IA Law Firm iz Bosne i Hercegovine.', 'In focus: news, analyses and legal updates from IA Law Firm, Bosnia and Herzegovina.' );
		}
	} elseif ( is_singular() ) {
		$id   = get_queried_object_id();
		$desc = ialaw_field( 'seo_description', $id );
		if ( ! $desc ) {
			$desc = ialaw_field( 'kratki_odgovor', $id );
		}
		if ( ! $desc && is_singular( 'advokat' ) ) {
			// Pattern (N9): position, areas, office, languages, contact.
			$oblasti = array_filter( wp_list_pluck( (array) ialaw_field( 'oblasti', $id, array() ), 'naziv' ) );
			$parts   = array_filter(
				array(
					ialaw_field( 'titula', $id ),
					$oblasti ? implode( ', ', array_slice( $oblasti, 0, 3 ) ) : '',
					ialaw_field( 'kancelarija', $id ) ? ialaw_t( 'Kancelarija: ', 'Office: ', 'Büro: ' ) . ialaw_field( 'kancelarija', $id ) : '',
					ialaw_field( 'jezici', $id ) ? ialaw_t( 'Jezici: ', 'Languages: ', 'Sprachen: ' ) . ialaw_field( 'jezici', $id ) : '',
					ialaw_field( 'telefon', $id ) ? ialaw_t( 'Tel. ', 'Phone ', 'Tel. ' ) . ialaw_field( 'telefon', $id ) : '',
				)
			);
			$desc = '';
			foreach ( $parts as $part ) {
				$cand = $desc ? $desc . '. ' . $part : get_the_title( $id ) . ': ' . $part;
				if ( mb_strlen( $cand ) > 154 ) {
					break;
				}
				$desc = $cand;
			}
			$desc = $desc ? $desc . '.' : get_the_title( $id );
		}
		if ( ! $desc ) {
			$post = get_post( $id );
			$desc = $post->post_excerpt ?: wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		}
		if ( ! trim( (string) $desc ) && is_page() ) {
			// Navigation pages without text (Oblasti rada, Industrije): list their sections.
			$ba    = function_exists( 'pll_get_post' ) ? ( pll_get_post( $id, 'bs' ) ?: $id ) : $id;
			$slug  = get_post_field( 'post_name', $ba );
			$items = 'industrije' === $slug ? ialaw_services_by_role( 'industrija' ) : ( 'polja-ekspertize' === $slug ? ialaw_services_by_role( 'oblast' ) : array() );
			if ( $items ) {
				$desc = ialaw_plain( get_the_title( $id ) ) . ': ' . implode( ', ', array_map( fn( $i ) => ialaw_plain( get_the_title( $i ) ), $items ) ) . '.';
			} else {
				$desc = ialaw_plain( get_the_title( $id ) ) . ' – ' . ialaw_opt( 'naziv_firme', 'IA Law Firm' ) . ', ' . ialaw_opt( 'telefon', '+387 49 206 182' ) . '.';
			}
		}
	} elseif ( is_tax( 'vodic_kategorija' ) ) {
		$term = get_queried_object();
		$desc = ialaw_field( 'seo_description', $term ) ?: ( ialaw_field( 'uvod', $term ) ?: $term->description );
		if ( ! $desc ) {
			// Pattern from SEO plan #3: group topic + guides and templates.
			$desc = $term->name . ': vodiči za poslodavce u BiH (FBiH, RS, Brčko distrikt) sa objašnjenjima, primjerima i obrascima za preuzimanje.';
		}
	} elseif ( is_post_type_archive( 'vodic' ) ) {
		$desc = ialaw_opt( 'vodici_seo_description' ) ?: ialaw_opt( 'vodici_uvod' );
		if ( ! $desc ) {
			$names = wp_list_pluck( array_slice( ialaw_guide_terms(), 0, 6 ), 'name' );
			$desc  = ialaw_t( 'Vodiči za poslodavce i investitore u BiH: ', 'Guides for employers and investors in Bosnia: ', 'Ratgeber für Arbeitgeber und Investoren in Bosnien: ' ) . implode( ', ', $names ) . '.';
		}
	} elseif ( is_post_type_archive( 'advokat' ) ) {
		$desc = 'bs' === ialaw_lang() ? ( ialaw_opt( 'tim_seo_description' ) ?: ialaw_opt( 'tim_uvod' ) ) : '';
		if ( ! $desc ) {
			$names = array_map( 'get_the_title', ialaw_team( 4, true ) );
			$desc  = ialaw_t( 'Advokati i pravni savjetnici: ', 'Lawyers and legal advisors: ', 'Anwälte und Rechtsberater: ' ) . implode( ', ', $names ) . ialaw_t( ' i tim. Kancelarije u Brčkom, Sarajevu i Mostaru.', ' and team. Offices in Brčko, Sarajevo and Mostar.', ' und Team. Büros in Brčko, Sarajevo und Mostar.' );
		}
	}

	return ialaw_md_from_text( $desc );
}

/**
 * Robots directive per the matrix in SEO plan #8.
 */
function ialaw_seo_robots() {
	if ( is_404() || is_search() ) {
		return 'noindex, follow';
	}
	if ( is_paged() ) {
		return 'noindex, follow';
	}
	// Filtered U fokusu views (?vrsta=, ?tema=) duplicate the posts page.
	if ( is_home() && function_exists( 'ialaw_fokus_filters' ) && ialaw_fokus_filters()['tema'] ) {
		return 'noindex, follow';
	}
	if ( is_singular() && ialaw_field( 'seo_noindex', get_queried_object_id() ) ) {
		return 'noindex, follow';
	}
	if ( is_tag() || is_date() || is_author() || is_attachment() ) {
		return 'noindex, follow';
	}
	return 'index, follow, max-image-preview:large';
}

/**
 * Self canonical (paginated pages are self-canonical, not page 1).
 */
function ialaw_seo_canonical() {
	if ( is_404() || is_search() ) {
		return '';
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );

	if ( is_singular() ) {
		$id     = get_queried_object_id();
		$manual = ialaw_field( 'seo_canonical', $id );
		if ( $manual ) {
			return $manual;
		}
		$url = get_permalink( $id );
		if ( is_front_page() ) {
			$url = ialaw_home_url();
		}
		return $url;
	}

	if ( is_front_page() ) {
		$url = ialaw_home_url();
	} elseif ( is_home() && function_exists( 'ialaw_fokus_filters' ) && ialaw_fokus_filters()['tema'] ) {
		return ''; // Type/topic combinations: noindex, follow and no canonical to another address.
	} elseif ( is_home() && function_exists( 'ialaw_fokus_type_page' ) && ialaw_fokus_type_page() ) {
		$url = ialaw_fokus_url( ialaw_fokus_type_page() );
	} elseif ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );
		$url  = $blog ? get_permalink( $blog ) : home_url( '/' );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( get_query_var( 'post_type' ) );
	} else {
		return '';
	}

	if ( $paged > 1 && ! is_wp_error( $url ) ) {
		$url = trailingslashit( $url ) . 'page/' . $paged . '/';
	}
	return is_wp_error( $url ) ? '' : $url;
}

// Core canonical is replaced with our own.
remove_action( 'wp_head', 'rel_canonical' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
add_filter( 'wp_robots', '__return_empty_array', 99 );

add_action( 'wp_head', function () {
	$desc      = ialaw_seo_description();
	$robots    = ialaw_seo_robots();
	$canonical = ialaw_seo_canonical();

	echo "\n<!-- IA Law Firm SEO -->\n";
	echo '<meta name="robots" content="' . esc_attr( $robots ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	// Open Graph.
	$og_image = '';
	if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
		$og_image = get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
	} elseif ( ialaw_opt( 'seo_og_image' ) ) {
		$og_image = wp_get_attachment_image_url( (int) ialaw_opt( 'seo_og_image' ), 'large' );
	}
	if ( ! $og_image ) {
		// Fallback so every page has og:image (task S5).
		$og_image = ialaw_logo_url();
	}
	$locales = array( 'bs' => 'bs_BA', 'en' => 'en_US', 'de' => 'de_DE' );
	echo '<meta property="og:locale" content="' . esc_attr( $locales[ ialaw_lang() ] ?? 'bs_BA' ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( array( 'post', 'vodic' ) ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( ialaw_seo_title() ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $canonical ) {
		echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( ialaw_opt( 'kratki_naziv', 'IA Law Firm' ) ) . '">' . "\n";
	if ( $og_image ) {
		echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 1 );
