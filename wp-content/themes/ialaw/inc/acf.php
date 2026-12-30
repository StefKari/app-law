<?php
/**
 * ACF Pro: options page and field groups for every page type.
 *
 * Field groups are registered in PHP so they are versioned with the theme.
 * All front-end output reads from these fields (nothing is hardcoded in templates).
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin notice when ACF Pro is missing.
 */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		echo '<div class="notice notice-error"><p>Tema IA Law Firm zahtijeva aktivan plugin Advanced Custom Fields PRO.</p></div>';
	}
} );

/**
 * Build an ACF field definition with a stable key.
 *
 * @param string $group  Group prefix used in the key.
 * @param string $type   ACF field type.
 * @param string $name   Field name.
 * @param string $label  Field label.
 * @param array  $extra  Extra settings.
 * @return array
 */
function ialaw_f( $group, $type, $name, $label, $extra = array() ) {
	$field = array_merge(
		array(
			'key'   => 'field_ialaw_' . $group . '_' . $name,
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		),
		$extra
	);
	if ( ! empty( $field['sub_fields'] ) ) {
		foreach ( $field['sub_fields'] as &$sub ) {
			$sub['key'] = 'field_ialaw_' . $group . '_' . $name . '_' . $sub['name'];
		}
		unset( $sub );
	}
	if ( ! empty( $field['layouts'] ) ) {
		foreach ( $field['layouts'] as &$layout ) {
			$layout['key'] = 'layout_ialaw_' . $group . '_' . $name . '_' . $layout['name'];
			foreach ( $layout['sub_fields'] as &$sub ) {
				$sub['key'] = 'field_ialaw_' . $group . '_' . $name . '_' . $layout['name'] . '_' . $sub['name'];
			}
			unset( $sub );
		}
		unset( $layout );
	}
	return $field;
}

/**
 * Short helper for a tab field.
 */
function ialaw_tab( $group, $label ) {
	return ialaw_f( $group, 'tab', 'tab_' . sanitize_title( $label ), $label, array( 'placement' => 'top' ) );
}

/**
 * Sub-field helper (key is filled in by ialaw_f()).
 */
function ialaw_sub( $type, $name, $label, $extra = array() ) {
	return array_merge( array( 'name' => $name, 'label' => $label, 'type' => $type ), $extra );
}

/**
 * Reusable FAQ repeater.
 */
function ialaw_faq_field( $group, $default_title ) {
	return array(
		ialaw_f( $group, 'text', 'faq_naslov', 'FAQ naslov (H2)', array( 'placeholder' => $default_title ) ),
		ialaw_f(
			$group,
			'repeater',
			'faq',
			'Česta pitanja (FAQPage schema)',
			array(
				'layout'       => 'block',
				'button_label' => 'Dodaj pitanje',
				'instructions' => '5 do 8 pitanja; odgovor 40 do 80 riječi. Tekst je uvijek u HTML-u (details/summary).',
				'sub_fields'   => array(
					ialaw_sub( 'text', 'pitanje', 'Pitanje', array( 'required' => 1 ) ),
					ialaw_sub( 'wysiwyg', 'odgovor', 'Odgovor', array( 'required' => 1, 'media_upload' => 0, 'toolbar' => 'basic', 'tabs' => 'visual' ) ),
				),
			)
		),
	);
}

/**
 * Reusable link list (title + links) for prefooter columns.
 */
function ialaw_prefooter_field( $group, $name, $label ) {
	return ialaw_f(
		$group,
		'repeater',
		$name,
		$label,
		array(
			'layout'       => 'block',
			'button_label' => 'Dodaj kolonu',
			'max'          => 4,
			'sub_fields'   => array(
				ialaw_sub( 'text', 'naslov', 'Naslov kolone' ),
				ialaw_sub(
					'repeater',
					'linkovi',
					'Linkovi',
					array(
						'layout'       => 'table',
						'button_label' => 'Dodaj link',
						'sub_fields'   => array(
							array( 'key' => 'field_ialaw_' . $group . '_' . $name . '_l_link', 'name' => 'link', 'label' => 'Link', 'type' => 'link' ),
						),
					)
				),
			),
		)
	);
}

