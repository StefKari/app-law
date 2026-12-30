<?php
/**
 * Multilingual layer on top of Polylang (free) — task K1 and "Jezici i hreflang".
 *
 * - BA (bs) is the default language without prefix, EN under /en/, DE under /de/.
 * - hreflang from the Polylang translation relationship: bs-BA, en, de + x-default
 *   (EN when an EN version exists, otherwise BA). Same set on every version.
 * - <html lang>: bs-BA | en | de.
 * - Team base per language: /nas-tim/ (bs), /en/our-team/ (en), /de/team/ (de).
 * - Language switcher: exact translation, else the home page of that language
 *   (only languages that have a published home page are shown).
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * hreflang code per language slug.
 */
function ialaw_hreflang_code( $slug ) {
	$map = array( 'bs' => 'bs-BA', 'en' => 'en', 'de' => 'de' );
	return $map[ $slug ] ?? $slug;
}

/**
 * Team archive base per language.
 */
function ialaw_team_base( $lang = null ) {
	$lang = $lang ?: ialaw_lang();
	$map  = array( 'bs' => 'nas-tim', 'en' => 'our-team', 'de' => 'team' );
	return $map[ $lang ] ?? 'nas-tim';
}

/**
 * Team archive URL for a language.
 */
function ialaw_team_archive_url( $lang = null ) {
	$lang = $lang ?: ialaw_lang();
	return 'bs' === $lang ? home_url( '/nas-tim/' ) : home_url( '/' . $lang . '/' . ialaw_team_base( $lang ) . '/' );
}

/**
 * Whether a language has a published home page.
 */
function ialaw_lang_has_home( $lang ) {
	if ( ! function_exists( 'pll_get_post' ) ) {
		return 'bs' === $lang;
	}
	$front = (int) get_option( 'page_on_front' );
	$tr    = $front ? pll_get_post( $front, $lang ) : 0;
	return $tr && 'publish' === get_post_status( $tr );
}

/* -------------------------------------------------------------------------
 * Team URLs per language.
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	foreach ( array( 'en' => 'our-team', 'de' => 'team' ) as $lang => $base ) {
		add_rewrite_rule( '^' . $lang . '/' . $base . '/?$', 'index.php?post_type=advokat&lang=' . $lang, 'top' );
		add_rewrite_rule( '^' . $lang . '/' . $base . '/([^/]+)/?$', 'index.php?advokat=$matches[1]&post_type=advokat&lang=' . $lang, 'top' );
	}
}, 20 );

add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'advokat' === $post->post_type && function_exists( 'pll_get_post_language' ) ) {
		$lang = pll_get_post_language( $post->ID );
		if ( $lang && 'bs' !== $lang ) {
			$link = home_url( '/' . $lang . '/' . ialaw_team_base( $lang ) . '/' . $post->post_name . '/' );
		}
	}
	return $link;
}, 30, 2 );

add_filter( 'post_type_archive_link', function ( $link, $post_type ) {
	if ( 'advokat' === $post_type ) {
		return ialaw_team_archive_url();
	}
	if ( 'vodic' === $post_type && 'bs' !== ialaw_lang() ) {
		return home_url( '/vodici/' );
	}
	return $link;
}, 30, 2 );

// Same slug for a team member in every language (Polylang free would append "-2").
add_filter( 'wp_unique_post_slug', function ( $slug, $post_id, $status, $post_type, $parent, $original ) {
	if ( 'advokat' !== $post_type || $slug === $original || ! function_exists( 'pll_get_post_language' ) ) {
		return $slug;
	}
	$lang  = pll_get_post_language( $post_id );
	$clash = get_posts( array( 'post_type' => 'advokat', 'name' => $original, 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'lang' => '' ) );
	foreach ( $clash as $cid ) {
		if ( (int) $cid !== (int) $post_id && pll_get_post_language( $cid ) === $lang ) {
			return $slug;
		}
	}
	return $original;
}, 20, 6 );

/* -------------------------------------------------------------------------
 * <html lang>.
 * ---------------------------------------------------------------------- */
