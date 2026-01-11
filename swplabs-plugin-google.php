<?php
/*
Plugin Name: SWP Labs | Plugin | Google Integration
Plugin URI: https://github.com/swplabs
Description: Google APIs and applications integration for WordPress.
Version: 0.1.0
Author: SWP Labs
Author URI: https://www.swplabs.com/
Requires Plugins: swplabs-plugin
License: GPLv2 or later
Text Domain: swplabs-plugin
*/

if ( !defined( 'ABSPATH' ) ) {
	header( 'Status: 403 Forbidden' );
	header( 'HTTP/1.1 403 Forbidden' );
	exit();
}

if ( ! defined( 'SWPLABS_GOOGLE_DIR' ) ) {
	define( 'SWPLABS_GOOGLE_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'SWPLABS_DIR' ) ) {
	define( 'SWPLABS_DIR', str_replace( 'swplabs-plugin-google/', 'swplabs-plugin/', plugin_dir_path( __FILE__ ) ) );
}

if ( !class_exists( 'SwpLabs_Admin_Utils' ) ) {
	// TODO: check for existence of admin utils file in parent plugin... if not there show admin notice. if available use to pull in is_active plugin function
	
}

// TODO: use function in Admin Utils above
if ( ! function_exists( 'swplabs_is_active_plugin' ) ) {
	function swplabs_is_active_plugin( $plugin_name ) {
		$plugins = get_option( 'active_plugins' , array() );
		
		if ( is_multisite() ) {
			$plugins = array_merge( $plugins,  array_keys( get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		
		return array_search( $plugin_name, $plugins );	
	}
}

// Add Admin Core
// TODO: evaluate use of: https://make.wordpress.org/core/2024/03/05/introducing-plugin-dependencies-in-wordpress-6-5/
// https://developer.wordpress.org/reference/classes/wp_plugin_dependencies/
if ( defined( 'SWPLABS_PLUGIN' ) || swplabs_is_active_plugin( 'swplabs-plugin/swplabs-plugin.php' ) ) {
	if ( ! class_exists( 'SwpLabs_Admin_Core' ) ) {
		$wwcn_admin_core = SWPLABS_DIR . '/inc/class.admin-core.php';

		if ( file_exists( $wwcn_admin_core ) ) {
			require_once $wwcn_admin_core;

			if ( ! defined( 'SWPLABS_PLUGIN' ) ) {
				define( 'SWPLABS_PLUGIN', true );
			}
		} 
	}
} else {
	add_action( 'admin_notices', function () {
		$message = __( '<strong>SWP Labs Plugin Required</strong>: You must have Core SWP Labs plugin installed and activated to use the "SWP Labs | Google Integration" secondary plugin.', 'swplabs' );
		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( 'notice notice-error' ), $message );
	});

	/*
	deactivate_plugins( plugin_basename( __FILE__ ) ); 

	if ( isset( $_GET['activate'] ) ) {
		unset( $_GET['activate'] );
	}
	*/
				
	return;
}

// Core
require_once SWPLABS_GOOGLE_DIR . '/inc/class.core.php';

// Rest Controller
require_once SWPLABS_GOOGLE_DIR . '/inc/class.firebase-rest-controller.php';

// Admin
if ( is_admin() ) {
	
	register_activation_hook( __FILE__, array( 'SwpLabs_Google_Core', 'on_activate' ) );

	register_deactivation_hook( __FILE__, array( 'SwpLabs_Google_Core', 'on_deactivate' ) );

	require_once SWPLABS_GOOGLE_DIR . '/inc/class.admin.php';
}
