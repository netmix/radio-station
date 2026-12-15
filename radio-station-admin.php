<?php
/*
 * Radio Station Plugin Admin Functions
 * @Since: 2.2.7
 */

if ( !defined( 'ABSPATH' ) ) exit;

// === Admin Setup ===
// - Enqueue Admin Scripts
// - Admin Style Fixes
// - Custom Settings Scripts
// - Filter Plugin Action Links
// - Remove Plugin Header Rate Link
// - Plugin Header Image URL
// - Plugin Header Links
// - Plugin Page Meta Menu
// - Plugin Page Subpages
// - Content Overview Page
// - Dashboard Cards Panel
// - Upgrade to Pro Table
// - AJAX: Freemius Optin
// - AJAX: Toggle Setting
// - Admin Notices Boxer
// === Admin Menu ===
// - Settings Page Capability Check
// - Add Admin Menu and Submenu Items
// - Fix to Expand Main Menu for Submenu Items
// - Admin Submenu Items Fix
// - Fix to Redirect Plugin Settings Menu Link
// - Display Import/Export Show Page
// - Display Plugin Docs Page
// - Output Plugin Page Docs
// - AJAX: Plugin Docs Page
// - Parse Markdown Doc File
// x Display Playlist Export Page
// === Update Notices ===
// - Get Plugin Upgrade Notice
// - Parse Plugin Update Notice
// - Plugin Page Update Message
// - Display Admin Update Notice
// - Display Plugin Notice
// - Get Plugin Notices
// - AJAX: Mark Notice Read
// === Admin Notices ===
// - Admin Notice Action Iframe
// - Plugin Settings Page Top
// - Plugin Settings Page Bottom
// - Directory Listing Offer Notice
// - Directory Listing Offer Content
// - AJAX: Dismiss Listing Offer
// - Launch Offer Notice
// - Launch Offer Content
// - AJAX: Dismiss Launch Offer
// - Plugin Takeover Announcement Notice
// - Plugin Takeover Announcement Content
// - AJAX: Dismiss Announcement
// - Show Shift Conflict Notice
// - MailChimp Subscriber Form
// - AJAX: Record Subscriber
// - AJAX: Clear Notices


// -------------------
// === Admin Setup ===
// -------------------

// ---------------------
// Enqueue Admin Scripts
// ---------------------
// 2.2.7: removed from frontend as datepicker is only used on the backend
add_action( 'admin_enqueue_scripts', 'radio_station_enqueue_admin_scripts' );
function radio_station_enqueue_admin_scripts() {

	// --- enqueue admin js file ---
	$script = radio_station_get_template( 'both', 'radio-station-admin.js', 'js' );
	$version = filemtime( $script['file'] );
	$deps = array( 'jquery' );
	wp_enqueue_script( 'radio-station-admin', $script['url'], $deps, $version, true );

	if ( RADIO_STATION_DEBUG ) {
		$js = "radio_admin.debug = true;";
		// 2.5.0: use radio_station_add_inline_script
		radio_station_add_inline_script( 'radio-station-admin', $js );
	}

	// --- enqueue admin styles ---
	radio_station_enqueue_style( 'admin' );

	// 2.5.0: maybe enqueue pricing page styles
	if ( isset( $_REQUEST['page'] ) && ( 'radio-station-pricing' == sanitize_text_field( $_REQUEST['page'] ) ) ) {
		$style_url = plugins_url( 'freemius-pricing/freemius-pricing.css', RADIO_STATION_FILE );
		$style_path = RADIO_STATION_DIR . '/freemius-pricing/freemius-pricing.css';
		$version = filemtime( $style_path );
		wp_enqueue_style( 'freemius-pricing', $style_url, array(), $version, 'all' );
	}

}

// -----------------
// Admin Style Fixes
// -----------------
add_action( 'admin_print_styles', 'radio_station_admin_styles' );
function radio_station_admin_styles() {

	// --- hide first admin submenu item to prevent duplicate of main menu item ---
	// 2.5.18: add hide first item for radio-content menu
	$css = '#toplevel_page_radio-content .wp-first-item {display: none;}' . "\n";
	// $css .= '#toplevel_page_radio-station .wp-first-item {display: none;}' . "\n";
	// $css .= '#toplevel_page_radio-station-pro .wp-first-item {display: none;}' . "\n";

	// --- reduce the height of the playlist editor area ---
	// 2.3.0: also reduce height of override editor area
	// 2.3.0: change isset to is_object and property exists check
	global $post;
	if ( is_object( $post ) && property_exists( $post, 'post_type' ) ) {
		if ( ( RADIO_STATION_PLAYLIST_SLUG === $post->post_type )
			|| ( RADIO_STATION_OVERRIDE_SLUG === $post->post_type ) ) {
			$css .= '.wp-editor-container textarea.wp-editor-area {height: 100px;}' . "\n";
		}
	}

	// --- filter admin styles ---
	// 2.5.0: added admin style filter
	$css = apply_filters( 'radio_station_admin_styles', $css );

	// --- output admin styles ---
	// 2.5.6: use wp_kses_post instead of wp_strip_all_tags
	// 2.5.6: use radio_station_add_inline_style
	// echo '<style>' . wp_kses_post( $css ) . '</style>' . "\n";
	radio_station_add_inline_style( 'rs-admin', $css );

}

// -----------------------
// Custom Settings Scripts
// -----------------------
add_action( 'radio_station_settings_scripts', 'radio_station_admin_settings_scripts' );
function radio_station_admin_settings_scripts() {

	// --- meta menu subpage switcher ---
	// 2.7.3: added for plugin page subpages
	echo "function radio_subpage(id) {
		el = document.getElementById('meta-menu-item-'+id);
		if (!el.classList.contains('active')) {
			els = document.getElementsByClassName('meta-menu-item');
			for (i = 0; i < els.length; i++) {els[i].classList.remove('active');}
			el.classList.add('active');
			els = document.getElementsByClassName('rs-subpage');
			for (i = 0; i < els.length; i++) {els[i].style.display = 'none';}
			document.getElementById('rs-subpage-'+id).style.display = '';
		}
	}" . "\n";
	
	// --- toggle panel ---
	// 2.7.3: added for dashboard panels
	echo "function radio_panel(id) {
		el = document.getElementById('rs-panel-'+id);
		active = el.classList.contains('active');
		if (active) {el.classList.remove('active');} else {el.classList.add('active');}
		radio_set_panels();
	}" . "\n";
	echo "function radio_open_panel(id) {document.getElementById('rs-panel-'+id).classList.add('active'); radio_set_panels();}" . "\n";
	echo "function radio_close_panel(id) {document.getElementById('rs-panel-'+id).classList.remove('active'); radio_set_panels();}" . "\n";
	
	// --- save panel states via user cookie ---
	echo "function radio_set_panels() {
		panels = []; j = 0;
		els = document.getElementsByClassName('rs-panel-card');
		for (i = 0; i < els.length; i++) {
			if (els[i].classList.contains('active')) {
				panel = els[i].id.replace('rs-panel-','');
				panels[j] = panel; j++;
			}
		}
		console.log(panels);
		if (panels.length) {
			panels = panels.join(',');
			radio_cookie.set('dashboard_panels', panels);
		} else {radio_cookie.delete('dashboard_panels');}
	}" . "\n";

	// --- toggle data API ---
	echo "function radio_data_api() {
		checkbox = document.getElementById('data-api');
		checkbox.setAttribute('disabled','disabled');
		checkbox.parentNode.setAttribute('style','opacity:0.5');
		if (checkbox.checked == '1') {checked = '0'} else {checked = '1';}
		url = ajaxurl+'?action=radio_toggle_setting&setting=enable_data_routes&id=data-api&checked='+checked;
		document.getElementById('data-api-frame').src = url;
		return false;
	}" . "\n";
	
	// --- toggle netmix ping ---
	echo "function radio_netmix_ping() {
		checkbox = document.getElementById('netmix-ping');
		checkbox.setAttribute('disabled','disabled');
		checkbox.parentNode.setAttribute('style','opacity:0.5');
		if (checkbox.checked == '1') {checked = '0'} else {checked = '1';}
		url = ajaxurl+'?action=radio_toggle_setting&setting=ping_netmix_directory&id=netmix-ping&checked='+checked;
		document.getElementById('netmix-ping-frame').src = url;
		return false;
	}" . "\n";

	$free_images_url = plugins_url( 'player/images', RADIO_STATION_FILE );
	$pro_images_url = defined( 'RADIO_STATION_PRO_FILE' ) ? plugins_url( 'images', RADIO_STATION_PRO_FILE ) : '';

	// --- custom CSS preview function ---
	echo "function custom_css_preview(css) {
		jQuery('.setting').each(function() {
			if (jQuery(this).attr('data-key') == 'player_theme') {
				value = jQuery(this).val();
				if ((value == 'light') || (value == 'dark')) {
					images_url = '" . esc_url( $free_images_url ) . "';
				} else {images_url = '" . esc_url( $pro_images_url ) . "';}
				css = css.replaceAll('%%images_url%%',images_url);
			}
		});
		/* console.log(css); */
		return css;
	}" . "\n";

	// --- volume slider background sync ---
	echo "function radio_volume_slider(volume) {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		slider.addClass('changed');
		sliderbg = preview.find('.volume-slider-bg');
		thumb = preview.find('.volume-thumb');
		sliderbg.hide(); slider.val(volume); swidth = slider.width();
		thumb.show(); twidth = thumb.width(); thumb.hide();
		mwidth = parseInt(sliderbg.css('margin-left').replace('px',''));
		bgwidth = parseInt((swidth - twidth) * (volume / 100)) - mwidth;
		/* console.log(bgwidth + ' = (' + swidth + ' - ' + twidth + ') * ' +(volume/100)+ ' - '+mwidth); */
		sliderbg.attr('style', 'width: '+bgwidth+'px !important;').show();
		if (volume == 100) {preview.addClass('maxed');} else {preview.removeClass('maxed');}
	}" . "\n";
	
	// --- volume slider background changes ---
	echo "jQuery('.rp-volume-slider').on('mousemove', function() {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		volume = parseInt(jQuery(this).val());
		radio_volume_slider(volume);
	});" . "\n";

	// --- volume slider changes ---
	echo "jQuery('.volume-slider').on('change', function() {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		volume = parseInt(jQuery(this).val());
		radio_volume_slider(volume);
	});" . "\n";

	// --- mute button click ---
	echo "jQuery('.mute-button').on('click', function() {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		if (!preview.hasClass('muted')) {preview.addClass('muted');}
		else {preview.removeClass('muted');}
	});" . "\n";

	// --- max volume click --- */
	echo "jQuery('.max-button').on('click', function() {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		if (!preview.hasClass('maxed')) {preview.addClass('maxed');}
		slider.val(100); radio_volume_slider(100);
	});" . "\n";
	
	// --- player preview volume slider ---
	echo "jQuery('.minus-button, .plus-button').on('click', function() {
		preview = jQuery('#preview-player_preview');
		slider = preview.find('.volume-slider');
		oldvolume = parseInt(slider.val());
		if (jQuery(this).hasClass('minus-button')) {
			volume = oldvolume - 5; if (volume < 0) {volume = 0;} slider.val(volume);
		} else if (jQuery(this).hasClass('plus-button')) {
			volume = oldvolume + 5; if (volume > 100) {volume = 100;} slider.val(volume);
		}
		radio_volume_slider(volume);
	});" . "\n";

}

// --------------------------
// Filter Plugin Action Links
// --------------------------
// 2.4.0.3: filter license activation link for free version on plugin page
// note: this is because Pro is a separate plugin not a replacement one

// add_filter( 'plugin_action_links', 'radio_station_plugin_links', 99, 2 );
/* function radio_station_plugin_links( $links, $file ) {
	if ( RADIO_STATION_BASENAME == $file ) {
		echo '<span style="display:none;">RS Plugin Links: ' . esc_html( print_r( $links, true ) ) . '</span>';
	}
	return $links;
} */

add_filter( 'plugin_action_links_' . RADIO_STATION_BASENAME, 'radio_station_plugin_page_links', 20, 2 );
// add_filter( 'network_admin_plugin_action_links_' . RADIO_STATION_BASENAME, , 'radio_station_license_activation_link', 20, 2 );
function radio_station_plugin_page_links( $links, $file ) {

	global $radio_station_data;

	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">RS Plugin Links A: ' . esc_html( print_r( $links, true ) ) . '</span>' . "\n";
	}

	foreach ( $links as $key => $link ) {

		// if ( RADIO_STATION_DEBUG ) {
		// 	echo '<span style="display:none;">Plugin Link ' . $key . ': ' . $link . '</span>' . PHP_EOL;
		// }

		// 2.4.0.6: remove addons link from Free by default
		if ( strstr( $link, '-addons' ) ) {
			if ( !$radio_station_data['settings']['hasaddons'] ) {
				unset( $links[$key] );
			}
		}

		// --- remove activate premium license link from free version ---
		// 2.4.0.8: moved handling of this to within Pro
		// if ( 'activate-license radio-station' == $key ) {
		//	if ( !defined( 'RADIO_STATION_PRO_FILE' ) && !$radio_station_data['settings']['hasaddons'] ) {
		//		unset( $links[$key] );
		//	}
		// }

		// --- remove upgrade link if Pro is already installed ---
		if ( defined( 'RADIO_STATION_PRO_FILE' ) && strstr( $key, 'upgrade' ) ) {
			unset( $links[$key] );
		}
	}

	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">RS Plugin Links B: ' . esc_html( print_r( $links, true ) ) . '</span>' . "\n";
	}

	return $links;
}

// ------------------------------
// Remove Plugin Header Rate Link
// ------------------------------
// 2.7.3: remove plugin rate link in plugin header
add_filter( 'radio_station_rate_link', 'radio_station_remove_rate_link', 10, 2 );
function radio_station_remove_rate_link( $rate_link, $args ) {
	return false;
}

// -----------------------
// Plugin Header Image URL
// -----------------------
add_filter( 'radio_station_settings_page_icon_url', 'radio_station_settings_page_icon_url' );
function radio_station_settings_page_icon_url( $url ) {
	$url = plugins_url( 'images/radio-station-header.png', RADIO_STATION_FILE );
	return $url;
}

// -------------------
// Plugin Header Links
// -------------------
add_filter( 'radio_station_plugin_admin_links', 'radio_station_plugin_admin_links' );
function radio_station_plugin_admin_links( $links ) {
	// TODO: modify plugin header links
	return $links;
}

// ---------------------
// Plugin Page Meta Menu
// ---------------------
// 2.7.3: add plugin page meta menu
add_action( 'radio_station_admin_page_middle', 'radio_station_plugin_page_meta_menu' );
function radio_station_plugin_page_meta_menu() {

	// --- get subpage ---
	$subpage = isset( $_REQUEST['subpage'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['subpage'] ) ) : '';

	// --- meta menu styles ---
	echo '<style>.rs-meta-menu {margin-bottom: 20px;}
	.meta-menu-item {
		display: inline-block; margin-right: 60px; padding: 8px 16px; cursor: pointer;
		color: #1d1d1d;	font-size: 18px; font-weight: bold; font-variant: small-caps;	
		background: var(--rs-white); border: 1px solid var(--rs-border); border-radius: var(--rs-radius-lg); box-shadow: var(--rs-shadow-sm);
	}
	.meta-menu-item.active, .meta-menu-item.active:hover {
		color: #FFF; background: #bf003d; border-color: rgb(245, 194, 203);
	}
	.meta-menu-item:hover {
		color: #bf003d; background: rgb(253, 240, 244);	border-color: rgb(245, 194, 203);
	}
	</style>' . "\n";

	// --- meta subpage menu ---
	echo '<ul id="rs-meta-menu" class="rs-meta-menu">' . "\n";

		// --- station dashboard ---
		echo '<li id="meta-menu-item-dashboard" class="meta-menu-item';
		if ( ( '' == $subpage ) || ( 'dashboard' == $subpage ) ) {
			echo ' active';
		}
		echo '" onclick="radio_subpage(\'dashboard\');">' . esc_html( __( 'Station Dashboard', 'radio-station' ) ) . '</li>' . "\n";

		// --- content overview ---
		echo '<li id="meta-menu-item-content" class="meta-menu-item';
		if ( 'content' == $subpage ) {
			echo ' active';
		}
		echo '" onclick="radio_subpage(\'content\');">' . esc_html( __( 'Content Overview', 'radio-station' ) ) . '</li>' . "\n";

		// --- schedule editor ---
		/* echo '<li id="meta-menu-item-schedule" class="meta-menu-item';
		if ( 'schedule' == $subpage ) {
			echo ' active';
		}
		echo '" onclick="radio_subpage(\'schedule\');">' . esc_html( __( 'Schedule Editor', 'radio-station' ) ) . '</li>' . "\n"; */

		// --- plugin settings ---
		echo '<li id="meta-menu-item-settings" class="meta-menu-item';
		if ( 'settings' == $subpage ) {
			echo ' active';
		}		
		echo '" onclick="radio_subpage(\'settings\');">' . esc_html( __( 'Plugin Settings', 'radio-station' ) ) . '</li>' . "\n";
	
	echo '</ul>' . "\n";
	
	// --- settings subpage open ---
	echo '<div id="rs-subpage-settings" class="rs-subpage"';
	if ( 'settings' != $subpage ) {
		echo ' style="display:none;"';
	}
	echo '>' . "\n";

}

// --------------------
// Plugin Page Subpages
// --------------------
// 2.7.3: added plugin subpage content
add_action( 'radio_station_admin_page_bottom', 'radio_station_plugin_page_subpages' );
function radio_station_plugin_page_subpages() {
	
	// --- close settings subpage ---
	echo '</div>' . "\n";

	// --- get subpage ---
	$subpage = isset( $_REQUEST['subpage'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['subpage'] ) ) : '';

	// --- dashboard subpage ---
	echo '<div id="rs-subpage-dashboard" class="rs-subpage"';
	if ( ( 'dashboard' != $subpage ) && ( '' != $subpage ) ) {
		echo ' style="display:none;"';
	}
	echo '>' . "\n";
		radio_station_dashboard_panel();
	echo '</div>' . "\n";

	// --- content subpage ---
	echo '<div id="rs-subpage-content" class="rs-subpage"';
	if ( 'content' != $subpage ) {
		echo ' style="display:none;"';
	}
	echo '>' . "\n";
		radio_station_content_panels();
	echo '</div>' . "\n";

	// --- schedule editor subpage ---
	/* echo '<div id="rs-subpage-schedule" class="rs-subpage"';
	if ( 'schedule' != $subpage ) {
		echo ' style="display:none;"';
	}
	echo '>' . "\n";
		if ( defined( 'RADIO_STATION_PRO_FILE' ) ) {
			radio_station_pro_schedule_editor_menu( true );
		} else {
			// TODO: schedule editor screenshot

			// --- editor available in Pro ---
			echo '<div><br>';
				echo '<b>' . esc_html( __( 'Visual Schedule Editor is available in the Pro version.', 'radio-station' ) ) . '</b>';
			echo '</div><br>';

			// --- upgrade table blurb ---
			radio_station_upgrade_table();
		}
	echo '</div>' . "\n"; */

}

// ---------------------
// Content Overview Page
// ---------------------
function radio_station_content_page() {
	
	echo '<div id="pagewrap" class="wrap" style="width:100%;margin-right:0 !important;">' . "\n";
		radio_station_content_panels();	
	echo '</div>' . "\n";
}

// -----------------------
// Content Overview Panels
// -----------------------
function radio_station_content_panels() {

	// --- quicklinks / news float right ---
	echo '<div class="rs-column-right">';
	
		echo '<div class="rs-quicklinks rs-content-card">' . "\n";
			radio_station_quicklinks_panel();
		echo '</div>' . "\n";

		// 2.7.3: add news feed widget
		echo '<div class="rs-feed-widget rs-content-card">' . "\n";
			echo '<div class="progress-heading">' . esc_html( __( 'News and Updates', 'radio-station' ) ) . '</div>' . "\n";
			$cats = array(
				'news-updates'	=> __( 'Updates', 'radio-station' ),
				'guides'		=> __( 'Guides', 'radio-station' ),
				'broadcasting'  => __( 'Broadcasting', 'radio-station' ),
				'interviews'	=> __( 'Interviews', 'radio-station' ),
			);
			radio_station_feed_widget( $cats, 10, true );
		echo '</div>' . "\n";

	echo '</div>' . "\n";

	// --- main content panels ---
	echo '<div class="rs-column-left">';
		radio_station_statistics_panel();
		radio_station_settings_panel();
	echo '</div>' . "\n";
}

