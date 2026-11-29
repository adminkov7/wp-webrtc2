<?php
/**
 * Description: Takes the IP of the visitor. Returns an array of information about IP.
 *
 * PHP version 8.0.1
 *
 * @category Module
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

/**
 * Select name of WHO-IS provider.
 *
 * @param  string $ip_or_dns IP or DNS of server.
 * @param  string $who_is    Name of who is provider.
 * @return array.
 */
function webrtc2_who_is( $ip_or_dns, $who_is ) {
	if ( filter_var( $ip_or_dns, FILTER_VALIDATE_IP ) ) {
		$user_ip = $ip_or_dns;
	} else {
		$user_ip = gethostbyname( $ip_or_dns );
		if ( false === filter_var( $user_ip, FILTER_VALIDATE_IP ) ) {
			return array(
				'failed'    => 'IP not valid',
				'user_ip'   => '',
				'ip_or_dns' => $ip_or_dns,
				'who_is'    => $who_is,
			);
		}
	}
	if ( 'none' === $who_is ) {
		return array( 'failed' => 'WHO-IS service: None' );
	}

	switch ( $who_is ) {
		case 'IP-API':
			$result = webrtc2_ip_api( $user_ip );
			break;
		case 'IP-Info':
			$result = webrtc2_ip_info( $user_ip );
			break;
		case 'IpApi':
			$result = webrtc2_ipapi_geo( $user_ip );
			break;
		case 'Geobytes':
			$result = webrtc2_geobytes( $user_ip );
			break;
		default:
			$result = array( 'failed' => 'Unknown provider' );
			break;
	}
	return $result;
}

/**
 * Retrieve ip information from the provider IP_API.
 *
 * @param  string $user_ip User ip.
 * @return array In format json.
 */
function webrtc2_ip_api( $user_ip ) {
	$str_info    = array();
	$geo_request = 'http://ip-api.com/json/' . $user_ip;

	$response = wp_remote_get( $geo_request, array( 'timeout' => 5 ) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return array( 'failed' => 'HTTP Request failed (Provider: IP-API)' );
	}

	$body         = wp_remote_retrieve_body( $response );
	$country_info = json_decode( $body, true );

	if ( empty( $country_info ) || 'fail' === ( $country_info['status'] ?? '' ) ) {
		return array( 'failed' => 'No data (Provider: IP-API, User IP: ' . $user_ip . ')' );
	}

	$country_code = sanitize_text_field( $country_info['countryCode'] ?? '' );
	$country_name = sanitize_text_field( $country_info['country'] ?? '' );
	$region       = sanitize_text_field( $country_info['regionName'] ?? '' );
	$city         = sanitize_text_field( $country_info['city'] ?? '' );

	$str_info['country'] = $country_code .
		'<br>Country: ' . $country_name .
		'<br>Region: ' . $region .
		'<br>City: ' . $city;

	$str_info['provider']   = sanitize_text_field( $country_info['as'] ?? '' );
	$str_info['timezone']   = sanitize_text_field( $country_info['timezone'] ?? '' );
	$str_info['ip_address'] = $user_ip;

	$position           = array(
		'latitude'  => sanitize_text_field( $country_info['lat'] ?? '' ),
		'longitude' => sanitize_text_field( $country_info['lon'] ?? '' ),
	);
	$str_info['geo_ip'] = wp_json_encode( $position );

	return $str_info;
}

/**
 * Retrieve ip information from the provider IP_info.
 *
 * @param  string $user_ip User ip.
 * @return array In format json.
 */
function webrtc2_ip_info( $user_ip ) {
	$str_info    = array();
	$geo_request = 'https://ipinfo.io/' . $user_ip . '/json';

	$response = wp_remote_get( $geo_request, array( 'timeout' => 5 ) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return array( 'failed' => 'HTTP Request failed (Provider: IP-Info)' );
	}

	$body         = wp_remote_retrieve_body( $response );
	$country_info = json_decode( $body, true );

	if ( empty( $country_info ) || isset( $country_info['error'] ) ) {
		return array( 'failed' => 'No data (Provider: IP-Info, User IP: ' . $user_ip . ')' );
	}

	$country_code = sanitize_text_field( $country_info['country'] ?? '' );

	$country_name = webrtc2_country_name( $country_code );
	$region       = sanitize_text_field( $country_info['region'] ?? '' );
	$city         = sanitize_text_field( $country_info['city'] ?? '' );

	$str_info['country'] = $country_code .
		'<br>Country: ' . $country_name .
		'<br>Region: ' . $region .
		'<br>City: ' . $city;

	$str_info['provider']   = sanitize_text_field( $country_info['org'] ?? '' );
	$str_info['timezone']   = sanitize_text_field( $country_info['timezone'] ?? '' );
	$str_info['ip_address'] = $user_ip;

	$loc = isset( $country_info['loc'] ) ? explode( ',', $country_info['loc'] ) : array();
	$lat = isset( $loc[0] ) ? sanitize_text_field( trim( $loc[0] ) ) : '';
	$lon = isset( $loc[1] ) ? sanitize_text_field( trim( $loc[1] ) ) : '';

	$position           = array(
		'latitude'  => $lat,
		'longitude' => $lon,
	);
	$str_info['geo_ip'] = wp_json_encode( $position );

	return $str_info;
}

