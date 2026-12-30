<?php
/**
 * Plugin Name:       DIGS AI Site Search & Answers
 * Plugin URI:        https://digsapps.com/site-search
 * Description:       A search box that answers visitors' questions from your own pages.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            DIGS LLC
 * Author URI:        https://digsapps.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digs-site-search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DIGS_SS_ORIGIN', 'https://search.digsapps.com' );

function digs_ss_options() {
	$o = get_option( 'digs_ss_options', array() );
	return is_array( $o ) ? $o : array();
}

/** The site ID from the owner's digsapps.com account, or '' when not set. */
function digs_ss_site_id() {
	$o  = digs_ss_options();
	$id = isset( $o['site_id'] ) ? (string) $o['site_id'] : '';
	return preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $id ) ? $id : '';
}

/** Loads the DIGS widget script once, with the site ID it needs. */
function digs_ss_enqueue() {
	if ( ! wp_script_is( 'digs-site-search', 'enqueued' ) ) {
		wp_enqueue_script( 'digs-site-search', DIGS_SS_ORIGIN . '/widget.js', array(), '1.0.0', array( 'strategy' => 'async', 'in_footer' => true ) );
	}
}

add_filter( 'wp_script_attributes', function ( $attrs ) {
	if ( isset( $attrs['id'] ) && 'digs-site-search-js' === $attrs['id'] ) {
		$o                          = digs_ss_options();
		$attrs['data-digs-site']     = digs_ss_site_id();
		$attrs['data-digs-platform'] = 'wordpress';
		// The small "by DIGS Apps" link shows only if the site owner turned it on below (off by default).
		$attrs['data-digs-credit'] = ! empty( $o['credit'] ) ? 'on' : 'off';
	}
	return $attrs;
} );

/** Shortcode [digs_site_search]: shows the search box where it is placed. */
add_shortcode( 'digs_site_search', function () {
	if ( ! digs_ss_site_id() ) {
		return current_user_can( 'manage_options' ) ? '<p>' . esc_html__( 'Add your DIGS site ID under Settings to show this here.', 'digs-site-search' ) . '</p>' : '';
	}
	digs_ss_enqueue();
	return '<site-search-answers></site-search-answers>';
} );

/** Lets digsapps.com confirm this site is yours when you press "Check my site" (nothing is sent anywhere). */
add_action( 'wp_head', function () {
	if ( digs_ss_site_id() ) {
		echo '<meta name="digs-site" content="' . esc_attr( digs_ss_site_id() ) . '">' . "\n";
	}
} );

/* Settings page: Settings > DIGS AI Site Search & Answers. */
add_action( 'admin_menu', function () {
	add_options_page( 'DIGS AI Site Search & Answers', 'DIGS AI Site Search & Answers', 'manage_options', 'digs-site-search', 'digs_ss_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'digs-site-search', 'digs_ss_options', array( 'type' => 'array', 'sanitize_callback' => 'digs_ss_sanitize', 'default' => array() ) );
	add_settings_section( 'digs_ss_main', '', '__return_false', 'digs-site-search' );
	add_settings_field( 'digs_ss_site_id', __( 'DIGS site ID', 'digs-site-search' ), function () {
		$o = digs_ss_options();
		printf( '<input type="text" class="regular-text code" name="digs_ss_options[site_id]" value="%s" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">', esc_attr( isset( $o['site_id'] ) ? $o['site_id'] : '' ) );
		/* translators: %s: link to the DIGS account page. */
		echo '<p class="description">' . wp_kses_post( sprintf( __( 'Sign in at <a href="%s" target="_blank" rel="noopener">digsapps.com</a>, add this website, and copy its site ID.', 'digs-site-search' ), 'https://digsapps.com/account' ) ) . '</p>';
	}, 'digs-site-search', 'digs_ss_main' );
	add_settings_field( 'digs_ss_credit', __( 'Credit link', 'digs-site-search' ), function () {
		$o = digs_ss_options();
		printf( '<label><input type="checkbox" name="digs_ss_options[credit]" value="1" %s> %s</label>', checked( ! empty( $o['credit'] ), true, false ), esc_html__( 'Show a small "by DIGS Apps" link under the widget (free plan only). Off by default.', 'digs-site-search' ) );
	}, 'digs-site-search', 'digs_ss_main' );
} );

function digs_ss_sanitize( $in ) {
	$out = array();
	$id  = isset( $in['site_id'] ) ? strtolower( trim( sanitize_text_field( $in['site_id'] ) ) ) : '';
	if ( '' !== $id && ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $id ) ) {
		add_settings_error( 'digs_ss_options', 'site_id', __( 'That doesn\'t look like a DIGS site ID. Copy it from your digsapps.com account.', 'digs-site-search' ) );
		$id = '';
	}
	$out['site_id'] = $id;
	$out['credit']  = ! empty( $in['credit'] ) ? 1 : 0;
	return $out;
}

function digs_ss_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'digs-site-search' );
	do_settings_sections( 'digs-site-search' );
	submit_button();
	echo '</form>';
	/* translators: %s: link to the DIGS dashboard. */
	echo '<p>' . wp_kses_post( sprintf( __( 'Place <code>[digs_site_search]</code> on any page or post to show it there. See searches and settings from your <a href="%s" target="_blank" rel="noopener">DIGS dashboard</a>.', 'digs-site-search' ), 'https://digsapps.com/account' ) ) . '</p>';
	echo '</div>';
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=digs-site-search' ) ) . '">' . esc_html__( 'Settings', 'digs-site-search' ) . '</a>' );
	return $links;
} );