// ---------------------
// Dashboard Cards Panel
// ---------------------
function radio_station_dashboard_panel() {
	
	global $radio_station_freemius, $wpdb;
	$settings = radio_station_get_settings( false );

	// --- set Pro active state ---
	$pro = ( defined( 'RADIO_STATION_PRO_FILE' ) );
	if ( isset( $_GET['pro_active'] ) && ( '0' == sanitize_text_field( $_GET['pro_active'] ) ) ) {
		$pro = false;
	}

	// --- get payment states ---
	$anonymous = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_anonymous() );
	$registered = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_registered() );
	$opted = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_tracking_allowed() );
	$pending = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_pending_activation() );
	// $connected = ( is_object( $radio_station_freemius ) && $radio_station_freemius->has_api_connectivity() );
	$paying = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_paying() );
	$trial = ( is_object( $radio_station_freemius ) && $radio_station_freemius->is_trial() );

	// --- get user states ---
	$user_id = get_current_user_id();
	$welcome = ( isset( $_REQUEST['welcome'] ) && ( 'true' == sanitize_text_field( $_REQUEST['welcome'] ) ) );
	$states = isset( $_COOKIE['radio_dashboard_panels'] ) ? explode( ',', $_COOKIE['radio_dashboard_panels'] ) : false;
	if ( !$states || ( '' == $states ) ) {
		$states = array( 'upgrade', 'plugins', 'listing', 'addons', 'offers', 'newsletter' );
	}
	if ( $welcome ) {
		$states[] = 'docs';
	}

	// --- set plugin arrays ---
	$rs = array(
		'name'      => __( 'Radio Station', 'radio-station' ),
		'slug'      => RADIO_STATION_SLUG,
		'basename'  => 'radio-station/radio-station.php',
		'version'   => radio_station_plugin_version(),
		'active'    => true,
		'installed' => true,
	);
	$plugins = array( $rs );

	// --- check for Player / Plus plugins ---
	$pro_installed = false;
	$plugin_data = get_plugins();
	$active_plugins = get_option( 'active_plugins' );
	foreach ( $plugin_data as $plugin_path => $data ) {
		if ( stristr( $data['Title'], 'Radio Station Pro' ) ) {

			// --- pro installed view state ---
			$pro_installed = true;
			if ( isset( $_GET['pro_installed'] ) && ( '0' == sanitize_text_field( $_GET['pro_installed'] ) ) ) {
				$pro_installed = false;
			} elseif ( isset( $_GET['pro_active'] ) && ( '0' == sanitize_text_field( $_GET['pro_active'] ) ) ) {
				$pro_installed = false;
			}

			$rsp = array(
				'name'      => __( 'Radio Station PRO', 'radio-station' ),
				'slug'      => 'radio-station-pro',
				'basename'  => $plugin_path,
				'version'   => $data['Version'],
				'active'    => in_array( $plugin_path, $active_plugins ),
				'installed' => $pro_installed,
			);
			
		} elseif ( stristr( $data['Title'], 'Stream Player Pro' ) ) {
			$plugin = array(
				'name'      => __( 'Stream Player Pro', 'radio-station' ),
				'slug'      => 'stream-player-pro',
				'basename'  => $plugin_path,
				'version'   => $data['Version'],
				'active'    => in_array( $plugin_path, $active_plugins ),
				'installed' => true,
			);
			$plugins[] = $plugin;
		} elseif ( strstr( $data['Title'], 'Radio Station Plus' ) ) {
			$plugin = array(
				'name'      => __( 'Radio Station Plus', 'radio-station' ),
				'slug'      => 'radio-station-plus',
				'basename'  => $plugin_path,
				'version'   => $data['Version'],
				'active'    => in_array( $plugin_path, $active_plugins ),
				'installed' => true,
			);
			$plugins[] = $plugin;
		} elseif ( strstr( $data['Title'], 'Radio Station Subscribers' ) ) {
			$plugin = array(
				'name'      => __( 'Radio Station Subscribers', 'radio-station' ),
				'slug'      => 'radio-station-subscribers',
				'basename'  => $plugin_path,
				'version'   => $data['Version'],
				'active'    => in_array( $plugin_path, $active_plugins ),
				'installed' => true,
			);
			$plugins[] = $plugin;
		}
	}

	// --- add Radio Station Pro ---
	if ( !isset( $rsp ) ) {
		$rsp = array(
			'name'      => __( 'Radio Station PRO', 'radio-station' ),
			'slug'      => 'radio-station-pro',
			'version'   => $pro ? RADIO_STATION_PRO_VERSION : '',
			'active'    => false,
			'installed' => false,
		);
	}
	$plugins[] = $rsp;

	// --- check for Addon plugins ---
	foreach ( $plugin_data as $plugin_path => $data ) {
		if ( stristr( $data['Title'], 'Radio Station Multichannel' ) ) {
			$plugin = array(
				'name'      => __( 'Radio Station Multichannel', 'radio-station' ),
				'slug'      => 'radio-station-multichannel',
				'version'   => $data['Version'],
				'active'    => in_array( $plugin_path, $active_plugins ),
				'installed' => true,
			);
			$plugins[] = $plugin;
		}
		// TODO: more addon plugins
	}

	// --- get plugin new versions / upgrade notices ---
	$updates = get_site_transient( 'update_plugins' );
	if ( $updates && is_object( $updates ) && property_exists( $updates, 'response' ) ) {
		foreach ( $updates->response as $file => $update ) {
			if ( is_object( $update ) && property_exists( $update, 'slug' ) ) {
				foreach ( $plugins as $i => $plugin ) {
					if ( $update->slug == $plugin['slug'] ) {
						$plugins[$i]['new_version'] = $update->new_version;
						$plugins[$i]['notice'] = radio_station_get_upgrade_notice( $plugin['slug'] );
					}
				}
			}
		}
	}

	// --- quickstart / docs card ---
	$state = in_array( 'docs', $states ) ? ' active' : '';
	echo '<div id="rs-panel-docs" class="rs-panel-card' . esc_attr( $state ) .'">';
	
		echo '<div class="progress-heading" onclick="radio_panel(\'docs\');">';
			echo '<span class="dashicons dashicons-arrow-down"></span>';
			echo '<span class="dashicons dashicons-arrow-right"></span>';
			echo ' ' . esc_html( __( 'Documentation', 'radio-station' ) );
		echo '</div>' . "\n";
		
		echo '<div id="rs-subpanel-quickstart" class="rs-subpanel-card" style="height: 300px; overflow-y: scroll;">' . "\n";
	 
			// --- maybe output quickstart ---
			if ( $welcome ) {
				$quickstart = radio_station_plugin_docs_pages( true );
				$allowed = radio_station_allowed_html( 'content', 'docs' );
				echo wp_kses( $quickstart, $allowed );
			} else {
				// --- output documentation ---
				$quickstart = radio_station_plugin_docs_pages( false );
			}

		echo '</div>' . "\n";

	echo '</div>' . "\n";
	
	// --- upgrade card ---
	if ( !$pro && !$pro_installed ) {

		$state = in_array( 'upgrade', $states ) ? ' active' : '';
		echo '<div id="rs-panel-upgrade" class="rs-panel-card' . esc_attr( $state ) .'">' . "\n";
		
			echo '<div class="progress-heading" onclick="radio_panel(\'upgrade\');">';
				echo '<span class="dashicons dashicons-arrow-down"></span>';
				echo '<span class="dashicons dashicons-arrow-right"></span>';
				echo ' ' . esc_html( __( 'Upgrade to Pro', 'radio-station' ) );
			echo '</div>' . "\n";
			
			echo '<div id="rs-subpanel-upgrade" class="rs-subpanel-card">' . "\n";
		
				// --- upgrade to Pro subtable ---
				radio_station_upgrade_table();

			echo '</div>' . "\n";

		echo '</div>' . "\n";
	}

	// --- plugin list / account card ---
	$state = in_array( 'plugins', $states ) ? ' active' : '';
	echo '<div id="rs-panel-plugins" class="rs-panel-card' . esc_attr( $state ) .'">' . "\n";
	
		echo '<div class="progress-heading" onclick="radio_panel(\'plugins\');">';
			echo '<span class="dashicons dashicons-arrow-down"></span>';
			echo '<span class="dashicons dashicons-arrow-right"></span>';
			echo ' ' . esc_html( __( 'Plugin Status', 'radio-station' ) );
		echo '</div>' . "\n";
		
		echo '<div id="rs-subpanel-plugins" class="rs-subpanel-card">' . "\n";
		
			// --- plugin version list ---
			echo '<table class="rs-plugin-table">' . "\n";

				// --- table headings ---
				echo '<tr>' . "\n";
					echo '<td align="left">' . esc_html( __( 'Plugin', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td align="center">' . esc_html( __( 'Version', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td align="center">' . esc_html( __( 'Status', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td align="center">' . esc_html( __( 'Action', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td></td>' . "\n"; // message / extra
				echo '</tr>' . "\n";

				// --- loop plugins ---
				$premium_plugins = array( 'radio-station-pro', 'radio-station-plus', 'stream-player-pro', 'radio-station-subscribers' );
				foreach ( $plugins as $plugin ) {

					echo '<tr>' . "\n";
						
						// -- name --
						echo '<td class="plugin-name">';
						if ( $plugin['active'] ) {
							echo '<b>';
						}
						echo esc_html( $plugin['name'] );
						if ( $plugin['active'] ) {
							echo '</b>';
						}
						echo '</td>' . "\n";
						
						// -- version --
						echo '<td>';
						if ( $plugin['active'] ) {
							echo '<b>';
						}
						echo esc_html( $plugin['version'] );
						if ( $plugin['active'] ) {
							echo '</b>';
						}
						echo '</td>' . "\n";

						// -- status ---
						echo '<td>';
						if ( $plugin['installed'] ) {
							if ( $plugin['active'] ) {
								echo '<b>' . esc_html( __( 'Active', 'radio-station' ) ) . '</b>';
							} else {
								echo esc_html( __( 'Inactive', 'radio-station' ) );
							}
						} else {
							echo esc_html( __( 'Not Found', 'radio-station' ) );
						}						
						echo '</td>' . "\n";
						
						// -- action --
						echo '<td align="center">';
						if ( RADIO_STATION_SLUG == $plugin['slug'] ) {

							// --- optin check ---
							if ( !$registered || !$opted ) {
								
								$optin_url = add_query_arg( 'action', 'radio_freemius_optin', admin_url( 'admin-ajax.php' ) );
								echo '<a href="' . esc_url( $optin_url ) . '" target="freemius-optin-frame">';
									echo '<button class="button button-secondary settings-button"><span class="dashicons dashicons-saved"></span> ' . esc_html( __( 'Optin', 'radio-station' ) ) . '</button>' . "\n";
								echo '</a>' . "\n";
								
								// --- optin form button ---
								/* echo '<form method="post" action="">' . "\n";
									echo '<input type="hidden" name="fs_action" value="' . esc_attr( RADIO_STATION_SLUG . '_activate_existing' ) . '">' . "\n";
									wp_nonce_field( RADIO_STATION_SLUG . '_activate_existing' );
									echo '<input type="hidden" name="is_extensions_tracking_allowed" value="1">' . "\n";
									echo '<input type="hidden" name="is_diagnostic_tracking_allowed" value="1">' . "\n";
									echo '<button class="button button-secondary" type="submit">' . esc_html( __( 'Optin', 'radio-station' ) ) . '</button>' . "\n";
								echo '</form>' . "\n"; */

								/* $params = array(
									'page'      => RADIO_STATION_SLUG, // -connect
									'nonce'     => wp_create_nonce( RADIO_STATION_SLUG . '_reconnect' ),
									'fs_action' => ( RADIO_STATION_SLUG . '_reconnect' ),
								);
								// $url = $this->get_activation_url( $params );
								// $this->_get_admin_page_url( '', $params, null ) );
								$optin_url = admin_url( 'admin.php' );
								foreach ( $params as $k => $v ) {
									$optin_url = add_query_arg( $k, $v, $optin_url );
								} */

							}
							
						} elseif ( in_array( $plugin['slug'], $premium_plugins ) ) {

							if ( $plugin['installed'] && $plugin['active'] && is_object( $radio_station_freemius ) ) {						

								// --- enqueue license dialog box ---
								$radio_station_freemius->_add_license_activation_dialog_box();

								// --- add / change license ---
								echo '<button class="button button-secondary settings-button activate-license-trigger radio-station">';
									echo '<span class="dashicons dashicons-admin-network"></span> ';
									if ( $paying || $trial ) {
										echo esc_html( __( 'Change License', 'radio-station' ) );
									} else {
										echo esc_html( __( 'Add License', 'radio-station' ) );
									}
								echo '</button>' . "\n";

							} else {

								// --- activate link if installed but inactive ---
								if ( $plugin['installed'] && !$plugin['active'] ) {
									
									if ( ( $pro && ( $plugin['slug'] == 'radio-station-pro' ) ) 
										|| ( !$pro && ( $plugin['slug'] != 'radio-station-pro' ) ) ) {
																	
										$activate_url = add_query_arg( 'action', 'activate', admin_url( 'plugins.php' ) );
										$activate_url = add_query_arg( 'plugin', $plugin['basename'], $activate_url );
										$activate_url = wp_nonce_url( $activate_url, 'activate-plugin_' . $plugin['basename'] );
										echo '<a href="' . esc_url( $activate_url ) . '">';
											echo '<button class="button button-secondary settings-button">';
												echo '<span class="dashicons dashicons-admin-plugins"></span> ';
												echo esc_html( __( 'Activate', 'radio-station' ) );
											echo '</button>';
										echo '</a>' . "\n";

									}

								} elseif ( !$plugin['installed'] ) {
									// --- upgrade to Pro ---
									$upgrade_url = radio_station_get_upgrade_url();
									echo '<a href="' . esc_url( $upgrade_url ) . '">';
										echo '<button class="button button-primary upgrade-button settings-button">';
											echo '<span class="dashicons dashicons-unlock"></span> ';
											echo esc_html( __( 'Upgrade', 'radio-station' ) );
										echo '</button>';
									echo '</a>' . "\n";
								}

							}

						}
						echo '</td>' . "\n";
						
						// -- message / extra --
						echo '<td>' . "\n";
						if ( RADIO_STATION_SLUG == $plugin['slug'] ) {

							// --- optin explainer ---
							if ( !$registered || !$opted ) {
								echo esc_html( __( 'Optin to receive Radio Station news.', 'radio-station' ) );
							} else {
								$rate_url = 'https://wordpress.org/support/plugin/radio-station/reviews/#new-post';
								echo '<a class="pluginlink" target="_blank" href="' . esc_url( $rate_url ) . '">' . esc_html( __( 'Rate on WordPress.org', 'radio-station' ) ) . '</a> <span class="dashicons dashicons-external"></span>';
							}
							
						} elseif ( ( 'radio-station-plus' == $plugin['slug'] ) || ( 'stream-player-pro' == $plugin['slug'] ) ) {

							// --- upgrade to Pro button ---
							if ( !$pro && !$pro_installed ) {
								$upgrade_url = radio_station_get_upgrade_url();
								echo '<a href="' . esc_url( $upgrade_url ) . '">';
									echo '<button class="button button-primary upgrade-button settings-button">';
										echo '<span class="dashicons dashicons-unlock"></span> ';
										echo esc_html( __( 'Upgrade', 'radio-station' ) );
									echo '</button>';
								echo '</a>' . "\n";
							}

						} elseif ( 'radio-station-pro' == $plugin['slug'] ) {

							if ( $pro ) {

								// --- trial active display ---
								if ( $trial ) {
									echo esc_html( __( 'Trial Active', 'radio-station' ) ) . ' | ';
								} elseif ( $paying ) {
									// --- link to Account page ---
									$account_page = add_query_arg( 'page', RADIO_STATION_SLUG . '-account', admin_url( 'admin.php' ) );
									echo '<a class="pluginlink" href="' . esc_url( $account_page ) . '">' . esc_html( __( 'Account', 'radio-station' ) ) . '</a> | ' . "\n";
								}
							
								// --- Freemius customer login ---
								echo '<a href="https://users.freemius.com" target="_blank">' . esc_html( __( 'Customer Login', 'radio-station' ) ). '</a> <span class="dashicons dashicons-external"></span>' . "\n";

							} elseif ( !$plugin['installed'] ) {
								
								// --- unlock Pro explainer ---
								echo '<a href="' . esc_url( RADIO_STATION_PRO_URL ) . '" target="_blank" class="upgrade-link">';
									echo esc_html( __( 'Unlock All Features with PRO', 'radio-station' ) ) . ' ';
								echo '</a> &rarr;' . "\n"; 
								
							}
						}
						echo '</td>' . "\n";
						
					echo '</tr>' . "\n";
					
					if ( isset( $plugin['new_version'] ) ) {

						// TODO: get plugin update URL
						$update_url = add_query_arg( 'action', 'upgrade-plugin', admin_url( 'update.php' ) );
						$update_url = add_query_arg( 'plugin', $plugin_basename, $update_url );
						// $update_url = wp_nonce_url( $update_url );
						
						echo '<tr>' . "\n";
							echo '<td>' . esc_html( __( 'New version available', 'radio-station' ) ) . '</td>' . "\n";
							echo '<td>' . esc_html( $plugin['new_version'] ) . '</td>' . "\n";
							echo '<td align="center">';	
								echo '<a class="plugin-update-link" href="' . esc_url( $upgrade_url ) . '">';
									echo '<button class="button button-secondary settings-button">';
										echo esc_html( __( 'Update', 'radio-station' ) ) . '">';
									echo '</button>';
								echo '</a>';
							echo '</td>' . "\n";
							echo '<td></td>' . "\n"; // message / extra
						echo '</tr>' . "\n";
						
						if ( isset( $plugin['notice'] ) ) {
							echo '<tr><td colspan="4">' . "\n";
							foreach ( $notice['lines'] as $i => $line ) {
								if ( ( '' != $notice['url'] ) && ( 0 == $i ) ) {
									echo '&bull; <a href="' . esc_url( $notice['url'] ) . '" target="_blank" title="' . esc_attr( __( 'Read full update details.', 'radio-station' ) ) . '">' . esc_html( $line ) . '</a><br>';
								} else {
									echo '&bull; ' . esc_html( $line ) . '<br>';
								}
							}
							echo '</td></tr>' . "\n";
						}
					}
				}
			
			echo '</table>' . "\n";
			
		echo '</div>' . "\n";

		// --- freemius optin frame ---
		echo '<iframe src="javascript:void(0);" name="freemius-optin-frame" style="display:none;"></iframe>' . "\n"; 

	echo '</div>' . "\n";
	
	// --- Netmix listing panel ---
	$state = in_array( 'plugins', $states ) ? ' active' : '';
	echo '<div id="rs-panel-listing" class="rs-panel-card' . esc_attr( $state ) . '">' . "\n";

		echo '<div class="progress-heading" onclick="radio_panel(\'listing\');">';
			echo '<span class="dashicons dashicons-arrow-down"></span>';
			echo '<span class="dashicons dashicons-arrow-right"></span>';
			echo ' ' . esc_html( __( 'Directory Listing', 'radio-station' ) );
		echo '</div>' . "\n";

		echo '<div id="rs-subpanel-listing" class="rs-subpanel-card">' . "\n";

			$listing = get_option( 'rs_listing_status' );
			echo '<table class="rs-subtable">';

				// --- add listing row ---
				echo '<tr>';

					echo '<td width="500">';
						// --- listing subheading ---
						echo '<div class="rs-subheading" style="font-size:20px;">';
						echo '<div class="rs-subheading" style="font-size:20px;">';
							echo esc_html( __( 'Add your Free Station Listing on', 'radio-station' ) ) . ' ';
						echo '</div>' . "\n";
					echo '</td><td width="30"></td><td width="220"></td>';
					
				echo '</tr><tr>';
						
					// --- streamseek directory ---
					$streamseek_logo_url = plugins_url( 'images/streamseek-header.png', RADIO_STATION_FILE );
					echo '<td>';

						// --- streamseek logo ---
						echo '<a href="' . esc_url( RADIO_STATION_NETMIX_DIR ) . '" target="_blank">';
							echo '<img src="' . esc_url( $streamseek_logo_url ) . '">';
						echo '</a>';

						// --- explainer subtitle ---
						echo '<div style="text-align:center; font-size:14px;">' . esc_html( __( 'Netmix.Com\'s Online Radio Station Directory', 'radio-station' ) ) . '</div>' . "\n";

					echo '</td>' . "\n";
				
					echo '<td width="30"></td><td>';

						// --- requirements subheading ---
						echo '<b>' . esc_html( __( 'Requirements', 'radio-station' ) ) . '</b>:';
						
						// --- stream URL ---
						$stream_url = 'https://netmix.com/stream-validator/';
						echo '<table style="font-size:14px;"><tr>';
							echo '<td>';
								if ( isset( $settings['streaming_url'] ) && ( '' != $settings['streaming_url'] ) ) {
									echo '<span class="dashicons progress-icon progress-tick dashicons-yes-alt"></span>';
									$streaming_url = $settings['streaming_url'];
									$stream_url = add_query_arg( 'url', $streaming_url, $stream_url );
								} else {
									echo '<span class="dashicons progress-icon progress-cross dashicons-dismiss"></span>';
								}
								echo ' ' . esc_html( __( 'Stream URL', 'radio-station' ) );
							echo '</td>' . "\n";

							// --- stream validator link ---
							echo '<td width="10"></td><td>';
								echo '<a href="' . esc_url( $stream_url ) . '" target="_blank">';
									echo esc_html( __( 'Validator', 'radio-station' ) );
								echo '</a> <span class="dashicons dashicons-external"></a>' . "\n";
							echo '</td>' . "\n";
						echo '</tr>' . "\n";

						// --- data API status icon ---
						echo '<tr>';
							echo '<td>';
								if ( ( isset( $settings['enable_data_routes'] ) && ( 'yes' == $settings['enable_data_routes'] ) )
								  || ( isset( $settings['enable_data_feeds'] ) && ( 'yes' == $settings['enable_data_feeds'] ) ) ) {
									echo '<span class="dashicons progress-icon progress-tick dashicons-yes-alt"></span>';
								} else {
									echo '<span class="dashicons progress-icon progress-cross dashicons-dismiss"></span>';
								}
								echo ' ' . esc_html( __( 'Data API', 'radio-station' ) ) . ' ';
							echo '</td>' . "\n";

							// --- data API setting toggle ---
							echo '<td width="10"></td><td>';
								echo '<label for="data-api" class="setting setting-toggle" style="display: inline-block;"  onclick="return radio_data_api();">' . "\n";
									echo '<input type="checkbox" value="yes" name="data-api" id="data-api" onclick="return false;"';
									if ( 'yes' == $settings['enable_data_routes'] ) {
										echo ' checked="checked"';
									}
									echo '><span class="setting-slider round"></span>' . "\n";
								echo '</label>' . "\n";
								echo ' <div class="toggle-setting-label" onclick="return radio_data_api();">' . esc_html( __( 'Enable', 'radio-station' ) ) . '</div>';
							echo '</td>'. "\n";
						echo '</tr></table>';

					echo '</td>' . "\n";
					
				echo '</tr>';

				// --- row spacer ---
				echo '<tr height="20"><td></td></tr>' . "\n";

				// --- listing review row ---
				echo '<tr>';

					echo '<td>';
						// --- review submit subheading ---
						echo '<div class="rs-subheading">';
							echo '<span class="rs-number-step">1</span> &nbsp; ';
							echo esc_html( __( 'Submit your Station for Review', 'radio-station' ) );
						echo '</div>' . "\n";
					echo '</td>';
					
					echo '<td width="30"></td><td>';
						
						// --- status label ---
						echo '<span id="netmix-listing-label"';
						if ( !$listing || !is_array( $listing ) ) {
							echo ' style="display: none;"';
						}						
						echo '>';
							echo esc_html( __( 'Status', 'radio-station' ) ) . ':';
						echo '</span> &nbsp; ' . "\n";

						// --- status display ---
						$status_class = 'rs-status-button';
						if ( $listing && is_array( $listing ) ) {
							if ( $listing['status'] && $listing['featured'] ) {
								$status_class .= ' featured';
							} elseif ( $listing['status'] ) {
								$status_class .= ' active';
							} else {
								$status_class .= ' pending';
							}
						}
						echo '<button id="netmix-listing-status" class="' . esc_attr( $status_class ) . '"';
						if ( !$listing || !is_array( $listing ) ) {
							echo ' style="display: none;"';
						}
						echo '>';
						if ( $listing && is_array( $listing ) ) {
							if ( $listing['status'] && $listing['featured'] ) {
								echo esc_html( __( 'Featured', 'radio-station' ) );
							} elseif ( $listing['status'] ) {
								echo esc_html( __( 'Active', 'radio-station' ) );
							} else {
								echo esc_html( __( 'Pending', 'radio-station' ) );
							}
						} else {
							echo esc_html( __( 'Inactive', 'radio-station' ) );
						}
						echo '</button>' . "\n";
					
					echo '</td>';
					
				echo '</tr><tr>';

					echo '<td>';

						// --- schedule for review note ---
						echo esc_html( __( 'New installations are scheduled for review after 30 days.', 'radio-station' ) ) . '<br>';
						echo esc_html( __( 'But you can request a review any time if your site is ready.', 'radio-station' ) );

					echo '</td><td width="30"></td><td>';

						// --- request review button ---
						$request_url = add_query_arg( 'action', 'radio_send_review_request', admin_url( 'admin-ajax.php' ) );
						echo '<a href="' . esc_url( $request_url ) . '" target="submit-review-frame">';
							echo '<button id="submit-review-button" class="button button-secondary settings-button"';
							if ( ( 'yes' != $settings['enable_data_routes'] ) || ( '' == $settings['streaming_url'] ) ) {
								echo ' disabled="disabled" title="' . esc_attr( __( 'Please complete listing requirements first.', 'radio-station' ) ) . '" onclick="alert(this.title); return false;"';
							}							
							echo '>';
								echo '<span class="dashicons dashicons-visibility"></span> ';
								echo esc_html( __( 'Request Review', 'radio-station' ) );
							echo '</button>' . "\n";
						echo '</a>' . "\n";
					echo '</td>' . "\n";

				echo '</tr>' . "\n";

				// --- listing position row ---
				echo '<tr>';

					echo '<td>';
						// --- listing position subheading ---
						echo '<div class="rs-subheading">';
							echo '<span class="rs-number-step">2</span> &nbsp; ';
							echo esc_html( __( 'Improve Your Listing Position', 'radio-station' ) ) . ' ';
						echo '</div>' . "\n";
					echo '</td>';
				echo '</tr>';
				
				echo '<tr>';
					echo '<td>';
	
						// --- listing position note ---
						echo '<div>';
							echo esc_html( __( 'Listing position is affected by completeness.', 'radio-station' ) );
							echo ' ' . esc_html( __( 'We encourage you to provide full station data.', 'radio-station' ) );
							echo ' ' . esc_html( __( 'Please check', 'radio-station' ) ) . ':';
						echo '</div>' . "\n";
						
						$has_info = $has_shows = $has_shifts = $has_genres = false;
						$station_info = $show_count = $shift_count = $genre_count = 0;
						
						// --- check station meta info ---
						$station_meta = array( 'station_image', 'station_title', 'station_callsign', 'station_tagline', 'station_frequency', 'station_band', 'station_location', 'radio_language', 'timezone_location' );
						foreach ( $station_meta as $key ) {
							if ( isset( $settings[$key] ) && ( '' != $settings[$key] ) ) {
								$station_info++;
							}
						}
						if ( $station_info === 0 ) {
							$has_info = null;
						} elseif ( $station_info == count( $station_meta ) ) {
							$has_info = true;
						}

						// --- get show/shift/genre count ---
						$query = "SELECT ID,post_status FROM " . $wpdb->prefix . "posts WHERE post_type = %s";
						$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_SHOW_SLUG ), ARRAY_A );
						if ( $results && is_array( $results ) && count( $results ) > 0 ) {
							$show_count = count( $results );
							foreach( $results as $result ) {
								
								// --- show counts ---
								$active = get_post_meta( $result['ID'], 'show_active', true );
								if ( ( 'on' == $active ) && ( 'publish' == $result['post_status'] ) ) {
									$show_count++;
								
									// --- shift count ---
									$shifts = get_post_meta( $result['ID'], 'show_sched', true );
									if ( $shifts && is_array( $shifts ) && ( count( $shifts ) > 0 ) ) {
										foreach ( $shifts as $shift ) {
											if ( !isset( $shift['disabled'] ) || ( 'yes' != $shift['disabled'] ) ) {
												$shift_count++;
											}
										}
									}
								
									// --- show genres count ---
									if ( has_term( '', RADIO_STATION_GENRES_SLUG, $result['ID'] ) ) {
										$genre_count++;
									}
								}
								
							}
						}

						// --- check counts ---
						if ( $show_count === 0 ) {
							$has_shows = null;
						} elseif ( $show_count > 1 ) {
							$has_shows = true;
						}
						if ( $shift_count === 0 ) {
							$has_shifts = null;
						} elseif ( $shift_count > 1 ) {
							$has_shifts = true;
						}
						if ( $genre_count === 0 ) {
							if ( isset( $settings['station_genre'] ) && ( '' != $settings['station_genre'] ) ) {
								$has_genres = true;
							} else {
								$has_genres = null;
							}
						} elseif ( $genre_count > 1 ) {
							$has_genres = true;
						}

						// --- output check results ---
						echo '<ul class="rs-subsettings">';
						$checks = array(
							__( 'Fallback Stream', 'radio-station' ) => ( isset( $settings['fallback_url'] ) && ( '' != $settings['fallback_url'] ) ),
							__( 'Station Info', 'radio-station' ) => $has_info,
							__( 'Scheduled Shows', 'radio-station' ) => $has_shows,
							__( 'Show Shifts', 'radio-station' ) => $has_shifts,
							__( 'Show Genres', 'radio-station' ) => $has_genres,
						);
						foreach ( $checks as $label => $check ) {
							echo '<li>';
								if ( $check === true ) {
									echo '<span class="dashicons progress-icon progress-tick dashicons-yes-alt"></span>';
								} elseif ( $check === false ) {
									echo '<span class="dashicons progress-icon progress-alert dashicons-warning"></span>';
								} elseif ( $check === null ) {
									echo '<span class="dashicons progress-icon progress-cross dashicons-dismiss"></span>';
								}
								echo ' ' . esc_html( $label );;
							echo '</li>' . "\n";
						}
						echo '</ul>' . "\n";

					echo '</td><td width="30"></td><td>';

						// --- manage listing link ---
						$listing_url = RADIO_STATION_NETMIX_DIR . 'station-listing/';
						echo '<div>';
							echo '<a href="' . esc_url( $listing_url ) . '" target="_blank">';
								echo esc_html( __( 'Manage Your Listing', 'radio-station' ) );
							echo '</a> <span class="dashicons dashicons-external"></span>';
						echo '</div><br>' . "\n";
							
						// --- data settings ---
						echo '<div style="margin-bottom:5px; font-size:14px;">' . esc_html( __( 'Send Data Updates', 'radio-station' ) ) . '</div>' . "\n";

						// --- ping setting toggle ---
						echo '<label for="netmix-ping" class="setting setting-toggle" style="display: inline-block;"  onclick="return radio_netmix_ping();">' . "\n";
							echo '<input type="checkbox" value="yes" name="netmix-ping" id="netmix-ping" onclick="return false;"';
							if ( 'yes' == $settings['ping_netmix_directory'] ) {
								echo ' checked="checked"';
							}
							echo '><span class="setting-slider round"></span>' . "\n";
						echo '</label>' . "\n";
						echo ' <div class="toggle-setting-label" onclick="return radio_netmix_ping();">' . esc_html( __( 'Enable Pings', 'radio-station' ) ) . '</div>';

					echo '</td>' . "\n";
				echo '</tr>' . "\n";

				// --- featured listing row ---
				echo '<tr>';

					echo '<td>';
						// --- featured listing subheading ---
						echo '<div class="rs-subheading">';
							echo '<span class="rs-number-step">3</span> &nbsp; ';
							echo esc_html( __( 'Subscribe for a', 'radio-station' ) ) . ' ';
							echo '<b>' . esc_html( __( 'Featured Listing', 'radio-station' ) ) . '</b>';
						echo '</div>';
					echo '</td>';
					
				echo '</tr><tr>';

					echo '<td>';

						// --- featured listing blurb ---
						echo esc_html( __( 'Become a Patreon to receive a highlighted listing,', 'radio-station' ) ) . ' ';
						echo esc_html( __( 'along with a Dofollow Backlink on Netmix.Com (30 year old authority domain!)', 'radio-station' ) );

					echo '</td>' . "\n";

					echo '<td width="30"></td><td>';
						// --- Patreon support button ---
						if ( $listing && isset( $listing['featured'] ) && $listing['featured'] ) {
							// TODO: maybe display trial offer listing expiry date
							echo '<div class="rs-subheading"><b>' . esc_html( __( 'Featured Listing Active', 'radio-station' ) ) . '</b></div>' . "\n";
							echo '<b>' . esc_html( __( 'Thank you for your Patronage.', 'radio-station' ) ) . '</b>';
						} else {
							$button = radio_station_patreon_button( 'radiostation' );
							$allowed = radio_station_allowed_html( 'button', 'patreon' );
							echo wp_kses( $button, $allowed );
						}
					echo '</td>' . "\n";
				echo '</tr>' . "\n";				
			echo '</table>' . "\n";

			// --- toggle settings frames ---
			echo '<iframe src="javascript:void(0);" id="data-api-frame" name="data-api-frame" style="display:none;"></iframe>' . "\n";
			echo '<iframe src="javascript:void(0);" id="netmix-ping-frame" name="netmix-ping-frame" style="display:none;"></iframe>' . "\n";
			echo '<iframe src="javascript:void(0);" name="submit-review-frame" style="display:none;"></iframe>' . "\n"; 
		
		echo '</div>' . "\n";

	echo '</div>' . "\n";

	// --- TODO: addon plugins panel ---
	/* $state = in_array( 'addons', $states ) ? ' active' : '';
	echo '<div id="rs-panel-offers" class="rs-panel-card' . esc_attr( $state ) . '">' . "\n";

		echo '<div class="progress-heading" onclick="radio_panel(\'addons\');">';
			echo '<span class="dashicons dashicons-arrow-down"></span>';
			echo '<span class="dashicons dashicons-arrow-right"></span>';
			echo ' ' . esc_html( __( 'Addons', 'radio-station' ) );
		echo '</div>' . "\n";

		echo '<div id="rs-subpanel-listing" class="rs-subpanel-card">' . "\n";

		echo '</div>' . "\n";

	echo '</div>' . "\n"; */

	// --- Newsletter optin ---
	// (only displayed for non opted in users)
	if ( $anonymous ) {
		$state = in_array( 'newsletter', $states ) ? ' active' : '';
		echo '<div id="rs-panel-newsletter" class="rs-panel-card' . esc_attr( $state ) . '">' . "\n";

			echo '<div class="progress-heading" onclick="radio_panel(\'newsletter\');">';
				echo '<span class="dashicons dashicons-arrow-down"></span>';
				echo '<span class="dashicons dashicons-arrow-right"></span>';
				echo ' ' . esc_html( __( 'Newsletter', 'radio-station' ) );
			echo '</div>' . "\n";

			echo '<div id="rs-subpanel-newsletter" class="rs-subpanel-card">' . "\n";
				radio_station_mailchimp_form();
			echo '</div>' . "\n";

		echo '</div>' . "\n";
	} else {
		$state = in_array( 'newsletter', $states ) ? ' active' : '';
		echo '<div id="rs-panel-newsletter" class="rs-panel-card' . esc_attr( $state ) . '">' . "\n";

			echo '<div class="progress-heading" onclick="radio_panel(\'newsletter\');">';
				echo '<span class="dashicons dashicons-arrow-down"></span>';
				echo '<span class="dashicons dashicons-arrow-right"></span>';
				echo ' ' . esc_html( __( 'News and Updates', 'radio-station' ) );
			echo '</div>' . "\n";

			echo '<div id="rs-subpanel-newsletter" class="rs-subpanel-card">' . "\n";
				$cats = array(
					'news-updates'	=> __( 'Updates', 'radio-station' ),
					'guides'		=> __( 'Guides', 'radio-station' ),
					'broadcasting'  => __( 'Broadcasting', 'radio-station' ),
					'interviews'	=> __( 'Interviews', 'radio-station' ),
				);
				radio_station_feed_widget( $cats, 5, true );
			echo '</div>' . "\n";

		echo '</div>' . "\n";
	}

	// --- TODO: affiliate offer links  ---
	/* $state = in_array( 'offers', $states ) ? ' active' : '';
	echo '<div id="rs-panel-offers" class="rs-panel-card' . esc_attr( $state ) . '">' . "\n";

		echo '<div class="progress-heading" onclick="radio_panel(\'offers\');">';
			echo '<span class="dashicons dashicons-arrow-down"></span>';
			echo '<span class="dashicons dashicons-arrow-right"></span>';
			echo ' ' . esc_html( __( 'Recommended', 'radio-station' ) );
		echo '</div>' . "\n";

		echo '<div id="rs-subpanel-listing" class="rs-subpanel-card">' . "\n";

		echo '</div>' . "\n";

	echo '</div>' . "\n"; */

	// --- visible panels / arrows ---
	echo '<style>.rs-panel-card, .rs-content-card {
		background: var(--rs-white); border: 1px solid var(--rs-border); border-radius: var(--rs-radius-lg); box-shadow: var(--rs-shadow-sm); padding: 10px; margin-bottom: 10px; max-width: 750px;
	}
	.rs-panel-card .rs-subpanel-card {display: none;}
	.rs-panel-card.active .rs-subpanel-card {display: block;}
	.rs-panel-card .rs-subpanel-card {display: none;}
	.rs-panel-card .progress-heading {cursor: pointer;}
	.rs-panel-card .dashicons-arrow-down {display: none;}
	.rs-panel-card .dashicons-arrow-right {display: inline-block;}
	.rs-panel-card.active .rs-subpanel-card {display: block; margin-top: 10px;}
	.rs-panel-card.active .dashicons-arrow-down {display: inline-block;}
	.rs-panel-card.active .dashicons-arrow-right {display: none;}
	a.pluginlink {color: var(--rs-brand);}
	.toggle-setting-label {font-size: 12px; display: inline-block; margin-left: 5px;}
	#netmix-listing-status {color: var(--rs-brand);}
	.rs-plugin-table td {padding: 5px 10px;}
	.rs-plugin-table .plugin-name {font-size: 15px;}
	.rs-panel-card .button span {color: var(--rs-brand) !important; font-size: 18px; line-height: 18px !important; vertical-align: middle !important; margin-right: 5px;}
	.rs-subheading {font-size: 18px; line-height: 32px; color: var(--rs-brand);}
	.rs-subheading.center {text-align: center;}
	.rs-subtable td {vertical-align: top;}
	.rs-subtable .rs-subsettings {font-size:12px; margin-bottom: 0;}
	.rs-subtable .rs-subsettings li {display: inline-block; width: 125px; margin-bottom: 0;}
	.rs-subtable .rs-subsettings span {font-size: 16px;}
	.upgrade-button span.dashicons-unlock, .upgrade-button:hover span.dashicons-unlock {color: #FFF !important; line-height: 1 !important;}
	.rs-benefits-table {font-size: 13px; margin: 10px auto; text-align: left;}
	.rs-benefits-table span.dashicons {color: #2e8540;}
	.rs-subpage .upgrade-link {color: var(--rs-brand) !important; text-decoration: none;}
	.rs-subpage .upgrade-link:hover {text-decoration: underline;}
	.rs-subpage .dashicons-external {font-size: 13px; margin-left: -5px;}
	.rs-subpage input:checked + .setting-slider {background-color: var(--rs-brand);}
	.rs-subpage input:focus + .setting-slider {box-shadow: 0 0 1px var(--rs-brand);}
	.rs-subpage span.dashicons-info {color: var(--rs-brand);}
	.rs-number-step {color: #000; font-size: 14px; font-weight: bold; border-radius: 50%; padding: 0px 5px; border: 1px solid var(--rs-brand); background-color: var(--rs-brand-border);}
	.rs-status-button {padding: 0px 5px; height: 30px; font-size: 14px; border-radius: var(--rs-radius); background-color: var(--rs-);}
	.rs-status-button.featured, .rs-status-button.active {color: var(--rs-white) !important; background-color: var(--rs-brand) !important; border: 1px solid var(--rs-brand-border) !important;}
	.rs-status-button.pending {color: var(--rs-brand) !important; background-color: var(--rs-brand-border) !important; border: 1px solid var(--rs-brand) !important;}
	</style>' . "\n";
	
	// --- recheck panel states ---
	echo "<script>jQuery(document).ready(function() {
		params = new URLSearchParams(window.location.search);
		welcome = (params.get('welcome') == 'true');
		panels = radio_cookie.get('dashboard_panels');
		if (panels != null) {
			panels = panels.split(',');
			if (welcome && !panels.includes('welcome')) {panels[panels.length] = 'docs';}
			els = document.getElementsByClassName('rs-panel-card');
			for (i = 0; i < els.length; i++) {
				id = els[i].id.replace('rs-panel-','');
				if (panels.includes(id)) {els[i].classList.add('active');}
				else {els[i].classList.remove('active');}
			}
		}
	});</script>";

}

// -------------------------
// Upgrade to Pro Copy Table
// -------------------------
function radio_station_upgrade_table() {
	
	// --- upgrade to Pro ---
	echo '<table class="rs-subtable"><tr><td>';

		// --- Pro logo image ---
		$pro_logo_url = plugins_url( 'images/radio-station-pro.png', RADIO_STATION_FILE );
		echo '<td>';
			echo '<a href="' . esc_url( RADIO_STATION_PRO_URL ) . '" target="_blank">';
				echo '<img src="' . esc_url( $pro_logo_url ) . '" width="128" height="128">';
			echo '</a>';
		echo '</td>' . "\n";
		
	echo '</td><td width="20"></td><td>';
		
		// --- Pro Upgrade heading ---
		echo '<div class="rs-subheading center" style="font-size:20px;">';
			echo esc_html( __( 'Unlock All Features', 'radio-station' ) );
			echo ' ' . esc_html( __( 'with', 'radio-station' ) ) . ' ';
			echo '<b>' . esc_html( __( 'Radio Station PRO', 'radio-station' ) ) . '</b>';
		echo '</div>';

		// --- Pro benefits copy blurb ---
		echo '<div style="text-align:center;">';

			echo '<div style="font-size: 14px; line-height: 21px;">';
				echo esc_html( __( 'All in One No Code CMS and Player Solution', 'radio-station' ) ) . '<br>';
				echo esc_html( __( 'Comprehensive & Innovative Feature Upgrades', 'radio-station' ) );
			echo '</div>' . "\n";

			// --- key benefits table ---
			echo '<table class="rs-benefits-table">';
				echo '<tr>';
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Easy Setup', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Brandable', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Responsive', 'radio-station' ) ) . '</td>' . "\n";
				echo '</tr><tr>';
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Dev Friendly', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Reliable Code', 'radio-station' ) ) . '</td>' . "\n";
					echo '<td><span class="dashicons dashicons-saved"></span>' . esc_html( __( 'Solid Support', 'radio-station' ) ) . '</td>' . "\n";
				echo '</td></tr>';
			echo '</table>';

		echo '</div>' . "\n";
	
	echo '</td><td width="20"></td><td align="center" style="vertical-align: middle;">';
	
		// --- upgrade button ---
		$upgrade_url = radio_station_get_upgrade_url();
		echo '<div>';
			echo '<a href="' . esc_url( $upgrade_url ) . '">';
				echo '<button class="button button-primary upgrade-button settings-button">';
					echo '<span class="dashicons dashicons-unlock"></span> ';
					echo esc_html( __( 'Upgrade Now', 'radio-station' ) );
				echo '</button>';
			echo '</a>';
		echo '</div>' . "\n";
						
		// --- find out more link ---
		echo '<br><a href="' . esc_url( RADIO_STATION_PRO_URL ) . '" target="_blank" class="upgrade-link">';
			echo esc_html( __( 'Find out more', 'radio-station' ) );
		echo '</a> &rarr;' . "\n";
		
	echo '</td></tr></table>' . "\n";
}	

