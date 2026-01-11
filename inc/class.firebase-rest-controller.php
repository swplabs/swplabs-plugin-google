<?php

if ( ! class_exists( 'SwpLabs_Admin_Core' ) ) {
	return;
}

require_once SWPLABS_GOOGLE_DIR . '/inc/class.firebase-auth.php';

class SwpLabs_Google_Firebase_REST_Controller {

	// Register our routes.
	public function register_routes() {		
		$namespace = 'swplabs/v1';
		$base      = 'auth';

		register_rest_route(
			$namespace,
			'/' . $base,
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( 'SwpLabs_Google_Core', 'check_rest_api_headers' ),
					'args'                => array(),
				),
			)
		);
	}

	public function create_item( $request ) {
		$headers = apache_request_headers();

		$wp_user = SwpLabs_Google_Firebase_Auth::get_current_user( SwpLabs_Google_Firebase_Auth::parse_header( $headers['Authorization'] ) );
				
		if ( $wp_user ) {
			return rest_ensure_response(
				array(
					'wp_user_display_name' => property_exists( $wp_user, 'name' ) ? $wp_user->name : $wp_user->sub,
					'wp_user_nicename'     => $wp_user->sub,
					'wp_photo_url'         => property_exists( $wp_user, 'email' ) ? get_avatar_url( $wp_user->email ) : null,
					'wp_uid' => property_exists( $wp_user, 'wp_id' ) ? $wp_user->wp_id : null
				)
			);
		} else {
			return new WP_Error( 'broke', __( 'Error authenicating', 'swplabs' ), array( 'status' => 500 ) );
		}
	}

	protected function prepare_item_for_database( $request ) {
		return array();
	}

	public function prepare_item_for_response( $item, $request ) {
		return array();
	}

	public function prepare_response_for_collection( $response ) {
	}

	public function get_collection_params() {
		return array();
	}

	public function get_public_item_schema() {
		$schema = array(
			// This tells the spec of JSON Schema we are using which is draft 4.
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			// The title property marks the identity of the resource.
			'title'      => 'auth',
			'type'       => 'object',
			// In JSON Schema you can specify object properties in the properties attribute.
			'properties' => array(),
		);

		return $schema;
	}
}

add_action(
	'rest_api_init',
	function () {
		$auth_rest = new SwpLabs_Google_Firebase_REST_Controller();
		$auth_rest->register_routes();
	}
);