add_action( 'acf/init', function () {

	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	/* ---------------------------------------------------------------------
	 * Options page
	 * ------------------------------------------------------------------ */
	acf_add_options_page(
		array(
			'page_title' => 'Podešavanja sajta',
			'menu_title' => 'Podešavanja sajta',
			'menu_slug'  => 'ialaw-settings',
			'capability' => 'manage_options',
			'icon_url'   => 'dashicons-admin-generic',
			'position'   => 59,
			'redirect'   => false,
		)
	);

	$g = 'opt';
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_options',
			'title'    => 'Podešavanja sajta',
			'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'ialaw-settings' ) ) ),
			'fields'   => array(
				ialaw_tab( $g, 'Kontakt i firma' ),
				ialaw_f( $g, 'image', 'logo', 'Logo', array( 'return_format' => 'array', 'instructions' => 'Ako je prazno koristi se logo iz teme.' ) ),
				ialaw_f( $g, 'text', 'logo_alt', 'Alt tekst loga', array( 'default_value' => 'IA Law Firm - Advokatsko društvo Ibrahimović & Co' ) ),
				ialaw_f( $g, 'text', 'naziv_firme', 'Pravni naziv firme', array( 'default_value' => 'Advokatsko društvo IBRAHIMOVIĆ & CO d.o.o.' ) ),
				ialaw_f( $g, 'text', 'kratki_naziv', 'Kratki naziv / brend', array( 'default_value' => 'IA Law Firm' ) ),
				ialaw_f( $g, 'text', 'telefon', 'Glavni telefon', array( 'default_value' => '+387 49 206 182' ) ),
				ialaw_f( $g, 'email', 'email', 'Glavni e-mail', array( 'default_value' => 'info@ia-lawfirm.com' ) ),
				ialaw_f( $g, 'text', 'radno_vrijeme', 'Radno vrijeme (schema openingHours)', array( 'placeholder' => 'Mo-Fr 08:00-16:00' ) ),
				ialaw_f(
					$g,
					'repeater',
					'kancelarije',
					'Kancelarije',
					array(
						'layout'       => 'table',
						'button_label' => 'Dodaj kancelariju',
						'sub_fields'   => array(
							ialaw_sub( 'text', 'grad', 'Grad' ),
							ialaw_sub( 'text', 'adresa', 'Ulica i broj' ),
							ialaw_sub( 'text', 'postanski_broj', 'Poštanski broj' ),
							ialaw_sub( 'text', 'drzava', 'Država (ISO)', array( 'default_value' => 'BA' ) ),
							ialaw_sub( 'email', 'email', 'E-mail' ),
							ialaw_sub( 'text', 'telefon', 'Telefon kancelarije' ),
							ialaw_sub( 'true_false', 'sjediste', 'Sjedište', array( 'ui' => 1 ) ),
						),
					)
				),
				ialaw_f(
					$g,
					'repeater',
					'radno_vrijeme_spec',
					'Radno vrijeme (openingHoursSpecification)',
					array(
						'layout'     => 'table',
						'sub_fields' => array(
							ialaw_sub( 'text', 'dani', 'Dani (npr. Monday, Tuesday, Wednesday, Thursday, Friday)' ),
							ialaw_sub( 'text', 'od', 'Od (08:00)' ),
							ialaw_sub( 'text', 'do', 'Do (16:00)' ),
						),
					)
				),
				ialaw_f( $g, 'text', 'geo_lat', 'Geo: latitude (sjedište)' ),
				ialaw_f( $g, 'text', 'geo_lng', 'Geo: longitude (sjedište)' ),
				ialaw_f( $g, 'text', 'price_range', 'priceRange (schema)', array( 'placeholder' => '€€' ) ),
				ialaw_f( $g, 'textarea', 'mapa_embed', 'Google mapa (iframe src URL)', array( 'rows' => 2, 'instructions' => 'Samo URL iz embed koda; iframe se učitava lazy.' ) ),
				ialaw_f(
					$g,
					'repeater',
					'desk_linkovi',
					'Desk linkovi (German / Turkish desk)',
					array(
						'layout'     => 'table',
						'sub_fields' => array( array( 'key' => 'field_ialaw_opt_desk_link', 'name' => 'link', 'label' => 'Link', 'type' => 'link' ) ),
					)
				),

				ialaw_tab( $g, 'Društvene mreže / sameAs' ),
				ialaw_f( $g, 'url', 'linkedin', 'LinkedIn stranica firme' ),
				ialaw_f(
					$g,
					'repeater',
					'same_as',
					'Ostali profili (sameAs u LegalService schema)',
					array(
						'layout'     => 'table',
						'sub_fields' => array( ialaw_sub( 'url', 'url', 'URL' ) ),
					)
				),
				ialaw_f( $g, 'textarea', 'knows_about', 'Oblasti (knowsAbout), jedna po liniji', array( 'rows' => 4 ) ),

				ialaw_tab( $g, 'Forme i CTA' ),
				ialaw_f( $g, 'text', 'forma_kontakt', 'Shortcode forme: kontakt (home, kontakt)', array( 'placeholder' => '[contact-form-7 id="..."]' ) ),
				ialaw_f( $g, 'text', 'forma_upit', 'Shortcode forme: upit / ponuda (usluga sidebar)' ),
				ialaw_f( $g, 'text', 'forma_konsultacija', 'Shortcode forme: konsultacija (advokat sidebar)' ),
				ialaw_f( $g, 'text', 'header_cta_label', 'Header CTA tekst', array( 'default_value' => 'Konsultacija' ) ),
				ialaw_f( $g, 'link', 'header_cta_link', 'Header CTA link' ),
				ialaw_f( $g, 'text', 'vodic_sidebar_naslov', 'Vodič sidebar: naslov konsultacije', array( 'default_value' => 'Konsultacija' ) ),
				ialaw_f( $g, 'textarea', 'vodic_sidebar_tekst', 'Vodič sidebar: tekst', array( 'rows' => 2, 'default_value' => 'Imate pitanje iz radnog ili privrednog prava? Odgovaramo u roku od 24 h.' ) ),
				ialaw_f( $g, 'link', 'vodic_sidebar_link', 'Vodič sidebar: link' ),

				ialaw_tab( $g, 'Prefooter' ),
				ialaw_f( $g, 'message', 'prefooter_info', 'Prefooter', array( 'message' => 'Max 40 linkova. Podrazumijevani set se koristi za sve tipove stranica; ako tip stranice ima svoj set, on ga zamjenjuje. Kolona "Kancelarije" se dodaje automatski.' ) ),
				ialaw_prefooter_field( $g, 'prefooter_default', 'Podrazumijevani prefooter' ),
				ialaw_prefooter_field( $g, 'prefooter_home', 'Prefooter: Home' ),
				ialaw_prefooter_field( $g, 'prefooter_usluga', 'Prefooter: Usluga' ),
				ialaw_prefooter_field( $g, 'prefooter_kategorija', 'Prefooter: Kategorija vodiča' ),
				ialaw_prefooter_field( $g, 'prefooter_vodic', 'Prefooter: Vodič' ),
				ialaw_prefooter_field( $g, 'prefooter_advokat', 'Prefooter: Advokat / Tim' ),

				ialaw_tab( $g, 'SEO' ),
				ialaw_f( $g, 'text', 'seo_brand', 'Brend sufiks u title tagu', array( 'default_value' => 'IA Law Firm' ) ),
				ialaw_f( $g, 'textarea', 'seo_home_description', 'Meta description: home (fallback)', array( 'rows' => 2 ) ),
				ialaw_f( $g, 'image', 'seo_og_image', 'Podrazumijevana OG slika', array( 'return_format' => 'id' ) ),
				ialaw_f( $g, 'text', 'tim_h1', 'Tim (arhiva): H1', array( 'default_value' => 'Naš tim' ) ),
				ialaw_f( $g, 'textarea', 'tim_uvod', 'Tim (arhiva): uvod', array( 'rows' => 3 ) ),
				ialaw_f( $g, 'text', 'tim_seo_title', 'Tim (arhiva): SEO title' ),
				ialaw_f( $g, 'textarea', 'tim_seo_description', 'Tim (arhiva): meta description', array( 'rows' => 2 ) ),
				ialaw_f( $g, 'text', 'vodici_h1', 'Vodiči (indeks): H1', array( 'default_value' => 'Vodiči za poslodavce' ) ),
				ialaw_f( $g, 'wysiwyg', 'vodici_uvod', 'Vodiči (indeks): uvod', array( 'media_upload' => 0, 'toolbar' => 'basic' ) ),
				ialaw_f( $g, 'text', 'vodici_seo_title', 'Vodiči (indeks): SEO title' ),
				ialaw_f( $g, 'textarea', 'vodici_seo_description', 'Vodiči (indeks): meta description', array( 'rows' => 2 ) ),
				ialaw_f( $g, 'text', 'footer_copyright', 'Footer copyright', array( 'default_value' => '© Advokatsko društvo IBRAHIMOVIĆ & CO d.o.o.' ) ),
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * Home page
	 * ------------------------------------------------------------------ */
	$g = 'home';
	acf_add_local_field_group(
		array(
			'key'            => 'group_ialaw_home',
			'title'          => 'Home page',
			'location'       => array( array( array( 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ) ) ),
			'hide_on_screen' => array( 'the_content' ),
			'fields'         => array(
				ialaw_tab( $g, 'Hero' ),
				ialaw_f( $g, 'text', 'hero_h1', 'H1', array( 'default_value' => 'Advokat za radno i privredno pravo u Bosni i Hercegovini', 'instructions' => 'Jedini H1 na stranici.' ) ),
				ialaw_f( $g, 'text', 'hero_eyebrow', 'Nadnaslov iznad H1', array( 'instructions' => 'Mala linija iznad H1, npr. "IA Law Firm · Business law in Bosnia & Herzegovina".' ) ),
				ialaw_f( $g, 'textarea', 'hero_lead', 'Lead tekst', array( 'rows' => 3 ) ),
				ialaw_f( $g, 'link', 'hero_cta', 'Primarni CTA' ),
				ialaw_f( $g, 'link', 'hero_cta2', 'Sekundarni CTA' ),
				ialaw_f( $g, 'true_false', 'hero_telefon', 'Prikaži telefon u hero-u', array( 'ui' => 1, 'default_value' => 1 ) ),

				ialaw_tab( $g, 'Usluge' ),
				ialaw_f( $g, 'text', 'usluge_naslov', 'Naslov sekcije (H2)', array( 'default_value' => 'Usluge' ) ),
				ialaw_f( $g, 'relationship', 'usluge', 'Usluge (kartice)', array( 'post_type' => array( 'usluga' ), 'filters' => array( 'search' ), 'return_format' => 'id', 'max' => 9, 'instructions' => 'LVL1 hub usluge. Opis kartice dolazi iz polja "Opis za karticu" na usluzi.' ) ),

				ialaw_tab( $g, 'Zašto mi' ),
				ialaw_f( $g, 'text', 'zasto_naslov', 'Naslov sekcije (H2)', array( 'default_value' => 'Zašto IA Law Firm' ) ),
				ialaw_f(
					$g,
					'repeater',
					'brojevi',
					'Brojevi',
					array(
						'layout'     => 'table',
						'max'        => 6,
						'sub_fields' => array(
							ialaw_sub( 'text', 'vrijednost', 'Vrijednost' ),
							ialaw_sub( 'text', 'opis', 'Opis' ),
						),
					)
				),
				ialaw_f( $g, 'wysiwyg', 'zasto_tekst', 'Tekst (300 do 500 riječi)', array( 'media_upload' => 0 ) ),
				ialaw_f(
					$g,
					'repeater',
					'clanstva',
					'Članstva i priznanja (logotipi)',
					array(
						'layout'     => 'table',
						'sub_fields' => array(
							ialaw_sub( 'text', 'naziv', 'Naziv' ),
							ialaw_sub( 'image', 'logo', 'Logo', array( 'return_format' => 'id', 'preview_size' => 'thumbnail' ) ),
							ialaw_sub( 'url', 'slika_url', 'Spoljna slika (SVG bedž, ako nema loga)' ),
							ialaw_sub( 'url', 'url', 'URL' ),
						),
					)
				),

				ialaw_tab( $g, 'Priznanja i preporuke' ),
				ialaw_f(
					$g,
					'repeater',
					'priznanja',
					'Priznanja i rangiranja (traka ispod hero-a)',
					array(
						'layout'       => 'table',
						'max'          => 4,
						'button_label' => 'Dodaj priznanje',
						'instructions' => 'Samo priznanja koja je IA potvrdila. Ako je prazno, traka prikazuje članstva i priznanja iz taba "Zašto mi".',
						'sub_fields'   => array(
							ialaw_sub( 'text', 'naziv', 'Naziv (npr. Legal 500)' ),
							ialaw_sub( 'text', 'opis', 'Status / godina' ),
							ialaw_sub( 'image', 'logo', 'Logo', array( 'return_format' => 'id', 'preview_size' => 'thumbnail' ) ),
							ialaw_sub( 'url', 'url', 'URL' ),
						),
					)
				),
				ialaw_f(
					$g,
					'repeater',
					'preporuke',
					'Preporuke klijenata',
					array(
						'layout'       => 'block',
						'max'          => 6,
						'button_label' => 'Dodaj preporuku',
						'instructions' => 'Preporuke se objavljuju isključivo uz saglasnost klijenta, na jeziku na kojem su napisane. Ako je prazno, blok se ne prikazuje.',
						'sub_fields'   => array(
							ialaw_sub( 'textarea', 'tekst', 'Preporuka', array( 'rows' => 3 ) ),
							ialaw_sub( 'text', 'autor', 'Kompanija / osoba' ),
						),
					)
				),

				ialaw_tab( $g, 'U fokusu' ),
				ialaw_f( $g, 'relationship', 'fokus_clanci', 'Izdvojeni tekstovi (3)', array( 'post_type' => array( 'post' ), 'return_format' => 'id', 'max' => 3, 'instructions' => 'Tri teksta iz različitih oblasti za sekciju "U fokusu" na početnoj.' ) ),
				ialaw_tab( $g, 'Vodiči' ),
				ialaw_f( $g, 'text', 'vodici_naslov', 'Naslov sekcije (H2)', array( 'default_value' => 'Vodiči za poslodavce' ) ),
				ialaw_f( $g, 'relationship', 'vodici', 'Istaknuti vodiči', array( 'post_type' => array( 'vodic' ), 'filters' => array( 'search', 'taxonomy' ), 'return_format' => 'id', 'max' => 6, 'instructions' => 'Ako je prazno, prikazuju se 3 najnovija vodiča.' ) ),
				ialaw_f( $g, 'text', 'vodici_link_label', 'Tekst linka na indeks vodiča', array( 'default_value' => 'Svi vodiči' ) ),

				ialaw_tab( $g, 'Tim' ),
				ialaw_f( $g, 'text', 'tim_naslov', 'Naslov sekcije (H2)', array( 'default_value' => 'Naš tim' ) ),
				ialaw_f( $g, 'relationship', 'tim', 'Istaknuti članovi tima', array( 'post_type' => array( 'advokat' ), 'return_format' => 'id', 'max' => 6, 'instructions' => 'Ako je prazno, prikazuju se prva 3 po redoslijedu.' ) ),
				ialaw_f( $g, 'text', 'tim_link_label', 'Tekst linka na tim', array( 'default_value' => 'Cijeli tim' ) ),

				ialaw_tab( $g, 'Kontakt' ),
				ialaw_f( $g, 'text', 'kontakt_naslov', 'Naslov sekcije (H2)', array( 'default_value' => 'Kontakt' ) ),
				ialaw_f( $g, 'textarea', 'kontakt_tekst', 'Tekst iznad forme', array( 'rows' => 2 ) ),
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * Usluga
	 * ------------------------------------------------------------------ */
	$g = 'usl';
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_usluga',
			'title'    => 'Usluga: sadržaj po šablonu',
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'usluga' ) ) ),
			'position' => 'normal',
			'fields'   => array_merge(
				array(
					ialaw_tab( $g, 'ATF' ),
					ialaw_f( $g, 'text', 'h1', 'H1 (ako se razlikuje od naslova)', array( 'instructions' => 'Primarni KW, npr. "Osnivanje d.o.o. u Bosni i Hercegovini".' ) ),
					ialaw_f( $g, 'textarea', 'kratki_odgovor', 'Kratki odgovor ispod H1', array( 'rows' => 3, 'instructions' => 'Rok, cijena, entiteti u 2 do 3 rečenice (vidljivo bez skrola na mobilnom).' ) ),
					ialaw_f( $g, 'text', 'cta_label', 'CTA tekst', array( 'default_value' => 'Zatražite ponudu' ) ),
					ialaw_f( $g, 'textarea', 'kartica_opis', 'Opis za karticu (home, povezane usluge)', array( 'rows' => 2 ) ),
					ialaw_f( $g, 'text', 'service_type', 'serviceType (schema)', array( 'instructions' => 'Ako je prazno, koristi se naslov.' ) ),

					ialaw_tab( $g, 'Struktura' ),
					ialaw_f(
						$g,
						'select',
						'tip_stranice',
						'Tip stranice (po fajlu Struktura sajta)',
						array(
							'choices'       => array(
								'usluga'     => 'Usluga / pod-usluga',
								'hub'        => 'Usluga (hub)',
								'postojeca'  => 'Usluga (postojeća)',
								'oblast'     => 'Oblast (hub oblasti)',
								'industrija' => 'Industrija',
							),
							'default_value' => 'usluga',
							'instructions'  => 'Oblast = jedna od 5 poslovnih oblasti (kolone mega-menija i /polja-ekspertize/). Industrija = stranica ispod /industrije/.',
						)
					),
					ialaw_f(
						$g,
						'post_object',
						'oblast',
						'Oblast (roditelj u breadcrumb-u)',
						array(
							'post_type'     => array( 'usluga' ),
							'return_format' => 'id',
							'allow_null'    => 1,
							'instructions'  => 'Breadcrumb: Početna > Oblast > (hub) > stranica. Potrebno kada URL ne sadrži oblast (npr. /osnivanje-firme/ pripada oblasti /investiranje-u-bih/). Pod-usluge nasljeđuju oblast od svog huba.',
						)
					),

					ialaw_tab( $g, 'Šta obuhvata' ),
					ialaw_f( $g, 'text', 'obuhvata_naslov', 'Naslov sekcije (H2)', array( 'instructions' => 'Tekst sekcije je glavni editor (sadržaj stranice). Ako je naslov prazan, H2 se ne prikazuje.' ) ),

					ialaw_tab( $g, 'Povezani tekstovi' ),
					ialaw_f( $g, 'relationship', 'povezani_tekstovi', 'Povezane analize i vodiči (do 3)', array( 'post_type' => array( 'post' ), 'return_format' => 'id', 'max' => 3, 'filters' => array( 'search', 'taxonomy' ), 'instructions' => 'Ručno izabrani tekstovi za blok "Povezane analize i vodiči". Ako je prazno, bira se automatski (bez novosti).' ) ),

					ialaw_tab( $g, 'Oblast: koncept' ),
					ialaw_f( $g, 'message', 'o_info', 'Raspored stranice oblasti', array( 'message' => 'Samo za tip "Oblast". Kada je popunjeno polje "Naša podrška", stranica se prikazuje u novom rasporedu (hero sa koracima, podrška, IA pristup, povezane usluge i vodiči, pitanja, kontakt).' ) ),
					ialaw_f( $g, 'text', 'o_eyebrow', 'Nadnaslov iznad H1', array( 'instructions' => 'Npr. "Investicije i poslovanje · IA Law Firm".' ) ),
					ialaw_f( $g, 'text', 'o_koraci_naslov', 'Okvir u hero-u: naslov', array( 'instructions' => 'Npr. "Od ideje do realizacije investicije".' ) ),
					ialaw_f( $g, 'textarea', 'o_koraci', 'Okvir u hero-u: koraci (jedan po redu)', array( 'rows' => 4 ) ),
					ialaw_f( $g, 'text', 'o_podrska_naslov', 'Naša podrška: naslov (H2)' ),
					ialaw_f( $g, 'textarea', 'o_podrska_uvod', 'Naša podrška: uvod', array( 'rows' => 2 ) ),
					ialaw_f(
						$g,
						'repeater',
						'o_podrska',
						'Naša podrška: kartice',
						array(
							'layout'       => 'block',
							'button_label' => 'Dodaj karticu',
							'sub_fields'   => array(
								ialaw_sub( 'text', 'ime', 'Naslov (H3)' ),
								ialaw_sub( 'textarea', 'opis', 'Tekst', array( 'rows' => 4 ) ),
								ialaw_sub( 'text', 'sidro', 'Sidro (npr. osnivanje-drustva)', array( 'instructions' => 'Za link iz menija direktno na ovu karticu: /stranica-oblasti/#sidro.' ) ),
							),
						)
					),
					ialaw_f( $g, 'text', 'o_pristup_naslov', 'IA pristup: naslov', array( 'instructions' => 'Ako je prazno: "Pravno savjetovanje koje prati poslovnu odluku."' ) ),
					ialaw_f( $g, 'textarea', 'o_pristup_tekst', 'IA pristup: tekst', array( 'rows' => 3 ) ),
					ialaw_f( $g, 'text', 'o_dublje_naslov', 'Povezane usluge i vodiči: naslov (H2)' ),
					ialaw_f( $g, 'textarea', 'o_dublje_uvod', 'Povezane usluge i vodiči: uvod', array( 'rows' => 2 ) ),
					ialaw_f(
						$g,
						'repeater',
						'o_dublje',
						'Povezane usluge i vodiči: kartice',
						array(
							'layout'       => 'table',
							'button_label' => 'Dodaj karticu',
							'instructions' => 'Naziv i planirani URL (SEO struktura). Kartica postaje link čim stranica na tom URL-u bude objavljena.',
							'sub_fields'   => array(
								ialaw_sub( 'text', 'naziv', 'Naziv' ),
								ialaw_sub( 'text', 'url', 'URL putanja (npr. /osnivanje-firme/doo/)' ),
							),
						)
					),

					ialaw_tab( $g, 'Oblast: usluge' ),
					ialaw_f( $g, 'text', 'oblast_usluge_naslov', 'Naslov pregleda usluga (H2)', array( 'instructions' => 'Samo za tip "Oblast". Ako je prazno: "Usluge u okviru oblasti".' ) ),
					ialaw_f(
						$g,
						'repeater',
						'oblast_usluge',
						'Usluge u okviru oblasti (pregledna stranica)',
						array(
							'layout'       => 'table',
							'button_label' => 'Dodaj uslugu',
							'instructions' => 'Kartice na preglednoj stranici oblasti. Ako stranica usluge ne postoji, kartica se prikazuje bez linka.',
							'sub_fields'   => array(
								ialaw_sub( 'text', 'naziv', 'Naziv' ),
								ialaw_sub( 'textarea', 'opis', 'Kratak opis', array( 'rows' => 2 ) ),
								ialaw_sub( 'post_object', 'stranica', 'Stranica usluge', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
								ialaw_sub( 'text', 'sidro', 'Sidro (za link iz menija)' ),
							),
						)
					),

					ialaw_tab( $g, 'Procedura' ),
					ialaw_f( $g, 'text', 'procedura_naslov', 'Naslov sekcije (H2)' ),
					ialaw_f( $g, 'wysiwyg', 'procedura_uvod', 'Uvod', array( 'media_upload' => 0, 'toolbar' => 'basic' ) ),
					ialaw_f(
						$g,
						'repeater',
						'koraci',
						'Koraci (svaki korak = H3)',
						array(
							'layout'       => 'block',
							'button_label' => 'Dodaj korak',
							'sub_fields'   => array(
								ialaw_sub( 'text', 'naslov', 'Naslov koraka' ),
								ialaw_sub( 'wysiwyg', 'tekst', 'Tekst', array( 'media_upload' => 0, 'toolbar' => 'basic' ) ),
							),
						)
					),

					ialaw_tab( $g, 'Rok i cijena' ),
					ialaw_f( $g, 'text', 'cijena_naslov', 'Naslov sekcije (H2)' ),
					ialaw_f( $g, 'wysiwyg', 'cijena_uvod', 'Uvod', array( 'media_upload' => 0, 'toolbar' => 'basic' ) ),
					ialaw_f( $g, 'text', 'tabela_kolone', 'Kolone tabele (odvojene sa |)', array( 'default_value' => 'Stavka|FBiH|Republika Srpska|Brčko distrikt' ) ),
					ialaw_f(
						$g,
						'repeater',
						'tabela',
						'Redovi tabele',
						array(
							'layout'       => 'table',
							'button_label' => 'Dodaj red',
							'instructions' => 'Ako je vrijednost ista za sve entitete, upišite je samo u prvu kolonu entiteta i ostavite ostale prazne (spaja se u jednu ćeliju).',
							'sub_fields'   => array(
								ialaw_sub( 'text', 'c1', 'Kolona 1' ),
								ialaw_sub( 'text', 'c2', 'Kolona 2' ),
								ialaw_sub( 'text', 'c3', 'Kolona 3' ),
								ialaw_sub( 'text', 'c4', 'Kolona 4' ),
							),
						)
					),

					ialaw_tab( $g, 'Dokumentacija' ),
					ialaw_f( $g, 'text', 'dokumenti_naslov', 'Naslov sekcije (H2)' ),
					ialaw_f( $g, 'wysiwyg', 'dokumenti', 'Lista dokumenata', array( 'media_upload' => 0 ) ),
					ialaw_f( $g, 'file', 'checklist_pdf', 'PDF checklist (lead magnet)', array( 'return_format' => 'array', 'mime_types' => 'pdf' ) ),
					ialaw_f( $g, 'text', 'checklist_label', 'Tekst dugmeta za PDF', array( 'default_value' => 'Preuzmite checklist (PDF)' ) ),

					ialaw_tab( $g, 'Povezano' ),
					ialaw_f( $g, 'text', 'povezane_naslov', 'Naslov: povezane usluge (H2)', array( 'default_value' => 'Povezane usluge' ) ),
					ialaw_f( $g, 'relationship', 'povezane_usluge', 'Povezane usluge', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'instructions' => 'Ako je prazno: na hub-u se prikazuju podusluge, na podusluzi ništa.' ) ),
					ialaw_f( $g, 'text', 'advokati_naslov', 'Naslov: advokati (H2)', array( 'placeholder' => 'Advokati za ovu uslugu' ) ),
					ialaw_f( $g, 'relationship', 'advokati', 'Advokati za uslugu', array( 'post_type' => array( 'advokat' ), 'return_format' => 'id' ) ),
					ialaw_f( $g, 'text', 'vodici_naslov', 'Naslov: vodiči na temu (H2)', array( 'default_value' => 'Vodiči na temu' ) ),
					ialaw_f( $g, 'relationship', 'vodici', 'Vodiči na temu', array( 'post_type' => array( 'vodic' ), 'filters' => array( 'search', 'taxonomy' ), 'return_format' => 'id' ) ),

					ialaw_tab( $g, 'FAQ' ),
				),
				ialaw_faq_field( $g, 'Česta pitanja' )
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * Vodič
	 * ------------------------------------------------------------------ */
	$g = 'vod';
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_vodic',
			'title'    => 'Vodič: sadržaj po šablonu',
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'vodic' ) ) ),
			'fields'   => array_merge(
				array(
					ialaw_tab( $g, 'ATF' ),
					ialaw_f( $g, 'text', 'h1', 'H1 (ako se razlikuje od naslova)', array( 'instructions' => '[Primarni KW]: [obećanje] (FBiH, RS, Brčko). Nikad UPPERCASE.' ) ),
					ialaw_f( $g, 'post_object', 'autor', 'Autor (advokat)', array( 'post_type' => array( 'advokat' ), 'return_format' => 'id', 'allow_null' => 1, 'instructions' => 'Author box linkuje na stranicu advokata (Article.author).' ) ),
					ialaw_f( $g, 'textarea', 'kratki_odgovor', 'Kratki odgovor (2 do 3 rečenice)', array( 'rows' => 3 ) ),
					ialaw_f( $g, 'date_picker', 'datum_azuriranja', 'Datum ažuriranja (ručno)', array( 'display_format' => 'd. m. Y.', 'return_format' => 'Ymd', 'instructions' => 'Ako je prazno, koristi se datum posljednje izmjene.' ) ),
					ialaw_f( $g, 'text', 'url_prefiks', 'URL prefiks', array( 'instructions' => 'Prazno = automatski: ispod putanje kategorije ako je ima (npr. /ugovori/ugovor-o-radu/), inače u root-u (/godisnji-odmor/). "/" = uvijek root (zadržava URL članka pretvorenog u vodič). Bilo šta drugo = ručni prefiks, npr. "investiranje-u-bih". Pri prvoj objavi URL se zaključava: promjena kategorije ga ne mijenja, a ručna promjena prefiksa ili sluga automatski pravi 301 sa stare adrese.' ) ),
					ialaw_f( $g, 'true_false', 'toc', 'Prikaži sadržaj (TOC)', array( 'ui' => 1, 'default_value' => 1, 'instructions' => 'TOC se generiše automatski iz H2/H3 naslova u tekstu.' ) ),

					ialaw_tab( $g, 'Obrazac' ),
					ialaw_f( $g, 'text', 'obrazac_naslov_sekcije', 'Naslov sekcije (H2)', array( 'placeholder' => 'Obrazac za preuzimanje' ) ),
					ialaw_f( $g, 'text', 'obrazac_naziv', 'Naziv obrasca (H3)' ),
					ialaw_f( $g, 'wysiwyg', 'obrazac_pregled', 'Opis / HTML pregled obrasca (indeksabilan tekst)', array( 'media_upload' => 0 ) ),
					ialaw_f( $g, 'file', 'obrazac_pdf', 'PDF', array( 'return_format' => 'array', 'mime_types' => 'pdf' ) ),
					ialaw_f( $g, 'file', 'obrazac_word', 'Word', array( 'return_format' => 'array', 'mime_types' => 'doc,docx' ) ),
					ialaw_f( $g, 'url', 'obrazac_lead_url', 'Lead magnet URL (opciono)', array( 'instructions' => 'Ako je popunjeno, dugme vodi na formu za preuzimanje uz e-mail umjesto direktno na fajl.' ) ),

					ialaw_tab( $g, 'FAQ' ),
				),
				ialaw_faq_field( $g, 'Česta pitanja' ),
				array(
					ialaw_tab( $g, 'CTA i povezano' ),
					ialaw_f( $g, 'text', 'cta_naslov', 'CTA naslov (H2)' ),
					ialaw_f( $g, 'textarea', 'cta_tekst', 'CTA tekst', array( 'rows' => 2 ) ),
					ialaw_f( $g, 'post_object', 'cta_usluga', 'CTA usluga', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
					ialaw_f( $g, 'text', 'cta_label', 'CTA dugme', array( 'placeholder' => 'Pogledajte uslugu' ) ),
					ialaw_f( $g, 'text', 'povezani_naslov', 'Naslov: povezani vodiči (H2)', array( 'default_value' => 'Povezani vodiči' ) ),
					ialaw_f( $g, 'relationship', 'povezani', 'Povezani vodiči (3 do 5)', array( 'post_type' => array( 'vodic' ), 'return_format' => 'id', 'max' => 5, 'instructions' => 'Ako je prazno, uzimaju se vodiči iste kategorije.' ) ),
				)
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * Kategorija vodiča (taxonomy term)
	 * ------------------------------------------------------------------ */
	$g = 'kat';
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_kategorija',
			'title'    => 'Kategorija vodiča',
			'location' => array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'vodic_kategorija' ) ) ),
			'fields'   => array(
				ialaw_f( $g, 'text', 'h1', 'H1', array( 'instructions' => 'Npr. "Ugovori u radnom odnosu: vodiči za poslodavce". Ako je prazno: "[Naziv]: vodiči za poslodavce".' ) ),
				ialaw_f( $g, 'wysiwyg', 'uvod', 'Uvod (150 do 300 riječi)', array( 'media_upload' => 0 ) ),
				ialaw_f( $g, 'text', 'url_putanja', 'URL putanja', array( 'instructions' => 'Prazno = /vodici/[slug]/. Upisati putanju za kategorije u root-u po fajlu strukture, npr. "ugovori" → /ugovori/. Vodiči ove kategorije tada automatski dobijaju URL /ugovori/[slug-vodiča]/.' ) ),
				ialaw_f( $g, 'post_object', 'oblast', 'Oblast (roditelj u breadcrumb-u)', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'allow_null' => 1, 'instructions' => 'Breadcrumb: Početna > Oblast > Kategorija > Vodič.' ) ),
				ialaw_f( $g, 'number', 'redoslijed', 'Redoslijed u meniju i listama', array( 'default_value' => 0 ) ),
				ialaw_f( $g, 'text', 'cta_naslov', 'CTA naslov (H2)' ),
				ialaw_f( $g, 'textarea', 'cta_tekst', 'CTA tekst', array( 'rows' => 2 ) ),
				ialaw_f( $g, 'post_object', 'cta_usluga', 'CTA usluga', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
				ialaw_f( $g, 'relationship', 'povezani_tekstovi', 'Tekstovi na temu (ručni izbor)', array( 'post_type' => array( 'post' ), 'return_format' => 'id', 'max' => 6, 'filters' => array( 'search', 'taxonomy' ), 'instructions' => 'Ako je prazno, tekstovi se biraju automatski po temi (bez novosti).' ) ),
				ialaw_f( $g, 'text', 'cta_label', 'CTA dugme', array( 'default_value' => 'Pogledajte uslugu' ) ),
				ialaw_f( $g, 'relationship', 'povezane_usluge', 'Povezane usluge (sidebar)', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id' ) ),
				ialaw_f( $g, 'text', 'seo_title', 'SEO title', array( 'instructions' => 'Max 60 karaktera. Ako je prazno: H1 + | IA Law Firm.' ) ),
				ialaw_f( $g, 'textarea', 'seo_description', 'Meta description', array( 'rows' => 2, 'maxlength' => 160 ) ),
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * Advokat
	 * ------------------------------------------------------------------ */
	$g = 'adv';
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_advokat',
			'title'    => 'Član tima',
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'advokat' ) ) ),
			'position' => 'acf_after_title',
			'fields'   => array(
				ialaw_tab( $g, 'Osnovno' ),
				ialaw_f( $g, 'text', 'titula', 'Titula / pozicija', array( 'instructions' => 'npr. "Advokat, Managing Partner" (jobTitle).' ) ),
				ialaw_f( $g, 'text', 'komora', 'Advokatska komora / članstvo', array( 'placeholder' => 'Advokatska komora FBiH' ) ),
				ialaw_f( $g, 'text', 'jezici', 'Jezici', array( 'placeholder' => 'bosanski, engleski, njemački' ) ),
				ialaw_f( $g, 'text', 'kancelarija', 'Kancelarija' ),
				ialaw_f( $g, 'true_false', 'je_advokat', 'Advokat (prikaz na home i kao autor)', array( 'ui' => 1, 'default_value' => 1 ) ),
				ialaw_f(
					$g,
					'repeater',
					'oblasti',
					'Područja ekspertize (knowsAbout)',
					array(
						'layout'       => 'table',
						'button_label' => 'Dodaj oblast',
						'sub_fields'   => array( ialaw_sub( 'text', 'naziv', 'Oblast' ) ),
					)
				),

				ialaw_tab( $g, 'Kontakt' ),
				ialaw_f( $g, 'email', 'email', 'E-mail' ),
				ialaw_f( $g, 'text', 'telefon', 'Telefon' ),
				ialaw_f( $g, 'url', 'linkedin', 'LinkedIn' ),
				ialaw_f(
					$g,
					'repeater',
					'profili',
					'Ostali profili (Justia, Lawzana...) za sameAs',
					array(
						'layout'     => 'table',
						'sub_fields' => array(
							ialaw_sub( 'text', 'naziv', 'Naziv' ),
							ialaw_sub( 'url', 'url', 'URL' ),
						),
					)
				),

				ialaw_tab( $g, 'Biografija i oblasti' ),
				ialaw_f( $g, 'message', 'bio_info', 'Biografija', array( 'message' => 'Biografija (300 do 600 riječi) se upisuje u glavni editor ispod.' ) ),
				ialaw_f( $g, 'relationship', 'usluge', 'Oblasti rada (linkovi na usluge)', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id' ) ),
				ialaw_f(
					$g,
					'repeater',
					'kvalifikacije',
					'Obrazovanje, članstva i priznanja',
					array(
						'layout'       => 'table',
						'button_label' => 'Dodaj stavku',
						'sub_fields'   => array( ialaw_sub( 'text', 'stavka', 'Stavka' ) ),
					)
				),
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * News post (U fokusu): author
	 * ------------------------------------------------------------------ */
	acf_add_local_field_group(
		array(
			'key'      => 'group_ialaw_post',
			'title'    => 'Članak',
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			'position' => 'side',
			'fields'   => array(
				ialaw_f( 'post', 'post_object', 'autor', 'Autor (advokat)', array( 'post_type' => array( 'advokat' ), 'return_format' => 'id', 'allow_null' => 1, 'instructions' => 'Ako je popunjeno: author box i Person u Article šemi. WordPress korisnik se nigdje ne prikazuje.' ) ),
				ialaw_f( 'post', 'post_object', 'povezana_usluga', 'Povezana usluga', array( 'post_type' => array( 'usluga' ), 'return_format' => 'id', 'allow_null' => 1, 'instructions' => 'Blok na kraju teksta vodi na ovu uslugu; tekst se prikazuje u bloku "Povezane analize i vodiči" na usluzi. Prazno za novosti bez usluge.' ) ),
			),
		)
	);

	/* ---------------------------------------------------------------------
	 * SEO box for all singular content
	 * ------------------------------------------------------------------ */
	$g = 'seo';
	$seo_locations = array();
	foreach ( array( 'page', 'post', 'usluga', 'vodic', 'advokat' ) as $pt ) {
		$seo_locations[] = array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $pt ) );
	}
	acf_add_local_field_group(
		array(
			'key'        => 'group_ialaw_seo',
			'title'      => 'SEO',
			'location'   => $seo_locations,
			'position'   => 'side',
			'menu_order' => 99,
			'fields'     => array(
				ialaw_f( $g, 'text', 'seo_title', 'Title tag', array( 'instructions' => 'Max 60. Ako je prazno: H1 + " | IA Law Firm" (bez sufiksa ako je H1 duži od 48).' ) ),
				ialaw_f( $g, 'textarea', 'seo_description', 'Meta description', array( 'rows' => 3, 'instructions' => 'Max 155 karaktera, sa USP-om i pozivom.' ) ),
				ialaw_f( $g, 'true_false', 'seo_noindex', 'noindex', array( 'ui' => 1 ) ),
				ialaw_f( $g, 'url', 'seo_canonical', 'Canonical (samo ako nije self)' ),
				ialaw_f( $g, 'text', 'breadcrumb_label', 'Kratki naziv u breadcrumb-u / meniju' ),
			),
		)
	);
} );