// --------------------
// AJAX: Freemius Optin
// --------------------
add_action( 'wp_ajax_radio_freemius_optin', 'radio_station_freemius_optin' );
function radio_station_freemius_optin() {
	global $radio_station_freemius;
	if ( is_object( $radio_station_freemius ) ) {
		$current_user = wp_get_current_user();
		// echo 'Current User: ' . print_r( $current_user, true ) . '<br>' . "\n";
		$user = $radio_station_freemius->_get_user_by_email( $current_user->user_email );
		echo 'Freemius User: ' . print_r( $user, true ) . '<br>' . "\n";
		if ( $user ) {
			$license_key = fs_request_get_raw( 'license_secret_key' );
			$radio_station_freemius->install_with_current_user( $license_key, false, array(), false );
		} else {
			$result = $radio_station_freemius->opt_in( 
				$current_user->user_email,
				false, // first
				false, // last
				false, // license_key
				false, // is_uninstall
				false, // trial_plan_id
				false, // is_disconnected
				true, // is_marketing_allowed
				array(), // sites
				false, // redirect
				null // license_owner_id
			);
			echo 'Optin Result: ' . print_r( $result, true ) . '<br>' . "\n";
		}

		// $anon = $radio_station_freemius->is_anonymous();
		$registered = $radio_station_freemius->is_registered();
		$opted = $radio_station_freemius->is_tracking_allowed();
		$pending = $radio_station_freemius->is_pending_activation();
		if ( $registered && $opted ) {
			$message = __( 'Opted in successfully.', 'radio-station' );
			echo "<script>";
				echo "parent.document.getElementById('freemius-optin-button').innerHTML = '';";
				echo "parent.document.getElementById('freemius-optin-status').innerHTML = '';";
			echo "</script>";
		} elseif ( $pending ) {
			$message = __( 'Opt in pending. Please confirm your email.', 'radio-station' );
			echo "<script>";
				echo "parent.document.getElementById('freemius-optin-button').innerHTML = '';";
				echo "parent.document.getElementById('freemius-optin-status').innerHTML = 'Pending';";
			echo "</script>";
		} else {
			$message = __( 'Opt in failed. Try again from Plugins page.', 'radio-station' );
		}

	} else {
		$message = __( 'Optin failed. Freemius not found.', 'radio-station' );
	}
	
	// --- alert with message ---
	echo "<script>alert('" . esc_js( $message ) . "');</script>";

	exit;
}