/**
 * Retrieve ip information from the provider IpApi.
 *
 * @param  string $user_ip User ip.
 * @return array In format json.
 */
function webrtc2_ipapi_geo( $user_ip ) {
	$str_info    = array();
	$geo_request = 'https://ipapi.co/' . $user_ip . '/json/';

	$response = wp_remote_get( $geo_request, array( 'timeout' => 5 ) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return array( 'failed' => 'HTTP Request failed (Provider: ipapi.co)' );
	}

	$body         = wp_remote_retrieve_body( $response );
	$country_info = json_decode( $body, true );

	if ( empty( $country_info ) || ! is_array( $country_info ) || empty( $country_info['country_code'] ) ) {
		return array( 'failed' => 'No data (Provider: ipapi.co, User IP: ' . $user_ip . ')' );
	}

	$country_code = sanitize_text_field( $country_info['country_code'] ?? '' );
	$country_name = sanitize_text_field( $country_info['country_name'] ?? '' );
	$region       = sanitize_text_field( $country_info['region'] ?? '' );
	$city         = sanitize_text_field( $country_info['city'] ?? '' );

	$str_info['country'] = $country_code .
		'<br>Country: ' . $country_name .
		'<br>Region: ' . $region .
		'<br>City: ' . $city;

	$str_info['provider'] = '';

	$str_info['timezone']   = sanitize_text_field( $country_info['timezone'] ?? '' );
	$str_info['ip_address'] = $user_ip;

	$lat = sanitize_text_field( $country_info['latitude'] ?? '' );
	$lon = sanitize_text_field( $country_info['longitude'] ?? '' );

	$position           = array(
		'latitude'  => $lat,
		'longitude' => $lon,
	);
	$str_info['geo_ip'] = wp_json_encode( $position );

	return $str_info;
}

/**
 * Retrieve ip information from the provider Geobytes.
 *
 * @param  string $user_ip User ip.
 * @return array In format json.
 */
function webrtc2_geobytes( $user_ip ) {
	$str_info = array();

	$geo_request = 'https://geobytes.com/GetCityDetails?fqcn=' . $user_ip;

	$response = wp_remote_get( $geo_request, array( 'timeout' => 5 ) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return array( 'failed' => 'HTTP Request failed (Provider: Geobytes)' );
	}

	$body         = wp_remote_retrieve_body( $response );
	$country_info = json_decode( $body, true );

	if ( empty( $country_info ) || is_null( $country_info ) || empty( $country_info['geobytesinternet'] ) ) {
		return array( 'failed' => 'No data (Provider: Geobytes, User IP: ' . $user_ip . ')' );
	}

	$country_code = sanitize_text_field( $country_info['geobytesinternet'] ?? '' );
	$country_name = sanitize_text_field( $country_info['geobytescountry'] ?? '' );
	$region       = sanitize_text_field( $country_info['geobytesregion'] ?? '' );
	$city         = sanitize_text_field( $country_info['geobytescity'] ?? '' );

	$str_info['country'] = $country_code .
		'<br>Country: ' . $country_name .
		'<br>Region: ' . $region .
		'<br>City: ' . $city;

	$str_info['provider']   = '';
	$str_info['ip_address'] = $user_ip;

	$lat = sanitize_text_field( $country_info['geobyteslatitude'] ?? '' );
	$lon = sanitize_text_field( $country_info['geobyteslongitude'] ?? '' );

	$position           = array(
		'latitude'  => $lat,
		'longitude' => $lon,
	);
	$str_info['geo_ip'] = wp_json_encode( $position );

	return $str_info;
}

/**
 * Retrieve information of country of visitor.
 *
 * @param  string $country_code Country code.
 * @return string User country name.
 */
function webrtc2_country_name( $country_code ) {
	global $wpdb;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$results = $wpdb->get_var(
		$wpdb->prepare(
			"
      SELECT `name`
      FROM {$wpdb->prefix}webrtc2_countries
      WHERE `code` = %s
      ",
			$country_code
		)
	);

	return $results;
}
