<?php
/**
 * Single SSR menu (desktop dropdown / mega menu + CSS-only mobile).
 *
 * Structure in Appearance > Menus:
 *  - Level 1: top items (Oblasti rada, Industrije, Vodiči, Naš tim, O nama, Kontakt).
 *  - Level 2: dropdown links. A level-2 item WITH children becomes a mega-menu column:
 *    its own link is the column heading (hub of the area), its children are listed below.
 *    A level-2 item with URL "#" and no children is rendered as a plain group label.
 *  - Level 3: links inside a column.
 *  - CSS class "btn-cta" on a level-1 item renders it as the highlighted button.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu walker that outputs the wireframe markup.
 */
class Ialaw_Menu_Walker extends Walker_Nav_Menu {

	/**
	 * Whether the current top-level item is a mega menu (every child is a column).
	 *
	 * @var bool
	 */
	private $in_mega = false;

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '<div class="sub">';
		}
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</div>';
		}
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$title   = esc_html( apply_filters( 'the_title', $item->title, $item->ID ) );
		$url     = $item->url;
		$classes = (array) $item->classes;
		// Links to a section (#...) are never "the current page"; WordPress marks them because it ignores the hash.
		$cur     = in_array( 'current-menu-item', $classes, true ) && false === strpos( $url, '#' ) ? ' aria-current="page"' : '';
		$has_sub = in_array( 'menu-item-has-children', $classes, true );

		if ( 0 === $depth ) {
			$this->in_mega = in_array( 'mega', $classes, true );
			$li_class = array();
			if ( $has_sub ) {
				$li_class[] = 'has-sub';
			}
			if ( in_array( 'mega', $classes, true ) ) {
				$li_class[] = 'mega';
			}
			$a_class  = in_array( 'btn-cta', $classes, true ) ? ' class="cta small"' : '';
			$output  .= '<li' . ( $li_class ? ' class="' . esc_attr( implode( ' ', $li_class ) ) . '"' : '' ) . '>';
			// A top item without its own page (e.g. "International Desks") only opens its submenu.
			$output  .= ( '#' === $url || '' === $url )
				? '<button type="button" class="nav-group">' . $title . '</button>'
				: '<a href="' . esc_url( $url ) . '"' . $a_class . $cur . '>' . $title . '</a>';
			return;
		}

		// In the mega menu every level-2 item is a column heading (the area hub), even without children yet.
		if ( 1 === $depth && ( $has_sub || $this->in_mega ) ) {
			$output .= '<div class="col">';
			$output .= ( '#' === $url || '' === $url )
				? '<span class="grp">' . $title . '</span>'
				: '<a class="grp" href="' . esc_url( $url ) . '"' . $cur . '>' . $title . '</a>';
			return;
		}

		if ( 1 === $depth && ( '#' === $url || '' === $url ) ) {
			$output .= '<span class="grp">' . $title . '</span>';
			return;
		}

		$output .= '<a href="' . esc_url( $url ) . '"' . $cur . '>' . $title . '</a>';
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</li>';
		} elseif ( 1 === $depth && ( $this->in_mega || in_array( 'menu-item-has-children', (array) $item->classes, true ) ) ) {
			$output .= '</div>';
		}
	}
}
