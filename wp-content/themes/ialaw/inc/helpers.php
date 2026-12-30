<?php
/**
 * Template helpers: options, breadcrumbs, TOC, cards, prefooter.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read an option-page field with a fallback.
 */
function ialaw_opt( $name, $fallback = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $fallback;
	}
	$v = get_field( $name, 'option' );
	return ( null === $v || '' === $v || false === $v ) ? $fallback : $v;
}

/**
 * Read a post/term field with a fallback.
 */
function ialaw_field( $name, $id = null, $fallback = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $fallback;
	}
	$v = get_field( $name, $id );
	return ( null === $v || '' === $v || false === $v || array() === $v ) ? $fallback : $v;
}

/**
 * Phone number formatted for tel: links.
 */
function ialaw_tel( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $phone );
}

/**
 * Main phone link markup.
 */
function ialaw_phone_link( $class = 'phone', $phone = null ) {
	$phone = $phone ?: ialaw_opt( 'telefon', '+387 49 206 182' );
	return sprintf( '<a class="%s" href="%s">%s</a>', esc_attr( $class ), esc_attr( ialaw_tel( $phone ) ), esc_html( $phone ) );
}

/**
 * Render an ACF link array as an anchor.
 */
function ialaw_link( $link, $class = '' ) {
	if ( empty( $link['url'] ) ) {
		return '';
	}
	$target = ! empty( $link['target'] ) ? ' target="' . esc_attr( $link['target'] ) . '" rel="noopener"' : '';
	return sprintf(
		'<a%s href="%s"%s>%s</a>',
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		esc_url( $link['url'] ),
		$target,
		esc_html( $link['title'] ?: $link['url'] )
	);
}

/**
 * H1 for any singular object: ACF override or the title.
 */
function ialaw_h1( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$h1      = ialaw_field( 'h1', $post_id );
	return $h1 ?: get_the_title( $post_id );
}

/**
 * Short label used in breadcrumbs and cards.
 */
function ialaw_short_label( $post_id ) {
	return ialaw_field( 'breadcrumb_label', $post_id ) ?: get_the_title( $post_id );
}

/**
 * Logo URL (option or bundled).
 */
function ialaw_logo_url() {
	$logo = ialaw_opt( 'logo' );
	return ! empty( $logo['url'] ) ? $logo['url'] : IALAW_URI . '/assets/img/logo.png';
}

/**
 * Breadcrumb trail as [ [label, url], ... ]; last item is the current page.
 *
 * @return array
 */
function ialaw_breadcrumbs() {
	$items = array( array( ialaw_t( 'Početna', 'Home', 'Startseite' ), ialaw_home_url() ) );

	// The home page has no visible breadcrumb and no BreadcrumbList (task S4).
	if ( is_front_page() ) {
		return $items;
	}

	if ( is_singular( 'usluga' ) ) {
		$id = get_queried_object_id();
		foreach ( ialaw_service_trail( $id ) as $pid ) {
			$items[] = is_array( $pid ) ? $pid : array( ialaw_short_label( $pid ), get_permalink( $pid ) );
		}
	} elseif ( is_singular( 'vodic' ) ) {
		$id   = get_queried_object_id();
		$term = ialaw_primary_term( $id );
		if ( $term ) {
			$items = array_merge( $items, ialaw_term_trail( $term ) );
		} else {
			$items[] = array( ialaw_t( 'Vodiči', 'Insights', 'Ratgeber' ), get_post_type_archive_link( 'vodic' ) );
		}
		$items[] = array( ialaw_short_label( $id ), get_permalink( $id ) );
	} elseif ( is_tax( 'vodic_kategorija' ) ) {
		$items = array_merge( $items, ialaw_term_trail( get_queried_object() ) );
	} elseif ( is_post_type_archive( 'vodic' ) ) {
		$items[] = array( ialaw_t( 'Vodiči', 'Insights', 'Ratgeber' ), get_post_type_archive_link( 'vodic' ) );
	} elseif ( is_singular( 'advokat' ) ) {
		$items[] = array( ialaw_t( 'Naš tim', 'Our team', 'Team' ), get_post_type_archive_link( 'advokat' ) );
		$items[] = array( get_the_title(), get_permalink() );
	} elseif ( is_post_type_archive( 'advokat' ) ) {
		$items[] = array( ialaw_t( 'Naš tim', 'Our team', 'Team' ), get_post_type_archive_link( 'advokat' ) );
	} elseif ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
		}
		$items[] = array( get_the_title(), get_permalink() );
	} elseif ( is_home() ) {
		$blog    = (int) get_option( 'page_for_posts' );
		$items[] = array( $blog ? get_the_title( $blog ) : ialaw__( 'Novosti' ), $blog ? get_permalink( $blog ) : home_url( '/' ) );
		if ( function_exists( 'ialaw_fokus_filters' ) && ialaw_fokus_filters()['vrsta'] ) {
			$items[] = array( ialaw_fokus_label( ialaw_fokus_filters()['vrsta'] ), ialaw_fokus_url( ialaw_fokus_filters()['vrsta'] ) );
		}
	} elseif ( is_page() ) {
		$id = get_queried_object_id();
		foreach ( array_reverse( get_post_ancestors( $id ) ) as $anc ) {
			$items[] = array( ialaw_short_label( $anc ), get_permalink( $anc ) );
		}
		$items[] = array( ialaw_short_label( $id ), get_permalink( $id ) );
	} elseif ( is_404() ) {
		$items[] = array( ialaw__( 'Stranica nije pronađena' ), '' );
	} elseif ( is_search() ) {
		$items[] = array( ialaw__( 'Pretraga' ), '' );
	}

	return $items;
}