// --------------------
// AJAX: Toggle Setting
// --------------------
add_action( 'wp_ajax_radio_toggle_setting', 'radio_station_toggle_setting' );
function radio_station_toggle_setting() {
	if ( !current_user_can( 'manage_options' ) ) {
		exit;
	}
	$setting = sanitize_text_field( $_REQUEST['setting'] );
	$checked = sanitize_text_field( $_REQUEST['checked'] );
	$el = sanitize_text_field( $_REQUEST['id'] );

	$value = ( '1' == $checked ) ? 'yes' : '';
	$settings = radio_station_get_settings( false );
	$settings[$setting] = $value;
	update_option( 'radio_station', $settings );
	
	echo "<script>checked = " . esc_js( $checked ) . ";
	checkbox = parent.document.getElementById('" . esc_js( $el ) . "');
	if (checkbox) {
		checkbox.removeAttribute('disabled'); checkbox.checked = checked;
		checkbox.parentNode.removeAttribute('style');
	}
	/* mirror checkbox state to plugin settings */
	els = parent.document.getElementsByTagName('input');
	for (i = 0; i < els.length; i++) {
		if (els[i].getAttribute('name') == 'rs_" . esc_js( $setting ) . "') {els[i].checked = checked;}
	}" . "\n";
	
	// --- maybe enable submit review button ---
	if ( 'enable_data_routes' == $setting ) {
		echo "el = parent.getElementById('submit-review-button');" . "\n";
		if ( ( '1' == $checked ) && ( '' != $settings['streaming_url'] ) ) {
			echo "el.removeAttribute('disabled');" . "\n";
			echo "el.removeAttribute('title');" . "\n";
			echo "el.removeAttribute('onclick');" . "\n";
		} else {
			echo "el.setAttribute('disabled','disabled');" . "\n";
			echo "el.setAttribute('title','" . esc_js( __( 'Please complete listing requirements first.', 'radio-station' ) ) . "');" . "\n";
			echo "el.setAttribute('onclick','alert(this.title); return false;');" . "\n";
		}
	}
	echo "</script>" . "\n";
	
	exit;
}

// -------------------------
// AJAX: Send Review Request
// -------------------------
// 2.7.3: added for sending station review requests
add_action( 'wp_ajax_radio_send_review_request', 'radio_station_send_review_request' );
function radio_station_send_review_request() {

	if ( !current_user_can( 'manage_options' ) ) {

		$success = false;
		$message = __( 'You do not have permission to do that.', 'radio-station' );

	} else {

		// --- set review request URL ---
		$url = site_url();
		$request_url = add_query_arg( 'ping', 'listing', RADIO_STATION_NETMIX_DIR );
		$request_url = add_query_arg( 'station-url', rawurlencode( $url ), $request_url );

		// --- send station review request URL ---
		$response = wp_remote_get( $request_url );
		echo 'Request URL: ' . esc_url( $request_url ) . '<br>' . "\n";
		print_r( $response );
		if ( is_wp_error( $response ) || !isset( $response['body'] ) ) {
			$success = false;
			$messaage = __( 'Station review request failed. Please try again.', 'radio-station' );
		} else {
			$data = json_decode( $response['body'], true );
			$success = $data['success'];
			$status = $data['status'];
			$message = $data['message'];
			$featured = $data['featured'];
		}
	}

	// --- update latest response and checked time ---
	if ( $success ) {
		$listing_status = get_option( 'rs_listing_status' );
		$pinged = ( $listing_status && isset( $listing_status['pinged'] ) ) ? $listing_status['pinged'] : '';	
		$listing_status = array( 'status' => $status, 'featured' => $featured, 'time' => time(), 'pinged' => $pinged );
		update_option( 'rs_listing_status', $listing_status );
	}

	// --- callback with response result ---
	echo "<script>";
	if ( $success ) {
		if ( '' == $status ) {
			$status_text = __( 'Pending', 'radio-station' );
		} elseif ( ( '1' == $status ) && ( '1' == $featured ) ) {
			$status_text = __( 'Featured', 'radio-station' );
		} elseif ( '1' == $status ) {
			$status_text = __( 'Active', 'radio-station' );
		} elseif ( '0' == $status ) {
			$status_text = __( 'Inactive', 'radio-station' );
		}
		echo "parent.document.getElementById('netmix-listing-label').style.display = '';";
		echo "parent.document.getElementById('netmix-listing-status').style.display = '';";
		echo "parent.document.getElementById('netmix-listing-status').innerHTML = '" . esc_js( $status_text ) . "';";
	}
	echo "alert('" . esc_js( $message ) . "');</script>" . "\n";

	exit;
}

// -------------------
// Admin Notices Boxer
// -------------------
// 2.7.3: added for radio content dashboard (and other pages besides settings)
add_action( 'all_admin_notices', 'radio_station_admin_notice_boxer', 999 );
function radio_station_admin_notice_boxer() {

	if ( isset( $GLOBALS['radio_station_data']['load']['notices'] ) && $GLOBALS['radio_station_data']['load']['notices'] ) {
		return;
	}

	$match = false;

	// --- bug out if not on radio station pages ---
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_REQUEST['page'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = sanitize_text_field( wp_unslash( $_REQUEST['page'] ) );
		$slugs = array( 'radio-content', 'radio-schedule' );
		foreach ( $slugs as $slug ) {
			if ( ( $page != 'radio-station' ) && ( substr( $page, 0, strlen( $slug ) ) == $slug ) ) {
				$match = true;
			}
		}
	}
	
	if ( !$match ) {
		
		global $pagenow;
		$post_types = array( RADIO_STATION_SHOW_SLUG, RADIO_STATION_OVERRIDE_SLUG, RADIO_STATION_PLAYLIST_SLUG, RADIO_STATION_HOST_SLUG, RADIO_STATION_PRODUCER_SLUG );
		if ( defined( 'RADIO_STATION_EPISODE_SLUG' ) ) {
			$post_types[] = RADIO_STATION_EPISODE_SLUG;
		}
		$taxonomies = array( RADIO_STATION_LANGUAGES_SLUG, RADIO_STATION_GENRES_SLUG );
		if ( defined( 'RADIO_STATION_TOPICS_SLUG' ) ) {
			$pro_taxes = array( RADIO_STATION_TOPICS_SLUG, RADIO_STATION_GUESTS_SLUG );
			$taxonomies = array_merge( $taxonomies, $pro_taxes );
		}
			
		if ( ( ( 'edit.php' == $pagenow ) || ( 'post-new.php' == $pagenow ) ) && isset( $_GET['post_type'] ) ) {
			$post_type = sanitize_text_field( wp_unslash( $_GET['post_type'] ) );
			if ( in_array( $post_type, $post_types ) ) {
				$match = true;
			}
		}
		if ( ( ( 'edit-tags.php' == $pagenow ) || ( 'term.php' == $pagenow ) ) && isset( $_GET['taxonomy'] ) ) {
			$taxonomy = sanitize_text_field( wp_unslash( $_GET['taxonomy'] ) );
			if ( in_array( $taxonomy, $taxonomies ) ) {
				$match = true;
			}
		}
		if ( 'post.php' == $pagenow ) {
			global $post;
			if ( in_array( $post->post_type, $post_types ) ) {
				$match = true;
			}
		}
	}
	
	if ( !$match ) {
		return;
	}

	// --- notice box output ---
	echo '<div style="width: 98%;" id="admin-notices-box" class="postbox">' . "\n";
		echo '<h3 class="admin-notices-title" style="cursor:pointer; margin:7px 14px; font-size:16px;" onclick="radio_toggle_notices();">' . "\n";
		echo '<span id="admin-notices-arrow" style="font-size:24px; line-height:14px;">&#9656;</span> &nbsp; ' . "\n";
		echo '<span id="admin-notices-title" style="vertical-align:top;">' . esc_html( __( 'Notices', 'radio-station' ) ) . '</span>  &nbsp; ' . "\n";
		echo '<span id="admin-notices-count" style="vertical-align:top;"></span></h3>' . "\n";

		echo '<div id="admin-notices-wrap" style="display:none";><h2 style="display:none;"></h2></div>' . "\n";
	echo '</div>' . "\n";

	// --- notice box toggle script ---
	echo "<script>function radio_toggle_notices() {
		if (document.getElementById('admin-notices-wrap').style.display == '') {
			document.getElementById('admin-notices-wrap').style.display = 'none';
			document.getElementById('admin-notices-arrow').innerHTML = '&#9656;';
		} else {
			document.getElementById('admin-notices-wrap').style.display = '';
			document.getElementById('admin-notices-arrow').innerHTML= '&#9662;';
		}
	}" . "\n";

	// --- modified from /wp-admin/js/common.js to move notices ---
	echo "jQuery(document).ready(function() {
		setTimeout(function() {
			jQuery('div.update-nag, div.updated, div.error, div.notice').not('.inline, .below-h2').insertAfter(jQuery('#admin-notices-wrap h2'));
			count = parseInt(jQuery('#admin-notices-wrap').children().length - 1);
			if (count > 0) {jQuery('#admin-notices-count').html('('+count+')');}
			else {jQuery('#admin-notices-box').hide();}
		}, 500);
	});</script>" . "\n";
						
}
			

// ------------------
// === Admin Menu ===
// ------------------

// ------------------------------
// Settings Page Capability Check
// ------------------------------
// (recheck permissions for main menu item click)
add_action( 'admin_init', 'radio_station_settings_cap_check' );
function radio_station_settings_cap_check() {
	if ( isset( $_REQUEST['page'] ) && ( RADIO_STATION_SLUG == sanitize_text_field( $_REQUEST['page'] ) ) ) {
		$settings_cap = apply_filters( 'radio_station_settings_capability', 'manage_options' );
		if ( !current_user_can( $settings_cap ) ) {
			wp_die( esc_html( __( 'You do not have permissions to access that page.', 'radio-station' ) ) );
		}
	}
}

// --------------------------------
// Add Admin Menu and Submenu Items
// --------------------------------
add_action( 'admin_menu', 'radio_station_add_admin_menus' );
function radio_station_add_admin_menus() {

	// 2.5.18: added split content and settings menus
	$rs = __( 'Radio Station', 'radio-station' );
	$settings_icon = plugins_url( 'images/radio-station-icon.png?v=2', RADIO_STATION_FILE );
	// $content_icon = apply_filters( 'radio_station_content_menu_icon', 'dashicons-format-audio' );
	$content_icon = plugins_url( 'images/radio-content-icon.png', RADIO_STATION_FILE );
	$content_position = apply_filters( 'radio_station_content_menu_position', 4 );
	$settings_position = apply_filters( 'radio_station_menu_position', 5 );
	$settings_cap = apply_filters( 'radio_station_manage_options_capability', 'manage_options' );

	// ---- main menu items ----
	// 2.5.18: split settings and content menus
	// 2.3.0: set to new plugin admin page (via plugin loader class)
	// (added with publish_playlists capability so that other submenu items remain accessible)
	add_menu_page( $rs . ' ' . __( 'Settings', 'radio-station' ), $rs, 'publish_playlists', 'radio-station', 'radio_station_settings_page', $settings_icon, $settings_position );
	add_menu_page( $rs . ' ' . __( 'Content', 'radio-station' ), __( 'Station Content', 'radio-station' ), 'publish_playlists', 'radio-content', 'radio_station_content_page', $content_icon, $content_position );

	// --- settings submenu item ---
	// 2.3.0: added for ease of access via plugin settings menu
	add_options_page( $rs . ' ' . __( 'Settings', 'radio-station' ), $rs, $settings_cap, 'radio-station-settings', 'radio_station_settings_page' );

	// --- content submenu items ---
	// 2.3.0: prefix plugin name on page titles (but not menu items)
	// 2.3.0: remove add playlist and add override to reduce clutter
	// 2.3.0: added actions for adding of other plugin submenu items in position
	// 2.5.0: disabled Add Show submenu item to reduce clutter
	// 2.5.18: added dashboard item and do_actions 
	do_action( 'radio_station_admin_submenu_content_top' );
	add_submenu_page( 'radio-content', __( 'Content Overview', 'radio-station' ), __( 'Content Overview', 'radio-station' ), 'publish_playlists', 'radio-content', 'radio_station_content_page' );
	add_submenu_page( 'radio-content', $rs . ' ' . __( 'Shows', 'radio-station' ), __( 'Shows', 'radio-station' ), 'edit_shows', 'shows' );
	// add_submenu_page( 'radio-station', $rs . ' ' . __( 'Add Show', 'radio-station' ), __( 'Add Show', 'radio-station' ), 'publish_shows', 'add-show' );
	// 2.5.18: change label from Schedule Overrides
	add_submenu_page( 'radio-content', $rs . ' ' . __( 'Specials (Overrides)', 'radio-station' ), __( 'Specials (Overrides)', 'radio-station' ), 'edit_shows', 'schedule-overrides' );

	do_action( 'radio_station_admin_submenu_content_middle' );

	add_submenu_page( 'radio-content', $rs . ' ' . __( 'Playlists', 'radio-station' ), __( 'Playlists', 'radio-station' ), 'edit_playlists', 'playlists' );
	add_submenu_page( 'radio-content', $rs . ' ' . __( 'Genres', 'radio-station' ), __( 'Genres', 'radio-station' ), 'publish_playlists', 'genres' );
	// add_submenu_page( 'radio-content', $rs . ' ' . __( 'Languages', 'radio-station' ), __( 'Languages', 'radio-station' ), 'publish_playlists', 'languages' );
	do_action( 'radio_station_admin_submenu_content_bottom' );
	
	// --- settings submenu items ---
	do_action( 'radio_station_admin_submenu_settings_top' );
	// 2.8.4: change slug to radio-station-settings
	add_submenu_page( 'radio-station', $rs . ' ' . __( 'Settings', 'radio-station' ), __( 'Settings', 'radio-station' ), $settings_cap, 'radio-station-settings', 'radio_station_settings_page' );
	// 2.3.0: rename Help page to Documentation
	add_submenu_page( 'radio-station', $rs . ' ' . __( 'Documentation', 'radio-station' ), __( 'Help', 'radio-station' ), 'publish_playlists', 'radio-station-docs', 'radio_station_plugin_docs_page' );

	do_action( 'radio_station_admin_submenu_settings_middle' );

	// 2.3.2: temporarily disabled, allows enabling old export playlists feature via filter
	$export_playlists = apply_filters( 'radio_station_export_playlists', false );
	if ( $export_playlists ) {
		add_submenu_page( 'radio-station', $rs . ' ' . __( 'Export Playlists', 'radio-station' ), __( 'Export Playlists', 'radio-station' ), $settings_cap, 'playlist-export', 'radio_station_playlist_export_page' );
	}

	// --- import / export shows feature ---
	// note: not yet implemented in free version
	if ( file_exists( RADIO_STATION_DIR . '/includes/import-export.php' ) ) {
		add_submenu_page( 'radio-station', $rs . ' ' . __( 'Import/Export Shows', 'radio-station' ), __( 'Import/Export', 'radio-station' ), 'manage_options', 'import-export-shows', 'radio_station_import_export_show_page' );
	}

	do_action( 'radio_station_admin_submenu_settings_bottom' );

	// --- hack the submenu global to add post type add/edit URLs ---
	global $menu, $submenu;
	foreach ( $submenu as $i => $items ) {
		if ( ( 'radio-station' === $i ) || ( 'radio-content' === $i ) ) {
			foreach ( $items as $j => $item ) {
				switch ( $item[2] ) {
					// 2.7.3: change duplicate submenu item label
					case 'radio-station':
						$submenu[$i][$j][0] = __( 'Dashboard', 'radio-station' );
						break;
					case 'add-show':
						// 2.3.0: removed capability check as menu cap is already publish_shows
						$submenu[$i][$j][2] = 'post-new.php?post_type=' . RADIO_STATION_SHOW_SLUG;
						break;
					case 'shows':
						$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_SHOW_SLUG;
						break;
					case 'episodes':
						if ( defined( 'RADIO_STATION_EPISODE_SLUG' ) ) {
							$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_EPISODE_SLUG;
						}
						break;
					case 'playlists':
						$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_PLAYLIST_SLUG;
						break;
					case 'add-playlist':
						$submenu[$i][$j][2] = 'post-new.php?post_type=' . RADIO_STATION_PLAYLIST_SLUG;
						break;
					case 'genres':
						$submenu[$i][$j][2] = 'edit-tags.php?taxonomy=' . RADIO_STATION_GENRES_SLUG;
						break;
					case 'schedule-overrides':
						$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_OVERRIDE_SLUG;
						break;
					case 'add-override':
						$submenu[$i][$j][2] = 'post-new.php?post_type=' . RADIO_STATION_OVERRIDE_SLUG;
						break;
					case 'hosts':
						$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_HOST_SLUG;
						break;
					case 'producers':
						$submenu[$i][$j][2] = 'edit.php?post_type=' . RADIO_STATION_PRODUCER_SLUG;
						break;
				}
			}
		}
	}
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display: none;">Admin Menu: ' . print_r( $menu, true ) . '</span>';
		echo '<span style="display: none;">Admin Submenu: ' . print_r( $submenu, true ) . '</span>';
	}

}

