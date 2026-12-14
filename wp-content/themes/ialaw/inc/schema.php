<?php
/**
 * JSON-LD structured data (SEO plan #6), built from page fields.
 *
 * Sitewide: LegalService + WebSite with fixed @id values that page-level
 * entities reference via provider / publisher / worksFor.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

function ialaw_org_id() {
	return home_url( '/#legalservice' );
}

/**
 * Sitewide LegalService node.
 */
function ialaw_schema_legalservice() {
	$offices = ialaw_offices();
	$main    = null;
	$depts   = array();
	foreach ( $offices as $o ) {
		$addr = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $o['adresa'] ?? '',
				'addressLocality' => $o['grad'] ?? '',
				'postalCode'      => $o['postanski_broj'] ?? '',
				'addressCountry'  => $o['drzava'] ?: 'BA',
			)
		);
		if ( ! empty( $o['sjediste'] ) && ! $main ) {
			$main = $addr;
		} else {
			$depts[] = array_filter(
				array(
					'@type'   => 'LegalService',
					'name'    => ialaw_opt( 'kratki_naziv', 'IA Law Firm' ) . ' ' . ( $o['grad'] ?? '' ),
					'address' => $addr,
					'email'     => $o['email'] ?? '',
					'telephone' => preg_replace( '/[^0-9+]/', '', ( $o['telefon'] ?? '' ) ?: ialaw_opt( 'telefon', '+387 49 206 182' ) ),
					'image'     => ialaw_logo_url(),
				)
			);
		}
	}

	$same_as = array();
	if ( ialaw_opt( 'linkedin' ) ) {
		$same_as[] = ialaw_opt( 'linkedin' );
	}
	foreach ( (array) ialaw_opt( 'same_as', array() ) as $row ) {
		if ( ! empty( $row['url'] ) ) {
			$same_as[] = $row['url'];
		}
	}
	$knows = array_values( array_filter( array_map( 'trim', explode( "\n", (string) ialaw_opt( 'knows_about' ) ) ) ) );

	$node = array(
		'@type'         => 'LegalService',
		'@id'           => ialaw_org_id(),
		'name'          => ialaw_opt( 'naziv_firme', get_bloginfo( 'name' ) ),
		'legalName'     => ialaw_opt( 'naziv_firme', get_bloginfo( 'name' ) ),
		'alternateName' => array( ialaw_opt( 'kratki_naziv', 'IA Law Firm' ), 'Ibrahimović & Co' ),
		'url'           => home_url( '/' ),
		'logo'          => ialaw_logo_url(),
		'image'         => ialaw_logo_url(),
		'telephone'     => preg_replace( '/[^0-9+]/', '', ialaw_opt( 'telefon', '+387 49 206 182' ) ),
		'email'         => ialaw_opt( 'email', 'info@ia-lawfirm.com' ),
		'areaServed'    => array(
			array( '@type' => 'Country', 'name' => 'Bosnia and Herzegovina' ),
			array( '@type' => 'Country', 'name' => 'Germany' ),
			array( '@type' => 'Country', 'name' => 'Austria' ),
		),
	);
	if ( $main ) {
		$node['address'] = $main;
	}
	if ( $depts ) {
		$node['department'] = $depts;
	}
	if ( ialaw_opt( 'radno_vrijeme' ) ) {
		$node['openingHours'] = ialaw_opt( 'radno_vrijeme' );
	}
	$spec = array();
	foreach ( (array) ialaw_opt( 'radno_vrijeme_spec', array() ) as $row ) {
		if ( ! empty( $row['dani'] ) && ! empty( $row['od'] ) && ! empty( $row['do'] ) ) {
			$spec[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array_map( 'trim', explode( ',', $row['dani'] ) ),
				'opens'     => $row['od'],
				'closes'    => $row['do'],
			);
		}
	}
	if ( $spec ) {
		$node['openingHoursSpecification'] = $spec;
	}
	if ( ialaw_opt( 'geo_lat' ) && ialaw_opt( 'geo_lng' ) ) {
		$node['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) ialaw_opt( 'geo_lat' ), 'longitude' => (float) ialaw_opt( 'geo_lng' ) );
	}
	if ( ialaw_opt( 'price_range' ) ) {
		$node['priceRange'] = ialaw_opt( 'price_range' );
	}
	if ( $same_as ) {
		$node['sameAs'] = $same_as;
	}
	if ( $knows ) {
		$node['knowsAbout'] = $knows;
	}
	return $node;
}

/**
 * BreadcrumbList node; the last item is the current page with its URL.
 */
function ialaw_schema_breadcrumbs() {
	$items = ialaw_breadcrumbs();
	if ( count( $items ) < 2 ) {
		return null;
	}
	$list = array();
	foreach ( $items as $i => $it ) {
		$el = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => ialaw_plain( $it[0] ),
		);
		if ( $it[1] ) {
			$el['item'] = $it[1];
		}
		$list[] = $el;
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'@id'             => ialaw_seo_canonical() . '#breadcrumb',
		'itemListElement' => $list,
	);
}