/**
 * Print breadcrumb navigation (first element above H1).
 */
function ialaw_breadcrumb_html() {
	if ( is_front_page() ) {
		return;
	}
	$items = ialaw_breadcrumbs();
	$last  = count( $items ) - 1;
	echo '<nav class="wrap crumb" aria-label="Breadcrumb"><ol>';
	foreach ( $items as $i => $item ) {
		if ( $i === $last ) {
			echo '<li aria-current="page">' . esc_html( $item[0] ) . '</li>';
		} else {
			echo '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/**
 * Primary guide category (first assigned term).
 */
function ialaw_primary_term( $post_id ) {
	$terms = get_the_terms( $post_id, 'vodic_kategorija' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Add id attributes to H2/H3 in HTML and collect them for a TOC.
 *
 * @param string $html Content HTML.
 * @param array  $toc  Collected items (by reference): [ level, id, text ].
 * @return string
 */
function ialaw_toc_prepare( $html, &$toc ) {
	$used = array();
	return preg_replace_callback(
		'#<h([23])([^>]*)>(.*?)</h\1>#is',
		function ( $m ) use ( &$toc, &$used ) {
			$text = trim( wp_strip_all_tags( $m[3] ) );
			if ( '' === $text ) {
				return $m[0];
			}
			if ( preg_match( '#\sid=["\']([^"\']+)#', $m[2], $idm ) ) {
				$id = $idm[1];
				$attrs = $m[2];
			} else {
				$id = sanitize_title( remove_accents( $text ) );
				$base = $id;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}
				$attrs = $m[2] . ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$toc[]       = array( (int) $m[1], $id, $text );
			return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
		},
		$html
	);
}

/**
 * Render a TOC from collected items.
 */
function ialaw_toc_html( $toc, $title = 'Sadržaj' ) {
	if ( count( $toc ) < 2 ) {
		return '';
	}
	$out  = '<nav class="toc" aria-label="' . esc_attr( $title ) . '"><b>' . esc_html( $title ) . '</b><ol>';
	$open = false;
	foreach ( $toc as $i => $t ) {
		if ( 2 === $t[0] ) {
			if ( $open ) {
				$out .= '</ol></li>';
				$open = false;
			} elseif ( $i > 0 ) {
				$out .= '</li>';
			}
			$out .= '<li><a href="#' . esc_attr( $t[1] ) . '">' . esc_html( $t[2] ) . '</a>';
		} else {
			if ( ! $open ) {
				$out .= '<ol>';
				$open = true;
			}
			$out .= '<li><a href="#' . esc_attr( $t[1] ) . '">' . esc_html( $t[2] ) . '</a></li>';
		}
	}
	$out .= $open ? '</ol></li>' : '</li>';
	return $out . '</ol></nav>';
}

/**
 * Reading time in minutes.
 */
function ialaw_reading_time( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) round( $words / 200 ) );
}

/**
 * Local date format (1. 10. 2026.).
 */
function ialaw_date( $timestamp ) {
	if ( 'en' === ialaw_lang() ) {
		// English format "12 May 2026" (month names fixed, independent of the WP locale).
		$months = array( 1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
		return wp_date( 'j', $timestamp ) . ' ' . $months[ (int) wp_date( 'n', $timestamp ) ] . ' ' . wp_date( 'Y', $timestamp );
	}
	return wp_date( 'j. n. Y.', $timestamp );
}

/**
 * Modified date of a guide (ACF override or post_modified).
 *
 * @return int Timestamp.
 */
function ialaw_modified_ts( $post_id ) {
	$db_ts  = (int) get_post_modified_time( 'U', true, $post_id );
	$manual = ialaw_field( 'datum_azuriranja', $post_id );
	if ( $manual ) {
		// "!" resets the unset time fields to 00:00:00; without it PHP fills in the current time (task R19).
		$dt = DateTime::createFromFormat( '!Ymd', $manual, wp_timezone() );
		if ( $dt ) {
			// Same day as the stored modification: keep its exact time.
			if ( wp_date( 'Ymd', $db_ts ) === $dt->format( 'Ymd' ) ) {
				return $db_ts;
			}
			// Never earlier than the publish time.
			return max( $dt->getTimestamp(), (int) get_post_time( 'U', true, $post_id ) );
		}
	}
	return $db_ts;
}

/**
 * Card for a service/guide/post (one link per card: the title).
 */
function ialaw_card( $post_id, $desc = null, $heading = 'h3' ) {
	if ( null === $desc ) {
		$type = get_post_type( $post_id );
		if ( 'usluga' === $type ) {
			$desc = ialaw_field( 'kartica_opis', $post_id );
		} elseif ( 'vodic' === $type ) {
			$term = ialaw_primary_term( $post_id );
			$desc = $term ? $term->name : '';
		} elseif ( 'advokat' === $type ) {
			$desc = ialaw_field( 'titula', $post_id );
		}
	}
	printf(
		'<div class="card"><%1$s><a href="%2$s">%3$s</a></%1$s>%4$s</div>',
		esc_html( $heading ),
		esc_url( get_permalink( $post_id ) ),
		esc_html( ialaw_short_label( $post_id ) ),
		$desc ? '<p>' . esc_html( $desc ) . '</p>' : ''
	);
}

/**
 * Person card / author box.
 */
function ialaw_person_box( $person_id, $meta = '' ) {
	$thumb = get_the_post_thumbnail( $person_id, 'thumbnail', array( 'class' => 'ph', 'alt' => get_the_title( $person_id ) . ', ' . ialaw_field( 'titula', $person_id ), 'loading' => 'lazy' ) );
	echo '<div class="author">';
	echo $thumb ? $thumb : '<span class="ph" aria-hidden="true"></span>'; // phpcs:ignore
	echo '<div><b><a href="' . esc_url( get_permalink( $person_id ) ) . '">' . esc_html( get_the_title( $person_id ) ) . '</a></b>';
	$titula = ialaw_field( 'titula', $person_id );
	if ( $meta ) {
		echo $meta; // phpcs:ignore -- pre-escaped by caller.
	} elseif ( $titula ) {
		echo '<br><small>' . esc_html( $titula ) . '</small>';
	}
	echo '</div></div>';
}

/**
 * Contact card for a team member: photo, name (link), title, areas, e-mail, phone, LinkedIn.
 */
function ialaw_contact_card( $person_id ) {
	$titula  = ialaw_field( 'titula', $person_id );
	$oblasti = array_filter( wp_list_pluck( (array) ialaw_field( 'oblasti', $person_id, array() ), 'naziv' ) );
	$email   = ialaw_field( 'email', $person_id );
	$tel     = ialaw_field( 'telefon', $person_id );
	$li      = ialaw_field( 'linkedin', $person_id );
	$thumb   = get_the_post_thumbnail( $person_id, 'thumbnail', array( 'class' => 'ph', 'alt' => get_the_title( $person_id ) . ( $titula ? ', ' . $titula : '' ), 'loading' => 'lazy' ) );

	echo '<div class="author contact">';
	echo $thumb ? $thumb : '<span class="ph" aria-hidden="true"></span>'; // phpcs:ignore
	echo '<div><b><a href="' . esc_url( get_permalink( $person_id ) ) . '">' . esc_html( get_the_title( $person_id ) ) . '</a></b>';
	if ( $titula ) {
		echo '<br><small>' . esc_html( $titula ) . '</small>';
	}
	if ( $oblasti ) {
		echo '<br><small>' . esc_html( ialaw_t( 'Područja ekspertize', 'Areas of expertise', 'Fachgebiete' ) . ': ' . implode( '; ', $oblasti ) ) . '</small>';
	}
	$links = array();
	if ( $email ) {
		$links[] = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	}
	if ( $tel ) {
		$links[] = '<a href="' . esc_attr( ialaw_tel( $tel ) ) . '">' . esc_html( $tel ) . '</a>';
	}
	if ( $li ) {
		$links[] = '<a href="' . esc_url( $li ) . '" target="_blank" rel="noopener">LinkedIn</a>';
	}
	if ( $links ) {
		echo '<p class="contact-links">' . implode( ' · ', $links ) . '</p>'; // phpcs:ignore -- escaped above.
	}
	echo '</div></div>';
}

/**
 * Team members flagged as lawyers, ordered.
 */
function ialaw_team( $limit = -1, $only_lawyers = false ) {
	$args = array(
		'post_type'      => 'advokat',
		'posts_per_page' => $limit,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'fields'         => 'ids',
	);
	if ( $only_lawyers ) {
		$args['meta_query'] = array( array( 'key' => 'je_advokat', 'value' => '1' ) );
	}
	return get_posts( $args );
}

/**
 * Current page type key for prefooter selection.
 */
function ialaw_page_type() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_singular( 'usluga' ) ) {
		return 'usluga';
	}
	if ( is_tax( 'vodic_kategorija' ) || is_post_type_archive( 'vodic' ) ) {
		return 'kategorija';
	}
	if ( is_singular( 'vodic' ) ) {
		return 'vodic';
	}
	if ( is_singular( 'advokat' ) || is_post_type_archive( 'advokat' ) ) {
		return 'advokat';
	}
	return 'default';
}

/**
 * Offices from options.
 */
function ialaw_offices() {
	$o = ialaw_opt( 'kancelarije', array() );
	return is_array( $o ) ? $o : array();
}

/**
 * Render a CF7 (or any) shortcode stored in options.
 */
function ialaw_form( $option_name ) {
	// EN/DE: a Contact Form 7 form titled "<BA title> EN" / "<BA title> DE" is used when it exists.
	$titles = array( 'forma_kontakt' => 'Kontakt', 'forma_upit' => 'Upit za uslugu', 'forma_konsultacija' => 'Konsultacija' );
	$lang   = ialaw_lang();
	if ( 'bs' !== $lang && isset( $titles[ $option_name ] ) ) {
		$f = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'title' => $titles[ $option_name ] . ' ' . strtoupper( $lang ), 'numberposts' => 1, 'lang' => '' ) );
		if ( $f ) {
			return do_shortcode( '[contact-form-7 id="' . $f[0]->ID . '"]' ) . ialaw_privacy_note();
		}
	}
	$sc = ialaw_opt( $option_name );
	if ( ! $sc ) {
		$sc = ialaw_opt( 'forma_kontakt' );
	}
	return $sc ? do_shortcode( $sc ) . ialaw_privacy_note() : '';
}