// -----------------------------------------
// Fix to Expand Main Menu for Submenu Items
// -----------------------------------------
// 2.2.2: added fix for genre taxonomy page and post type editing
// 2.2.8: remove strict in_array checking
add_filter( 'parent_file', 'radio_station_fix_genre_parent', 11 );
function radio_station_fix_genre_parent( $parent_file = '' ) {
	global $pagenow, $post;
	
	// 2.7.3: add missing and pro post type slugs
	$post_types = array( RADIO_STATION_SHOW_SLUG, RADIO_STATION_PLAYLIST_SLUG, RADIO_STATION_OVERRIDE_SLUG, RADIO_STATION_HOST_SLUG, RADIO_STATION_PRODUCER_SLUG );
	if ( defined( 'RADIO_STATION_EPISODE_SLUG' ) ) {
		$post_types[] = RADIO_STATION_EPISODE_SLUG;
	}
	// 2.3.0: also apply to language taxonomy
	$taxonomies = array( RADIO_STATION_GENRES_SLUG, RADIO_STATION_LANGUAGES_SLUG );
	// 2.7.3: add pro taxonomies
	if ( defined( 'RADIO_STATION_TOPICS_SLUG' ) ) {
		$pro_taxes = array( RADIO_STATION_TOPICS_SLUG, RADIO_STATION_GUESTS_SLUG );
		$taxonomies = array_merge( $taxonomies, $pro_taxes );
	}

	
	// 2.5.18: change parent file slug to radio-content
	if ( ( ( 'edit-tags.php' == $pagenow ) || ( 'term.php' == $pagenow ) ) && isset( $_GET['taxonomy'] ) && in_array( sanitize_text_field( $_GET['taxonomy'] ), $taxonomies ) ) {
		$parent_file = 'radio-content';
	} elseif ( ( ( 'post.php' == $pagenow ) || ( 'post-new.php' == $pagenow ) ) && in_array( $post->post_type, $post_types ) ) {
		$parent_file = 'radio-content';
	}

	return $parent_file;
}

// -----------------------
// Admin Submenu Items Fix
// -----------------------
// 2.2.2: so genre submenu item link is set to current (bold)
// 2.3.0: change action to admin_enqueue_scripts
add_action( 'admin_enqueue_scripts', 'radio_station_admin_submenu_fix', 11 );
function radio_station_admin_submenu_fix() {

	global $pagenow;
	
	// 2.7.3: fix for undefined variable warning
	$js = '';
	
	// 2.7.3: added check for term edit pages
	if ( ( ( 'edit-tags.php' === $pagenow ) || ( 'term.php' == $pagenow ) ) && isset( $_GET['taxonomy'] ) ) {

		$js = '';
		$taxonomy = sanitize_text_field( wp_unslash( $_GET['taxonomy'] ) );
		// 2.3.0: add fix for language taxonomy also
		// 2.7.3: added check for pro taxonomies
		$taxonomies = array( RADIO_STATION_GENRES_SLUG, RADIO_STATION_LANGUAGES_SLUG );
		if ( defined( 'RADIO_STATION_TOPICS_SLUG' ) ) {
			$pro_taxes = array( RADIO_STATION_TOPICS_SLUG, RADIO_STATION_GUESTS_SLUG );
			$taxonomies = array_merge( $taxonomies, $pro_taxes );
		}
		
		// 2.7.3: simplified matching for specified taxonomy
		if ( in_array( $taxonomy, $taxonomies ) ) {
			// 2.5.18: change top level page slug to radio-content
			$js = "jQuery('#toplevel_page_radio-content ul li').each(function() {
	    		if (jQuery(this).find('a').attr('href') == 'edit-tags.php?taxonomy=" . esc_js( $taxonomy ) . "') {
		    		jQuery(this).addClass('current').find('a').addClass('current').attr('aria-current', 'page');
			    }
		    });";
		}
	}

	// 2.7.3: add post types checking for post-new.php
	$post_types = array( RADIO_STATION_SHOW_SLUG, RADIO_STATION_PLAYLIST_SLUG, RADIO_STATION_OVERRIDE_SLUG, RADIO_STATION_HOST_SLUG, RADIO_STATION_PRODUCER_SLUG );
	if ( defined( 'RADIO_STATION_EPISODE_SLUG' ) ) {
		$post_types[] = RADIO_STATION_EPISODE_SLUG;
	}
	if ( ( 'post-new.php' == $pagenow ) && isset( $_GET['post_type'] ) ) {
		$post_type = sanitize_text_field( wp_unslash( $_GET['post_type'] ) );
		if ( in_array( $post_type, $post_types ) ) {
			$js = "jQuery('#toplevel_page_radio-content ul li').each(function() {
	    		if (jQuery(this).find('a').attr('href') == 'edit.php?post_type=" . esc_js( $post_type ) . "') {
		    		jQuery(this).addClass('current').find('a').addClass('current').attr('aria-current', 'page');
			    }
		    });";
		}
	}
	
	// --- enqueue script inline ---
	// 2.3.0: enqueue instead of echoing
	if ( '' != $js ) {
		// 2.5.0: use radio_station_add_inline_script
		radio_station_add_inline_script( 'radio-station-admin', $js );
	}

}

// -----------------------------------------
// Fix to Redirect Plugin Settings Menu Link
// -----------------------------------------
// 2.3.2: added settings submenu page redirection fix
// 2.5.0: moved to admin file and changed to admin_init hook
add_action( 'admin_init', 'radio_station_settings_page_redirect' );
function radio_station_settings_page_redirect() {

	// --- bug out if not plugin settings page ---
	if ( !isset( $_REQUEST['page'] ) ) {
		return;
	}

	$page = sanitize_text_field( $_REQUEST['page'] );

	if ( ( 'radio-station-content' == $page ) || ( 'radio-content' == $page ) ) {
		$url = add_query_arg( 'page', RADIO_STATION_SLUG, admin_url( 'admin.php' ) );
		$url = add_query_arg( 'subpage', 'content', $url );
	} elseif ( ( 'radio-station-settings' == $page ) || ( 'radio-settings' == $page ) ) {
		$url = add_query_arg( 'page', RADIO_STATION_SLUG, admin_url( 'admin.php' ) );
		$url = add_query_arg( 'subpage', 'settings', $url );
	}

	if ( RADIO_STATION_SLUG == $page ) {
		// --- check if link is for options-general.php ---
		if ( strstr( filter_var( $_SERVER['REQUEST_URI'], FILTER_SANITIZE_URL ), '/options-general.php' ) ) {
			$url = add_query_arg( 'page', RADIO_STATION_SLUG, admin_url( 'admin.php' ) );
		}
	}

	if ( isset( $url ) ) {
		// TODO: maybe use wp_safe_redirect here ?
		wp_redirect( $url );
		exit;
	}
}

// --------------------
// Role Assignment Info
// --------------------
// 2.3.0: added section for upcoming (Pro) role editor feature
add_action( 'radio_station_admin_page_section_permissions_bottom', 'radio_station_role_editor' );
function radio_station_role_editor() {

	// 2.3.2: add filter role editor message
	$display = apply_filters( 'radio_station_role_editor_message', true );
	if ( !$display ) {
		return;
	}

	// --- role assignment message ---
	echo '<h3>' . esc_html( __( 'Role Assignments', 'radio-station' ) ) . '</h3>';
	echo esc_html( __( 'You can assign a Radio Station role to users through the WordPress User editor.', 'radio-station' ) ) . '<br>';

	// --- info regarding Pro role assignment interface ---
	// 2.4.0.3: change text to reflect inclusion in Pro
	echo esc_html( __( 'Radio Station Pro includes a Role Assignment Interface so you can easily assign Radio Station roles to any user.', 'radio-station' ) ) . '<br>';

	// TODO: add screenshot of role editing interface

	// --- Pro upgrade link ---
	// 2.5.0: add direct upgrade link
	$pricing_url = add_query_arg( 'page', 'radio-station-pricing', admin_url( 'admin.php' ) );
	echo '<a href="' . esc_url( $pricing_url ) . '" target="_blank" class="upgrade-link">';
		echo esc_html( __( 'Upgrade Now', 'radio-station' ) );
	echo '</a>';
	echo '&nbsp; | &nbsp;';

	// --- Pro details/pricing link ---
	// 2.7.3: add upgrade link class
	echo '<a href="' . esc_url( RADIO_STATION_PRO_URL ) . '" target="_blank" class="upgrade-link">';
		// echo esc_html( __( 'Upgrade to Radio Station Pro', 'radio-station' ) );
		echo esc_html( __( 'Find out more about Radio Station Pro', 'radio-station' ) );
	echo '</a> &rarr;';
	echo '<br><br>';
}

// -------------------------------
// Display Import/Export Show Page
// -------------------------------
function radio_station_import_export_show_page() {

	$importexport = RADIO_STATION_DIR . '/templates/import-export-shows.php';
	if ( file_exists( $importexport ) ) {

		// --- display the import/export page ---
		include $importexport;

		// --- enqueue Semenatic UI ---
		// 2.3.2: conditional enqueue to be safe
		if ( function_exists( 'radio_station_enqueue_semantic' ) ) {
			radio_station_enqueue_semantic();
		}
	}
}

// ------------------------
// Display Plugin Docs Page
// ------------------------
function radio_station_plugin_docs_page() {

	// --- show MailChimp signup form ---
	echo "<p>&nbsp;</p>";
	radio_station_mailchimp_form();

	// --- include help file template ---
	// include RADIO_STATION_DIR . '/templates/help.php';

	// --- output documentation pages ---
	radio_station_plugin_docs_pages();

	// --- output announcement content ---
	// radio_station_announcement_content( false );

}

// -----------------------
// Output Plugin Page Docs
// -----------------------
// 2.7.3: add quickstart argument to get separately
function radio_station_plugin_docs_pages( $quickstart = false ) {

	// --- include markdown reader ---
	include_once RADIO_STATION_DIR . '/reader.php';

	$quickstart_content = '';
	$docs = scandir( RADIO_STATION_DIR . '/docs/' );
	$docs[] = 'CHANGELOG.md';
	foreach ( $docs as $doc ) {
		if ( !in_array( $doc, array( '.', '..' ) ) ) {
			$id = str_replace( '.md', '', $doc );
			echo '<div id="doc-page-' . esc_attr( strtolower( $id ) ) . '" class="doc-page"';
			if ( $quickstart || ( 'index' != $id ) ) {
				echo ' style="display:none;"';
			}
			echo '>';

				// 2.5.6: use wp_kses with allowed HTML
				$allowed = radio_station_allowed_html( 'content', 'docs' );
				$content = radio_station_parse_doc( $id );

				// 2.7.3: maybe extract quickstart section from index doc
				if ( $quickstart && ( 'index' == $id ) ) {
					$find = '<a id="quickstart-guide" name="quickstart-guide"></a>';
					$pos = strpos( $content, $find ) + strlen( $find );
					$chunks = str_split( $content, $pos );
					$before = $chunks[0];
					unset( $chunks[0] );
					$rem = implode( '', $chunks );
					$find = '<a id=';
					$posb = strpos( $rem, $find );
					$chunks = str_split( $rem, $posb );
					$quickstart_content = $chunks[0];
					unset( $chunks[0] );
					$after = implode( '', $chunks );
					$content = $before . $after;
				}

				echo wp_kses( $content, $allowed );
				
			echo '</div>' . "\n";
		}
	}

	// 2.5.6: added jquery onclick function to replace onclick attributes
	echo "<script>jQuery('.doc-link').on('click',function() {
		ref = jQuery(this).attr('id').replace('-doc-link',''); radio_load_doc(ref);
	});
	function radio_load_doc(id) {
		pages = document.getElementsByClassName('doc-page');
		for (i = 0; i < pages.length; i++) {pages[i].style.display = 'none';}
		hash = '';
		if (id.indexOf('#') > -1) {
			parts = id.split('#');
			id = parts[0]; hash = parts[1];
		} else if (id == 'index') {hash = 'index-top';}
		document.getElementById('doc-page-'+id).style.display = 'block';
		if (hash != '') {
			anchor = document.getElementById(hash);
			atop = anchor.offsetTop; /* do not use 'top'! */
			window.scrollTo(0, (atop-20));
		}
	}</script>" . "\n";

	echo '<style>.doc-link {cursor: pointer;}
	.doc-page {padding: 20px 40px 20px 10px;}
	.doc-page, .doc-page p {font-size: 14px;}
	.doc-page table {padding: 10px; background-color: #F9F9F9; border: 1px solid #CCC; border-radius: 10px;}
	.doc-page th {text-align: left; padding: 7px 14px;}
	.doc-page td {font-size:16px; padding: 7px 14px;}
	.doc-page td a {text-decoration: none; font-weight: bold;}
	.doc-page td a:hover {text-decoration: underline;}
	h1.docs-heading {font-size: 1.65em; margin-bottom: 1.65em;}
	h2.docs-heading {font-size: 1.5em; margin-top: 1.5em;}
	h3.docs-heading {font-size: 1.3em;}
	h4.docs-heading {font-size: 1.1em;}
	</style>' . "\n";
	
	return $quickstart_content;
}

// ---------------------
// AJAX: Plugin Doc Page
// ---------------------
// 2.7.3: added for displaying specific docs page in thickbox
add_action( 'wp_ajax_radio_doc_page', 'radio_station_plugin_doc_page' );
function radio_station_plugin_doc_page() {

	radio_station_plugin_docs_pages();

	// --- output docs page ---
	$doc = sanitize_text_field( wp_unslash( $_REQUEST['docs'] ) );
	if ( strstr( $doc, '/' ) ) {
		$parts = explode( '/', $doc );
		$doc = $parts[0];
		$anchor = $parts[1];
	}
	
	// --- switch to requested docs page ---
	echo "<script>id = '" . esc_js( $doc ) . "'; radio_load_doc(id);" . "\n";
	
	// --- maybe scroll to options anchor/key ---
	if ( isset( $anchor ) ) {
		echo "var anchor = '" . esc_js( $anchor ) . "';
		setTimeout(function() { 
			el = document.getElementById(anchor);
			container = document.getElementById('TB_ajaxContent');
			if (el && container) {container.scrollTop += el.getBoundingClientRect().top - container.getBoundingClientRect().top;}
		}, 1000);" . "\n";
	}
	echo "</script>" . "\n";
	
	exit;
}

// -----------------------
// Parse Markdown Doc File
// -----------------------
function radio_station_parse_doc( $id ) {

	// --- get docs page contents ---
	if ( 'CHANGELOG' == $id ) {
		$path = RADIO_STATION_DIR . '/CHANGELOG.md';
	} else {
		$path = RADIO_STATION_DIR . '/docs/' . $id . '.md';
	}
	$contents = file_get_contents( $path );

	// --- strip top level heading to prevent duplicate title ---
	$sep = '***';
	$backlink = '';
	if ( 'index' != $id ) {
		// 2.5.6: replace onlick attribute with class
		// $backlink = '<alink href="javascript:void(0);" onclick="radio_load_doc(\'index\');">&larr; ';
		$backlink = '<alink class="doc-link" id="index-doc-link">&larr; ';
		$backlink .= esc_html( __( 'Back to Documentation Index', 'radio-station' ) );
		$backlink .= '</a><br>';
	}
	$contents = str_replace( $sep, $backlink, $contents );

	// --- replace relative links ---
	$contents = str_replace( '(#', '(./' . $id . '#', $contents );
	$contents = str_replace( '.md)', ')', $contents );
	$contents = str_replace( '.md#', '#', $contents );

	// --- process markdown formatting ---
	// 2.5. : use prefixed markdown function
	$formatted = radio_station_markdown( $contents );

	// --- a # name links to headings ---
	for ( $i = 1; $i < 7; $i++ ) {
		$tag_start = '<h' . $i . '>';
		$tag_end = '</h' . $i . '>';
		if ( stristr( $formatted, $tag_start ) ) {
			while ( stristr( $formatted, $tag_start ) ) {
				$pos = stripos( $formatted, $tag_start );
				$pos2 = $pos + strlen( $tag_start );
				$before = substr( $formatted, 0, $pos );
				$after = substr( $formatted, $pos2, strlen( $formatted ) );
				$pos3 = stripos( $after, $tag_end );
				$anchor = sanitize_title( substr( $after, 0, $pos3 ) );
				$alink = '<a id="' . esc_attr( $anchor ) . '" name="' . esc_attr( $anchor ) . '"></a>';
				$newheading = $alink . '<h' . $i . ' class="docs-heading">';
				$formatted = $before . $newheading . $after;
			}
		}
	}

	// --- replace links with javascript ---
	$tag_start = '<a href="./';
	$tag_end = '"';
	$placeholder = '<alink ';
	if ( stristr( $formatted, $tag_start ) ) {
		while ( stristr( $formatted, $tag_start ) ) {
			$pos = strpos( $formatted, $tag_start );
			$before = substr( $formatted, 0, $pos );
			$pos = strpos( $formatted, $tag_start ) + strlen( $tag_start );
			$after = substr( $formatted, $pos, strlen( $formatted ) );
			$pos2 = strpos( $after, $tag_end );
			$url = substr( $after, 0, $pos2 );
			$url = strtolower( $url );
			// 2.5.6: replace onclick with class and id
			// $onclick = ' onclick="radio_load_doc(\'' . esc_js( $url ) . '\');';
			$class = ' class="doc-link" id="' . esc_attr( $url ) . '-doc-link"';
			$after = substr( $after, ( $pos2 + 1 ), strlen( $after ) );
			$formatted = $before . $placeholder . $class . $after;
		}
	}
	$formatted = str_replace( '<a href="', '<a target="_blank" href="', $formatted );
	if ( 'index' != $id ) {
		$formatted .= $backlink . '<br>';
	} else {
		$formatted = '<a id="index-top" name="index-top"></a>' . $formatted;
	}
	$formatted = str_replace( '<alink ', '<a ', $formatted );

	return $formatted;
}