/**
 * FAQPage node from the "faq" repeater (only when FAQ is visible).
 */
function ialaw_schema_faq( $post_id ) {
	$faq = ialaw_field( 'faq', $post_id, array() );
	if ( ! $faq ) {
		return null;
	}
	$qs = array();
	foreach ( $faq as $row ) {
		$qs[] = array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( $row['pitanje'] ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $row['odgovor'] ) ),
		);
	}
	return array(
		'@type'      => 'FAQPage',
		'@id'        => get_permalink( $post_id ) . '#faq',
		'mainEntity' => $qs,
	);
}

/**
 * Person node for a team member.
 */
function ialaw_schema_person( $id ) {
	$same = array();
	if ( ialaw_field( 'linkedin', $id ) ) {
		$same[] = ialaw_field( 'linkedin', $id );
	}
	foreach ( (array) ialaw_field( 'profili', $id, array() ) as $p ) {
		if ( ! empty( $p['url'] ) ) {
			$same[] = $p['url'];
		}
	}
	$node = array_filter(
		array(
			'@type'      => 'Person',
			'@id'        => get_permalink( $id ) . '#person',
			'name'       => ialaw_plain( get_the_title( $id ) ),
			'url'        => get_permalink( $id ),
			'jobTitle'   => ialaw_field( 'titula', $id ),
			'email'      => ialaw_field( 'email', $id ),
			'telephone'  => ialaw_field( 'telefon', $id ) ? preg_replace( '/[^0-9+]/', '', ialaw_field( 'telefon', $id ) ) : '',
			'image'      => get_the_post_thumbnail_url( $id, 'ialaw-portrait' ),
			'worksFor'   => array( '@id' => ialaw_org_id() ),
			'knowsAbout' => array_values( array_filter( wp_list_pluck( (array) ialaw_field( 'oblasti', $id, array() ), 'naziv' ) ) ),
			'sameAs'     => $same,
		)
	);
	if ( ialaw_field( 'komora', $id ) ) {
		$node['memberOf'] = array( '@type' => 'Organization', 'name' => ialaw_field( 'komora', $id ) );
	}
	$bio = ialaw_md_from_text( get_post_field( 'post_content', $id ), 300 );
	if ( $bio ) {
		$node['description'] = $bio;
	} elseif ( ! empty( $node['jobTitle'] ) ) {
		$node['description'] = ialaw_plain( get_the_title( $id ) ) . ', ' . $node['jobTitle'] . ( ! empty( $node['knowsAbout'] ) ? '. ' . implode( ', ', $node['knowsAbout'] ) . '.' : '.' );
	}
	return $node;
}

/**
 * Collect all JSON-LD nodes for the current request.
 */