/**
 * Link to the privacy policy shown under every contact form (only once the page is published).
 */
function ialaw_privacy_note() {
	$page = get_page_by_path( 'politika-privatnosti' );
	$id   = $page ? $page->ID : 0;
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$id = pll_get_post( $id, ialaw_lang() );
	}
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return '<p class="privacy-note">' . esc_html( ialaw__( 'Kako obrađujemo vaše podatke:' ) ) . ' <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( ialaw__( 'Politika privatnosti' ) ) . '</a></p>';
}

/**
 * FAQ markup (details/summary keeps text in the DOM).
 */
function ialaw_faq_html( $post_id, $default_title ) {
	$faq = ialaw_field( 'faq', $post_id, array() );
	if ( ! $faq ) {
		return '';
	}
	$title = ialaw_field( 'faq_naslov', $post_id ) ?: $default_title;
	$out   = '<section id="faq" class="faq"><h2>' . esc_html( $title ) . '</h2>';
	foreach ( $faq as $row ) {
		$out .= '<details><summary>' . esc_html( $row['pitanje'] ) . '</summary><div class="faq-a">' . wp_kses_post( $row['odgovor'] ) . '</div></details>';
	}
	return $out . '</section>';
}

/**
 * Sibling services for the service sidebar (hub + its children).
 *
 * @return array [ hub_id, child_ids[] ]
 */
