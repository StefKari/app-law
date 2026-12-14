<?php
/**
 * IA Law Firm theme bootstrap.
 *
 * Page types (per SEO plan / wireframes):
 *  - Home (front-page.php)
 *  - Usluga (CPT "usluga", hierarchical, root URLs: /osnivanje-firme/doo/)
 *  - Kategorija vodiča (taxonomy "vodic_kategorija", /vodici/ugovori/)
 *  - Vodič (CPT "vodic", root URLs: /godisnji-odmor/)
 *  - Advokat (CPT "advokat", /nas-tim/ime-prezime/)
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

define( 'IALAW_VERSION', '1.2.0' );
define( 'IALAW_DIR', get_template_directory() );
define( 'IALAW_URI', get_template_directory_uri() );

require_once IALAW_DIR . '/inc/setup.php';
require_once IALAW_DIR . '/inc/post-types.php';
require_once IALAW_DIR . '/inc/routing.php';
require_once IALAW_DIR . '/inc/acf.php';
require_once IALAW_DIR . '/inc/helpers.php';
require_once IALAW_DIR . '/inc/menu-walker.php';
require_once IALAW_DIR . '/inc/i18n.php';
require_once IALAW_DIR . '/inc/seo.php';
require_once IALAW_DIR . '/inc/schema.php';
require_once IALAW_DIR . '/inc/cleanup.php';
require_once IALAW_DIR . '/inc/sitemap.php';
require_once IALAW_DIR . '/inc/convert.php';
require_once IALAW_DIR . '/inc/fokus.php';
