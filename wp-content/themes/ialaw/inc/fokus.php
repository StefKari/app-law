<?php
/**
 * "U fokusu": content type (vrsta_objave) and topic (tema) for posts, filters on the posts page,
 * featured posts, post ↔ service linking blocks.
 *
 * Filters are query parameters on the posts page (/u-fokusu/?vrsta=…&tema=…), so article URLs never change.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types: slug => [BA, EN].
 */
function ialaw_vrste() {
	return array(
		'analize-i-komentari' => array( 'Analize i komentari', 'Analysis and commentary' ),
		'prakticni-vodici'    => array( 'Praktični vodiči', 'Practical guides' ),
		'novosti-iz-ia'       => array( 'Novosti iz IA', 'News from IA' ),
	);
}

/**
 * Topics: slug => [BA, EN, area service slug (BA)].
 */
function ialaw_teme() {
	return array(
		'investicije-i-poslovanje' => array( 'Investicije i poslovanje', 'Investment and business', 'investicije-i-poslovanje-u-bih' ),
		'korporativno-pravo-i-ma'  => array( 'Korporativno pravo i M&A', 'Corporate law and M&A', 'korporativno-pravo' ),
		'radno-pravo'              => array( 'Radno pravo', 'Employment law', 'radno-pravo' ),
		'porezi-i-regulativa'      => array( 'Porezi i regulativa', 'Tax and regulation', 'poresko-pravo' ),
		'zastita-podataka'         => array( 'Zaštita podataka', 'Data protection', 'zastita-licnih-podataka' ),
		'energetika-i-nekretnine'  => array( 'Energetika i nekretnine', 'Energy and real estate', 'energetika-rudarstvo-i-infrastruktura' ),
	);
}

/**
 * Sub-topics of employment law (former guide groups): slug => [BA, EN].
 */
function ialaw_podteme() {
	return array(
		'bolovanje-i-odsustva'        => array( 'Bolovanje i odsustva', 'Sick leave and absences' ),
		'otkazi'                      => array( 'Otkazi i prestanak radnog odnosa', 'Dismissals and termination' ),
		'plate'                       => array( 'Plate i naknade', 'Salaries and benefits' ),
		'interni-akti'                => array( 'Interni akti poslodavca', 'Employer internal acts' ),
		'ugovori'                     => array( 'Ugovori', 'Contracts' ),
		'oblici-rada'                 => array( 'Oblici rada', 'Forms of work' ),
		'inspekcija-rada'             => array( 'Inspekcija rada', 'Labour inspection' ),
		'stranci'                     => array( 'Zapošljavanje stranaca', 'Employing foreigners' ),
		'zakoni-i-kolektivni-ugovori' => array( 'Zakoni o radu i kolektivni ugovori', 'Labour laws and collective agreements' ),
	);
}

/**
 * Label of a type/topic/sub-topic slug in the current language.
 */
function ialaw_fokus_label( $slug ) {
	$i   = 'en' === ialaw_lang() ? 1 : 0;
	$all = ialaw_vrste() + ialaw_teme() + ialaw_podteme();
	return isset( $all[ $slug ] ) ? $all[ $slug ][ $i ] : $slug;
}

add_action( 'init', function () {
	$common = array(
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'query_var'         => false,
		'rewrite'           => false,
	);
	register_taxonomy( 'vrsta_objave', 'post', $common + array( 'hierarchical' => true, 'labels' => array( 'name' => 'Vrsta objave', 'singular_name' => 'Vrsta objave' ) ) );
	register_taxonomy( 'tema', 'post', $common + array( 'hierarchical' => true, 'labels' => array( 'name' => 'Teme', 'singular_name' => 'Tema' ) ) );
}, 5 );

// Polylang: both taxonomies are shared between languages (labels are translated in code).
add_filter( 'pll_get_taxonomies', function ( $taxes ) {
	unset( $taxes['vrsta_objave'], $taxes['tema'] );
	return $taxes;
} );

/**
 * Active filters from the request (validated against the known slugs).
 *
 * @return array{vrsta:string,tema:string}
 */