function ialaw_service_family( $post_id ) {
	$anc = get_post_ancestors( $post_id );
	$hub = $anc ? end( $anc ) : $post_id;
	$kids = get_posts(
		array(
			'post_type'      => 'usluga',
			'post_parent'    => $hub,
			'posts_per_page' => -1,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'fields'         => 'ids',
		)
	);
	return array( $hub, $kids );
}


/* -------------------------------------------------------------------------
 * Language helpers (Polylang aware; BA is the default language).
 * ---------------------------------------------------------------------- */

/**
 * Current language slug: bs | en | de.
 */
function ialaw_lang() {
	if ( function_exists( 'pll_current_language' ) ) {
		$l = pll_current_language( 'slug' );
		if ( $l ) {
			return $l;
		}
	}
	return 'bs';
}

/**
 * Pick a UI string by language (theme strings that are not editable content).
 */
function ialaw_t( $bs, $en = null, $de = null ) {
	$l = ialaw_lang();
	if ( 'en' === $l && null !== $en ) {
		return $en;
	}
	if ( 'de' === $l && null !== $de ) {
		return $de;
	}
	return $bs;
}

/**
 * Home URL of the current language.
 */
function ialaw_home_url() {
	if ( function_exists( 'pll_home_url' ) ) {
		return pll_home_url();
	}
	return home_url( '/' );
}