// ----------------------------
// Display Playlist Export Page
// ----------------------------
// note: this is a legacy export playlist function
// TODO: rewrite playlist export function ?
function radio_station_playlist_export_page() {

	global $wpdb;

	// first, delete any old exports from the export directory
	$dir = RADIO_STATION_DIR . '/export/';
	if ( is_dir( $dir ) ) {
		$get_contents = opendir( $dir );
		while ( $file = readdir( $get_contents ) ) {
			if ( '.' !== $file && '..' !== $file ) {
				// 2.5.6: use wp_delete_file
				// unlink( $dir . $file );
				wp_delete_file( $dir . $file );
			}
		}
		closedir( $get_contents );
	}

	// --- watch for form submission ---
	if ( isset( $_POST['export_action'] ) && ( 'station_playlist_export' === sanitize_text_field( $_POST['export_action'] ) ) ) {

		// --- validate referrer and nonce field ---
		check_admin_referer( 'station_export_valid' );

		$start = sanitize_text_field( $_POST['station_export_start_year'] ) . '-';
		$start .= sanitize_text_field( $_POST['station_export_start_month'] ) . '-';
		$start .= sanitize_text_field(  $_POST['station_export_start_day'] );
		$start .= ' 00:00:00';
		$end = sanitize_text_field( $_POST['station_export_end_year'] ) . '-';
		$end .= sanitize_text_field( $_POST['station_export_end_month'] ) . '-';
		$end .= sanitize_text_field( $_POST['station_export_end_day'] );
		$end .= ' 23:59:59';

		// fetch all records that were created between the start and end dates
		$sql = "SELECT ID,post_date FROM " . $wpdb->posts . " WHERE post_type = %s AND post_status = 'publish' AND TO_DAYS(post_date) >= TO_DAYS(%s) AND TO_DAYS(post_date) <= TO_DAYS(%s) ORDER BY post_date ASC";

		// prepare query before executing
		$playlists = $wpdb->get_results( $wpdb->prepare( $sql, array( RADIO_STATION_PLAYLIST_SLUG, $start, $end ) ) );

		if ( !$playlists ) {
			// 2.5.6: output translated and escaped message
			echo esc_html( __( 'No playlists found for this period.', 'radio-station' ) );
		}

		// fetch the tracks for each playlist from the wp_postmeta table
		foreach ( $playlists as $i => $playlist ) {

			$songs = get_post_meta( $playlist->ID, 'playlist', true );

			// remove any entries that are marked as 'queued'
			foreach ( $songs as $j => $entry ) {
				if ( 'queued' === $entry['playlist_entry_status'] ) {
					unset( $songs[$j] );
				}
			}

			$playlists[$i]->songs = $songs;
		}

		$output = '';

		$date = '';
		foreach ( $playlists as $playlist ) {
			if ( ! isset( $playlist->post_date ) ) {
				continue;
			}
			$playlist_datetime = explode( ' ', $playlist->post_date );
			$playlist_post_date = array_shift( $playlist_datetime );
			if ( empty( $date ) || $date !== $playlist_post_date ) {
				$date = $playlist_post_date;
				$output .= $date . "\n\n";
			}

			foreach ( $playlist->songs as $song ) {
				$output .= $song['playlist_entry_artist'] . ' || ' . $song['playlist_entry_song'] . ' || ' . $song['playlist_entry_album'] . ' || ' . $song['playlist_entry_label'] . "\n";
			}
		}

		// save as file
		// TODO: use WP Filesystem for writing
		$dir = RADIO_STATION_DIR . '/export/';
		$file = $date . '-export.txt';
		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		// TODO: use WP Filesystem for writing
		$f = fopen( $dir . $file, 'w' );
		fwrite( $f, $output );
		fclose( $f );

		// display link to file
		$url = get_bloginfo( 'url' ) . '/wp-content/plugins/radio-station/tmp/' . $file;
		echo '<div id="message" class="updated"><p><strong>';
		echo '<a href="' . esc_url( $url ) . '">';
		echo esc_html( __( 'Right-click and download this file to save your export', 'radio-station' ) );
		echo '</a>';
		echo '</strong></p></div>';
	}

	// display the export page
	include RADIO_STATION_DIR . '/templates/playlist-export.php';

}


// ----------------------
// === Update Notices ===
// ----------------------

// -------------------------
// Get Plugin Upgrade Notice
// -------------------------
// 2.3.0: added to get plugin upgrade notice
// 2.7.3: add slug argument to get Pro upgrade notices
function radio_station_get_upgrade_notice( $pluginslug = false ) {

	// --- check updates transient for upgrade notices ---
	$notice = false;
	if ( !$pluginslug) {
		$pluginslug = RADIO_STATION_SLUG;
	}
	$pluginupdates = get_site_transient( 'update_plugins' );
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">Update Transient: ' . esc_html( print_r( $pluginupdates, true ) ) . '</span>';
	}

	// 2.4.0.9: check for object for PHP8
	if ( $pluginupdates && is_object( $pluginupdates ) && property_exists( $pluginupdates, 'response' ) ) {
		foreach ( $pluginupdates->response as $file => $update ) {
			if ( is_object( $update ) && property_exists( $update, 'slug' ) ) {
				if ( $update->slug == $pluginslug ) {
					if ( property_exists( $update, 'upgrade_notice' ) ) {

						// 2.3.3.9: compare new version with installed version
						$new_version = $update->new_version;
						$version = radio_station_plugin_version();
						if ( version_compare( $version, $new_version, '<' ) ) {

							// --- parse upgrade notice ---
							$notice = $update->upgrade_notice;
							$notice = radio_station_parse_upgrade_notice( $notice );
							$notice['update_id'] = str_replace( '.', '', $new_version );
							if ( property_exists( $update, 'icons' ) && isset( $update->icons['1x'] ) ) {
								$notice['icon_url'] = $update->icons['1x'];
							}
							$notice['plugin_file'] = $file;
							break;
						}
					}
				}
			}
		}
	}
	if ( RADIO_STATION_DEBUG && $notice ) {
		echo '<span style="display:none;">Update Notice: ' . esc_html( print_r( $notice, true ) ) . '</span>';
	}
	return $notice;
}

// --------------------
// Parse Upgrade Notice
// --------------------
function radio_station_parse_upgrade_notice( $notice ) {

	$lines = $content_lines = array();
	$notice_url = '';
	if ( strstr( $notice, "\n" ) ) {
		$contents = explode( "\n", $notice );
	} else {
		$contents = array( $notice );
	}

	foreach ( $contents as $content ) {
		if ( '' != trim( $content ) ) {
			// --- extract link from line ---
			if ( strstr( $content, 'http' ) ) {
				$pos = strpos( $content, 'http' );
				$chunks = str_split( $content, $pos );
				unset( $chunks[0] );
				$remainder = implode( '', $chunks );
				$breaks = array( ' ', '<', "\n", "\r" );
				$pos = array();
				foreach ( $breaks as $i => $urlbreak ) {
					if ( strstr( $remainder, $urlbreak ) ) {
						$pos[$i] = strpos( $remainder, $urlbreak );
					}
				}
				if ( count( $pos ) > 0 ) {
					$pos = min( $pos );
					$chunks = str_split( $remainder, $pos );
					$notice_url = $chunks[0];
				} else {
					$notice_url = $remainder;
				}
				$content = str_replace( $notice_url, '', $content );
				$content = str_replace( '<li>', '', $content );
				$content = str_replace( '</li>', '', $content );
			}
		}
		if ( '' != trim( $content ) ) {
			$content_lines[] = $content;
			if ( !in_array( $content, array( '<ul>', '</ul>' ) ) ) {
				$line = str_replace( array( '<li>', '</li>' ), array( '', '' ), $content );
				$lines[] = $line;
			}
		}
	}

	// --- recombine lines and return ---
	$content = implode( "\n", $content_lines );
	$notice = array(
		'content' => $content,
		'lines'   => $lines,
		'url'     => $notice_url,
	);

	return $notice;
}

// --------------------------
// Plugin Page Update Message
// --------------------------
add_action( 'in_plugin_update_message-' . RADIO_STATION_BASENAME, 'radio_station_plugin_update_message', 10, 2 );
function radio_station_plugin_update_message( $plugin_data, $response ) {

	// --- bug out if no update plugins capability ---
	if ( !current_user_can( 'update_plugins' ) ) {
		return;
	}

	// --- get upgrade notice ---
	$notice = radio_station_get_upgrade_notice();

	// --- bug out if no upgrade notice ---
	if ( !$notice ) {
		return;
	}

	// --- output update available message ---
	echo '<br><b>' . esc_html( __( 'Take a moment to Update for a better experience. In this update', 'radio-station' ) ) . ":</b><br>";
	// 2.5.6: added missing index variable $i to foreach
	foreach ( $notice['lines'] as $i => $line ) {
		// 2.5.0: maybe output link to notice URL
		if ( ( '' != $notice['url'] ) && ( 0 == $i ) ) {
			// 2.5.6: fix variable notice_url to notice['url']
			echo '&bull; <a href="' . esc_url( $notice['url'] ) . '" target="_blank" title="' . esc_attr( __( 'Read full update details.', 'radio-station' ) ) . '">' . esc_html( $line ) . '</a><br>';
		} else {
			echo '&bull; ' . esc_html( $line ) . '<br>';
		}
	}

}

// ---------------------------
// Display Admin Update Notice
// ---------------------------
add_action( 'admin_notices', 'radio_station_admin_update_notice' );
function radio_station_admin_update_notice() {
	// --- do not display on plugin page ---
	if ( isset( $_GET['page'] ) && ( 'radio-station' === sanitize_text_field( $_GET['page'] ) ) ) {
		return;
	}
	radio_station_update_notice();
}

// ---------------------------
// Display Admin Update Notice
// ---------------------------
function radio_station_update_notice() {

	// --- bug out if no update plugins capability ---
	if ( !current_user_can( 'update_plugins' ) ) {
		return;
	}

	// --- get upgrade notice ---
	$notice = radio_station_get_upgrade_notice();

	// --- bug out if no upgrade notice ---
	if ( !$notice ) {
		return;
	}

	// --- ignore if updating now ---
	if ( isset( $_GET['action'] ) && ( 'upgrade-plugin' === sanitize_text_field( $_GET['action'] ) )
		&& isset( $_GET['plugin'] ) && ( $notice['plugin_file'] === sanitize_text_field( $_GET['plugin'] ) ) ) {
		return;
	}

	// --- bug out if already read ---
	$read = get_option( 'radio_station_read_upgrades' );
	if ( $read && is_array( $read ) && isset( $read[$notice['update_id']] ) && ( '1' == $read[$notice['update_id']] ) ) {
		return;
	}

	// --- set plugin update URL ---
	$update_url = admin_url( 'update.php' ) . '?action=upgrade-plugin&plugin=' . $notice['plugin_file'];
	$update_url = wp_nonce_url( $update_url, 'upgrade-plugin_' . $notice['plugin_file'] );

	// --- output update available notice ---
	echo '<div id="radio-station-update-' . esc_attr( $notice['update_id'] ) . '" class="notice update-nag" style="position:relative;">' . "\n";

		echo '<ul style="list-style:none;">' . "\n";

			if ( isset( $notice['icon_url'] ) ) {
				echo '<li style="display:inline-block; vertical-align:top; margin-right:40px;">' . "\n";
					echo '<img src="' . esc_url( $notice['icon_url'] ) . '" style="width:75px; height: 75px;">' . "\n";
				echo '</li>' . "\n";
			}

			echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-right:40px; line-height:1.8em;">' . "\n";
				echo esc_html( __( 'A new version of', 'radio-station' ) ) . '<br>' . "\n";
				echo '<b><span style="font-size:1.2em;">' . esc_html( __( 'Radio Station', 'radio-station' ) ) . '</span></b><br>' . "\n";
				echo esc_html( __( 'is available.', 'radio-station' ) ) . "\n";
			echo '</li>' . "\n";

			echo '<li style="display:inline-block; vertical-align:top; margin-right:40px; max-width:600px;">' . "\n";
			echo '<b>' . esc_html( __( 'Take a moment to Update for a better experience. In this update', 'radio-station' ) ) . ":</b><br>" . "\n";
				echo '<ul style="padding:0; list-style:disc;">' . "\n";
					foreach ( $notice['lines'] as $i => $line ) {
						if ( ( '' != $notice['url'] ) && ( 0 == $i ) ) {
							echo '<li style="text-indent:20px;"><a href="' . esc_url( $notice['url'] ) . '" target="_blank" title="' . esc_attr( __( 'Read full update details.', 'stream-player' ) ) . '">' . esc_html( $line ) . '</li>' . "\n";
						} else {
							echo '<li style="text-indent:20px;">' . esc_html( $line ) . '</li>' . "\n";
						}
					}
				echo '</ul>' . "\n";
			echo '</li>' . "\n";

			echo '<li style="display:inline-block; text-align:center; vertical-align:top;">' . "\n";
				echo '<a class="button button-primary" href="' . esc_url( $update_url ) . '">' . esc_html( __( 'Update Now', 'radio-station' ) ) . '</a>' . "\n";
				if ( '' != $notice['url'] ) {
					echo '<br><br>' . "\n";
					echo '<a class="button" href="' . esc_url( $notice['url'] ) . '" target="_blank">' . esc_html( __( 'Full Update Details', 'radio-station' ) ) . ' &rarr;</a>' . "\n";
				}
			echo '</li>' . "\n";

		echo '</ul>' . "\n";

		// --- dismiss notice link ---
		// 2.5.8: add nonce to dismissal link
		$dismiss_url = add_query_arg( 'action', 'radio_station_notice_dismiss', admin_url( 'admin-ajax.php' ) );
		$dismiss_url = add_query_arg( 'upgrade', $notice['update_id'], $dismiss_url );
		$dismiss_url = add_query_arg( 'nonce', wp_create_nonce( 'radio_station_notice' ), $dismiss_url );
		echo '<div style="position:absolute; top:20px; right: 20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
			echo '<span class="dashicons dashicons-dismiss" title="' . esc_attr( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span></a>' . "\n";
		echo '</div>' . "\n";

	echo '</div>' . "\n";

	// --- notice dismissal iframe (once only) ---
	radio_station_admin_notice_iframe();
}

// ---------------------
// Display Plugin Notice
// ---------------------
// 2.3.0: added 2.3.0 template update announcement notice
add_action( 'admin_notices', 'radio_station_notice' );
function radio_station_notice() {

	// 2.5.0: check for user capability
	if ( !current_user_can( 'update_plugins' ) ) {
		return;
	}

	// --- get latest notice ---
	$notices = radio_station_get_notices();
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">Notices: ' . esc_html( print_r( $notices, true ) ) . '</span>' . PHP_EOL;
	}
	if ( count( $notices ) < 1 ) {
		return;
	}
	$notice_ids = array_keys( $notices );
	$notice_id = max( $notice_ids );
	$notice = $notices[$notice_id];

	// --- bug out if already read ---
	$read = get_option( 'radio_station_read_notices' );
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">Read Notices: ' . esc_html( print_r( $read, true ) ) . '</span>' . "\n";
		echo '<span style="display:none;">Latest Notices: ' . esc_html( print_r( $notice, true ) ) . '</span>' . "\n";
	}
	if ( $read && isset( $read[$notice_id] ) && ( '1' == $read[$notice_id] ) ) {
		return;
	}

	// --- display plugin notice ---
	echo '<div id="radio-station-notice-' . esc_attr( $notice['id'] ) . '" class="notice notice-info" style="position:relative;">' . "\n";

		// --- output plugin notice text ---
		echo '<ul style="list-style:none;">' . "\n";

			// --- plugin icon ---
			$icon_url = plugins_url( 'images/radio-station.png', RADIO_STATION_FILE );
			echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-right:40px; line-height:1.8em;">' . "\n";
				echo '<img src="' . esc_url( $icon_url ) . '" style="width:75px; height:75px;">' . "\n";
			echo '</li>' . "\n";

			// --- notice title ---
			echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-right:40px; line-height:1.8em;">' . "\n";
				echo '<b><span style="font-size:1.2em;">' . esc_html( __( 'Radio Station', 'radio-station' ) ) . '</span></b><br>' . "\n";
				echo '<b>' . esc_html( __( 'Update Notice', 'radio-station' ) ) . '</b>' . "\n";
			echo '</li>' . "\n";

			// --- notice details ---
			echo '<li style="display:inline-block; vertical-align:top; margin-right:40px; font-size:16px; line-height:22px; max-width:600px;">' . "\n";
				echo '<div style="margin-bottom:10px;">' . "\n";
					echo '<b>' . esc_html( __( 'Thanks for Updating! You can enjoy these improvements now', 'radio-station' ) ) . '</b>:' . "\n";
				echo '</div>' . "\n";
				echo '<ul style="padding:0; list-style:disc;">' . "\n";
					foreach ( $notice['lines'] as $line ) {
						// 2.5.0: added wp_kses to line output
						// #
						$allowed = radio_station_allowed_html( 'content', 'notice' );
						echo '<li style="text-indent:20px;">' . wp_kses( $line, $allowed ) . '</li>' . "\n";
					}
				echo '</ul>' . "\n";
			echo '</li>' . "\n";

			echo '<li style="display:inline-block; text-align:center; vertical-align:top;">' . "\n";

				// --- link to update blog post ---
				if ( isset( $notice['url'] ) && ( '' != $notice['url'] ) ) {
					echo '<a class="button" href="' . esc_url( $notice['url'] ) . '">' . esc_html( __( 'Full Update Details', 'radio-station' ) ) . ' &rarr;</a>' . "\n";
					echo '<br><br>' . "\n";
				}

				// --- link to settings page ---
				if ( !isset( $_REQUEST['page'] ) || ( 'radio-station' !== sanitize_text_field( $_REQUEST['page'] ) ) ) {
					$settings_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					echo '<a class="button button-primary" href="' . esc_url( $settings_url ) . '">' . esc_html( __( 'Plugin Settings', 'radio-station' ) ) . '</a>' . "\n";
				}

			echo '</li>' . "\n";

		echo '</ul>' . "\n";

		// --- notice dismissal button ---
		// 2.5.8: add nonce to dismissal link
		$dismiss_url = add_query_arg( 'action', 'radio_station_notice_dismiss', admin_url( 'admin-ajax.php' ) );
		$dismiss_url = add_query_arg( 'notice', $notice['id'], $dismiss_url );
		$dismiss_url = add_query_arg( 'nonce', wp_create_nonce( 'radio_station_notice' ), $dismiss_url );
		echo '<div style="position:absolute; top:20px; right: 20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
			echo '<span class="dashicons dashicons-dismiss" title="' . esc_attr( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span></a>' . "\n";
		echo '</div>' . "\n";

	// --- close notice wrap ---
	echo '</div>' . "\n";

	// --- notice dismissal iframe (once only) ---
	radio_station_admin_notice_iframe();

}

// ------------------
// Get Plugin Notices
// ------------------
// 2.3.0: added get notices helper
function radio_station_get_notices() {

	// --- check for needed files ---
	$readme = RADIO_STATION_DIR . '/readme.txt';
	$parser = RADIO_STATION_DIR . '/reader.php';

	// --- get upgrade notices ---
	$notices = array();
	if ( file_exists( $parser ) && file_exists( $readme ) ) {

		// --- get readme contents ---
		$contents = file_get_contents( $readme );

		// --- fix to parser failing on license lines ---
		// 2.5.10: remove license lines regardless of contents
		// $contents = str_replace( 'License: GPLv2 or later', '', $contents );
		// $contents = str_replace( 'License URI: http://www.gnu.org/licenses/gpl-2.0.html', '', $contents );
		$strip_lines = array( 'License', 'License URI' );
		foreach( $strip_lines as $strip_line ) {
			if ( strstr( $contents, $strip_line ) ) {
				$pos = strpos( $contents, $strip_line . ':' );
				$chunks = str_split( $contents, $pos );
				$before = $chunks[0];
				unset( $chunks[0] );
				$remainder = implode( '', $chunks );
				$posb = strpos( $remainder, "\n" );
				$chunks = str_split( $remainder, $posb );
				unset( $chunks[0] );
				$remainder = implode( '', $chunks );
				$contents = $before . $remainder;
			}
		}

		// --- include Markdown Readme Parser ---
		include $parser;
		$readme = new radio_station_readme_parser();
		$parsed = $readme->parse_readme_contents( $contents );

		// --- parse all the notices to get notice info ---
		if ( isset( $parsed['upgrade_notice'] ) ) {
			$notices = array();
			foreach ( $parsed['upgrade_notice'] as $version => $notice ) {
				if ( trim( $notice ) != '' ) {
					$id = str_replace( '.', '', $version );
					$notice = radio_station_parse_upgrade_notice( $notice );
					$notices[$id] = array(
						'id'      => $id,
						'version' => $version,
						'url'     => $notice['url'],
						'content' => $notice['content'],
						'lines'   => $notice['lines'],
					);
				}
			}
		}
	}

	return $notices;
}