add_filter( 'language_attributes', function () {
	return 'lang="' . esc_attr( ialaw_hreflang_code( ialaw_lang() ) ) . '"';
}, 20 );

// Polylang's own hreflang output is replaced by ours.
add_filter( 'pll_rel_hreflang_attributes', '__return_empty_array' );

/* -------------------------------------------------------------------------
 * Translations of the current request: [ lang => url ].
 * ---------------------------------------------------------------------- */
function ialaw_current_translations() {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return array( 'bs' => ialaw_seo_canonical() );
	}
	$out   = array();
	$langs = pll_languages_list( array( 'fields' => 'slug' ) );

	if ( is_front_page() ) {
		foreach ( $langs as $l ) {
			if ( ialaw_lang_has_home( $l ) ) {
				$out[ $l ] = pll_home_url( $l );
			}
		}
	} elseif ( is_home() && function_exists( 'ialaw_fokus_type_page' ) && ialaw_fokus_type_page() ) {
		foreach ( pll_get_post_translations( ialaw_fokus_page_id( ialaw_lang() ) ) as $l => $pid ) {
			if ( 'publish' === get_post_status( $pid ) ) {
				$out[ $l ] = ialaw_fokus_url( ialaw_fokus_type_page(), '', $l );
			}
		}
	} elseif ( is_singular() || is_home() ) {
		$id = is_home() ? (int) get_option( 'page_for_posts' ) : get_queried_object_id();
		if ( is_home() ) {
			$id = (int) pll_get_post( $id, ialaw_lang() ) ?: $id;
		}
		foreach ( pll_get_post_translations( $id ) as $l => $pid ) {
			if ( 'publish' === get_post_status( $pid ) && ! get_post_meta( $pid, 'seo_noindex', true ) ) {
				$out[ $l ] = get_permalink( $pid );
			}
		}
	} elseif ( is_tax( 'vodic_kategorija' ) ) {
		foreach ( pll_get_term_translations( get_queried_object_id() ) as $l => $tid ) {
			$out[ $l ] = get_term_link( (int) $tid );
		}
	} elseif ( is_post_type_archive( 'advokat' ) ) {
		foreach ( $langs as $l ) {
			if ( get_posts( array( 'post_type' => 'advokat', 'lang' => $l, 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
				$out[ $l ] = ialaw_team_archive_url( $l );
			}
		}
	} elseif ( is_post_type_archive( 'vodic' ) ) {
		$out['bs'] = home_url( '/vodici/' );
	}

	// Order by language list.
	$sorted = array();
	foreach ( $langs as $l ) {
		if ( ! empty( $out[ $l ] ) && is_string( $out[ $l ] ) ) {
			$sorted[ $l ] = $out[ $l ];
		}
	}
	return $sorted;
}

/* -------------------------------------------------------------------------
 * hreflang tags (indexable pages only; noindex/paginated pages carry none).
 * ---------------------------------------------------------------------- */
add_action( 'wp_head', function () {
	if ( is_404() || is_search() || is_paged() || 0 === strpos( ialaw_seo_robots(), 'noindex' ) ) {
		return;
	}
	$tr = ialaw_current_translations();
	if ( ! $tr ) {
		return;
	}
	foreach ( $tr as $l => $url ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( ialaw_hreflang_code( $l ) ) . '" href="' . esc_url( $url ) . '">' . "\n";
	}
	$default = $tr['en'] ?? ( $tr['bs'] ?? reset( $tr ) );
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $default ) . '">' . "\n";
}, 2 );

/* -------------------------------------------------------------------------
 * Language switcher (BS | EN | DE) in the header.
 * ---------------------------------------------------------------------- */
