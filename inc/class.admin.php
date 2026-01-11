<?php

if ( ! class_exists( 'SwpLabs_Admin_Core' ) ) {
	return;
}

class SwpLabs_Google_Admin {
	public static function menu_page_contents() {
		if ( !current_user_can( 'manage_options' ) ) {
			return;
		}
    
		$active_tab = 'dashboard';

		if ( isset( $_GET['tab'] ) ) {
			$active_tab = $_GET['tab'];
		}
		?>
		<div class="wrap">
			<h1>
				<?php echo esc_html( get_admin_page_title() ); ?>
			</h1>
			
			<hr class="wp-header-end">
			
			<?php settings_errors(); ?>

			<h2 class="nav-tab-wrapper">
				<a href="?page=swplabs_google&tab=dashboard" class="nav-tab<?php echo $active_tab == 'dashboard' ? ' nav-tab-active' : ''; ?>">Dashboard</a>
				<a href="?page=swplabs_google&tab=settings" class="nav-tab<?php echo $active_tab == 'settings' ? ' nav-tab-active' : ''; ?>">Settings</a>
			</h2>
    </div>
    <?php
  }
  
	public static function add_admin_submenu() {
		// TODO: Define constants for main menu string in swplabs admin core
    $hookname = add_submenu_page(
			'swplabs_dashboard',
			__( 'Google Integration', 'swplabs' ),
			__( 'Google Integration', 'swplabs' ),
			'manage_options',
			'swplabs_google',
			array( 'SwpLabs_Google_Admin', 'menu_page_contents' )
		);
		
		add_action( 'load-' . $hookname, array( 'SwpLabs_Google_Admin', 'on_load' ) );
	}
  
  public static function add_settings() {
	}
  
  public static function on_load() {

  }  
}

add_action( 'admin_init', array( 'SwpLabs_Google_Admin', 'add_settings' ), 11 );
add_action( 'admin_menu', array( 'SwpLabs_Google_Admin', 'add_admin_submenu' ), 11 );

