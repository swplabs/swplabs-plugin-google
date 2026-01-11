<?php

if ( ! class_exists( 'SwpLabs_Admin_Core' ) ) {
	return;
}

/**
 * @todo do_action wwcn_firebase_enabled to do stuff in theme (set javavscript var) when plugin is enabled.
 */

require_once SWPLABS_GOOGLE_DIR . '/inc/class.firebase-auth.php';


class SwpLabs_Google_Core {
	public static function on_activate() { }

	public static function on_deactivate() {}

	public static function on_uninstall() {}

	public static function set_current_user( $user_id = false ) {
		$postAuth = null;

		if ( getenv( 'REQUEST_URI' ) === '/wp-comments-post.php' && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$data = wp_unslash( $_POST );

			if ( isset( $data['firebase_token'] ) ) {
				$postAuth = explode( ':', base64_decode( $data['firebase_token'] ) );
			}
		}

		if ( is_array( $postAuth ) && count( $postAuth ) === 2 ) {
			$auth = array(
				'uid'   => $postAuth[0],
				'token' => $postAuth[1],
			);

			if ( SwpLabs_Google_Firebase_Auth::verify_user( $auth ) ) {
				return SwpLabs_Google_Firebase_Auth::get_wp_user_id( $auth );
			}
		}

		return $user_id;
	}
	
	public static function check_rest_api_headers( $request ) {
		$headers = apache_request_headers();

		if ( ! empty( $headers['Authorization'] ) && $auth = SwpLabs_Google_Firebase_Auth::parse_header( $headers['Authorization'] ) ) {
			if ( SwpLabs_Google_Firebase_Auth::verify_user( $auth ) === true ) {
				return SwpLabs_Google_Firebase_Auth::verify_user( $auth );
			}
		}

		return new WP_Error( 'rest_forbidden', esc_html__( 'Not authorized to perform this action', 'swplabs' ), array( 'status' => 401 ) );
	}
}

add_filter( 'determine_current_user', array( 'SwpLabs_Google_Core', 'set_current_user' ), 100 );
