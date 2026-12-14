<?php
/**
 * Convert an existing article/page into a guide (vodič) or service (usluga)
 * while keeping its ID, URL and publish date (task V4).
 *
 * Edit screen > side box "Pretvori tip sadržaja". The URL stays the same because:
 *  - a converted guide gets URL prefix "/" (root), so /old-slug/ is kept;
 *  - a converted service keeps its slug and has no parent, so /old-slug/ is kept.
 *
 * @package ialaw
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'post', 'page' ) as $type ) {
		add_meta_box(
			'ialaw-convert',
			'Pretvori tip sadržaja',
			function ( $post ) {
				wp_nonce_field( 'ialaw_convert', 'ialaw_convert_nonce' );
				echo '<p style="margin-top:0">URL, datum objave i sadržaj ostaju isti.</p>';
				echo '<select name="ialaw_convert_to" style="width:100%"><option value="">— ne mijenjaj —</option>';
				echo '<option value="vodic">Vodič</option><option value="usluga">Usluga</option></select>';
			},
			$type,
			'side',
			'low'
		);
	}
} );

/**
 * Perform the conversion.
 *
 * @param int    $post_id Post ID.
 * @param string $to      Target type: vodic | usluga.
 * @return bool
 */
function ialaw_convert_post( $post_id, $to ) {
	if ( ! in_array( $to, array( 'vodic', 'usluga' ), true ) ) {
		return false;
	}
	$post = get_post( $post_id );
	if ( ! $post || $post->post_type === $to ) {
		return false;
	}
	$old_url = get_permalink( $post );
	set_post_type( $post_id, $to );
	if ( 'vodic' === $to ) {
		update_post_meta( $post_id, 'url_prefiks', '/' );
		update_post_meta( $post_id, '_url_prefiks', 'field_ialaw_vod_url_prefiks' );
	} else {
		wp_update_post( array( 'ID' => $post_id, 'post_parent' => 0 ) );
	}
	clean_post_cache( $post_id );
	update_post_meta( $post_id, '_ialaw_converted_from', $old_url );
	return true;
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( empty( $_POST['ialaw_convert_to'] ) || empty( $_POST['ialaw_convert_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ialaw_convert_nonce'] ) ), 'ialaw_convert' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	$to = sanitize_key( wp_unslash( $_POST['ialaw_convert_to'] ) );
	unset( $_POST['ialaw_convert_to'] );
	ialaw_convert_post( $post_id, $to );
}, 20, 2 );