function ialaw_language_switcher() {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return '';
	}
	$tr    = ialaw_current_translations();
	$cur   = ialaw_lang();
	$items = array();
	foreach ( pll_languages_list( array( 'fields' => 'slug' ) ) as $l ) {
		if ( ! ialaw_lang_has_home( $l ) ) {
			continue; // Never link to a URL that does not exist.
		}
		$url   = $tr[ $l ] ?? pll_home_url( $l );
		$label = 'bs' === $l ? 'BA' : strtoupper( $l ); // Bosnian is labelled BA (client request).
		if ( $l === $cur ) {
			$items[] = '<span class="on" aria-current="true">' . esc_html( $label ) . '</span>';
		} else {
			$items[] = '<a href="' . esc_url( $url ) . '" hreflang="' . esc_attr( ialaw_hreflang_code( $l ) ) . '" lang="' . esc_attr( ialaw_hreflang_code( $l ) ) . '">' . esc_html( $label ) . '</a>';
		}
	}
	if ( count( $items ) < 2 ) {
		return '';
	}
	return '<nav class="lang" aria-label="' . esc_attr( ialaw_t( 'Jezik', 'Language', 'Sprache' ) ) . '">' . implode( '<span aria-hidden="true"> | </span>', $items ) . '</nav>';
}

/* -------------------------------------------------------------------------
 * Option-page links (prefooter, desks) follow the current language:
 * a BA link is swapped for its translation, or dropped when none exists.
 * ---------------------------------------------------------------------- */
function ialaw_localize_link( $link ) {
	if ( empty( $link['url'] ) || 'bs' === ialaw_lang() || ! function_exists( 'pll_get_post' ) ) {
		return $link;
	}
	$id = url_to_postid( $link['url'] );
	if ( ! $id ) {
		$path = trim( (string) wp_parse_url( $link['url'], PHP_URL_PATH ), '/' );
		$p    = get_page_by_path( $path, OBJECT, array( 'usluga', 'page', 'post', 'vodic' ) );
		$id   = $p ? $p->ID : 0;
	}
	if ( ! $id ) {
		return 0 === strpos( $link['url'], home_url() ) ? null : $link;
	}
	$tr = pll_get_post( $id, ialaw_lang() );
	if ( ! $tr || 'publish' !== get_post_status( $tr ) ) {
		return null;
	}
	return array_merge( $link, array( 'url' => get_permalink( $tr ), 'title' => html_entity_decode( get_the_title( $tr ) ) ) );
}

/* -------------------------------------------------------------------------
 * Page templates by translation (EN "areas-of-expertise" uses the same template).
 * ---------------------------------------------------------------------- */
add_filter( 'template_include', function ( $template ) {
	if ( ! is_page() || ! function_exists( 'pll_get_post' ) || 'bs' === ialaw_lang() ) {
		return $template;
	}
	$ba = pll_get_post( get_queried_object_id(), 'bs' );
	if ( $ba ) {
		$slug = get_post_field( 'post_name', $ba );
		$file = locate_template( 'page-' . $slug . '.php' );
		if ( $file ) {
			return $file;
		}
	}
	return $template;
} );

/* -------------------------------------------------------------------------
 * A language without a published home page (DE for now) has no public URLs:
 * the /de/ folder is prepared, but returns 404 until DE content exists.
 * ---------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return;
	}
	$lang = ialaw_lang();
	if ( 'bs' !== $lang && ! ialaw_lang_has_home( $lang ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 2 );

/**
 * Theme UI strings for EN/DE (content itself comes from the translated posts).
 *
 * @param string $bs Bosnian string as used in templates.
 * @return string
 */