/* -------------------------------------------------------------------------
 * Structure tree helpers (breadcrumb follows "Struktura sajta", not WP parents).
 * ---------------------------------------------------------------------- */

/**
 * Page role of a service: oblast | hub | usluga | postojeca | industrija.
 */
function ialaw_service_role( $id ) {
	return (string) ( get_post_meta( $id, 'tip_stranice', true ) ?: 'usluga' );
}

/**
 * Area (oblast) of a service: own field, else inherited from the nearest ancestor.
 *
 * @return int Post ID or 0.
 */
function ialaw_service_area( $id ) {
	if ( 'oblast' === ialaw_service_role( $id ) ) {
		return (int) $id;
	}
	foreach ( array_merge( array( $id ), get_post_ancestors( $id ) ) as $pid ) {
		if ( 'oblast' === ialaw_service_role( $pid ) ) {
			return (int) $pid;
		}
		$area = (int) get_post_meta( $pid, 'oblast', true );
		if ( $area && 'publish' === get_post_status( $area ) ) {
			return $area;
		}
	}
	return 0;
}

/**
 * Breadcrumb trail for a service (without "Početna").
 *
 * @return array List of post IDs or [label, url] pairs.
 */
function ialaw_service_trail( $id ) {
	$chain = array_reverse( get_post_ancestors( $id ) );
	$chain[] = $id;
	$top     = $chain[0];
	$trail   = array();

	if ( 'industrija' === ialaw_service_role( $top ) ) {
		$index = ialaw_translated_page( 'industrije' );
		if ( $index && 'publish' === $index->post_status ) {
			$trail[] = array( ialaw_short_label( $index->ID ), get_permalink( $index ) );
		}
	} else {
		$area = ialaw_service_area( $id );
		if ( $area && ! in_array( $area, $chain, true ) ) {
			$trail[] = $area;
		}
	}
	return array_merge( $trail, $chain );
}

/**
 * Breadcrumb items for a guide category: Oblast > (parent terms) > Kategorija.
 */