// ----------------------------
// Display Plugin Announcements
// ----------------------------
add_action( 'admin_notices', 'radio_station_announcements' );
function radio_station_announcements() {

	if ( !current_user_can( 'update_plugins' ) ) {
		return;
	}
	$user_id = get_current_user_id();

	// --- get latest notice ---
	$announcements = radio_station_get_announcements();
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">Announcements: ' . esc_html( print_r( $announcements, true ) ) . '</span>' . PHP_EOL;
	}
	if ( count( $announcements ) < 1 ) {
		return;
	}
	$announcement_ids = array_keys( $announcements );
	$i = max( $announcement_ids );
	$announcement = $announcements[$i];

	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display:none;">Latest Announcement: ' . esc_html( print_r( $announcement, true ) ) . '</span>' . "\n";
	}

	// --- display plugin announcement ---
	$custom = $announcement['custom'];
	echo '<div id="radio-station-announcement-' . esc_attr( $announcement['id'] ) . '" class="notice notice-info" style="position:relative;">' . "\n";

		// --- output plugin announcement text ---
		echo '<ul style="list-style:none;">' . "\n";

			// --- plugin name/icon ---
			$icon_url = plugins_url( 'images/radio-station.png', RADIO_STATION_FILE );
			echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-right:40px; line-height:1.8em;">' . "\n";
				echo '<b><span style="font-size:1.2em;">' . esc_html( __( 'Radio Station', 'radio-station' ) ) . '</span></b><br>' . "\n";
				echo '<img src="' . esc_url( $icon_url ) . '" style="width:75px; height:75px;">' . "\n";
			echo '</li>' . "\n";

			// --- announcement details ---
			echo '<li style="display:inline-block; vertical-align:top; margin-right:40px; font-size:16px; line-height:22px; max-width:600px;">' . "\n";
				echo '<b>' . esc_html( $announcement['title'] ) . '</b><br>' . "\n";
				if ( ( '' != $custom['banner_url'] ) && ( '' != $custom['banner_link'] ) ) {
					echo '<a href="' . esc_url_raw( $custom['banner_link'] ) . '" target="_blank">';
						echo '<img src="' . esc_url_raw( $custom['banner_url'] ) . '" style="max-width:100%;">';
					echo '</a>' . "\n";
				}
				if ( '' != $custom['content'] ) {
					$allowed = radio_station_allowed_html( 'content', 'notice' );
					echo wp_kses( $custom['content'], $allowed ) . "\n";
				}			
			echo '</li>' . "\n";

			// --- link to announcement blog post ---
			echo '<li style="display:inline-block; text-align:center; vertical-align:top;">' . "\n";
				if ( isset( $announcement['content'] ) && $announcement['content'] ) {
					echo '<a class="button" href="' . esc_url( $announcement['permalink'] ) . '">' . esc_html( __( 'Full Details', 'radio-station' ) ) . ' &rarr;</a>' . "\n";
					echo '<br><br>' . "\n";
				}
			echo '</li>' . "\n";

		echo '</ul>' . "\n";

		// --- announcement dismissal button ---
		$dismiss_url = add_query_arg( 'action', 'radio_station_notice_dismiss', admin_url( 'admin-ajax.php' ) );
		$dismiss_url = add_query_arg( 'announcement', $announcement['id'], $dismiss_url );
		$dismiss_url = add_query_arg( 'nonce', wp_create_nonce( 'radio_station_notice' ), $dismiss_url );
		echo '<div style="position:absolute; top:20px; right: 20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
			echo '<span class="dashicons dashicons-dismiss" title="' . esc_attr( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span></a>' . "\n";
		echo '</div>' . "\n";

	// --- close notice wrap ---
	echo '</div>' . "\n";

	// --- notice dismissal iframe (once only) ---
	radio_station_admin_notice_iframe();

}

// -----------------
// Get Announcements
// -----------------
// 2.7.3: added for announcement parsing
function radio_station_get_announcements() {
	
	$rss_feed = get_transient( 'radio_station_feed' );
	if ( !$rss_feed || isset( $_GET['rs-feed-test'] ) ) {
		$base_url = RADIO_STATION_PRO_URL;
		$rss_url =  $base_url . 'feed/';
		$rss_url = add_query_arg( 'post_type', 'post', $rss_url );
		$rss_url = add_query_arg( 'posts_per_page', '100', $rss_url );
		if ( isset( $_GET['rs-feed-test'] ) ) {
			$rss_url = add_query_arg( 'test-feed', '1', $rss_url );
		}
		$feed = radio_station_fetch_feed( $rss_url );
		if ( !$feed && is_wp_error( $feed ) ) {
			return array();
		}
		$rss_feed = radio_station_process_feed_items( $feed );
		if ( RADIO_STATION_DEBUG ) {
			echo '<span style="display: none;">Radio Station Processed Feed Items: ' . print_r( $rss_feed, true ) . '</span>';
		}
		if ( !$rss_feed ) {
			return array();
		}
		if ( !isset( $_GET['rs-feed-test'] ) ) {
			set_transient('radio_station_feed', $rss_feed, ( 24 * 60 * 60 ) );
		}
	}

	if ( $rss_feed && is_array( $rss_feed ) && ( count( $rss_feed ) > 0 ) ) {

		// --- bug out if already read ---
		$read = get_option( 'radio_station_read_announcements' );
		if ( RADIO_STATION_DEBUG ) {
			echo '<span style="display:none;">Read Announcements: ' . esc_html( print_r( $read, true ) ) . '</span>' . "\n";
		}

		$now = time();
		$announcements = array();
		$user_id = get_current_user_id();
		foreach ( $rss_feed as $item ) {
			if ( isset( $item['cats'] ) && is_array( $item['cats'] ) && in_array( 'announcements', $item['cats'] ) && isset( $item['custom'] ) ) {
				$custom = $item['custom'];
				if ( isset( $custom['starts'] ) && isset( $custom['ends'] ) ) {
					if ( ( ( '' != $custom['banner_url'] ) && ( '' != $custom['banner_link'] ) ) || ( '' != $custom['content'] ) ) {
						$id = $item['id'];
						if ( !$read || !isset( $read[$id] ) || !is_array( $read[$id] ) || !in_array( $user_id, $read[$id] ) ) {
							if ( ( $now > $custom['starts'] ) && ( $now < $custom['ends'] ) ) {							
								$announcements[] = $item;
							}
						}
					}
				}
			}
		}

	}
	return $announcements;
	
}

// ----------------------
// AJAX: Mark Notice Read
// ----------------------
// 2.3.0: added for plugin notice dismissal
add_action( 'wp_ajax_radio_station_notice_dismiss', 'radio_station_notice_dismiss' );
function radio_station_notice_dismiss() {
	if ( current_user_can( 'update_plugins' ) ) {

		// 2.5.8: added extra nonce check
		if ( !wp_verify_nonce( sanitize_text_field( $_REQUEST['nonce'] ), 'radio_station_notice' ) ) {
			exit;
		}
		
		$user_id = get_current_user_id();
		
		if ( isset( $_GET['notice'] ) ) {

			$notice = absint( $_GET['notice'] );
			if ( $notice < 0 ) {
				return;
			}
			$notices = get_option( 'radio_station_read_notices' );
			if ( ! $notices ) {
				$notices = array();
			}
			$notices[$notice] = '1';
			update_option( 'radio_station_read_notices', $notices );
			echo "<script>parent.document.getElementById('radio-station-notice-" . esc_js( $notice ) . "').style.display = 'none';</script>" . "\n";

		} elseif ( isset( $_GET['upgrade'] ) ) {

			$upgrade = absint( $_GET['upgrade'] );
			if ( $upgrade < 0 ) {
				return;
			}
			$upgrades = get_option( 'radio_station_read_upgrades' );
			if ( ! $upgrades ) {
				$upgrades = array();
			}
			$upgrades[$upgrade] = '1';
			update_option( 'radio_station_read_upgrades', $upgrades );
			echo "<script>parent.document.getElementById('radio-station-update-" . esc_js( $upgrade ) . "').style.display = 'none';</script>" . "\n";

		} elseif ( isset( $_GET['announcement'] ) ) {

			// 2.7.3: add announcement dismissal by user
			$announcement = absint( $_GET['announcement'] );
			if ( $announcement < 0 ) {
				return;
			}
			$announcements = get_option( 'radio_station_read_announcements' );
			if ( !$announcements ) {
				$announcements = array();
			}
			if ( isset( $announcements[$announcement] ) && is_array( $announcements[$announcement] ) ) {
				$announcements[$announcement][] = $user_id;
			} else {
				$announcements[$announcement] = array( $user_id );
			}

			update_option( 'radio_station_read_announcements', $announcements );
			echo "<script>parent.document.getElementById('radio-station-announcement-" . esc_js( $announcement ) . "').style.display = 'none';</script>" . "\n";

		}
	}
	exit;
}


// ---------------------
// === Admin Notices ===
// ---------------------

// --------------------------
// Admin Notice Action Iframe
// --------------------------
// 2.3.3.9: separated out to individual function
function radio_station_admin_notice_iframe() {
	global $radio_station_notice_iframe;
	if ( !isset( $radio_station_notice_iframe ) || !$radio_station_notice_iframe ) {
		echo '<iframe src="javascript:void(0);" name="radio-station-notice-iframe" id="radio-station-notice-iframe" style="display:none;"></iframe>' . "\n";
		$radio_station_notice_iframe = true;
	}
}

// ------------------------
// Plugin Settings Page Top
// ------------------------
add_action( 'radio_station_admin_page_top', 'radio_station_settings_page_top' );
function radio_station_settings_page_top() {

	$now = time();

	// --- free directory listing offer ---
	// 2.3.1: added offer to top of admin settings
	// 2.3.3.9: remove listing offer notice
	/*
	$offer_end = strtotime( '2020-08-01 00:01' );
	if ( $now < $offer_end ) {
		if ( !get_option( 'radio_station_listing_offer_accepted' ) ) {
			radio_station_listing_offer_content( false );
		}
	} */

	// --- pro launch discount notice ---
	// 2.3.3.9: add timed launch offer signup notice
	$offer_start = strtotime( '2021-07-20 00:01' );
	$offer_end = strtotime( '2021-07-26 00:01' );
	if ( $now < $offer_end ) {
		$user_id = get_current_user_id();
		$user_ids = get_option( 'radio_station_launch_offer_accepted' );
		if ( !$user_ids || !is_array( $user_ids ) || !in_array( $user_id, $user_ids ) ) {
			$prelaunch = ( $now < $offer_start ) ? true : false;
			if ( isset( $_GET['offertest'] ) ) {
				$offertest = sanitize_text_field( $_GET['offertest'] );
				if ( '1' == $offertest ) {
					$prelaunch = false;
				} elseif ( '2' == $offertest ) {
					$prelaunch = true;
				}
			}
			radio_station_launch_offer_content( false, $prelaunch );
		}
	}

	// --- plugin update notice ---
	radio_station_update_notice();
	echo '<br>' . "\n";
}

// ---------------------------
// Plugin Settings Page Bottom
// ---------------------------
// add_action( 'radio_station_admin_page_bottom', 'radio_station_settings_page_bottom' );
function radio_station_settings_page_bottom() {
	// 2.3.1: move mailchimp form for listing offer
	radio_station_mailchimp_form();
	radio_station_announcement_content( false );
}

// ------------------------------
// Directory Listing Offer Notice
// ------------------------------
// 2.3.1: added free directory listing offer notice
// 2.3.3.9: disable listing offer notice
// add_action( 'admin_notices', 'radio_station_listing_offer_notice' );
function radio_station_listing_offer_notice() {

	// --- bug out on certain plugin pages ---
	$pages = array( 'radio-station', 'radio-station-docs' );
	if ( isset( $_REQUEST['page'] ) && in_array( sanitize_text_field( $_REQUEST['page'] ), $pages ) ) {
		return;
	}

	// --- check offer time window ---
	$now = time();
	$offer_end = strtotime( '2020-08-01 00:01' );
	if ( $now > $offer_end ) {
		return;
	}

	// --- bug out if already dismissed ---
	if ( get_option( 'radio_station_listing_offer_dismissed' ) ) {
		return;
	}

	// --- display plugin announcement ---
	echo '<div id="radio-station-listing-offer-notice" class="notice notice-success" style="position:relative;">' . "\n";
		radio_station_listing_offer_content();
	echo '</div>' . "\n";

	// --- notice dismissal frame (once) ---
	radio_station_admin_notice_iframe();
}

// -------------------------------
// Directory Listing Offer Content
// -------------------------------
// 2.3.1: added free directory listing offer content
function radio_station_listing_offer_content( $dismissable = true ) {

	// 2.5.13: add nonce to dismiss action
	$nonce = wp_create_nonce( 'offer_dismiss' );
	$dismiss_url = add_query_arg( 'action', 'radio_station_listing_offer_dismiss', admin_url( 'admin-ajax.php' ) );
	$dismiss_url = add_query_arg( '_wpnonce', $nonce, $dismiss_url );
	$accept_dismiss_url = add_query_arg( 'accepted', '1', $dismiss_url );
	
	echo '<ul style="list-style:none;">' . "\n";

		// --- directory logo image ---
		$logo_image = plugins_url( 'images/netmix-logo.png', RADIO_STATION_FILE );
		echo '<li style="display:inline-block; vertical-align:middle;">' . "\n";
			echo '<img src="' . esc_url( $logo_image ) . '">' . "\n";
		echo '</li>' . "\n";

		// --- free listing offer text ---
		echo '<li style="display:inline-block; vertical-align:middle; margin-left:40px; font-size:16px; line-height:24px;">' . "\n";
			echo '<center><b style="font-size:17px;">' . esc_html( __( 'Time Sensitive Free Offer', 'radio-station' ) ) . '</b></center>' . "\n";

			echo '<p style="font-size: 14px; line-height: 21px; margin-top: 0;">' . "\n";
				echo esc_html( __( 'We are excited to announce the opening of the new', 'radio-station' ) ) . "\n";
				echo ' <a href="' . esc_url( RADIO_STATION_NETMIX_DIR ) . '" target="_blank">Netmix Station Directory</a>!!!<br>' . "\n";
				echo esc_html( __( 'Allowing listeners to newly discover Stations and Shows - which can include yours...', 'radio-station' ) ) . '<br>' . "\n";

				echo esc_html( __( 'Because while launching,' ) ) . ' <b>' . esc_html( __( 'we are offering 30 days free listing to all Radio Station users!', 'radio-station' ) ) . '</b><br>' . "\n";
				echo esc_html( __( 'Interested in more exposure and listeners for your Radio Station, for free?', 'radio-station' ) ) . "\n";
			echo '</p>' . "\n";
		echo '</li>' . "\n";

		// --- accept / decline offer button links ---
		echo '<li style="display:inline-block; vertical-align:middle; margin-left:40px; font-size:16px; line-height:24px;">' . "\n";
			echo '<center>' . "\n";
			echo '<div id="directory-offer-accept-button" style="display:inline-block; margin-right:10px;">' . "\n";
				echo '<a href="' . esc_url( RADIO_STATION_NETMIX_DIR . 'station-listing/' ) . '" style="font-size: 11px;" target="_blank" class="button-primary"';
				if ( $dismissable ) {
					echo ' onclick="radio_display_dismiss_link();"';
				}
				echo '>' . esc_html( __( 'Yes please!', 'radio-station' ) ) . '</a>' . "\n";
			echo '</div>' . "\n";
			echo '<div id="directory-offer-blog-button" style="display:inline-block;">' . "\n";
				echo '<a href="' . esc_url( RADIO_STATION_NETMIX_DIR . 'announcing-new-netmix-directory/' ) . '" style="font-size: 11px;" target="_blank" class="button-secondary">' . esc_html( __( 'More Details', 'radio-station' ) ) . '</a>' . "\n";
			echo '</div><br>' . "\n";

			echo '<div id="directory-offer-dismiss-link" style="display:none;">' . "\n";
				echo '<a href="' . esc_url( $accept_dismiss_url ) . '" style="font-size: 12px;" target="radio-station-notice-iframe">' . esc_html( __( "Great! I'm listed, dismiss this notice.", 'radio-station' ) ) . '</a>' . "\n";
			echo '</div>' . "\n";
			echo '</center><br>' . "\n";

			echo '<div style="font-size: 11px; line-height: 18px;">' . "\n";
				echo esc_html( __( 'Offer valid until end of July 2020.', 'radio-station' ) ) . '<br>' . "\n";
				echo esc_html( __( 'Activate your 30 days before it ends!', 'radio-station' ) ) . "\n";
			echo '</div>' . "\n";

		echo '</li>' . "\n";

	echo '</ul>' . "\n";

	// --- dismiss notice icon ---
	if ( $dismissable ) {
		echo '<div style="position:absolute; top:20px; right: 20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
				echo '<span class="dashicons dashicons-dismiss" title="' . esc_html( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span>' . "\n";
			echo '</a>' . "\n";
		echo '</div>' . "\n";
	}

	// --- display dismiss link script ---
	echo "<script>function radio_display_dismiss_link() {
		document.getElementById('directory-offer-accept-button').style.display = 'none';
		document.getElementById('directory-offer-dismiss-link').style.display = '';
	}</script>" . "\n";

}

// ---------------------------
// AJAX: Dismiss Listing Offer
// ---------------------------
// 2.3.1: AJAX for free listing notice dismissal
add_action( 'wp_ajax_radio_station_listing_offer_dismiss', 'radio_station_listing_offer_dismiss' );
function radio_station_listing_offer_dismiss() {

	// --- bug out if no permissions ---
	if ( !current_user_can( 'manage_options' ) && !current_user_can( 'update_plugins' ) ) {
		exit;
	}

	// 2.5.13: added nonce check
	$nonce = sanitize_text_field( $_REQUEST['_wpnonce'] );
	$checknonce = wp_verify_nonce( $nonce, 'offer_dismiss' );
	if ( $checknonce ) {

		// --- set option to dismissed ---
		update_option( 'radio_station_listing_offer_dismissed', true );
		if ( isset( $_REQUEST['accept'] ) && ( '1' === sanitize_text_field( $_REQUEST['accept'] ) ) ) {
			update_option( 'radio_station_listing_offer_accepted', true );
		}

		// --- hide the announcement in parent frame ---
		echo "<script>parent.document.getElementById('radio-station-listing-offer-notice').style.display = 'none';</script>" . "\n";
		
	}
	exit;
}

// -------------------
// Launch Offer Notice
// -------------------
add_action( 'admin_notices', 'radio_station_launch_offer_notice' );
function radio_station_launch_offer_notice( $rspage = false ) {

	// --- bug out on certain plugin pages ---
	$pages = array( 'radio-station', 'radio-station-docs' );
	if ( isset( $_REQUEST['page'] ) && in_array( sanitize_text_field( $_REQUEST['page'] ), $pages ) ) {
		return;
	}

	// --- bug out if not admin ---
	if ( !current_user_can( 'manage_options' ) && !current_user_can( 'update_plugins' ) ) {
		return;
	}

	// --- check offer time window ---
	$now = time();
	$offer_start = strtotime( '2021-07-20 00:01' );
	$offer_end = strtotime( '2021-07-26 00:01' );
	if ( $now > $offer_end ) {
		return;
	}

	// --- bug out if already dismissed (by user) ---
	$user_id = get_current_user_id();
	$user_ids = get_option( 'radio_station_launch_offer_dismissed' );
	if ( $user_ids && is_array( $user_ids ) && in_array( $user_id, $user_ids ) ) {
		return;
	}

	// --- display plugin announcement ---
	echo '<div id="radio-station-launch-offer-notice" class="notice notice-success" style="position:relative;">' . "\n";
		$prelaunch = ( $now < $offer_start ) ? true : false;
		radio_station_launch_offer_content( true, $prelaunch );
	echo '</div>' . "\n";

	// --- notice dismissal frame (once) ---
	radio_station_admin_notice_iframe();
}