function ialaw_schema_graph() {
	$graph   = array();
	$graph[] = ialaw_schema_legalservice();
	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => home_url( '/#website' ),
		'url'       => home_url( '/' ),
		'name'      => ialaw_opt( 'kratki_naziv', 'IA Law Firm' ),
		'publisher' => array( '@id' => ialaw_org_id() ),
		'inLanguage' => 'bs-BA',
	);

	$crumbs = ialaw_schema_breadcrumbs();

	if ( is_singular( 'usluga' ) ) {
		$id      = get_queried_object_id();
		$service = array(
			'@type'       => 'Service',
			'@id'         => get_permalink( $id ) . '#service',
			'name'        => ialaw_plain( ialaw_h1( $id ) ),
			'serviceType' => ialaw_plain( ialaw_field( 'service_type', $id ) ?: get_the_title( $id ) ),
			'url'         => get_permalink( $id ),
			'provider'    => array( '@id' => ialaw_org_id() ),
			'areaServed'  => array( '@type' => 'Country', 'name' => 'Bosnia and Herzegovina' ),
		);
		if ( ialaw_field( 'kratki_odgovor', $id ) ) {
			$service['description'] = wp_strip_all_tags( ialaw_field( 'kratki_odgovor', $id ) );
		}
		$children = get_posts( array( 'post_type' => 'usluga', 'post_parent' => $id, 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		if ( $children ) {
			$offers = array();
			foreach ( $children as $c ) {
				$offers[] = array(
					'@type'       => 'Offer',
					'itemOffered' => array( '@type' => 'Service', 'name' => ialaw_plain( get_the_title( $c ) ), 'url' => get_permalink( $c ) ),
				);
			}
			$service['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => get_the_title( $id ),
				'itemListElement' => $offers,
			);
		}
		$graph[] = $service;
		$graph[] = ialaw_schema_faq( $id );
	} elseif ( is_singular( 'vodic' ) ) {
		$id      = get_queried_object_id();
		$author  = ialaw_field( 'autor', $id );
		$term    = ialaw_primary_term( $id );
		$article = array(
			'@type'            => 'Article',
			'@id'              => get_permalink( $id ) . '#article',
			'headline'         => ialaw_plain( ialaw_h1( $id ) ),
			'url'              => get_permalink( $id ),
			'mainEntityOfPage' => get_permalink( $id ),
			'datePublished'    => get_post_time( 'c', true, $id ),
			'dateModified'     => wp_date( 'c', ialaw_modified_ts( $id ), new DateTimeZone( 'UTC' ) ), // Same zone as datePublished (task R19).
			'publisher'        => array( '@id' => ialaw_org_id() ),
			'inLanguage'       => 'bs-BA',
		);
		if ( $author ) {
			$article['author'] = array( '@id' => get_permalink( $author ) . '#person', 'name' => get_the_title( $author ), 'url' => get_permalink( $author ) );
		} else {
			$article['author'] = array( '@id' => ialaw_org_id() );
		}
		if ( $term ) {
			$article['articleSection'] = ialaw_plain( $term->name );
			$article['about']          = array( '@type' => 'Thing', 'name' => ialaw_plain( $term->name ) );
		}
		if ( has_post_thumbnail( $id ) ) {
			$article['image'] = get_the_post_thumbnail_url( $id, 'large' );
		}
		$graph[] = $article;
		$graph[] = ialaw_schema_faq( $id );
	} elseif ( is_singular( 'post' ) ) {
		$id      = get_queried_object_id();
		$author  = ialaw_field( 'autor', $id );
		$cats    = get_the_category( $id );
		$graph[] = array_filter(
			array(
				'@type'            => 'Article',
				'@id'              => get_permalink( $id ) . '#article',
				'headline'         => ialaw_plain( get_the_title( $id ) ),
				'mainEntityOfPage' => get_permalink( $id ),
				'datePublished'    => get_post_time( 'c', true, $id ),
				'dateModified'     => get_post_modified_time( 'c', true, $id ),
				'author'           => $author ? array( '@id' => get_permalink( $author ) . '#person', 'name' => ialaw_plain( get_the_title( $author ) ), 'url' => get_permalink( $author ) ) : array( '@id' => ialaw_org_id() ),
				'publisher'        => array( '@id' => ialaw_org_id() ),
				'image'            => get_the_post_thumbnail_url( $id, 'large' ),
				'articleSection'   => $cats ? ialaw_plain( $cats[0]->name ) : '',
				'about'            => array( '@type' => 'Thing', 'name' => ialaw_plain( get_the_title( $id ) ) ),
				'inLanguage'       => array( 'bs' => 'bs-BA', 'en' => 'en', 'de' => 'de' )[ ialaw_lang() ] ?? 'bs-BA',
			)
		);
	} elseif ( is_singular( 'advokat' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array(
			'@type'      => 'ProfilePage',
			'@id'        => get_permalink( $id ),
			'url'        => get_permalink( $id ),
			'name'         => ialaw_plain( get_the_title( $id ) . ( ialaw_field( 'titula', $id ) ? ', ' . ialaw_field( 'titula', $id ) : '' ) ),
			'mainEntity'   => ialaw_schema_person( $id ),
			'isPartOf'     => array( '@id' => home_url( '/#website' ) ),
			'dateCreated'  => get_post_time( 'c', true, $id ),
			'dateModified' => get_post_modified_time( 'c', true, $id ),
		);
	} elseif ( is_tax( 'vodic_kategorija' ) || is_post_type_archive( 'vodic' ) ) {
		global $wp_query;
		$items = array();
		foreach ( $wp_query->posts as $i => $p ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p ), 'name' => ialaw_plain( get_the_title( $p ) ) );
		}
		$graph[] = array(
			'@type'      => 'CollectionPage',
			'@id'        => ialaw_seo_canonical(),
			'url'        => ialaw_seo_canonical(),
			'name'       => is_tax() ? ialaw_term_h1( get_queried_object() ) : ialaw_opt( 'vodici_h1', 'Vodiči za poslodavce' ),
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			'mainEntity' => array( '@type' => 'ItemList', 'itemListElement' => $items ),
		);
	} elseif ( is_post_type_archive( 'advokat' ) ) {
		$items = array();
		foreach ( ialaw_team() as $i => $pid ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $pid ), 'name' => ialaw_plain( get_the_title( $pid ) ) );
		}
		$graph[] = array(
			'@type'      => 'CollectionPage',
			'@id'        => get_post_type_archive_link( 'advokat' ),
			'url'        => get_post_type_archive_link( 'advokat' ),
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			'name'       => ialaw_team_h1(),
			'mainEntity' => array( '@type' => 'ItemList', 'itemListElement' => $items ),
		);
	}

	if ( $crumbs ) {
		$graph[] = $crumbs;
	}

	return array_values( array_filter( $graph ) );
}

add_action( 'wp_head', function () {
	if ( is_404() ) {
		return;
	}
	$data = array(
		'@context' => 'https://schema.org',
		'@graph'   => ialaw_schema_graph(),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 5 );
