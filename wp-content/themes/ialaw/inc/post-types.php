<?php
/**
 * Custom post types and taxonomies.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {

	// Usluga: hub (/osnivanje-firme/) + sub-service (/osnivanje-firme/doo/).
	// The "usluga" base is stripped from permalinks in inc/routing.php.
	register_post_type(
		'usluga',
		array(
			'labels'        => array(
				'name'          => 'Usluge',
				'singular_name' => 'Usluga',
				'add_new_item'  => 'Dodaj uslugu',
				'edit_item'     => 'Uredi uslugu',
				'all_items'     => 'Sve usluge',
				'parent_item_colon' => 'Hub usluga:',
			),
			'public'        => true,
			'hierarchical'  => true,
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 20,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'usluga', 'with_front' => false ),
			'show_in_rest'  => true,
		)
	);

	// Vodič: informational article, root URL (/godisnji-odmor/).
	register_post_type(
		'vodic',
		array(
			'labels'        => array(
				'name'          => 'Vodiči',
				'singular_name' => 'Vodič',
				'add_new_item'  => 'Dodaj vodič',
				'edit_item'     => 'Uredi vodič',
				'all_items'     => 'Svi vodiči',
			),
			'public'        => true,
			'hierarchical'  => false,
			'menu_icon'     => 'dashicons-book-alt',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
			'has_archive'   => 'vodici',
			'rewrite'       => array( 'slug' => 'vodic', 'with_front' => false ),
			'show_in_rest'  => true,
		)
	);

	// Advokat: /nas-tim/ime-prezime/, archive /nas-tim/ (URL kept from the live site, structure v2).
	register_post_type(
		'advokat',
		array(
			'labels'        => array(
				'name'          => 'Tim',
				'singular_name' => 'Član tima',
				'add_new_item'  => 'Dodaj člana tima',
				'edit_item'     => 'Uredi člana tima',
				'all_items'     => 'Svi članovi tima',
			),
			'public'        => true,
			'hierarchical'  => false,
			'menu_icon'     => 'dashicons-businessperson',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
			'has_archive'   => 'nas-tim',
			'rewrite'       => array( 'slug' => 'nas-tim', 'with_front' => false ),
			'show_in_rest'  => true,
		)
	);

	// Kategorija vodiča: /vodici/slug/ by default; a custom path per term (e.g. /ugovori/) is handled in inc/routing.php.
	register_taxonomy(
		'vodic_kategorija',
		array( 'vodic' ),
		array(
			'labels'            => array(
				'name'          => 'Kategorije vodiča',
				'singular_name' => 'Kategorija vodiča',
				'add_new_item'  => 'Dodaj kategoriju vodiča',
				'edit_item'     => 'Uredi kategoriju vodiča',
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'vodici', 'with_front' => false ),
		)
	);
}, 5 );

/**
 * Flush rewrite rules once after theme activation / version change.
 */
add_action( 'init', function () {
	if ( get_option( 'ialaw_rewrite_version' ) !== IALAW_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'ialaw_rewrite_version', IALAW_VERSION );
	}
}, 99 );

// Admin list: order team members by menu_order.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'advokat' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		$q->set( 'posts_per_page', -1 );
	}
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_tax( 'vodic_kategorija' ) || $q->is_post_type_archive( 'vodic' ) ) ) {
		$q->set( 'posts_per_page', 10 );
	}
} );