function ialaw_fokus_filters() {
	$v = (string) get_query_var( 'ialaw_vrsta' );
	if ( '' === $v && isset( $_GET['vrsta'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$v = sanitize_title( wp_unslash( $_GET['vrsta'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	$t = isset( $_GET['tema'] ) ? sanitize_title( wp_unslash( $_GET['tema'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return array(
		'vrsta' => isset( ialaw_vrste()[ $v ] ) ? $v : '',
		'tema'  => ( isset( ialaw_teme()[ $t ] ) || isset( ialaw_podteme()[ $t ] ) ) ? $t : '',
	);
}

/**
 * Type page of U fokusu shown as a real page (/u-fokusu/{type}/ without other filters): type slug or ''.
 */
function ialaw_fokus_type_page() {
	$f = ialaw_fokus_filters();
	return ( is_home() && $f['vrsta'] && ! $f['tema'] ) ? $f['vrsta'] : '';
}

/**
 * Posts page (U fokusu) ID in a language.
 */
function ialaw_fokus_page_id( $lang = '' ) {
	$page = (int) get_option( 'page_for_posts' );
	if ( function_exists( 'pll_get_post' ) && $page ) {
		$page = (int) pll_get_post( $page, $lang ?: ialaw_lang() ) ?: $page;
	}
	return $page;
}

/**
 * URL segment of a type page in a language.
 */
function ialaw_vrsta_slug( $vrsta, $lang = '' ) {
	$en = array(
		'analize-i-komentari' => 'analysis-and-commentary',
		'prakticni-vodici'    => 'practical-guides',
		'novosti-iz-ia'       => 'news-from-ia',
	);
	return 'en' === ( $lang ?: ialaw_lang() ) ? ( $en[ $vrsta ] ?? $vrsta ) : $vrsta;
}

/**
 * Short intro of a type page: [BA, EN].
 */
function ialaw_vrsta_intro( $vrsta ) {
	$intros = array(
		'analize-i-komentari' => array( 'Pravne analize i komentari propisa i sudske prakse važnih za kompanije i investitore u Bosni i Hercegovini.', 'Legal analyses and commentary on regulations and case law relevant to companies and investors in Bosnia and Herzegovina.' ),
		'prakticni-vodici'    => array( 'Praktični vodiči za kompanije i investitore: šta propisi znače u svakodnevnom poslovanju u Bosni i Hercegovini.', 'Practical guides for companies and investors on what regulations mean for day-to-day business in Bosnia and Herzegovina.' ),
		'novosti-iz-ia'       => array( 'Novosti iz IA Law Firm: događaji, saradnje i aktivnosti našeg tima.', 'News from IA Law Firm: events, partnerships and activities of our team.' ),
	);
	return $intros[ $vrsta ][ 'en' === ialaw_lang() ? 1 : 0 ] ?? '';
}

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'ialaw_vrsta';
		return $vars;
	}
);

// Type pages: /u-fokusu/{type}/ and /en/in-focus/{type-en}/ (with pagination) on the posts page query.
add_action(
	'init',
	function () {
		$langs = function_exists( 'pll_languages_list' ) ? pll_languages_list( array( 'fields' => 'slug' ) ) : array( 'bs' );
		foreach ( $langs as $lang ) {
			$page = ialaw_fokus_page_id( $lang );
			if ( ! $page || ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $page ) !== $lang ) ) {
				continue;
			}
			$base = get_page_uri( $page );
			if ( function_exists( 'pll_default_language' ) && pll_default_language() !== $lang ) {
				$base = $lang . '/' . $base;
			}
			foreach ( array_keys( ialaw_vrste() ) as $v ) {
				$re = '^' . preg_quote( $base, '#' ) . '/' . ialaw_vrsta_slug( $v, $lang );
				add_rewrite_rule( $re . '/page/([0-9]{1,})/?$', 'index.php?page_id=' . $page . '&ialaw_vrsta=' . $v . '&paged=$matches[1]', 'top' );
				add_rewrite_rule( $re . '/?$', 'index.php?page_id=' . $page . '&ialaw_vrsta=' . $v, 'top' );
			}
		}
		if ( get_option( 'ialaw_fokus_rules' ) !== '3' ) {
			flush_rewrite_rules( false );
			update_option( 'ialaw_fokus_rules', '3' );
		}
	},
	30
);

// Old ?vrsta= addresses -> type page (301), the topic parameter is kept.
add_action(
	'template_redirect',
	function () {
		if ( ! is_home() || ! isset( $_GET['vrsta'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$f = ialaw_fokus_filters();
		wp_safe_redirect( ialaw_fokus_url( $f['vrsta'], $f['tema'] ), 301 );
		exit;
	}
);

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_home() ) {
		return;
	}
	$f  = ialaw_fokus_filters();
	$tq = array();
	if ( $f['vrsta'] ) {
		$tq[] = array( 'taxonomy' => 'vrsta_objave', 'field' => 'slug', 'terms' => $f['vrsta'] );
	}
	if ( $f['tema'] ) {
		$tq[] = array( 'taxonomy' => 'tema', 'field' => 'slug', 'terms' => $f['tema'], 'include_children' => true );
	}
	if ( $tq ) {
		$q->set( 'tax_query', $tq );
	}
	// Shared (untranslated) taxonomies make Polylang skip its language filter: set it explicitly.
	$page = (int) $q->get( 'page_id' ) ?: (int) $q->get_queried_object_id();
	$lang = ( $page && function_exists( 'pll_get_post_language' ) ) ? pll_get_post_language( $page ) : '';
	$q->set( 'lang', $lang ?: ialaw_lang() );
	$q->set( 'posts_per_page', 12 );
} );

/**
 * URL of the posts page in the current language with the given filters.
 */
function ialaw_fokus_url( $vrsta = '', $tema = '', $lang = '' ) {
	$lang = $lang ?: ialaw_lang();
	$url  = get_permalink( ialaw_fokus_page_id( $lang ) );
	if ( $vrsta ) {
		$url = trailingslashit( $url ) . ialaw_vrsta_slug( $vrsta, $lang ) . '/';
	}
	return $tema ? add_query_arg( 'tema', $tema, $url ) : $url;
}

/**
 * Filter navigation (types, topics; sub-topics when employment law is active).
 */
function ialaw_fokus_filters_html() {
	$f   = ialaw_fokus_filters();
	$out = '<nav class="fokus-filters" aria-label="' . esc_attr( ialaw__( 'Filteri' ) ) . '">';
	$out .= '<div class="chips"><span class="chips-label">' . esc_html( ialaw__( 'Vrsta' ) ) . '</span>';
	$out .= '<a class="chip' . ( '' === $f['vrsta'] ? ' on' : '' ) . '" href="' . esc_url( ialaw_fokus_url( '', $f['tema'] ) ) . '">' . esc_html( ialaw__( 'Sve' ) ) . '</a>';
	foreach ( array_keys( ialaw_vrste() ) as $s ) {
		$out .= '<a class="chip' . ( $s === $f['vrsta'] ? ' on' : '' ) . '" href="' . esc_url( ialaw_fokus_url( $s, $f['tema'] ) ) . '">' . esc_html( ialaw_fokus_label( $s ) ) . '</a>';
	}
	$out .= '</div><div class="chips"><span class="chips-label">' . esc_html( ialaw__( 'Tema' ) ) . '</span>';
	$out .= '<a class="chip' . ( '' === $f['tema'] ? ' on' : '' ) . '" href="' . esc_url( ialaw_fokus_url( $f['vrsta'] ) ) . '">' . esc_html( ialaw__( 'Sve' ) ) . '</a>';
	$sub_active = isset( ialaw_podteme()[ $f['tema'] ] );
	foreach ( array_keys( ialaw_teme() ) as $s ) {
		$on   = $s === $f['tema'] || ( 'radno-pravo' === $s && $sub_active );
		$out .= '<a class="chip' . ( $on ? ' on' : '' ) . '" href="' . esc_url( ialaw_fokus_url( $f['vrsta'], $s ) ) . '">' . esc_html( ialaw_fokus_label( $s ) ) . '</a>';
	}
	$out .= '</div>';
	if ( 'radno-pravo' === $f['tema'] || $sub_active ) {
		$subs = '';
		foreach ( array_keys( ialaw_podteme() ) as $s ) {
			if ( ! ialaw_fokus_count( $f['vrsta'], $s ) ) {
				continue;
			}
			$subs .= '<a class="chip small' . ( $s === $f['tema'] ? ' on' : '' ) . '" href="' . esc_url( ialaw_fokus_url( $f['vrsta'], $s ) ) . '">' . esc_html( ialaw_fokus_label( $s ) ) . '</a>';
		}
		if ( $subs ) {
			$out .= '<div class="chips sub"><span class="chips-label">' . esc_html( ialaw__( 'Podtema' ) ) . '</span>' . $subs . '</div>';
		}
	}
	return $out . '</nav>';
}

/**
 * Number of published posts in the current language for a type/topic pair.
 */
function ialaw_fokus_count( $vrsta, $tema ) {
	return ialaw_fokus_count_lang( $vrsta, $tema, ialaw_lang() );
}

/**
 * Number of published posts in a language for a type/topic pair.
 */
function ialaw_fokus_count_lang( $vrsta, $tema, $lang ) {
	$tq = array();
	if ( $vrsta ) {
		$tq[] = array( 'taxonomy' => 'vrsta_objave', 'field' => 'slug', 'terms' => $vrsta );
	}
	if ( $tema ) {
		$tq[] = array( 'taxonomy' => 'tema', 'field' => 'slug', 'terms' => $tema );
	}
	$q = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => $tq, 'lang' => $lang, 'no_found_rows' => false ) );
	return (int) $q->found_posts;
}

/**
 * Primary type slug of a post ('' when none).
 */
function ialaw_post_vrsta( $id ) {
	$t = get_the_terms( $id, 'vrsta_objave' );
	return $t && ! is_wp_error( $t ) ? $t[0]->slug : '';
}

/**
 * Article card used on the home page, U fokusu and related blocks: type, title, short text, link.
 */
function ialaw_post_card( $id, $heading = 'h3' ) {
	$vrsta = ialaw_post_vrsta( $id );
	$text  = ialaw_md_from_text( get_post_field( 'post_excerpt', $id ) ?: get_post_field( 'post_content', $id ), 150 );
	$out   = '<article class="card post-card">';
	if ( $vrsta ) {
		$out .= '<p class="eyebrow">' . esc_html( ialaw_fokus_label( $vrsta ) ) . '</p>';
	}
	$out .= '<' . $heading . '><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( ialaw_plain( get_the_title( $id ) ) ) . '</a></' . $heading . '>';
	$out .= '<p>' . esc_html( $text ) . '</p>';
	$out .= '<p class="card-meta"><time datetime="' . esc_attr( get_post_time( 'c', true, $id ) ) . '">' . esc_html( ialaw_date( (int) get_post_time( 'U', true, $id ) ) ) . '</time></p>';
	return $out . '</article>';
}

/**
 * Relevant posts for a service or topic page: manual selection (ACF "povezani_tekstovi") first,
 * then an automatic fallback without firm news. Only published posts in the page language.
 *
 * @param int[] $manual Manually selected post IDs.
 * @param array $auto   Extra WP_Query args for the automatic fallback (empty: no fallback).
 * @return int[]
 */
function ialaw_relevant_posts( $manual, $auto, $lang, $limit ) {
	$ids = array();
	foreach ( (array) $manual as $id ) {
		$id = (int) $id;
		if ( function_exists( 'pll_get_post' ) && $lang ) {
			$id = (int) pll_get_post( $id, $lang );
		}
		if ( $id && 'publish' === get_post_status( $id ) && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	if ( count( $ids ) < $limit && $auto ) {
		$q    = array_merge(
			array(
				'post_type'      => 'post',
				'posts_per_page' => $limit - count( $ids ),
				'fields'         => 'ids',
				'post__not_in'   => $ids ?: array( 0 ),
				'lang'           => $lang,
			),
			$auto
		);
		$tq   = $q['tax_query'] ?? array();
		$tq[] = array( 'taxonomy' => 'vrsta_objave', 'field' => 'slug', 'terms' => array( 'novosti-iz-ia' ), 'operator' => 'NOT IN' );
		$q['tax_query'] = $tq;
		$ids  = array_merge( $ids, get_posts( $q ) );
	}
	return array_slice( $ids, 0, $limit );
}

/**
 * Posts for the "Povezane analize i vodiči" block of a service page.
 *
 * @return int[]
 */
function ialaw_service_posts( $service_id, $limit = 3 ) {
	$lang = function_exists( 'pll_get_post_language' ) ? ( pll_get_post_language( $service_id ) ?: '' ) : '';
	$ba   = function_exists( 'pll_get_post' ) ? ( pll_get_post( $service_id, 'bs' ) ?: $service_id ) : $service_id;
	$man  = get_field( 'povezani_tekstovi', $service_id ) ?: get_field( 'povezani_tekstovi', $ba );
	return ialaw_relevant_posts( $man, array( 'meta_query' => array( array( 'key' => 'povezana_usluga', 'value' => (string) $service_id ) ) ), $lang, $limit );
}

/**
 * Block "Povezane analize i vodiči" for a service page (hidden when there are no posts).
 */
function ialaw_service_posts_html( $service_id ) {
	$ids = ialaw_service_posts( $service_id, 3 );
	if ( ! $ids ) {
		return '';
	}
	$out = '<section class="related-posts"><h2>' . esc_html( ialaw__( 'Povezane analize i vodiči' ) ) . '</h2><div class="grid">';
	foreach ( $ids as $id ) {
		$out .= ialaw_post_card( $id );
	}
	return $out . '</div></section>';
}

/**
 * Service box at the end of an article (nothing for firm news without a service).
 */
function ialaw_post_service_box( $post_id ) {
	$service = (int) get_post_meta( $post_id, 'povezana_usluga', true );
	if ( ! $service || 'publish' !== get_post_status( $service ) ) {
		return '';
	}
	$en    = 'en' === ialaw_lang();
	$ba_id = function_exists( 'pll_get_post' ) ? ( pll_get_post( $service, 'bs' ) ?: $service ) : $service;
	$slug  = get_post_field( 'post_name', $ba_id );
	$boxes = ialaw_service_boxes();
	$area  = ialaw_service_area_slug( $slug );
	$box   = $boxes[ $area ] ?? $boxes['default'];
	$label = ialaw_field( 'breadcrumb_label', $service ) ?: ialaw_plain( get_the_title( $service ) );
	return '<aside class="service-box"><p class="h4">' . esc_html( $box[ $en ? 2 : 0 ] ) . '</p><p>' . esc_html( $box[ $en ? 3 : 1 ] ) . '</p>'
		. '<a class="cta" href="' . esc_url( get_permalink( $service ) ) . '">' . esc_html( $label ) . '</a></aside>';
}

/**
 * Area of a service (BA slug) for the article service box.
 */
function ialaw_service_area_slug( $slug ) {
	$map = array(
		'radno-pravo'                           => 'radno-pravo',
		'poresko-pravo'                         => 'porezi',
		'pravo-konkurencije-drzavna-pomoc'      => 'porezi',
		'privredni-kriminal'                    => 'porezi',
		'zastita-licnih-podataka'               => 'podaci',
		'informacione-tehnologije-mediji-i-telekomunikacije' => 'podaci',
		'korporativno-pravo'                    => 'korporativno',
		'merdzeri-i-akvizicije'                 => 'korporativno',
		'komercijalno-pravo-obligaciono-pravo'  => 'korporativno',
		'naplata-potrazivanja-stecaj-i-likvidacija' => 'korporativno',
		'energetika-rudarstvo-i-infrastruktura' => 'energetika',
		'nekretnine-i-upravljanje-imovinom'     => 'energetika',
		'javne-nabavke-licitacije-i-koncesije'  => 'energetika',
		'ekologija-i-zastita-zivotne-sredine'   => 'energetika',
		'investicije-i-poslovanje-u-bih'        => 'investicije',
	);
	return $map[ $slug ] ?? 'default';
}

/**
 * Texts of the article service box per area: [BA title, BA text, EN title, EN text].
 */
function ialaw_service_boxes() {
	return array(
		'radno-pravo'  => array( 'Pravna podrška poslodavcima', 'Savjetujemo kompanije o pravima i obavezama iz radnog odnosa, internim procedurama i postupanju u konkretnim situacijama.', 'Legal support for employers', 'We advise companies on employment rights and obligations, internal procedures and how to act in specific situations.' ),
		'porezi'       => array( 'Poresko i regulatorno savjetovanje', 'Savjetujemo kompanije o poreskim obavezama, poreskim sporovima i usklađivanju poslovanja sa regulatornim zahtjevima.', 'Tax and regulatory advice', 'We advise companies on tax obligations, tax disputes and regulatory compliance.' ),
		'podaci'       => array( 'Zaštita ličnih podataka u poslovanju', 'Pomažemo kompanijama da urede obradu ličnih podataka, interne procedure i odnose sa zaposlenima, klijentima i poslovnim partnerima.', 'Data protection in business', 'We help companies organise personal data processing, internal procedures and relations with employees, clients and business partners.' ),
		'korporativno' => array( 'Korporativno pravo i M&A', 'Pratimo kompanije u kupovini i prodaji društava, pravnom due diligence-u, korporativnom upravljanju i komercijalnim ugovorima.', 'Corporate law and M&A', 'We support companies in acquisitions and sales of companies, legal due diligence, corporate governance and commercial contracts.' ),
		'energetika'   => array( 'Energetika, nekretnine i kompleksni projekti', 'Pravna podrška ulaganjima, transakcijama i razvoju energetskih, infrastrukturnih i projekata koji se odnose na nekretnine.', 'Energy, real estate and complex projects', 'Legal support for investments, transactions and the development of energy, infrastructure and real estate projects.' ),
		'investicije'  => array( 'Investicije i poslovanje u BiH', 'Pravna podrška domaćim i stranim investitorima pri ulasku na tržište, osnivanju društava i realizaciji ulaganja.', 'Investment and business in BiH', 'Legal support for domestic and foreign investors entering the market, establishing companies and carrying out investments.' ),
		'default'      => array( 'Pravna podrška kompanijama', 'Savjetujemo domaće i međunarodne kompanije u ulaganjima, poslovnim transakcijama i svakodnevnom poslovanju u Bosni i Hercegovini.', 'Legal support for companies', 'We advise domestic and international companies on investments, business transactions and day-to-day operations in Bosnia and Herzegovina.' ),
	);
}

/**
 * Topic slug that matches a guide category (former guide groups).
 */
function ialaw_guide_term_topic( $slug ) {
	if ( isset( ialaw_podteme()[ $slug ] ) ) {
		return $slug;
	}
	$map = array(
		'investiranje-u-bih'         => 'investicije-i-poslovanje',
		'osnivanje-i-vodjenje-firme' => 'investicije-i-poslovanje',
		'obrt'                       => 'investicije-i-poslovanje',
		'direktor-i-vlasnik'         => 'korporativno-pravo-i-ma',
		'porezi'                     => 'porezi-i-regulativa',
	);
	return $map[ $slug ] ?? '';
}

/**
 * Guide archive without published guides: send visitors to the practical guides in U fokusu (temporary).
 */
add_action(
	'template_redirect',
	function () {
		if ( ! is_post_type_archive( 'vodic' ) || is_paged() ) {
			return;
		}
		$q = get_posts( array( 'post_type' => 'vodic', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( ! $q ) {
			wp_safe_redirect( ialaw_fokus_url( 'prakticni-vodici' ), 301 );
			exit;
		}
	}
);