function ialaw__( $bs ) {
	static $dict = array(
		'en' => array(
			'Politika privatnosti' => 'Privacy policy',
			'Kako obrađujemo vaše podatke:' => 'How we process your data:',
			'Naše oblasti rada' => 'Our areas of expertise',
			'Pravna podrška kompanijama kroz cijeli poslovni ciklus — od ulaska na tržište do kompleksnih transakcija.' => 'Legal support for companies across the entire business cycle — from market entry to complex transactions.',
			'Oblast rada' => 'Area of expertise',
			'Saznajte više' => 'Learn more',
			'Razgovor o poslovnom pitanju' => 'Discuss a business matter',
			'Potrebna vam je pravna podrška?' => 'Do you need legal support?',
			'Razgovarajmo o investiciji, transakciji ili pravnim pitanjima vašeg poslovanja.' => 'Let us discuss your investment, transaction or the legal questions of your business.',
			'Iskustva klijenata' => 'Client experience',
			'Riječi kompanija s kojima sarađujemo.' => 'In the words of the companies we work with.',
			'Naši ljudi' => 'Our people',
			'Upoznajte advokate i pravne savjetnike IA Law Firm.' => 'Meet the attorneys and legal advisers of IA Law Firm.',
			'Podrška međunarodnom poslovanju' => 'Support for international business',
			'Pravna podrška kompanijama s njemačkog govornog područja pri ulasku na tržište, investiranju i poslovanju u Bosni i Hercegovini.' => 'Legal support for companies from German-speaking countries entering the market, investing and doing business in Bosnia and Herzegovina.',
			'Pravna podrška turskim investitorima i kompanijama u poslovnim odnosima i ulaganjima u Bosni i Hercegovini.' => 'Legal support for Turkish investors and companies in business relations and investments in Bosnia and Herzegovina.',
			'Urednički odabrani stručni tekstovi iz naših oblasti rada.' => 'Selected expert articles from our areas of expertise.',
			'Razgovarajmo o vašem poslovanju.' => "Let's talk about your business.",
			'Investicije, transakcije i kontinuirana pravna podrška kompanijama.' => 'Investments, transactions and ongoing legal support for companies.',
			'Pogledajte naše usluge' => 'See our services',
			'Razgovarajmo o vašem pitanju' => "Let's discuss your question",
			'Povezujemo poslovne i pravne odluke' => 'Connecting business and legal decisions',
			'Naša podrška' => 'Our support',
			'Područje savjetovanja' => 'Advisory area',
			'Pravno savjetovanje koje prati poslovnu odluku.' => 'Legal advice that follows the business decision.',
			'Relevantna dokumentacija, poslovni rizik, regulatorni zahtjevi i realizacija projekta sagledavaju se kao povezane cjeline. Svaka usluga se prilagođava činjenicama i nadležnoj jurisdikciji.' => 'Documentation, business risk, regulatory requirements and project delivery are considered as one whole. Each service is tailored to the facts and the competent jurisdiction.',
			'Dublje u temu' => 'Deeper into the topic',
			'Povezane usluge i vodiči' => 'Related services and guides',
			'Povezana usluga' => 'Related service',
			'Pogledajte stranicu' => 'View page',
			'Praktična pitanja' => 'Practical questions',
			'Šta klijenti najčešće žele razjasniti?' => 'What do clients most often want to clarify?',

			'Analize i vodiči na temu' => 'Analyses and guides on the topic',
			'Filteri' => 'Filters',
			'Izdvojeno' => 'Featured',
			'Međunarodna podrška' => 'International support',
			'Naša ekspertiza' => 'Our expertise',
			'Oblasti rada' => 'Areas of expertise',
			'Ostale usluge' => 'Other services',
			'Podtema' => 'Subtopic',
			'Pomažemo kompanijama da urede obradu ličnih podataka, interne procedure i odnose sa zaposlenima, klijentima i poslovnim partnerima.' => 'We help companies organise the processing of personal data, internal procedures and relations with employees, clients and business partners.',
			'Povezane analize i vodiči' => 'Related analyses and guides',
			'Pravna podrška njemačkim kompanijama i investitorima pri ulasku na tržište, ulaganju i poslovanju u Bosni i Hercegovini.' => 'Legal support for German companies and investors entering the market, investing and doing business in Bosnia and Herzegovina.',
			'Pravna podrška turskim kompanijama i investitorima pri ulasku na tržište, ulaganju i poslovanju u Bosni i Hercegovini.' => 'Legal support for Turkish companies and investors entering the market, investing and doing business in Bosnia and Herzegovina.',
			'Pravna podrška u zaštiti podataka' => 'Legal support in data protection',
			'Pravne analize, praktični vodiči i novosti za kompanije i investitore koji posluju u Bosni i Hercegovini.' => 'Legal analyses, practical guides and news for companies and investors doing business in Bosnia and Herzegovina.',
			'Razgovarajmo o vašem poslovanju' => 'Let\'s talk about your business',
			'Sve' => 'All',
			'Sve objave' => 'All posts',
			'Sve objave na temu' => 'All posts on the topic',
			'Tema' => 'Topic',
			'Teme' => 'Topics',
			'U fokusu' => 'In focus',
			'Upoznajte German Desk' => 'Meet the German Desk',
			'Upoznajte Turkish Desk' => 'Meet the Turkish Desk',
			'Upoznajte naš tim' => 'Meet our team',
			'Usluge u okviru oblasti' => 'Services within the area',
			'Vrsta' => 'Type',
			'Zaštita ličnih podataka u poslovanju' => 'Data protection in business',
			'Članstva' => 'Memberships',
			'Naš tim'                     => 'Our team',
			'Vodiči za poslodavce'        => 'Insights',
			'Vodiči'                      => 'Insights',
			'Usluge'                      => 'Services',
			'Kontakt'                     => 'Contact',
			'Konsultacija'                => 'Consultation',
			'Zatražite ponudu'            => 'Request an offer',
			'Vodiči na temu'              => 'Related insights',
			'Svi vodiči'                  => 'All insights',
			'Povezane usluge'             => 'Related services',
			'Česta pitanja'               => 'Frequently asked questions',
			'Zašto IA Law Firm'           => 'Why IA Law Firm',
			'Tim'                         => 'Team',
			'Sljedeća'                    => 'Next',
			'Prethodna'                   => 'Previous',
			'Povezani vodiči'             => 'Related insights',
			'Obrazac za preuzimanje'      => 'Template download',
			'Novosti'                     => 'News',
			'Cijeli tim'                  => 'Full team',
			'Stranica nije pronađena'     => 'Page not found',
			'Procedura korak po korak'    => 'Step-by-step procedure',
			'Pretraga'                    => 'Search',
			'Potrebna dokumentacija'      => 'Required documents',
			'Koliko traje i koliko košta' => 'Duration and cost',
			'Kontaktirajte nas'           => 'Contact us',
			'Zakažite konsultaciju'       => 'Book a consultation',
			'Preuzmi PDF'                 => 'Download PDF',
			'Preuzmi Word'                => 'Download Word',
			'Preuzmi obrazac'             => 'Download template',
			'Pogledajte uslugu'           => 'See the service',
			'Nema sadržaja.'              => 'No content.',
			'Stranica koju tražite ne postoji ili je premještena.' => 'The page you are looking for does not exist or has been moved.',
			'Početna'                     => 'Home',
			'Kancelarije'                 => 'Offices',
			'Pošaljite upit'              => 'Send inquiry',
			'Pitanje iz radnog ili privrednog prava? Kontaktirajte naš tim.' => 'A question about employment or business law? Contact our team.',
			'IA Law Firm'                 => 'IA Law Firm',
		),
	);
	$l = ialaw_lang();
	return $dict[ $l ][ $bs ] ?? $bs;
}

/**
 * Team member URLs share the slug across languages: resolve the post of the
 * requested language explicitly (BA has no prefix, so Polylang does not filter it).
 */
add_filter( 'request', function ( $vars ) {
	if ( empty( $vars['advokat'] ) || ! empty( $vars['feed'] ) || ! function_exists( 'pll_get_post_language' ) ) {
		return $vars;
	}
	$lang = $vars['lang'] ?? 'bs';
	foreach ( get_posts( array( 'post_type' => 'advokat', 'name' => $vars['advokat'], 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '' ) ) as $id ) {
		if ( pll_get_post_language( $id ) === $lang ) {
			return array( 'p' => $id, 'post_type' => 'advokat', 'lang' => $lang );
		}
	}
	return $vars;
}, 5 );

/**
 * Team index H1 / title on EN and DE (the option holds the BA text).
 */
function ialaw_team_h1() {
	return 'bs' === ialaw_lang() ? ialaw_opt( 'tim_h1', 'Naš tim' ) : ialaw__( 'Naš tim' );
}
