<?php
/**
 * Functions DSGVO for sgpx
 *
 * @package DSGVO snippet for Leaflet Map and its Extensions
 **/

// Direktzugriff auf diese Datei verhindern.
defined( 'ABSPATH' ) || die();

function leafext_render_sgpx( $output, $block ) {
	if ( leafext_plugin_active( 'wp-gpx-maps' ) && isset( $block['blockName'] ) && 'wp-gpx-maps/map' === $block['blockName'] ) {
		$registry = WP_Block_Type_Registry::get_instance();
		if ( $registry->get_registered( 'wp-gpx-maps/map' ) ) {
			if ( is_singular() || is_archive() || is_home() || is_front_page() ) {
				$output = leafext_sgpx_form( $output );
			}
		}
	}
	return $output;
}
add_filter( 'render_block', 'leafext_render_sgpx', 10, 2 );

function leafext_pre_render_sgpx( $block_content, $block ) {
	if ( isset( $block['blockName'] ) && 'wp-gpx-maps/map' === $block['blockName'] ) {
		global $leafext_cookie_mapid;
		if ( ! isset( $leafext_cookie_mapid ) ) {
			$leafext_cookie_mapid = 1;
		} else {
			++$leafext_cookie_mapid;
		}
	}
	return $block_content;
}
add_filter( 'pre_render_block', 'leafext_pre_render_sgpx', 10, 2 );


function leafext_sgpx_form( $output ) {
	global $leafext_cookie_mapid;
	if ( isset( $_COOKIE['leafext'] ) ) {
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) === 'POST' ) {
			wp_enqueue_style(
				'leafext-dsgvo-css',
				plugins_url( '/../css/leafext-dsgvo.css', __FILE__ ),
				array(),
				LEAFEXT_DSGVO_PLUGIN_VERSION
			);
			$output = str_replace( 'class="leaflet-map', 'id="map_' . $leafext_cookie_mapid . '" class="leaflet-map', $output );
		}
		return $output;
	}
	wp_enqueue_style(
		'leafext-dsgvo-css',
		plugins_url( '/../css/leafext-dsgvo.css', __FILE__ ),
		array(),
		LEAFEXT_DSGVO_PLUGIN_VERSION
	);
	$formbegin_safe = '<form action="#map_' . $leafext_cookie_mapid . '" method="post">';
	$formbegin_safe = $formbegin_safe . wp_nonce_field( 'leafext_dsgvo', 'leafext_dsgvo_okay', true, false );
	$settings       = leafext_dsgvo_settings();
	$formtext       = '<p>' . $settings['text'] . '</p>';
	$formend_safe   = '<p class="submit leafext-dsgvo-submit">
		<input type="submit" aria-label="Submit ' . esc_attr( $settings['okay'] ) . '" value="' . esc_attr( $settings['okay'] ) . '" name="leafext_button" /></p>
		</form>';

	global $leafext_okay;
	global $leafext_sgpx;

	if ( ! isset( $leafext_okay ) ) {
		$leafext_okay = true;
		$form         = true;
	} else {
		$count = filter_var( $settings['count'], FILTER_VALIDATE_BOOLEAN );
		if ( $count ) {
			$form = true;
		} else {
			$form = false;
		}
	}

	$processor  = new WP_HTML_Tag_Processor( $output );
	$this_style = '';
	while ( $processor->next_tag( array( 'class_name' => 'wpgpxmaps' ) ) ) {
		while ( $processor->next_tag( array( 'tag_name' => 'div' ) ) ) {
			if ( $this_style === '' ) {
				$style = $processor->get_attribute( 'style' );
				if ( is_string( $style ) ) {
					$this_style = $style;
				}
			}
		}
	}
	// var_dump($this_style);
	$output = '<div class="leafext-dsgvo" style="' . esc_attr( $this_style ) .
		'; background: linear-gradient(' . esc_attr( $settings['color'] ) . ',' .
		esc_attr( $settings['color'] ) . '), url(' . esc_url( $settings['mapurl'] ) .
		');" ><div style="width: 70%; max-height: 100%;">'
		. ( $form ? $formbegin_safe . wp_kses_post( $formtext ) . $formend_safe : '' ) . '</div></div>';
	return $output;
}