// --------------------
// Launch Offer Content
// --------------------
// 2.3.3.9: added for Pro launch discount
function radio_station_launch_offer_content( $dismissable = true, $prelaunch = false ) {

	// 2.5.13: added offer dismiss nonce
	$nonce = wp_create_nonce( 'offer_dismiss' );
	$dismiss_url = add_query_arg( 'action', 'radio_station_launch_offer_dismiss', admin_url( 'admin-ajax.php' ) );
	$dismiss_url = add_query_arg( '_wpnonce', $nonce, $dismiss_url );
	$accept_dismiss_url = add_query_arg( 'accepted', '1', $dismiss_url );
	echo '<ul style="list-style:none;">' . PHP_EOL;

		// --- directory logo image ---
		// $launch_image = plugins_url( 'images/netmix-logo.png', RADIO_STATION_FILE );
		$launch_image = plugins_url( 'images/pro-launch.gif', RADIO_STATION_FILE );
		echo '<li style="display:inline-block; vertical-align:middle;">' . "\n";
			echo '<img src="' . esc_url( $launch_image ) . '" style="width:128px; height:128px">' . "\n";
		echo '</li>' . "\n";

		// --- free listing offer text ---
		echo '<li style="display:inline-block; vertical-align:middle; margin-left:40px; font-size:16px; line-height:24px;">' . "\n";

			if ( $prelaunch ) {
				echo '<center><b style="font-size:18px;">' . esc_html( __( 'Radio Station Pro Launch Discount!', 'radio-station' ) ) . '</b></center>' . "\n";
				echo '<p style="font-size: 16px; line-height: 24px; margin-top: 0;">' . "\n";
					echo esc_html( __( 'We are thrilled to announce the upcoming launch of Radio Station PRO', 'radio-station' ) ) . ' !!!<br>' . "\n";
					echo esc_html( __( 'Jam-packed with new features to "level up" your Station\'s online presence.', 'radio-station' ) ) . '<br>' . "\n";
					echo esc_html( __( 'During the launch,' ) ) . ' <b>' . esc_html( __( 'we are offering 30% discount to existing Radio Station users!', 'radio-station' ) ) . '</b><br>' . "\n";
					echo esc_html( __( 'Sign up to the exclusive launch list to receive your discount code when we go LIVE.', 'radio-station' ) ) . "\n";
				echo '</p>' . "\n";
			} else {
				echo '<center><b style="font-size:18px;">' . esc_html( __( 'Radio Station PRO Launch is LIVE!', 'radio-station' ) ) . '</b></center>' . "\n";
				echo '<p style="font-size: 16px; line-height: 24px; margin-top: 0;">' . "\n";
					echo esc_html( __( 'The long anticipated moment has arrived. The doors are open to get PRO', 'radio-station' ) ) . ' !!!<br>' . "\n";
					echo esc_html( __( 'Jam-packed with new features to "level up" your Station\'s online presence.', 'radio-station' ) ) . '<br>' . "\n";
					echo esc_html( __( 'Remember,' ) ) . ' <b>' . esc_html( __( 'we are offering 30% discount to existing Radio Station users!', 'radio-station' ) ) . '</b><br>' . "\n";
					echo '<a href="' . esc_url( RADIO_STATION_PRO_URL ) . 'plugin-launch-discount/" target="_blank">' . "\n";
					echo esc_html( __( 'Sign up here to receive your exclusive launch discount code.', 'radio-station' ) ) . PHP_EOL;
				echo '</a></p>' . "\n";
			}

		echo '</li>' . "\n";

		// --- accept / decline offer button links ---
		echo '<li style="display:inline-block; vertical-align:middle; margin-left:40px; font-size:16px; line-height:24px;">' . "\n";
			echo '<center>' . "\n";
			echo '<div id="launch-offer-accept-button" style="display:inline-block; margin-right:10px;">' . "\n";
			if ( $prelaunch ) {
				echo '<a href="' . RADIO_STATION_PRO_URL . 'plugin-launch-discount/" style="font-size: 16px;" target="_blank" class="button-primary"';
				if ( $dismissable ) {
					echo ' onclick="radio_display_dismiss_link();"';
				}
				echo '>' . esc_html( __( "Yes, I'm in!", 'radio-station' ) ) . '</a>' . "\n";
			} else {
				// 2.5.6: added missing escape wrapper for URL
				echo '<a href="' . esc_url_raw( RADIO_STATION_PRO_URL . 'pricing/' )  . '" style="font-size: 16px;" target="_blank" class="button-primary"';
				if ( $dismissable ) {
					echo ' onclick="radio_display_dismiss_link();"';
				}
				echo '>' . esc_html( __( 'Go PRO', 'radio-station' ) ) . '</a>' . "\n";
			}
			echo '</div>' . "\n";

			echo '<div id="launch-offer-dismiss-link" style="display:none;">' . "\n";
				echo '<a href="' . esc_url( $accept_dismiss_url ) . '" style="font-size: 12px;" target="radio-station-notice-iframe">' . esc_html( __( 'Thanks, already done.', 'radio-station' ) ) . '</a>' . "\n";
			echo '</div>' . "\n";
			echo '</center><br>' . "\n";

		echo '</li>' . "\n";

	echo '</ul>' . "\n";

	// --- dismiss notice icon ---
	if ( $dismissable ) {
		echo '<div style="position:absolute; top:20px; right:20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
				echo '<span class="dashicons dashicons-dismiss" title="' . esc_html( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span>' . "\n";
			echo '</a>' . "\n";
		echo '</div>' . "\n";
	}

	// --- display dismiss link script ---
	echo "<script>function radio_display_dismiss_link() {
		document.getElementById('launch-offer-accept-button').style.display = 'none';
		document.getElementById('launch-offer-dismiss-link').style.display = '';
		document.getElementById('radio-station-notice-iframe').src = '" . esc_url( $accept_dismiss_url ) . "';
	}</script>" . "\n";

}

// --------------------------
// AJAX: Dismiss Launch Offer
// --------------------------
// 2.3.3.9: AJAX for free listing notice dismissal
add_action( 'wp_ajax_radio_station_launch_offer_dismiss', 'radio_station_launch_offer_dismiss' );
function radio_station_launch_offer_dismiss() {

	// --- bug out if no permissions ---
	if ( !current_user_can( 'manage_options' ) && !current_user_can( 'update_plugins' ) ) {
		exit;
	}

	// 2.5.13: added nonce check
	$nonce = sanitize_text_field( $_REQUEST['_wpnonce'] );
	$checknonce = wp_verify_nonce( $nonce, 'offer_dismiss' );
	if ( $checknonce ) {

		// --- get current user ID ---
		$user_id = get_current_user_id();

		// --- set option to dismissed ---
		$user_ids = get_option( 'radio_station_launch_offer_dismissed' );
		if ( !$user_ids || !is_array( $user_ids ) ) {
			$user_ids = array( $user_id );
		} elseif ( !in_array( $user_id, $user_ids ) ) {
			$user_ids[] = $user_id;
		}
		update_option( 'radio_station_launch_offer_dismissed', $user_ids );

		// --- maybe set option for accepted ---
		if ( isset( $_REQUEST['accept'] ) && ( '1' === sanitize_text_field( $_REQUEST['accepted'] ) ) ) {
			$user_ids = get_option( 'radio_station_launch_offer_accepted' );
			if ( !$user_ids || !is_array( $user_ids ) ) {
				$user_ids = array( $user_id );
			} elseif ( !in_array( $user_id, $user_ids ) ) {
				$user_ids[] = $user_id;
			}
			update_option( 'radio_station_launch_offer_accepted', $user_ids );
		}

		// --- hide the announcement in parent frame ---
		echo "<script>parent.document.getElementById('radio-station-launch-offer-notice').style.display = 'none';</script>" . "\n";
	}

	exit;
}

// -----------------------------------
// Plugin Takeover Announcement Notice
// -----------------------------------
// 2.2.2: added plugin announcement notice
add_action( 'admin_notices', 'radio_station_announcement_notice' );
function radio_station_announcement_notice() {

	if ( !current_user_can( 'manage_options' ) && !current_user_can( 'update_plugins' ) ) {
		return;
	}

	// --- bug out if already dismissed ---
	if ( get_option( 'radio_station_announcement_dismissed' ) ) {
		return;
	}

	// --- bug out on certain plugin pages ---
	// 2.2.8: remove strict in_array checking
	$pages = array( 'radio-station', 'radio-station-docs' );
	if ( isset( $_REQUEST['page'] ) && in_array( sanitize_text_field( $_REQUEST['page'] ), $pages ) ) {
		return;
	}

	// --- display plugin announcement ---
	echo '<div id="radio-station-announcement-notice" class="notice notice-info" style="position:relative;">';
		radio_station_announcement_content();
	echo '</div>';

	// --- notice dismissal frame (once) ---
	radio_station_admin_notice_iframe();

}

// ------------------------------------
// Plugin Takeover Announcement Content
// ------------------------------------
// 2.2.2: added simple patreon supporter blurb
function radio_station_announcement_content( $dismissable = true ) {

	echo '<ul style="list-style:none;">' . "\n";

		// --- plugin image ---
		$plugin_image = plugins_url( 'images/radio-station.png', RADIO_STATION_FILE );
		echo '<li style="display:inline-block; vertical-align:middle;">' . "\n";
			echo '<img src="' . esc_url( $plugin_image ) . '" height="100" width="100">' . "\n";
		echo '</li>' . "\n";

		// --- takeover announcement ---
		echo '<li style="display:inline-block; vertical-align:middle; margin-left:40px; font-size:16px; line-height:24px;">' . "\n";
			echo '<b style="font-size:17px;">' . esc_html( __( 'Help support us to make improvements, modifications and introduce new features!', 'radio-station' ) ) . '</b><br>' . "\n";
			echo esc_html( __( 'With over a thousand radio station users thanks to the original plugin author Nikki Blight', 'radio-station' ) ) . ', <br>' . "\n";
			echo esc_html( __( 'since June 2019', 'radio-station' ) ) . ', ' . "\n";
			echo '<b>' . esc_html( __( 'Radio Station', 'radio-station' ) ) . '</b> ' . "\n";
			echo esc_html( __( ' plugin development has been actively taken over by', 'radio-station' ) ) . "\n";
			echo ' <a href="' . esc_url( RADIO_STATION_NETMIX_DIR ) . '" target="_blank">Netmix</a>.<br>' . "\n";
			// 2.3.3.9: add updated text after 2000 user mileston
			echo esc_html( __( 'And due to our continued efforts we now have a community of over two thousand active stations!', 'radio-station' ) ) . '<br>' . "\n";
			echo esc_html( __( 'We invite you to', 'radio-station' ) ) . "\n";
			echo ' <a href="' . esc_url( RADIO_STATION_PATREON ) . '" target="_blank">' . "\n";
				echo esc_html( __( 'Become a Radio Station Patreon Supporter', 'radio-station' ) ) . "\n";
			echo '</a> ' . esc_html( __( 'to make it better for everyone', 'radio-station' ) ) . '!' . "\n";
		echo '</li>' . "\n";
		echo '<li style="display:inline-block; text-align:center; vertical-align:middle; margin-left:40px;">' . "\n";

			$button = radio_station_patreon_button( 'radiostation' );
			// 2.5.0: added wp_kses to button output
			$allowed = radio_station_allowed_html( 'button', 'patreon' );
			echo wp_kses( $button, $allowed );

			// 2.2.7: added WordPress.Org star rating link
			// 2.3.0: only show for dismissable notice
			if ( $dismissable ) {
				echo '<br><br><span style="color:#FC5;" class="dashicons dashicons-star-filled"></span> ' . "\n";
				echo '<a class="notice-link" href="https://wordpress.org/support/plugin/radio-station/reviews/#new-post" target="_blank">' . "\n";
					echo esc_html( __( 'Rate on WordPress.Org', 'radio-station' ) ) . "\n";
				echo '</a>' . "\n";
			}
		echo '</li>' . "\n";
	echo '</ul>' . "\n";

	// --- dismiss notice icon ---
	if ( $dismissable ) {
		// 2.5.8: added nonce to dismissal URL
		$dismiss_url = admin_url( 'admin-ajax.php?action=radio_station_announcement_dismiss' );
		$dismiss_url = add_query_arg( 'nonce',  wp_create_nonce( 'radio_station_notice' ), $dismiss_url );
		echo '<div style="position:absolute; top:20px; right: 20px;">' . "\n";
			echo '<a href="' . esc_url( $dismiss_url ) . '" target="radio-station-notice-iframe" style="text-decoration:none;">' . "\n";
				echo '<span class="dashicons dashicons-dismiss" title="' . esc_html( __( 'Dismiss this Notice', 'radio-station' ) ) . '"></span>' . "\n";
			echo '</a>' . "\n";
		echo '</div>' . "\n";
	}

}

// -----------------------------------
// AJAX: Dismiss Takeover Announcement
// -----------------------------------
// 2.2.2: AJAX for takeover announcement notice dismissal
add_action( 'wp_ajax_radio_station_announcement_dismiss', 'radio_station_announcement_dismiss' );
function radio_station_announcement_dismiss() {
	if ( current_user_can( 'manage_options' ) || current_user_can( 'update_plugins' ) ) {
		
		// 2.5.8: added extra nonce check
		if ( !wp_verify_nonce( sanitize_text_field( $_REQUEST['nonce'] ), 'radio_station_notice' ) ) {
			exit;
		}

		// --- set option to dismissed ---
		update_option( 'radio_station_announcement_dismissed', true );

		// --- hide the announcement in parent frame ---
		echo "<script>parent.document.getElementById('radio-station-announcement-notice').style.display = 'none';</script>" . "\n";
	}
	exit;
}

// --------------------------
// Show Shift Conflict Notice
// --------------------------
add_action( 'admin_notices', 'radio_station_shift_conflict_notice' );
function radio_station_shift_conflict_notice() {

	if ( !current_user_can( 'edit_shows' ) ) {
		return;
	}

	// --- get show shifts ---
	// note: calling this will run the shift conflict checker
	$show_shifts = radio_station_get_show_shifts();

	// --- display any shift conflicts found ---
	$conflicts = get_option( 'radio_station_schedule_conflicts' );
	if ( $conflicts && is_array( $conflicts ) && ( count( $conflicts ) > 0 ) ) {

		echo '<div id="radio-station-conflicts" class="notice notice-error" style="position:relative;">' . "\n";

			echo '<ul style="list-style:none;">' . "\n";

				// 2.3.3.9: remove unnecessary left margin on first list item
				echo '<li style="display:inline-block; text-align:center; vertical-align:top;">' . "\n";
					echo '<b>' . esc_html( __( 'Radio Station', 'radio-station' ) ) . '</b><br>' . "\n";
					echo esc_html( __( 'has detected', 'radio-station' ) ) . '<br>' . "\n";
					echo esc_html( __( 'Schedule conflicts!', 'radio-station' ) ) . "\n";
				echo '</li>' . "\n";

				echo '<li style="display:inline-block; vertical-align:top; margin-left:40px;">' . "\n";
				echo '<b>' . esc_html( __( 'The following Shows have conflicting Shift times', 'radio-station' ) ) . ":</b><br>" . "\n";

					echo '<ul style="list-style:none; margin-top:5px;">' . "\n";
					$edit_link = add_query_arg( 'action', 'edit', admin_url( 'post.php' ) );
					foreach ( $conflicts as $show => $show_conflicts ) {
						foreach ( $show_conflicts as $conflict ) {
							if ( !$conflict['duplicate'] ) {
								echo '<li>';
								$show_edit_link = add_query_arg( 'post', $conflict['show'], $edit_link );
								$show_title = get_the_title( $conflict['show'] );
								echo '<a href="' . esc_url( $show_edit_link ) . '">' . esc_attr( $show_title ) . '</a>';
								if ( $conflict['disabled'] ) {
									$disabled = ' [disabled] ';
								} else {
									$disabled = '';
								}
								echo ' (' . esc_html( $disabled ) . esc_html( $conflict['day'] ) . ' ';
								echo esc_html( $conflict['start'] ) . ' - ' . esc_html( $conflict['end'] ) . ')';
								echo ' ' . esc_html( __( 'with', 'radio-station' ) ) . ' ';
								$show_edit_link = add_query_arg( 'post', $conflict['with_show'], $edit_link );
								$show_title = get_the_title( $conflict['with_show'] );
								echo '<a href="' . esc_url( $show_edit_link ) . '">' . esc_attr( $show_title ) . '</a>';
								if ( $conflict['with_disabled'] ) {
									$disabled = ' [disabled] ';
								} else {
									$disabled = '';
								}
								echo ' (' . esc_html( $disabled ) . esc_html( $conflict['with_day'] ) . ' ';
								echo esc_html( $conflict['with_start'] ) . ' - ' . esc_html( $conflict['with_end'] ) . ')';
								echo '</li>';
							}
						}
					}
					echo '</ul>';
				echo '</li>';

				// --- show list link ---
				$show_list_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
				echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-left:40px;">' . "\n";
					echo '<a class="button" style="margin-bottom:5px;" href="' . esc_url( $show_list_url ) . '">' . esc_html( __( 'Go to Show List', 'radio-station' ) ) . ' &rarr;</a><br>' . "\n";
					echo esc_html( __( 'Conflicts are highlighted', 'radio-station' ) ) . '<br>' . "\n";
					echo esc_html( __( 'in Show Shift column.', 'radio-station' ) ) . "\n";
				echo '</li>' . "\n";

				// --- undismissable error notice ---
				echo '<li style="display:inline-block; text-align:center; vertical-align:top; margin-left:40px;">' . "\n";
					echo esc_html( __( 'This notice will persist', 'radio-station' ) ) . '<br>' . "\n";
					echo esc_html( __( 'until conflicts are resolved.', 'radio-station' ) ) . "\n";
				echo '</li>' . "\n";

			echo '</ul>' . "\n";

		echo '</div>' . "\n";

	}
}

// -------------------------
// MailChimp Subscriber Form
// -------------------------
function radio_station_mailchimp_form() {

	// --- get current user email ---
	$current_user = wp_get_current_user();
	$user_email = $current_user->user_email;

	// --- bug out if already subscribed ---
	// 2.3.0: added to hide for existing subscribers
	// note: there is a typo in this option not worth fixing
	$subscribed = get_option( 'radio_station_subcribed' );
	if ( $subscribed && is_array( $subscribed ) && in_array( $user_email, $subscribed ) ) {
		return;
	}

	// --- enqueue MailChimp form styles ---
	// 2.3.0: prefix mailchimp CSS file
	// 2.3.0: fix to incorrect style handle
	$version = filemtime( RADIO_STATION_DIR . '/css/rs-mailchimp.css' );
	$url = plugins_url( 'css/rs-mailchimp.css', RADIO_STATION_FILE );
	wp_enqueue_style( 'rs-mailchimp', $url, array(), $version, 'all' );

	// --- set radio station plugin icon URL ---
	$icon = plugins_url( 'images/radio-station-icon.png', RADIO_STATION_FILE );

	// --- output MailChimp signup form ---
	?>

	<div id="mc_embed_signup">
		<form action="https://netmix.us8.list-manage.com/subscribe/post?u=c53a6feec82d81974edd00a95&amp;id=7130454f20" method="post" id="mc-embedded-subscribe-form" name="mc-embedded-subscribe-form" class="validate" target="_blank" novalidate>
			<div style="position: absolute; left: -5000px;" aria-hidden="true">
				<input type="text" name="b_c53a6feec82d81974edd00a95_7130454f20" tabindex="-1" value="">
			</div>
			<div id="mc_embed_signup_scroll">
				<div id="plugin-icon">
					<img src="<?php echo esc_url( $icon ); ?>" alt='<?php echo esc_html( __( 'Radio Station', 'radio-station' ) ); ?>'>
				</div>
				<label id="signup-label" for="mce-EMAIL"><?php echo esc_html( __( "Stay tuned! Subscribe to Radio Station's", 'radio-station' ) ); ?>
					<br>
					<?php echo esc_html( __( 'Plugin Updates and Announcements List', 'radio-station' ) ); ?></label>
				<input type="email" name="EMAIL" class="email" id="mce-EMAIL" value="<?php echo esc_html( $user_email ); ?>" placeholder="Your email address" required>
				<div class="subscribe">
					<input type="button" value="Subscribe" name="subscribe" id="mc-embedded-button" class="button">
					<!-- input type="submit" value="Subscribe" name="subscribe" id="mc-embedded-subscribe" class="button" -->
				</div>
			</div>
		</form>
	</div>

	<?php

	echo '<iframe id="mc-subscribe-record" src="javascript:void(0);" style="display:none;"></iframe>' . "\n";

	// --- AJAX subscription call ---
	// 2.3.0: added to record subscribers
	$recordurl = add_query_arg( 'action', 'radio_station_record_subscribe', admin_url( 'admin-ajax.php' ) );
	echo "<script>
	jQuery(document).ready(function() {
		jQuery('#mc-embedded-button').on('click', function(e) {
			email = document.getElementById('mce-EMAIL').value;
			url = '" . esc_url_raw( $recordurl ) . "&email='+encodeURIComponent(email);
			document.getElementById('mc-subscribe-record').src = url;
		});
	});</script>" . "\n";

}

// ----------------------
// AJAX: Record Subcriber
// ---------------------
// 2.3.0: added to record subscribers
add_action( 'wp_ajax_radio_station_record_subscribe', 'radio_station_record_subscribe' );
function radio_station_record_subscribe() {

	// note: there is a typo in this option not worth fixing
	$email = sanitize_email( $_GET['email'] );
	$subscribed = get_option( 'radio_station_subcribed' );
	if ( !$subscribed || !is_array( $subscribed ) ) {
		add_option( 'radio_station_subcribed', array( $email ) );
	} else {
		$subscribed[] = $email;
		update_option( 'radio_station_subcribed', $subscribed );
	}

	// --- submit form in parent window ---
	echo "<script>console.log('Subscription Recorded');";
	echo "parent.jQuery('#mc-embedded-subscribe-form').submit();</script>" . "\n";

	exit;
}

// -------------------
// AJAX: Clear Notices
// -------------------
// (for manual use in development testing)
// 2.3.3: fix to function prefix
add_action( 'wp_ajax_radio_station_clear_option', 'radio_station_clear_plugin_options' );
function radio_station_clear_plugin_options() {

	if ( !current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_GET['option'] ) ) {
		// 2.5.0: condensed logic and added sanitize_text_field
		$option = sanitize_text_field( $_GET['option'] );
		if ( 'subscribed' == $option ) {
			// note: there is a typo in this option not worth fixing
			delete_option( 'radio_station_subcribed' );
		} elseif ( 'notices' == $option ) {
			delete_option( 'radio_station_read_notices' );
		} elseif ( 'upgrades' == $option ) {
			delete_option( 'radio_station_read_upgrades' );
		} elseif ( 'announcement' == $option ) {
			delete_option( 'radio_station_announcement_dismissed' );
		} elseif ( 'listingoffer' == $option ) {
			// 2.3.1: added clearing of listing offer options
			delete_option( 'radio_station_listing_offer_dismissed' );
		} elseif ( 'offeraccepted' == $option ) {
			delete_option( 'radio_station_listing_offer_accepted' );
		}
	}

	exit;
}

