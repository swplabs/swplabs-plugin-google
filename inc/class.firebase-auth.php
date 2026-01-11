<?php

if ( ! class_exists( 'SwpLabs_Admin_Core' ) ) {
	return;
}

require_once SWPLABS_GOOGLE_DIR . '/inc/class.firebase-jwt.php';

class SwpLabs_Google_Firebase_Auth {
	private static $uid;

	private static $wp_user_id;

	private static $wp_user;

	private static $user;

	private static $jwk_set;

	private static $expires;

	private static $token;

	public static $leeway = 60;

	private static function merge_user() {
		$firebase = self::$user;
		$wp = self::$wp_user;
				
		return (object) array(
			'sub' => $firebase->sub,
			'name' => $wp->display_name,
			'email' => $firebase->email,
			'wp_id' => $wp->ID		
		);	
	}
	
	private static function check_expiration() {
		return ( is_numeric( self::$expires ) && self::$expires > ( time() - self::$leeway ) );
	}

	public static function get_current_user( $auth = array(
		'uid'   => null,
		'token' => null,
	) ) {
		if ( self::check_expiration() && isset( self::$user ) && isset( self::$wp_user ) ) {
			return self::merge_user();
		} elseif ( ( !isset( self::$user ) || !isset( self::$wp_user ) ) && self::verify_user( $auth ) ) {
			return self::merge_user();
		} else {
			return false;
		}
	}

	private static function create_wp_user() {	
		$user  = self::$user;
		// TODO: add filter for default email domain
		$email = property_exists( $user, 'email' ) ? $user->email : $user->sub . '@swplabs-plugin-google.biz';
		$name  = property_exists( $user, 'name' ) ? $user->name : $user->sub;

		$wp_user_id = wp_insert_user(
			array(
				'user_login'    => $user->sub,
				'user_nicename' => $user->sub,
				'user_pass'     => wp_generate_password( $length = 15, true ),
				'user_email'    => $email,
				'display_name'  => $name,
				'nickname'      => $name,
			)
		);

		if ( ! is_wp_error( $wp_user_id ) ) {
			self::$wp_user_id = $wp_user_id;

			if ( isset( $user->picture ) ) {
				if ( isset( $user->firebase ) && isset( $user->firebase->sign_in_provider ) && $user->firebase->sign_in_provider === 'facebook.com' ) {
					// use graph.facebook.com url with provider id from in jwt payload
				} else {
					update_user_meta( $wp_user_id, '_firebase_picture', $user->picture );
				}
			}

			return get_user_by( 'ID', self::$wp_user_id );
		} else {
			error_log( print_r( $wp_user_id, true ) );
			return $wp_user_id;
		}

		return false;
	}

	private static function set_wp_user() {	
		if ( self::check_expiration() && isset( self::$user ) ) {
			global $wpdb;

			if ( isset( self::$wp_user_id ) && $wp_user = get_user_by( 'ID', self::$wp_user_id ) ) {
				// echo 'found by wp user id';
			} elseif ( $wp_user = get_user_by( 'slug', self::$uid ) ) {
				// echo 'found by slug / uid';
			} elseif ( $wp_user = self::create_wp_user() ) {
				// TODO: add an elseif before this to check email address already exists within database
				if ( is_wp_error( $wp_user ) ) {
					// TODO: handle other wp db errors
					return false;	
				}
				
				// echo 'not found so created';
			} else {
				// echo 'could not set wp user';
				return false;
			}

			self::$wp_user    = $wp_user;
			self::$wp_user_id = $wp_user->ID;
			self::$user->wp_id = $wp_user->ID;

			return true;
		}
	}

	public static function parse_header( $header ) {
		preg_match( '/Bearer (.*)/', $header, $matches );

		if ( is_array( $matches ) && count( $matches ) > 1 && $decoded = base64_decode( $matches[1] ) ) {
			$auth = explode( ':', $decoded );

			if ( is_array( $auth ) && count( $auth ) === 2 ) {
				return array(
					'uid'   => $auth[0],
					'token' => $auth[1],
				);
			}
		}

		return false;
	}


	public static function get_wp_user_id( $auth = array(
		'uid'   => null,
		'token' => null,
	) ) {
		if ( self::check_expiration() && isset( self::$wp_user_id ) ) {
			return self::$wp_user_id;
		} elseif ( $user = self::get_current_user( $auth ) ) {
			return self::$wp_user_id;
		}

		return false;
	}

	public static function verify_user( $auth = array(
		'uid'   => null,
		'token' => null,
	) ) {
		$uid   = $auth['uid'];
		$token = $auth['token'];

		if ( isset( $uid ) && isset( $token ) ) {
			$current_time = time();

			if ( self::check_expiration() && $uid === self::$uid && $token === self::$token ) {
				return true;
			} else {
				try {
					$auth_key_uri = apply_filters( 'swplabs_google_fb_aku', 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com' );
					
					if ( empty( $auth_key_uri ) ) {
						error_log( 'SwpLabs_Google_Firebase_Auth Error | Firebase authKeyUri not set.' );
						return false;	
					}

					$project_id = apply_filters( 'swplabs_google_fb_pid', '' );
					
					if ( empty( $project_id ) ) {
						error_log( 'SwpLabs_Google_Firebase_Auth Error | Firebase Project Id not set.' );
						return false;	
					}
					
					$token_issuer = apply_filters( 'swplabs_google_fb_ti', '' );
					
					if ( empty( $token_issuer ) ) {
						error_log( 'SwpLabs_Google_Firebase_Auth Error | firebase Token Issuer not set.' );
						return false;	
					}
															
					$keys = wp_remote_get(
						$auth_key_uri,
						array(
							'timeout' => 10
						)
					);

					if ( is_array( $keys ) && ! is_wp_error( $keys ) ) {

						$jwt = Firebase_JWT::decode( $token, (array) json_decode( $keys['body'] ), array( 'RS256' ) );

						if ( $jwt->aud === $project_id &&
							$jwt->iss === $token_issuer &&
							$jwt->sub === $uid && is_numeric( $jwt->exp ) && $jwt->exp > ( $current_time - self::$leeway ) &&
							is_numeric( $jwt->iat ) && $jwt->iat <= ( $current_time + self::$leeway ) ) {
							
							self::$user = $jwt;

							self::$token   = $token;
							self::$expires = $jwt->exp;
							self::$uid     = $jwt->sub;

							$wp_user_set = self::set_wp_user();
							
							
							// TODO: return an object with more information (like error(s))

							return $wp_user_set;
						}
					} else {
						error_log( 'SwpLabs_Google_Firebase_Auth Error | Unable to get public keys from server.' );
					}
				} catch ( Exception $e ) {
					error_log( 'SwpLabs_Google_Firebase_Auth Error | ' . $e->getMessage() );
					return false;
				}
			}
		}

		return false;
	}
}