function ialaw_term_trail( $term ) {
	$items = array();
	$area  = (int) get_term_meta( $term->term_id, 'oblast', true );
	if ( $area && 'publish' === get_post_status( $area ) ) {
		$items[] = array( ialaw_short_label( $area ), get_permalink( $area ) );
	}
	foreach ( array_reverse( get_ancestors( $term->term_id, 'vodic_kategorija' ) ) as $anc_id ) {
		$anc     = get_term( $anc_id );
		$items[] = array( $anc->name, get_term_link( $anc ) );
	}
	$items[] = array( $term->name, get_term_link( $term ) );
	return $items;
}

/**
 * Guide categories ordered by the "redoslijed" field.
 */
function ialaw_guide_terms() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'vodic_kategorija',
			'hide_empty' => false,
			'parent'     => 0,
			'meta_key'   => 'redoslijed',
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Published services by role, ordered.
 */
function ialaw_services_by_role( $role, $parent = null ) {
	$args = array(
		'post_type'      => 'usluga',
		'posts_per_page' => -1,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'tip_stranice', 'value' => $role ) ),
	);
	if ( null !== $parent ) {
		$args['post_parent'] = $parent;
	}
	return get_posts( $args );
}

/**
 * Services that belong to an area (direct children by "oblast" field or WP parent).
 */
function ialaw_area_services( $area_id ) {
	$ids = get_posts(
		array(
			'post_type'      => 'usluga',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'meta_query'     => array( array( 'key' => 'oblast', 'value' => (string) $area_id ) ),
		)
	);
	$kids = get_posts(
		array(
			'post_type'      => 'usluga',
			'post_parent'    => $area_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	return array_values( array_unique( array_merge( $ids, $kids ) ) );
}


/**
 * Published / updated / reading time line with <time datetime> (task S1).
 * "Ažurirano" is shown only when the update date differs from the publish date.
 */
function ialaw_dates_html( $post_id, $modified_ts = null ) {
	$pub = (int) get_post_time( 'U', true, $post_id );
	$mod = $modified_ts ?: (int) get_post_modified_time( 'U', true, $post_id );
	$out = ialaw_t( 'Objavljeno', 'Published', 'Veröffentlicht' ) . ' <time datetime="' . esc_attr( gmdate( 'c', $pub ) ) . '">' . esc_html( ialaw_date( $pub ) ) . '</time>';
	if ( wp_date( 'Ymd', $mod ) !== wp_date( 'Ymd', $pub ) && $mod > $pub ) {
		$out .= ' · ' . ialaw_t( 'Ažurirano', 'Updated', 'Aktualisiert' ) . ' <time datetime="' . esc_attr( gmdate( 'c', $mod ) ) . '">' . esc_html( ialaw_date( $mod ) ) . '</time>';
	}
	$out .= ' · ' . ialaw_reading_time( $post_id ) . ' ' . ialaw_t( 'min čitanja', 'min read', 'Min. Lesezeit' );
	return $out;
}


/**
 * Page by its BA slug, in the current language (falls back to the BA page).
 */
function ialaw_translated_page( $ba_slug ) {
	$page = get_page_by_path( $ba_slug );
	if ( $page && function_exists( 'pll_get_post' ) ) {
		$tr = pll_get_post( $page->ID, ialaw_lang() );
		if ( $tr ) {
			$page = get_post( $tr );
		}
	}
	return $page;
}

/**
 * Published post/page/service/guide at a site path in the current language (0 if none).
 * Used to link planned SEO subpages only once they exist.
 */
function ialaw_published_path_id( $path ) {
	static $map = null;
	$path = '/' . trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' ) . '/';
	if ( '//' === $path ) {
		return 0;
	}
	if ( null === $map ) {
		$map = array();
		$ids = get_posts(
			array(
				'post_type'      => array( 'page', 'usluga', 'vodic', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'lang'           => function_exists( 'ialaw_lang' ) ? ialaw_lang() : '',
			)
		);
		foreach ( $ids as $pid ) {
			$map[ (string) wp_parse_url( get_permalink( $pid ), PHP_URL_PATH ) ] = $pid;
		}
	}
	return (int) ( $map[ $path ] ?? 0 );
}
