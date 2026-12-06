<?php

// Onboarding
// @since 2.7.0

// === Content Widget ===
// - Add Dashboard Widget
// - Dashboard Widget
// - Quicklinks Panel
// - Statistics Progress Panel
// - Settings Progress Panel
// - Progress Bar
// - Enqueue Onboarding Styles
// - Onboarding Styles
// - AJAX: Send Review Request
// === RSS Feed Widget ===
// - Add News Feed Widget
// - News Feed Widget
// - Feed Widget Output
// - Fetch Feed
// - Process RSS Feed
// - Feed Widget Styles


// --------------------
// Add Dashboard Widget
// --------------------
add_action( 'wp_dashboard_setup', 'radio_station_add_dashboard_widget', 0 );
function radio_station_add_dashboard_widget() {

	if ( isset( $_REQUEST['reset-dashboard-widgets'] ) && ( '1' == sanitize_text_field( wp_unslash( $_REQUEST['reset-dashboard-widgets'] ) ) ) ) {
		$current_user_id = get_current_user_id();
		delete_user_meta( $current_user_id, 'meta-box-order_dashboard' );
	}

	// --- add dashboard widget ---
	// wp_add_dashboard_widget( 'radio-station-stats', __( 'Radio Station', 'radio-station' ), 'radio_station_dashboard_widget' );
	$label = defined( 'RADIO_STATION_PRO_NAME' ) ? RADIO_STATION_PRO_NAME : __( 'Radio Station', 'radio-station' );
	add_meta_box(
		'radio-station-stats',
		$label,
		'radio_station_dashboard_widget',
		'dashboard',
		'normal',
		'high'
    );
	
	// --- move to top ---
	/* global $wp_meta_boxes;
    $widgets = $wp_meta_boxes['dashboard']['normal']['high'];
	$widget = array( 'radio-station-stats' => $widgets['radio-station-stats'] );
	unset( $widgets['radio-station-stats'] );
	$widgets = array_merge( $widget, $widgets );
	$wp_meta_boxes['dashboard']['normal']['high'] = $widgets; */

}

// ----------------
// Dashboard Widget
// ----------------
function radio_station_dashboard_widget() {
	radio_station_quicklinks_panel();
	radio_station_statistics_panel();
	radio_station_settings_panel();
}

// ----------------
// Quicklinks Panel
// ----------------
function radio_station_quicklinks_panel() {
	
	$pro = ( defined( 'RADIO_STATION_PRO_FILE' ) );
	$upgrade_url = radio_station_get_upgrade_url();
	$pro_title = __( 'Available in Pro version.', 'radio-station' );
	
	// --- quicklinks heading ---
	echo '<div class="progress-heading">' . esc_html( __( 'Quick Links', 'radio-station' ) ) . '</div>' . "\n";

	// --- quicklinks menu ---
	echo '<ul class="progress-list">' . "\n";

		// --- pro features ---
		$class_list = 'progress-list-item';
		if ( $pro ) {
			$schedule_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
		} else {
			$schedule_url = $upgrade_url;
			$class_list .= ' disabled';
		}

		// --- schedule editor ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-schedule dashicons dashicons-calendar"></span>' . "\n";
			echo '<a href="' . esc_url( $schedule_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}
			echo '>' . esc_html( __( 'Schedule', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		// --- settings page ---
		$settings_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-settings dashicons dashicons-admin-settings"></span>' . "\n";
			echo '<a href="' . esc_url( $settings_url ) . '"';
			if ( RADIO_STATION_SLUG == sanitize_text_field( $_REQUEST['page'] ) ) {
				echo ' onclick="radio_subpage(\'settings\'); return false;"';
			}
			echo '>' . esc_html( __( 'Settings', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";
		
		// --- quickstart ---
		$quickstart_url = add_query_arg( 'page', 'radio-station-docs', admin_url( 'admin.php' ) );
		$quickstart_url .= '#quickstart-guide';
		echo '<li class="progress-list-item">';
			echo '<span class="progress-icon progress-quickstart dashicons dashicons-superhero"></span>' . "\n";
			echo '<a href="' . esc_url( $quickstart_url ) . '"';
			if ( RADIO_STATION_SLUG == sanitize_text_field( $_REQUEST['page'] ) ) {
				echo ' onclick="radio_subpage(\'dashboard\'); radio_open_panel(\'\docs\'); radio_load_doc(\'index\'); return false;"';
			}
			echo '>' . esc_html( __( 'Quickstart', 'radio-station' ) ) . '</a>';
		echo '</li>' . "\n";
		
		// --- documentation ---
		$documentation_url = add_query_arg( 'page', 'radio-station-docs', admin_url( 'admin.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-docs dashicons dashicons-book"></span>' . "\n";
			echo '<a href="' . esc_url( $documentation_url ) . '">' . esc_html( __( 'Docs', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";
		
		// --- account ---
		if ( $pro ) {
			$account_url = add_query_arg( 'page', 'radio-station-account', admin_url( 'admin.php' ) );
			echo '<li class="progress-list-item">' . "\n";
				echo '<span class="progress-icon progress-account dashicons dashicons-admin-users"></span>' . "\n";
				echo '<a class="progress-quicklink" href="' . esc_url( $account_url ) . '">' . esc_html( __( 'Account', 'radio-station' ) ) . '</a>' . "\n";
			echo '</li>' . "\n";
		} /* else {
			$upgrade_url = radio_station_get_upgrade_url();
			$upgrade_url = add_query_arg( 'trial', 'true', $upgrade_url );
			echo '<li class="progress-list-item">' . "\n";
				echo '<span class="progress-icon progress-upgrade dashicons dashicons-upload"></span>' . "\n";
				echo '<a class="progress-quicklink" href="' . esc_url( $upgrade_url ) . '">' . esc_html( __( 'Free Trial', 'radio-station' ) ) . '</a>' . "\n";
			echo '</li>' . "\n";
		} */
	
	echo '</ul>' . "\n";

	// --- post types menu ---
	echo '<ul class="progress-list">' . "\n";
	
		// --- shows ---
		$shows_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-shows dashicons dashicons-format-audio"></span>' . "\n";
			echo '<a href="' . esc_url( $shows_url ) . '">' . esc_html( __( 'Shows', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";
		
		// --- specials ---
		$specials_url = add_query_arg( 'post_type', RADIO_STATION_OVERRIDE_SLUG, admin_url( 'edit.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-specials dashicons dashicons-clock"></span>' . "\n";
			echo '<a href="' . esc_url( $specials_url ) . '">' . esc_html( __( 'Specials', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";
		
		// --- playlists ---
		$playlist_url = add_query_arg( 'post_type', RADIO_STATION_PLAYLIST_SLUG, admin_url( 'edit.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-playlists dashicons dashicons-playlist-audio"></span>' . "\n";
			echo '<a href="' . esc_url( $playlist_url ) . '">' . esc_html( __( 'Playlists', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

	echo '</ul>' . "\n";

	// --- taxonomies menu ---
	echo '<ul class="progress-list">' . "\n";

		// --- genres ---
		$genres_url = add_query_arg( 'taxonomy', RADIO_STATION_GENRES_SLUG, admin_url( 'edit-tags.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-genres dashicons dashicons-media-audio"></span>' . "\n";
			echo '<a href="' . esc_url( $genres_url ) . '">' . esc_html( __( 'Genres', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		// --- languages ---
		$languages_url = add_query_arg( 'taxonomy', RADIO_STATION_LANGUAGES_SLUG, admin_url( 'edit-tags.php' ) );
		echo '<li class="progress-list-item">' . "\n";
			echo '<span class="progress-icon progress-languages dashicons dashicons-translation"></span>' . "\n";
			echo '<a href="' . esc_url( $languages_url ) . '">' . esc_html( __( 'Languages', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		$class_list = 'progress-list-item';
		if ( $pro ) {
			$topics_url = add_query_arg( 'taxonomy', RADIO_STATION_TOPICS_SLUG, admin_url( 'edit-tags.php' ) );
			$guests_url = add_query_arg( 'taxonomy', RADIO_STATION_GUESTS_SLUG, admin_url( 'edit-tags.php' ) );
		} else {
			$topics_url = $guests_url = $upgrade_url;
			$class_list .= ' disabled';
		}
		
		// --- episode topics ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-languages dashicons dashicons-translation"></span>' . "\n";
			echo '<a href="' . esc_url( $topics_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}
			echo '>' . esc_html( __( 'Topics', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		// --- episode guests ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-languages dashicons dashicons-translation"></span>' . "\n";
			echo '<a href="' . esc_url( $guests_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}
			echo '>' . esc_html( __( 'Guests', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";		

	echo '</ul>' . "\n";
	
	// --- post types menu ---
	echo '<ul class="progress-list">' . "\n";

		// --- pro features ---
		$class_list = 'progress-list-item';
		if ( $pro ) {
			$schedule_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
			$episodes_url = add_query_arg( 'post_type', RADIO_STATION_EPISODE_SLUG, admin_url( 'edit.php' ) );
			$hosts_url = add_query_arg( 'post_type', RADIO_STATION_HOST_SLUG, admin_url( 'edit.php' ) );
			$producers_url = add_query_arg( 'post_type', RADIO_STATION_PRODUCER_SLUG, admin_url( 'edit.php' ) );
		} else {
			$schedule_url = $episodes_url = $hosts_url = $producers_url = $upgrade_url;
			$class_list .= ' disabled';
		}

		// --- schedule editor ---
		/* echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-schedule dashicons dashicons-calendar"></span>' . "\n";
			echo '<a href="' . esc_url( $schedule_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '"';
			}
			echo '>' . esc_html( __( 'Schedule Editor', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n"; */

		// --- episodes ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-episodes dashicons dashicons-album"></span>' . "\n";
			echo '<a href="' . esc_url( $episodes_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}		
			echo '>' . esc_html( __( 'Episodes', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		// --- hosts ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-hosts dashicons dashicons-groups"></span>' . "\n";
			echo '<a href="' . esc_url( $hosts_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}
			echo '>' . esc_html( __( 'Hosts', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		// --- producers ---
		echo '<li class="' . esc_attr( $class_list ) . '">' . "\n";
			echo '<span class="progress-icon progress-producers dashicons dashicons-businessperson"></span>' . "\n";
			echo '<a href="' . esc_url( $producers_url ) . '"';
			if ( !$pro ) {
				echo ' target="_blank" title="' . esc_attr( $pro_title ) . '" onclick="alert(this.title); return false;"';
			}
			echo '>' . esc_html( __( 'Producers', 'radio-station' ) ) . '</a>' . "\n";
		echo '</li>' . "\n";

		if ( !$pro ) {
		
			// --- upgrade link ---
			echo '<li class="progress-list-item upgrade-list-item">' . "\n";
				echo '<span class="progress-icon progress-upgrade dashicons dashicons-unlock"></span>' . "\n";
				echo '<a class="progress-quicklink" href="' . esc_url( $upgrade_url ) . '" title="' . esc_attr( __( 'Upgrade to Radio Station PRO', 'radio-station' ) ) . '">' . esc_html( __( 'Upgrade', 'radio-station' ) ) . '</a>' . "\n";
			echo '</li>' . "\n";
		}

	echo '</ul>' . "\n";
}

// -------------------------
// Statistics Progress Panel
// -------------------------
function radio_station_statistics_panel() {

	global $wpdb;

	$pro = ( defined( 'RADIO_STATION_PRO_FILE' ) );

	// --- schedule progress ---
	$schedule_items = $schedule_notdone = $schedule_progress = 0;

	// --- content progress ---
	$content_items = $content_notdone = $content_progress = 0;

	// --- get show counts ---
	$show_count = $shift_count = $active_count = $publish_count = $draft_count = $active_show_count = 0;
	$shows_host_count = $genre_show_count = $language_show_count = 0;
	$query = "SELECT ID,post_status FROM " . $wpdb->prefix . "posts WHERE post_type = %s";
	$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_SHOW_SLUG ), ARRAY_A );
	if ( $results && is_array( $results ) && count( $results ) > 0 ) {
		$show_count = count( $results );
		foreach( $results as $result ) {
			
			// --- show counts ---
			$active = get_post_meta( $result['ID'], 'show_active', true );
			if ( 'on' == $active ) {
				$active_count++;
			}
			if ( 'publish' == $result['post_status'] ) {
				$publish_count++;
			}
			if ( 'draft' == $result['post_status'] ) {
				$draft_count++;
			}
			if ( ( 'on' == $active ) && ( 'publish' == $result['post_status'] ) ) {
				$active_show_count++;
			}
			
			// --- shift count ---
			$shifts = get_post_meta( $result['ID'], 'show_sched', true );
			if ( $shifts && is_array( $shifts ) && ( count( $shifts ) > 0 ) ) {
				foreach ( $shifts as $shift ) {
					if ( !isset( $shift['disabled'] ) || ( 'yes' != $shift['disabled'] ) ) {
						$shift_count++;
					}
				}
			}
			
			// --- show host count ---
			$hosts = get_post_meta( $result['ID'], 'show_user_list', true );
			// 2.7.2: added filter to double check users exist
			$hosts = apply_filters( 'radio_station_show_hosts', $hosts, $result['ID'] );

			if ( $hosts && is_array( $hosts ) && ( count( $hosts ) > 0 ) ) {
				$shows_host_count++;
			}
			
			// --- show genres count ---
			if ( has_term( '', RADIO_STATION_GENRES_SLUG, $result['ID'] ) ) {
				$genre_show_count++;
			}

			// --- show languages count ---
			if ( has_term( '', RADIO_STATION_LANGUAGES_SLUG, $result['ID'] ) ) {
				$language_show_count++;
			}
			
		}
	}
	
	// --- check for empty content ---
	$query = "SELECT ID FROM " . $wpdb->prefix . "posts WHERE post_type = %s AND post_status = 'publish' AND post_content = ''";
	$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_SHOW_SLUG ), ARRAY_A );
	if ( $results && is_array( $results ) && count( $results ) > 0 ) {
		$show_desc_empty = count( $results );
	} else {
		$show_desc_empty = 0;
	}
	
	// --- get override count ---
	$override_count = $specials_count = $override_desc_empty = 0;
	$query = "SELECT ID,post_status,post_content FROM " . $wpdb->prefix . "posts WHERE post_type = %s";
	$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_OVERRIDE_SLUG ), ARRAY_A );
	if ( $results && is_array( $results ) && count( $results ) > 0 ) {
		foreach ( $results as $result ) {
			if ( 'publish' == $result['post_status'] ) {

				$override_count++;
				
				// TODO: check for post content ?
				$linked_fields = get_post_meta( $result['ID'], 'linked_show_fields', true );
				if ( !isset( $linked_fields['show_content'] ) || !$linked_fields['show_content'] ) {
					if ( '' == $result['post_content'] ) {
						$override_desc_empty++;
					}
				}

				// --- single overrides ---
				$overrides = get_post_meta( $result['ID'], 'show_override_sched', true );
				if ( $overrides && is_array( $overrides ) ) {
					foreach ( $overrides as $override ) {
						if ( !isset( $override['disabled'] ) || ( 'yes' != $override['disabled'] ) ) {
							$specials_count++;
						}
					}
				}
				// --- recurring overrides ---
				$recurring_overrides = get_post_meta( $result['ID'], 'show_recurring_sched', true );
				if ( $recurring_overrides && is_array( $recurring_overrides ) ) {
					foreach ( $recurring_overrides as $override ) {
						if ( !isset( $override['disabled'] ) || ( 'yes' != $override['disabled'] ) ) {
							$specials_count++;
						}
					}
				}
			}
		}
	}

	// --- get playlist count ---
	$playlist_count = $playlist_show_count = 0;
	$playlist_show_ids = array();
	$query = "SELECT ID FROM " . $wpdb->prefix . "posts WHERE post_type = %s AND post_status = 'publish'";
	$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_PLAYLIST_SLUG ), ARRAY_A );
	if ( $results && is_array( $results ) && count( $results ) > 0 ) {
		foreach ( $results as $result ) {
			$playlist_show_id = get_post_meta( $result['ID'], 'playlist_show_id', true );
			if ( $playlist_show_id && !in_array( $playlist_show_id, $playlist_show_ids ) ) {
				$playlist_show_count++;
			}
		}
	}
	$playlist_show_count = count( $playlist_show_ids );

	// --- get_users with host role for host count ---
	$hosts = get_users( array( 'role__in' => array( 'dj' ) ) );
	$host_count = count( $hosts );
	$producers = get_users( array( 'role__in' => array( 'producer' ) ) );
	$producer_count = count( $producers );
	
	// --- get term counts ---
	$genre_count = wp_count_terms( array( 'taxonomy' => RADIO_STATION_GENRES_SLUG, 'hide_empty' => false ) );
	$language_count = wp_count_terms( array( 'taxonomy' => RADIO_STATION_LANGUAGES_SLUG, 'hide_empty' => false ) );

	// --- get episode counts ---
	$episode_count = $episode_show_count = $episode_playlist_count = 0;
	$episode_show_ids = $episode_playlist_ids = array();
	if ( defined( 'RADIO_STATION_EPISODE_SLUG' ) ) {
		$query = "SELECT ID FROM " . $wpdb->prefix . "posts WHERE post_type = %s";
		$results = $wpdb->get_results( $wpdb->prepare( $query, RADIO_STATION_EPISODE_SLUG ), ARRAY_A );
		if ( $results && is_array( $results ) && ( count( $results ) > 0 ) ) {
			$episode_count = count( $results );
			foreach ( $results as $result ) {
				$episode_show_id = get_post_meta( $result['ID'], 'episode_show_id', true );
				if ( !in_array( $episode_show_id, $episode_show_ids ) ) {
					$episode_show_ids[] = $episode_show_id;
				}
				$episode_playlist_id = get_post_meta( $result['ID'], 'episode_playlist', true );
				if ( $episode_playlist_id && !in_array( $episode_playlist_id, $episode_playlist_ids ) ) {
					$episode_playlist_ids[] = $episode_playlist_id;
				}
			}
		}
		$episode_show_count = count( $episode_show_ids );
		$episode_playlist_count = count( $episode_playlist_ids );
	}

	// --- open table ---
	echo '<table class="progress-table rs-content-card">' . "\n";

		// --- Schedule percentage line  ---
		$schedule_percent = $total_times = 0;
		$schedule = radio_station_get_current_schedule();
		if ( $schedule && is_array( $schedule ) && ( count( $schedule ) > 0 ) ) {
			// print_r( $schedule );
			foreach ( $schedule as $day => $shifts ) {
				foreach ( $shifts as $time => $shift ) {
					$start_time = strtotime( $shift['date'] . ' ' . $shift['start'] );
					$end_time = strtotime( $shift['date'] . ' ' . $shift['end'] );
					// 2.7.3: fix for 24 hour shifts #565
					if ( $start_time >= $end_time ) {
						$end_time = $end_time + 86400;
					}
					$shift_length = $end_time - $start_time;
					// echo $shift['start'] . ' - ' . $shift['end'] . ' - ' . $start_time . ' - ' . $end_time . ' - ';
					// echo $shift_length . '<br>';
					$total_times = $total_times + $shift_length;
				}
			}
			$week_in_seconds = 86400 * 7;
			// echo 'TOTAL:' . $total_times . ' of ' . $week_in_seconds . '<br>';
			$schedule_percent = round( ( $total_times / $week_in_seconds ), 2, PHP_ROUND_HALF_DOWN ) * 100;
		}

		if ( ( 0 == $shift_count ) || ( 0 == $schedule_percent ) ) {
			$icon_class = 'progress-cross dashicons-dismiss';
		} elseif ( 100 == $schedule_percent ) {
			$icon_class = 'progress-tick dashicons-yes-alt';
		} else {
			$icon_class = 'progress-alert dashicons-warning';
		}

		// --- Schedule heading ---
		echo '<tr><td colspan="3">' . "\n";
			echo '<div class="progress-heading">' . esc_html( __( 'Station Schedule', 'radio-station' ) ) . '</div>' . "\n";
		echo '</td></tr>' . "\n";

		// --- shift conflicts line ---
		$conflict_percent = 0;
		
		/* $conflicts = radio_station_check_shifts();
		echo 'Conflicts: ' . print_r( $conflicts, true ) . '<br>';
		
		// TODO: check for shift conflicts and convert to %
		$schedule_percent = $schedule_percent - $conflict_percent;

		echo '<div class="progress-line">' . "\n";
		echo '</div>' . "\n"; */

		// --- schedule progress bar ---
		echo '<tr><td colspan="3">' . "\n";
			radio_station_progress_bar( $schedule_percent, $conflict_percent );
		echo '</td></tr>' . "\n";

		// --- schedule line ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $shift_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shifts', 'radio-station' ) ) . '</b> ' . esc_html( __( 'and', 'radio-station' ) );

				echo ' <span style="progress-count">' . esc_html( $specials_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Specials', 'radio-station' ) ) . '</b>';

				// --- coverage percentage ---
				echo ' ' . esc_html( __( 'with', 'radio-station' ) );
				echo ' ' . esc_html( $schedule_percent ) . '% ' . esc_html( __( 'Schedule coverage', 'radio-station' ) );
				echo '.' . "\n";

			echo '</td>' . "\n";

			// --- schedule editor ---
			echo '<td>' . "\n";
				if ( $pro ) {
					$schedule_url = add_query_arg( 'page', 'radio-schedule', admin_url( 'admin.php' ) );
					$schedule_title = __( 'Visual Schedule Editor', 'radio-station' );
					$schedule_text = __( 'Schedule', 'radio-station' );
				} else {
					$schedule_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
					$schedule_title = __( 'Edit Shows', 'radio-station' );
					$schedule_text = __( 'Shows', 'radio-station' );
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $schedule_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-add dashicons dashicons-calendar"></div>' . "\n";
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $schedule_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( $schedule_title ) . '">' . esc_html( $schedule_text ) . '</div>' . "\n";
				echo '</a>' . "\n";
			echo '</td>' . "\n";
				
		echo '</tr>' . "\n";
	echo '</table>' . "\n";
	
	echo '<table class="progress-table rs-content-card">' . "\n";

		// --- Content heading ---
		echo '<tr><td colspan="3">' . "\n";
			echo '<div class="progress-heading">' . esc_html( __( 'Station Content', 'radio-station' ) ) . '</div>' . "\n";
		echo '</td></tr>' . "\n";

		// $content_items++;
		$content_lines = array( 'show', 'description', 'host', 'genre', 'playlist' );
		$content_items = count( $content_lines );
		
		$icon_class = array();
		// $active_percent = round( ( $active_count / $show_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
		// $publish_percent = round( ( $publish_count / $show_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
		$active_publish_percent = ( 0 == $publish_count ) ? 0 : round( ( $active_count / $publish_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;

		// --- check show percentages ---
		if ( 0 == $show_count ) {
			$icon_class['show'] = 'progress-cross dashicons-dismiss';
			$content_notdone++;
		} elseif ( 100 == $active_publish_percent ) {
			$icon_class['show'] = 'progress-tick dashicons-yes-alt';
			$content_progress++;
		} else {
			$icon_class['show'] = 'progress-alert dashicons-warning';
			$content_progress = $content_progress + ( $active_publish_percent / 100 );
		}

		// --- check shows and override description percentage ---
		if ( ( 0 == $show_desc_empty ) && ( 0 == $override_desc_empty ) ) {
			$desc_percent = 100;
		} else {
			$empty_count = $show_desc_empty + $override_desc_empty;
			$total_count = $show_count + $override_count;
			$empty_desc_percent = round( ( $empty_count / $total_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
			$desc_percent = 100 - $empty_desc_percent;
		}
		if ( 0 == $show_count ) {
			$icon_class['description'] = 'progress-cross dashicons-dismiss';
			$content_notdone++;
		} elseif ( 100 == $desc_percent ) {
			$icon_class['description'] = 'progress-tick dashicons-yes-alt';
			$content_progress++;
		} else {
			$icon_class['description'] = 'progress-alert dashicons-warning';
			$content_progress = $content_progress + ( $desc_percent / 100 );
		}

		// --- calculate host percntage ---
		$host_percent = ( 0 == $show_count ) ? 0 : round( ( $shows_host_count / $show_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
		if ( ( 0 == $host_count ) || ( 0 == $host_percent ) ) {
			$icon_class['host'] = 'progress-cross dashicons-dismiss';
			$content_notdone++;
		} elseif ( 100 == $host_percent ) {
			$icon_class['host'] = 'progress-tick dashicons-yes-alt';
			$content_progress++;
		} else {
			$icon_class['host'] = 'progress-alert dashicons-warning';
			$content_progress = $content_progress + ( $host_percent / 100 );
		}

		// --- calculate genre percentage ---
		$genre_percent = ( 0 == $show_count ) ? 0 : round( ( $genre_show_count / $show_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
		if ( ( 0 == $genre_count ) || ( 0 == $genre_percent ) ) {
			$icon_class['genre'] = 'progress-cross dashicons-dismiss';
			$content_notdone++;
		} elseif ( 100 == $genre_percent ) {
			$icon_class['genre'] = 'progress-tick dashicons-yes-alt';
			$content_progress++;
		} else {
			$icon_class['genre'] = 'progress-alert dashicons-warning';
			$content_progress = $content_progress + ( $genre_percent / 100 );
		}

		// --- calculate playlist percentages ---
		if ( 0 == $playlist_count ) {
			$icon_class['playlist'] = 'progress-alert dashicons-warning';
			$content_progress = $content_progress + 0.5;
		} else {
			$icon_class['playlist'] = 'progress-tick dashicons-yes-alt';
			$content_progress++;
		}

		// --- content progress bar ---
		echo '<tr><td colspan="3">' . "\n";
			$progress_percent = round( ( $content_progress / $content_items ), 2, PHP_ROUND_HALF_DOWN ) * 100;
			$undone_percent = round( ( $content_notdone / $content_items ), 2, PHP_ROUND_HALF_DOWN ) * 100;
			radio_station_progress_bar( $progress_percent, $undone_percent );
		echo '</td></tr>' . "\n";

		// --- Shows ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['show'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $publish_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b>';

				// --- show draft count ---
				$drafts_link = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
				$drafts_link = add_query_arg( 'post_status', 'draft', $drafts_link );
				if ( $draft_count > 0 ) {
					echo ' (' . esc_html( __( 'and', 'radio-station' ) ) . ' ';
					echo '<a href="' . esc_url( $drafts_link ) . '">';
						echo esc_html( $draft_count ) . ' ' . esc_html( __( 'Drafts', 'radio-station' ) );
					echo '</a>) ';
				}
				
				// --- show active percentage ---
				// TODO: filter show post link for inactive shows
				$inactive_link = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
				$inactive_link = add_query_arg( 'post_status', 'inactive', $inactive_link );
				echo ' ' . esc_html( __( 'with', 'radio-station' ) ) . ' ';
				if ( $active_publish_percent < 100 ) {
					echo '<a href="' . esc_url( $inactive_link ) . '">';
				}
				echo ' ' . esc_html( $active_publish_percent ) . '% ';
				echo esc_html( __( 'Active', 'radio-station' ) );
				if ( $active_publish_percent < 100 ) {
					echo '</a>';
				}
				echo '.' . "\n";
				
				/* if ( 0 == $show_desc_empty ) {
					$desc_percent = 100;
				} else {
					$empty_desc_percent = round( ( $show_desc_empty / $show_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;
					$desc_percent = 100 - $empty_desc_percent;
				}
				echo ' ' . esc_html( $desc_percent ) . '% ';
				// TODO: link to Show list - filtered by lack of description
				// $show_desc_url = admin_url( '' );
				// echo '<a href="' . esc_url( $show_desc_url ) . '">';
					echo '<b>' . esc_html( __( 'Description', 'radio-station' ) ) . '</b> ' . esc_html( __( 'coverage', 'radio-station' ) ) . '.';
				// echo '</a>'; */

			echo '</td>' . "\n";
			
			// --- add show icon ---
			echo '<td>' . "\n";
				$add_show_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'post-new.php' ) );
				echo '<a class="progress-icon-link" href="' . esc_url( $add_show_url ) . '">';
					echo '<span class="progress-icon progress-add dashicons dashicons-format-audio"></span>';
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $add_show_url ) . '">';
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Show', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>';
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Descriptions ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['description'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $show_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b>';
				if ( $override_count > 0 ) {
					echo ' ' . esc_html( __( 'and', 'radio-station' ) ) . ' ';
					echo '<span style="progress-count">' . esc_html( $override_count ) . '</span>';
					echo ' <b>' . esc_html( __( 'Specials', 'radio-station' ) ) . '</b>';
				}

				echo ' ' . esc_html( __( 'with',' radio-station' ) ) . ' ';
				echo ' ' . esc_html( $desc_percent ) . '% ';
				// TODO: link to Show list - filtered by lack of description
				$show_desc_url = admin_url( 'edit.php' );
				$show_desc_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, $show_desc_url );
				$show_desc_url = add_query_arg( 'description', 'empty', $show_desc_url );
				echo '<a href="' . esc_url( $show_desc_url ) . '">';
					echo '<b>' . esc_html( __( 'Description', 'radio-station' ) ) . '</b> ' . esc_html( __( 'coverage', 'radio-station' ) ) . '.';
				echo '</a>';

			echo '</td>' . "\n";
			
			// --- add override icon ---
			echo '<td>' . "\n";
				$add_override_url = add_query_arg( 'post_type', RADIO_STATION_OVERRIDE_SLUG, admin_url( 'post-new.php' ) );
				echo '<a class="progress-icon-link" href="' . esc_url( $add_override_url ) . '">';
					echo '<span class="progress-icon progress-add dashicons dashicons-clock"></span>';
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $add_override_url ) . '">';
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Special', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>';
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";
		
		// --- Hosts ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['host'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $host_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Hosts', 'radio-station' ) ) . '</b> ' . esc_html( __( 'assigned to', 'radio-station' ) );

				echo ' <span style="progress-count">' . esc_html( $active_show_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b> ' . esc_html( __( 'with', 'radio-station' ) );

				// --- show active percentage ---
				// TODO: link to shows list - without hosts filter
				echo ' ' . esc_html( $host_percent ) . '% ';
				if ( $host_percent < 100 ) {
					$show_host_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
					echo '<a href="' . esc_url( $show_host_url ) . '">';
				}
				echo '<b>' . esc_html( __( 'Host', 'radio-station' ) ) . '</b> ' . esc_html( __( 'coverage', 'radio-station' ) );
				if ( $host_percent < 100 ) {
					echo '</a>';
				}
				echo '.' . "\n";

			echo '</td>' . "\n";

			// --- add host icon ---
			echo '<td>' . "\n";
				$add_host_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'users.php' ) );
				if ( $pro ) {
					$add_host_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$add_host_url = add_query_arg( 'tab', 'roles', $add_host_url );
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $add_host_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-add dashicons dashicons-groups"></div>' . "\n";
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $add_host_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Host', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Genres ---
		// TODO: add check for station_genre setting ?
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['genre'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $genre_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Genres', 'radio-station' ) ) . '</b> ' . esc_html( __( 'assigned to', 'radio-station' ) );

				echo ' <span style="progress-count">' . esc_html( $active_show_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b> ' . esc_html( __( 'with', 'radio-station' ) );

				// --- show active percentage ---
				echo ' ' . esc_html( $genre_percent ) . '% ';
				if ( $genre_percent < 100 ) {
					// TODO: link to shows list - without genres filter
					$show_genres_url = add_query_arg( 'post_type', RADIO_STATION_SHOW_SLUG, admin_url( 'edit.php' ) );
					$show_genres_url = add_query_arg( 'genre', 'none', $show_genres_url );
					echo '<a href="' . esc_url( $show_genres_url ) . '">';
				}
				echo '<b>' . esc_html( __( 'Genre', 'radio-station' ) ) . '</b> ' . esc_html( __( 'coverage', 'radio-station' ) );
				if ( $genre_percent < 100 ) {
					echo '</a>';
				}
				echo '.' . "\n";

			echo '</td>' . "\n";

			// --- add genre icon ---
			echo '<td>' . "\n";
				$add_genre_url = add_query_arg( 'taxonomy', RADIO_STATION_GENRES_SLUG, admin_url( 'edit-tags.php' ) );
				echo '<a class="progress-icon-link" href="' . esc_url( $add_genre_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-add dashicons dashicons-media-audio"></div>' . "\n";
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $add_genre_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Genre', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Playlists ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['playlist'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- show count ---
				echo '<span style="progress-count">' . esc_html( $playlist_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Playlists', 'radio-station' ) ) . '</b> ' . esc_html( __( 'assigned to', 'radio-station' ) );

				echo ' <span style="progress-count">' . esc_html( $playlist_show_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b> ' . esc_html( __( 'and', 'radio-station' ) );

				echo ' <span style="progress-count">' . esc_html( $episode_playlist_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Episodes', 'radio-station' ) ) . '</b>.';

			echo '</td>' . "\n";

			// --- add playlist icon ---
			echo '<td>' . "\n";
				$add_playlist_url = add_query_arg( 'post_type', RADIO_STATION_PLAYLIST_SLUG, admin_url( 'post-new.php' ) );
				echo '<a class="progress-icon-link" href="' . esc_url( $add_playlist_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-add dashicons dashicons-playlist-audio"></div>' . "\n";
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $add_playlist_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Playlist', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Episodes ---
		// $content_items++;
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ';
			if ( 0 == $episode_count ) {
				echo 'progress-alert dashicons-warning';
				// $content_progress = $content_progress + 0.5;
			} else {
				echo 'progress-tick dashicons-yes-alt';
				// $content_progress++;
			}
			echo '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- episode count ---
				echo '<span style="progress-count">' . esc_html( $episode_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Episodes', 'radio-station' ) ) . '</b> ' . esc_html( __( 'published for', 'radio-station' ) );

				// --- episode show count ---
				echo ' <span style="progress-count">' . esc_html( $episode_show_count ) . '</span>';
				echo ' <b>' . esc_html( __( 'Shows', 'radio-station' ) ) . '</b>.';

			echo '</td>' . "\n";

			// --- add episode icon ---
			echo '<td>' . "\n";
			if ( $pro ) {

				$add_episode_url = add_query_arg( 'post_type', RADIO_STATION_EPISODE_SLUG, admin_url( 'post-new.php' ) );
				echo '<a class="progress-icon-link" href="' . esc_url( $add_episode_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-add dashicons dashicons-album"></div>' . "\n";
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $add_episode_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Add Episode', 'radio-station' ) ) . '">' . esc_html( __( 'Add', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";
			
			} else {
				// --- upgrade to Pro / feature link ---
				$upgrade_url = radio_station_get_upgrade_url();
				echo '<a class="progress-icon-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-upgrade dashicons dashicons-unlock"></div>' . "\n";
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Upgrade to Radio Station PRO', 'radio-station' ) ) . '">' . esc_html( __( 'Unlock', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";
			}
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

	// --- close table ---
	echo '</table>' . "\n";
	
}

// -----------------------
// Settings Progress Panel
// -----------------------
function radio_station_settings_panel() {
	
	global $current_screen;

	$context = ( 'dashboard' == $current_screen->base ) ? 'dashboard' : 'settings';
	$settings = radio_station_get_settings( false );
	$pro = ( defined( 'RADIO_STATION_PRO_FILE' ) );
	$icon_class = array();
	
	// --- settings progress ---
	$settings_items = $settings_notdone = $settings_progress = 0;
	$settings_lines = array( 'stream', 'player', 'schedule', 'station', 'archive' );
	$settings_items = count( $settings_lines );

	// --- stream setting ---
	if ( '' == $settings['streaming_url'] ) {
		$icon_class['stream'] = 'progress-cross dashicons-dismiss';
		$settings_notdone++;
	} elseif ( ( '' != $settings['streaming_url'] ) && ( '' != $settings['fallback_url'] ) ) {
		$icon_class['stream'] = 'progress-tick dashicons-yes-alt';
		$settings_progress++;
	} else {
		$icon_class['stream'] = 'progress-alert dashicons-warning';
		$settings_progress = $settings_progress + 0.5;
	}

	// --- player setting ---
	if ( !$pro ) {	
		$icon_class['player'] = 'progress-alert dashicons-warning';
		$settings_progress = $settings_progress + 0.5;
	} elseif ( 'off' == $settings['player_bar'] ) {
		$icon_class['player'] = 'progress-cross dashicons-dismiss';
		$settings_notdone++;
	} else {
		if ( 'yes' != $settings['player_bar_continuous'] ) {
			$icon_class['player'] = 'progress-alert dashicons-warning';
			$settings_progress = $settings_progress + 0.5;				
		} else {
			$icon_class['player'] = 'progress-tick dashicons-yes-alt';
			$settings_progress++;
		}
	}

	// --- schedule page setting ---
	if ( '' == $settings['schedule_page'] ) {
		$icon_class['schedule'] = 'progress-cross dashicons-dismiss';
		$settings_notdone++;
	} else {
		$icon_class['schedule'] = 'progress-tick dashicons-yes-alt';
		$settings_progress++;
	} // else {
	//	$icon_class['schedule'] = 'progress-alert dashicons-warning';
	//	$settings_progress = $settings_progress + 0.5;
	// }

	// --- station info ---
	// 2.7.3: add station_tagline and station_band
	$infos = array( 'station_title', 'station_tagline', 'station_image', 'station_frequency', 'station_band', 'station_location', 'station_phone', 'station_email' );
	$infos_count = count( $infos );
	$info_count = 0;
	foreach ( $infos as $info ) {
		if ( isset( $settings[$info] ) && ( '' != $settings[$info] ) ) {
			$info_count++;
		}
	}
	$info_percent = round( ( $info_count / $infos_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;

	// --- station info count ---
	if ( 100 == $info_percent ) {
		$icon_class['station'] = 'progress-tick dashicons-yes-alt';
		$settings_progress++;
	} elseif ( $info_percent > 49 ) {
		$icon_class['station'] = 'progress-alert dashicons-warning';
		$settings_progress = $settings_progress + 0.5;
	} else {
		$icon_class['station'] = 'progress-cross dashicons-dismiss';
		$settings_notdone++;
	}

	// --- archive pages ---
	$archives = array( 'show', 'override', 'playlist', 'genre', 'language' );
	$pro_archives = array( 'episode', 'team' );
	if ( $pro ) {
		$archives = array_merge( $archives, $pro_archives );
	}
	$archives_count = count( $archives );
	$archive_count = 0;
	foreach ( $archives as $archive ) {
		$key = $archive . '_archive_page';
		if ( '' != $settings[$key] ) {
			$archive_count++;
		}
	}
	$archive_percent = round( ( $archive_count / $archives_count ), 2, PHP_ROUND_HALF_DOWN ) * 100;

	// --- archive page count ---
	if ( 100 == $archive_percent ) {
		$icon_class['archive'] = 'progress-tick dashicons-yes-alt';
		$settings_progress++;
	} elseif ( $archive_percent > 49 ) {
		$icon_class['archive'] = 'progress-alert dashicons-warning';
		$settings_progress = $settings_progress + 0.5;
	} else {
		$icon_class['archive'] = 'progress-cross dashicons-dismiss';
		$settings_notdone++;
	}
	if ( !$pro ) {
		// - increment for team / episodes archive ---
		$settings_items++;
	}
	
	// --- settings progress table ---
	echo '<table class="progress-table rs-content-card">' . "\n";
	
		// --- settings checks ---
		echo '<tr><td colspan="3">' . "\n";
			echo '<div class="progress-heading">' . esc_html( __( 'Station Settings', 'radio-station' ) ) . '</div>' . "\n";
		echo '</td></tr>' . "\n";

		// --- settings progress bar ---
		echo '<tr><td colspan="3">' . "\n";
			$progress_percent = round( ( $settings_progress / $settings_items ), 2, PHP_ROUND_HALF_DOWN ) * 100;
			$undone_percent = round( ( $settings_notdone / $settings_items ), 2, PHP_ROUND_HALF_DOWN ) * 100;
			radio_station_progress_bar( $progress_percent, $undone_percent );
		echo '</td></tr>' . "\n";

		// --- Stream URLs ---
		$settings_tab = 'general';
		$settings_section = 'broadcast';

		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['stream'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- stream URL ---
				echo '<b>' . esc_html( __( 'Stream URL', 'radio-station' ) ) . '</b> ';
				if ( '' != $settings['streaming_url'] ) {
					echo esc_html( __( 'is set', 'radio-station' ) ) . '. ';
				} else {
					echo esc_html( __( 'not set', 'radio-station' ) ) . '. ';
				}

				// --- fallback URL ---
				echo ' <b>' . esc_html( __( 'Fallback stream URL', 'radio-station' ) ) . '</b> ';
				if ( '' != $settings['fallback_url'] ) {
					echo esc_html( __( 'is set', 'radio-station' ) ) . '. ';
				} else {
					echo esc_html( __( 'not set', 'radio-station' ) ) . '. ';
				}

			echo '</td>' . "\n";
					
			// --- fix setting icon ---
			echo '<td>' . "\n";
				if ( 'dashboard' == $context ) {
					$fix_setting_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$fix_setting_url = add_query_arg( 'tab', $settings_tab, $fix_setting_url );
					$fix_setting_url = add_query_arg( 'section', $settings_section, $fix_setting_url );
				} else {
					$fix_setting_url = 'javascript:void(0)';
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					echo '<span class="progress-icon progress-add dashicons dashicons-controls-volumeon"></span>';
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					if ( ( '' == $settings['streaming_url'] ) || ( '' == $settings['fallback_url'] ) ) {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Fix this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Fix', 'radio-station' ) ) . '</div>';
					} else {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Edit this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Edit', 'radio-station' ) ) . '</div>';
					}
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Player Bar ---
		// TODO: split player bar and continuous player
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['player'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- player bar ---
				if ( !$pro ) {
					echo '<b>' . esc_html( __( 'Player Bar', 'radio-station' ) ) . '</b> ';
					echo esc_html( __( 'with continuous playback available in Pro version.', 'radio-station' ) );
				} else {
				
					if ( 'top' == $settings['player_bar'] ) {
						echo esc_html( __( 'Header', 'radio-station' ) ) . ' ';
					} elseif ( 'bottom' == $settings['player_bar'] ) {
						echo esc_html( __( 'Footer', 'radio-station' ) ) . ' ';
					}
					echo '<b>' . esc_html( __( 'Player Bar', 'radio-station' ) ) . '</b> ';			
					if ( 'off' == $settings['player_bar'] ) {
						echo esc_html( __( 'not enabled', 'radio-station' ) ) . '. ';
					} else {
						echo esc_html( __( 'enabled', 'radio-station' ) ) . '. ';
					}

					// --- continuous playback ---
					echo '<b>' . esc_html( __( 'Continuous Playback', 'radio-station' ) ) . '</b> ';
					if ( 'yes' == $settings['player_bar_continuous'] ) {
						echo esc_html( __( 'enabled', 'radio-station' ) ) . '. ';
					} else {
						echo esc_html( __( 'disabled', 'radio-station' ) ) . '. ';
					}
				}

			echo '</td>' . "\n";
					
			// --- fix setting icon ---
			echo '<td>' . "\n";
			if ( !$pro ) {

				$upgrade_url = radio_station_get_upgrade_url();
				echo '<a class="progress-icon-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
					echo '<div class="progress-icon progress-upgrade dashicons dashicons-unlock"></div>' . "\n";
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
					echo '<div class="progress-label" title="' . esc_attr( __( 'Upgrade to Radio Station PRO', 'radio-station' ) ) . '">' . esc_html( __( 'Unlock', 'radio-station' ) ) . '</div>' . "\n";
				echo '</a>' . "\n";

			} else {

				$settings_tab = 'player';
				$settings_section = 'bar';
				if ( 'dashboard' == $context ) {
					$fix_setting_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$fix_setting_url = add_query_arg( 'tab', $settings_tab, $fix_setting_url );
					$fix_setting_url = add_query_arg( 'section', $settings_section, $fix_setting_url );
				} else {
					$fix_setting_url = 'javascript:void(0)';
				}

				echo '<a class="progress-icon-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					echo '<span class="progress-icon progress-add dashicons dashicons-controls-play"></span>';
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}				
				echo '>';
					if ( ( 'off' == $settings['player_bar'] ) || ( 'yes' != $settings['player_bar_continuous'] ) ) {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Fix this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Fix', 'radio-station' ) ) . '</div>';
					} else {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Edit this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Edit', 'radio-station' ) ) . '</div>';
					}
				echo '</a>' . "\n";
			}
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";
		
		// --- Schedule Page ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['schedule'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
			
				// --- stream URL ---
				echo ' <b>' . esc_html( __( 'Master Schedule Page', 'radio-station' ) ) . '</b> ';
				if ( '' != $settings['schedule_page'] ) {
					echo esc_html( __( 'is set', 'radio-station' ) ) . ' ';

					// --- automatic schedule display ---
					if ( 'yes' == $settings['schedule_auto'] ) {
						echo esc_html( __( 'to display automatically', 'radio-station' ) ) . '.';
					} else {
						// TODO: check for shortcode on schedule page ?
						echo esc_html( __( 'to manual display', 'radio-station' ) ) . '.';
					}
				} else {
					echo esc_html( __( 'not set', 'radio-station' ) ) . '.';
				}

			echo '</td>' . "\n";
					
			// --- fix setting icon ---
			echo '<td>' . "\n";
				$settings_tab = 'pages';
				$settings_section = 'schedule';
				if ( 'dashboard' == $context ) {
					$fix_setting_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$fix_setting_url = add_query_arg( 'tab', $settings_tab, $fix_setting_url );
					$fix_setting_url = add_query_arg( 'section', $settings_section, $fix_setting_url );
				} else {
					$fix_setting_url = 'javascript:void(0)';
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					echo '<span class="progress-icon progress-add dashicons dashicons-calendar-alt"></span>';
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					if ( '' == $settings['schedule_page'] ) {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Fix this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Fix', 'radio-station' ) ) . '</div>';
					} else {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Edit this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Edit', 'radio-station' ) ) . '</div>';
					}
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Station Info ---
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['station'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
				echo esc_html( $info_count ) . ' ' . esc_html( __( 'out of', 'radio-station' ) ) . ' ' . esc_html( $infos_count );
				echo ' ' . esc_html( __( 'Station information fields set', 'radio-station' ) ) . '. ';
			echo '</td>' . "\n";
					
			// --- fix setting icon ---
			echo '<td>' . "\n";
				$settings_tab = 'general';
				$settings_section = 'broadcast';
				if ( 'dashboard' == $context ) {
					$fix_setting_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$fix_setting_url = add_query_arg( 'tab', $settings_tab, $fix_setting_url );
					$fix_setting_url = add_query_arg( 'section', $settings_section, $fix_setting_url );
				} else {
					$fix_setting_url = 'javascript:void(0)';
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					echo '<span class="progress-icon progress-add dashicons dashicons-edit"></span>';
				echo '</a>';
				echo '<a class="progress-label-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}				
				echo '>';
					if ( 100 == $info_percent ) {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Edit these Settings', 'radio-station' ) ) . '">' . esc_html( __( 'Edit', 'radio-station' ) ) . '</div>';
					} else {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Fix this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Fix', 'radio-station' ) ) . '</div>';
					}
				echo '</a>';
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Archive Pages ---	
		echo '<tr class="progress-line">' . "\n";

			// --- progress icon ---
			echo '<td><div class="progress-icon dashicons ' . esc_attr( $icon_class['archive'] ) . '"></div></td>' . "\n";

			echo '<td class="progress-text">' . "\n";
				
				echo esc_html( $archive_count ) . ' ' . esc_html( __( 'out of', 'radio-station' ) ) . ' ' . esc_html( $archives_count );
				echo ' ' . esc_html( __( 'Archive pages set', 'radio-station' ) ) . '. ';
				echo esc_html( $archive_percent ) . '% ' . esc_html( __( 'Archive coverage', 'radio-station' ) ) . '.';

			echo '</td>' . "\n";
					
			// --- fix setting icon ---
			echo '<td>' . "\n";
				$settings_tab = 'archives';
				$settings_section = 'post-types';
				if ( 'dashboard' == $context ) {
					$fix_setting_url = add_query_arg( 'page', 'radio-station', admin_url( 'admin.php' ) );
					$fix_setting_url = add_query_arg( 'tab', $settings_tab, $fix_setting_url );
					$fix_setting_url = add_query_arg( 'section', $settings_section, $fix_setting_url );
				} else {
					$fix_setting_url = 'javascript:void(0)';
				}
				echo '<a class="progress-icon-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}
				echo '>';
					echo '<span class="progress-icon progress-add dashicons dashicons-playlist-audio"></span>';
				echo '</a>' . "\n";
				echo '<a class="progress-label-link" href="' . esc_url( $fix_setting_url ) . '"';
				if ( 'settings' == $context ) {
					echo ' onclick="radio_subpage(\'settings\'); jQuery(\'#' . esc_attr( $settings_tab ) . '-tab-button\').click();"';
				}				
				echo '>';
					if ( 100 == $archive_percent ) {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Edit these Settings', 'radio-station' ) ) . '">' . esc_html( __( 'Edit', 'radio-station' ) ) . '</div>' . "\n";
					} else {
						echo '<div class="progress-label" title="' . esc_attr( __( 'Fix this Setting', 'radio-station' ) ) . '">' . esc_html( __( 'Fix', 'radio-station' ) ) . '</div>' . "\n";
					}
				echo '</a>' . "\n";
			echo '</td>' . "\n";
			
		echo '</tr>' . "\n";

		// --- Pro Archives Pages ---
		if ( !$pro ) {
			
			echo '<tr class="progress-line">' . "\n";

				// --- progress icon ---
				echo '<td><div class="progress-icon dashicons progress-alert dashicons-warning"></div></td>' . "\n";

				echo '<td class="progress-text">' . "\n";
					echo esc_html( __( 'Episode and Team Archive pages available in Pro version.', 'radio-station' ) );
				echo '</td>' . "\n";
						
				// --- upgrade to Pro / feature link ---
				echo '<td>' . "\n";
					$upgrade_url = radio_station_get_upgrade_url();
					echo '<a class="progress-icon-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
						echo '<div class="progress-icon progress-upgrade dashicons dashicons-unlock"></div>' . "\n";
					echo '</a>' . "\n";
					echo '<a class="progress-label-link" href="' . esc_url( $upgrade_url ) . '">' . "\n";
						echo '<div class="progress-label" title="' . esc_attr( __( 'Upgrade to Radio Station PRO', 'radio-station' ) ) . '">' . esc_html( __( 'Unlock', 'radio-station' ) ) . '</div>' . "\n";
					echo '</a>' . "\n";
				echo '</td>' . "\n";
				
			echo '</tr>' . "\n";
		}

	echo '</table>' . "\n";
}


// ------------
// Progress Bar
// ------------
// function radio_station_progress_bar( $done, $undone, $items ) {
function radio_station_progress_bar( $progress_percent, $undone_percent ) {

	$remainder_percent = 100 - $progress_percent - $undone_percent;
	$bar_width = 395;
	$progress_px = round( ( $progress_percent / 100 * $bar_width ), 0, PHP_ROUND_HALF_DOWN );
	$undone_px = round( ( $undone_percent / 100 * $bar_width ), 0, PHP_ROUND_HALF_DOWN );
	$remainder_px = round( ( $remainder_percent / 100 * $bar_width ), 0, PHP_ROUND_HALF_DOWN );	

	echo '<table class="progress-bar" cellpadding="0" cellspacing="0" style="max-width: ' . esc_attr( $bar_width ) . 'px;">' . "\n";
		echo '<tr>' . "\n";
			echo '<td class="progress-bar-done" style="width:' . esc_attr( $progress_px ) . 'px;"></div>' . "\n";
			echo '<td class="progress-bar-remainder" style="width:' . esc_attr( $remainder_px ) . 'px;"></div>' . "\n";
			if ( $undone_percent > 0 ) {
				echo '<td class="progress-bar-undone" style="width:' . esc_attr( $undone_px ) . 'px;"></div>' . "\n";
			}
			echo '<td class="progress-bar-label">' . esc_html( $progress_percent ) . '%</td>' . "\n";
		echo '</tr>' . "\n";
	echo '</table>' . "\n";
}

// -------------------------
// Enqueue Onboarding Styles
// -------------------------
// 2.7.3: fix to admin_init hook so current screen available
add_action( 'current_screen', 'radio_station_enqueue_onboarding_styles' );
function radio_station_enqueue_onboarding_styles() {
	
	global $current_screen;
	// echo '<span style="display:none;">Current Screen ' . print_r( $current_screen, true ) . '</span>';
	
	// --- add onboarding styles ---
	if ( ( !is_null( $current_screen ) && ( 'dashboard' == $current_screen->base ) )
	  || ( isset( $_REQUEST['page'] ) && ( 'radio-content' == $_REQUEST['page'] ) )
	  || ( isset( $_REQUEST['page'] ) && ( 'radio-station' == $_REQUEST['page'] ) ) ) {
		radio_station_enqueue_style( 'admin' );
		$css = radio_station_onboarding_styles();
		radio_station_add_inline_style( 'rs-admin', $css );
	}
}

// -----------------
// Onboarding Styles
// -----------------
function radio_station_onboarding_styles() {

	$css = ".progress-table {width: 100%;}
	.rs-subpage .progress-table {padding:10px; max-width: 600px;}
	.rs-subpage .progress-heading {font-weight:bold; /* margin-bottom:15px !important; */}
	.rs-content-card .progress-heading {margin-bottom: 15px !important;}
	.progress-table td {vertical-align:top;}
	.progress-heading {font-size:17px !important; font-variant:small-caps; color: var(--rs-text-primary);
		margin:5px 0 0 0 !important; padding:0 0 3px 10px; max-width:500px; border-left: 3px solid var(--rs-brand);}
	.progress-list {margin-bottom:7px;}
	.progress-list-item {display:inline-block; margin-right:25px;}
	.progress-list-item:last-child {margin-right:0;}
	.progress-list-item a {text-decoration:none;}
	/* .progress-list-item a:hover {font-weight:bold;} */
	.progress-table td.progress-text {text-align:left; font-size:12px;}
	.progress-bar {width:96%; height:7px; margin-top:7px; margin-bottom:15px; padding:0;}
	.progress-bar-label {font-size:13px; font-weight:bold; margin-top:7px; text-indent:15px; line-height:7px;}
	/* .progress-bar, .progress-bar-done, .progress-bar-remainder, .progress-bar-label {display:inline-block; vertical-align:middle;} */
	.progress-bar-done {background-color:#bf003d; height:7px; border:1px solid #980031; border-right:0;}
	.progress-bar-remainder {background-color:#fdf0f4; height:7px; border:1px solid #f5c2cb;}
	.progress-bar-undone {background-color:#e8e8e8; height:7px; border:1px solid #CCC; border-left:0;}
	.progress-count {font-weight:bold; font-size:14px; background-color:#CCC; border-radius:10px;}
	.progress-icon {width:25px; height:25px; color:#B91245;}
	.progress-icon-link .progress-icon {font-size:16px; width:16px; height:16px; margin-top:-16px;}
	.progress-icon.progress-tick {color:#2e8540;}
	/* .progress-icon.progress-quickstart {color:#2e8540;} */
	.progress-icon.progress-cross {color:#bf003d;}
	.progress-icon.progress-alert {color:#b8630a;}
	/* .progress-icon.progress-add {color:#0077CC;} */
	/* .progress-icon.progress-settings {color:#B91245;} */
	/* .progress-icon.progress-docs {color:#CC7700;} */
	/* .progress-icon.progress-account {color:#AA00AA;} */
	.progress-icon.progress-upgrade, .progress-icon.progress-docs, .progress-icon.progress-shows, .progress-icon.progress-playlists {font-size:22px; width:22px;}
	.progress-icon, .progress-text, .progress-icon-link, .progress-label-link {display:inline-block; vertical-align:middle; line-height:25px;}
	.progress-icon-link {margin-left:2px; margin-top:2px;}
	.progress-label-link {margin-left:2px; margin-top:2px; width:50px; text-align:center;}
	.progress-text a, .progress-icon-link, .progress-label-link {text-decoration:none;}
	.progress-text a:hover, .progress-label-link:hover {text-decoration:underline;}
	.progress-label {font-size:11px; margin-top:-5px;}" . "\n";

	if ( isset( $_REQUEST['page'] ) && ( 'radio-content' == sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) ) {
		
		$css .= ".progress-table {max-width:550px;}
		.progress-heading {font-size:20px; margin-top:20px; margin-bottom:10px;}
		.progress-list-item {margin-right:10px;}
		/* .progress-list-item .progress-icon {font-size:30px; width:30px; height:30px;}
		.progress-list-item .progress-icon.progress-docs, .progress-list-item .progress-icon.progress-shows, .progress-list-item .progress-icon.progress-playlists {font-size:27px; width:27px;}  */
		.progress-text, .progress-label {font-size:13px;}" . "\n";
	}

	// --- settings page header ---
	$css .= ".plugin-settings-page-icon {height: 100px; width: auto;}
	.plugin-settings-page-version {float: right; margin: 5px 0;}
	.plugins-settings-page-subtitle {float: right; font-size: 12px; margin-bottom: 5px;}
	.plugin-settings-page-author a, .plugin-settings-page-author a:hover {color: var(--rs-brand);}
	.plugin-settings-page-links a, .plugin-settings-page-links a:hover {color: var(--rs-brand); font-size: 14px; padding: 0 7px;}" . "\n";

	// --- columns ---
	$css .= ".rs-column-left {max-width: 750px;}
	.rs-column-right {float: right; width: 400px; margin-right: 20px;}" . "\n";

	// --- quicklinks items ---
	$css .= ".rs-quicklinks {margin-bottom: 30px;}
	.rs-quicklinks .progress-list-item {padding: 3px 6px; background: var(--rs-white); border: 1px solid var(--rs-border); border-radius: var(--rs-radius-lg); box-shadow: var(--rs-shadow-sm); margin-right: 0;}
	.rs-quicklinks .progress-list-item.upgrade-list-item {background: #f5c2cb !important;}
	.rs-quicklinks .progress-list-item.upgrade-list-item a {color: #BF003D;}
	.rs-quicklinks .progress-list-item:hover {color: #bf003d; background: #fdf0f4; border-color: #f5c2cb;}
	.rs-quicklinks .progress-list-item a {color: #1d1d1d;}
	.rs-quicklinks .progress-list-item a:hover {color: #BF003D;}
	.rs-quicklinks .progress-list-item span.dashicons {font-size: 16px; width: 16px;}
	.rs-quicklinks .progress-list-item.disabled, .rs-quicklinks .progress-list-item.disabled:hover {background: #F0F0F0;}
	.rs-quicklinks .progress-list-item.disabled a, .rs-quicklinks .progress-list-item.disabled a:hover {color: #555;}
	.rs-quicklinks .progress-list-item.disabled span {opacity: 0.5;}
	" . "\n";

	return $css;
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
		$listing_status = array( 'status' => $status, 'featured' => $featured, 'time' => time() );
		update_option( 'rs_listing_status', $listing_status );
	}

	// --- callback with response result ---
	echo "<script>";
	if ( $success ) {
		if ( '' == $status ) {
			$status_text = __( 'Pending', 'radio-station' );
		} elseif ( '1' == $status ) {
			$status_text = __( 'Active', 'radio-station' );
		} elseif ( '0' == $status ) {
			$status_text = __( 'Inactive', 'radio-station' );
		}
		echo "parent.document.getElementById('netmix-listing-label').style.display = '';";
		echo "parent.document.getElementById('netmix-listing-status').innerHTML = '<b>" . esc_js( $status_text ) . "</b>';";
	}
	echo "alert('" . esc_js( $message ) . "');</script>" . "\n";

	exit;
}


// -----------------------
// === RSS Feed Widget ===
// -----------------------

// --------------------------
// Enqueue Feed Widget Styles
// --------------------------
add_action( 'current_screen', 'radio_station_enqueue_feed_styles', 11 );
function radio_station_enqueue_feed_styles() {
	
	global $current_screen;
	// echo '<span style="display:none;">Current Screen ' . print_r( $current_screen, true ) . '</span>';
	
	// --- add onboarding styles ---
	if ( ( !is_null( $current_screen ) && ( 'dashboard' == $current_screen->base ) )
	  || ( isset( $_REQUEST['page'] ) && ( 'radio-content' == $_REQUEST['page'] ) )
	  || ( isset( $_REQUEST['page'] ) && ( 'radio-station' == $_REQUEST['page'] ) ) ) {
		$css = radio_station_feed_styles();
		radio_station_add_inline_style( 'rs-admin', $css );
	}
}

// --------------------
// Add News Feed Widget
// --------------------
add_action( 'wp_dashboard_setup', 'radio_station_add_news_widget', 1 );
function radio_station_add_news_widget() {

	// --- add dashboard widget ---
	add_meta_box(
		'radio-station-feed',
		__( 'Radio Station News', 'radio-station' ),
		'radio_station_news_feed_widget',
		'dashboard',
		'side',
		'high'
    );
}

// ----------------
// News Feed Widget
// ----------------
// 2.7.3: add news feed widget
function radio_station_news_feed_widget() {

	$cats = array(
		'news-updates'	=> __( 'Updates', 'radio-station' ),
		'guides'		=> __( 'Guides', 'radio-station' ),
		'broadcasting'	=> __( 'Broadcasting', 'radio-station' ),
		'interviews'	=> __( 'Interviews', 'radio-station' ),
	);
	radio_station_feed_widget( $cats, 5, true );
}

// ------------------
// Feed Widget Output
// ------------------
function radio_station_feed_widget( $cats, $per_cat, $display_updates = false ) {

	// --- display updates available ---
	if ( $display_updates ) {
		// TODO: display available free/pro updates
		// radio_station_updates_available();
	}

	// --- load the news feed ---
	$base_url = RADIO_STATION_PRO_URL;
	$rss_url =  $base_url . 'feed/';
	$rss_url = add_query_arg( 'post_type', 'post', $rss_url );
	$rss_url = add_query_arg( 'posts_per_page', '100', $rss_url );
	if ( RADIO_STATION_DEBUG ) {
		echo '<span style="display: none;">Radio Station Feed URL: ' . esc_url( $rss_url ) . '</span>';
	}

	// --- maybe get feed transient ---
	if ( isset( $_REQUEST['rs-refresh-feed'] ) ) {
		$rss_feed = false;
		delete_transient( 'radio_station_feed' );
	} else {
		$rss_feed = get_transient( 'radio_station_feed' );
	}

	// --- fetch / process feed ---
	if ( !$rss_feed || !is_array( $rss_feed ) ) {
		
		// --- fetch the feed ---
		// $feed = fetch_feed( $rss_url );
		$feed = radio_station_fetch_feed( $rss_url );
		if ( $feed && !is_wp_error( $feed ) ) {
			$rss_feed = radio_station_process_feed_items( $feed );
			if ( RADIO_STATION_DEBUG ) {
				// echo '<span style="display: none;">Radio Station Feed: ' . print_r( $feed, true ) . '</span>';
				echo '<span style="display: none;">Radio Station Processed Feed Items: ' . print_r( $rss_feed, true ) . '</span>';
			}
			if ( $rss_feed ) {
				set_transient('radio_station_feed', $rss_feed, ( 24 * 60 * 60 ) );
			}
		} elseif ( RADIO_STATION_DEBUG ) {
			echo '<span style="display: none;">Feed Error: ' . print_r( $feed, true ) . '</span>'; 
		}
		
	}

	// --- output feed ---
	$now = time();
	if ( $rss_feed && is_array( $rss_feed ) ) {
		echo '<div id="radio-station-feed">';
		
			// --- output feed items ---
			if ( count( $rss_feed ) > 0 ) {
				
				// echo '<h4>' . esc_html( __( 'Radio Station Feed', 'radio-station' ) ) . '</h4>';

				$cat_items = array();
				foreach ( $cats as $cat => $label ) {
					foreach ( $rss_feed as $item ) {
						if ( in_array( $cat, $item['cats'] ) ) {
							if ( !isset( $cat_items[$cat] ) ) {
								$cat_items[$cat] = array();
							}
							$cat_items[$cat][] = $item;
						}
					}
				}
			
				foreach ( $cat_items as $cat => $items ) {
					$label = $cats[$cat];
					echo '<div class="radio-feed-button radio-feed-button-' . esc_attr( $cat );
					if ( 'news-updates' == $cat ) {
						echo ' active';
					}
					echo '" onclick="radio_feed_cat(\''. esc_js( $cat ) . '\');">' . esc_html( $label ) . '</div>';
				}
				foreach ( $cat_items as $cat => $items ) {				
					echo '<ul class="radio-feed-cat radio-feed-cat-' . esc_attr( $cat ) . '"';
					if ( 'news-updates' != $cat ) {
						echo ' style="display: none;"';
					}					
					echo '>' . "\n";
					
					$i = 0;
					foreach ( $items as $item ) {

						// --- check per-cat limit ---
						if  ( $i < $per_cat ) {

							// --- check item custom start/expiry ---
							$skip = false;
							if ( isset( $item['custom']['start'] ) && ( $item['custom']['start'] > $now ) ) {
								$skip = true;
							} elseif ( isset( $item['custom']['expires'] ) && ( $item['custom']['end'] < $now ) ) {
								$skip = true;
							}

							// --- output feed item ---
							if ( !$skip ) {
								echo '<li>';
									echo '<a href="' . esc_url( $item['permalink'] ) . '" target="_blank" title="Posted ' . esc_attr( $item['date'] ) . '" class="radio-feed-link">';
										echo esc_html( $item['title'] );
									echo '</a>';
								echo '</li>' . "\n";
								$i++;
							}
						}
					}
					echo '</ul>';
				}
				
			}

			// --- blog link ---
			$blog_url = $base_url . 'blog/';
			echo '<div class="radio-feed-more-link">&rarr; <a href="' . esc_url( $blog_url ) . '" class="radio-feed-link" target="_blank"> ';
				echo esc_html( __( 'Radio Station Blog', 'radio-station' ) );
			echo '</a></div>' . "\n";

		echo '</div>';
	}

	// --- category tab switcher script ---
	echo "<script>function radio_feed_cat(cat) {
		els = document.getElementsByClassName('radio-feed-button');
		for (i = 0; i < els.length; i++) {
			if (els[i].classList.contains('radio-feed-button-'+cat)) {els[i].classList.add('active');}
			else {els[i].classList.remove('active');}
		}
		/* document.getElementById('radio-feed-button-'+cat).classList.add('active'); */
		els = document.getElementsByClassName('radio-feed-cat');
		for (i = 0; i < els.length; i++) {
			if (els[i].classList.contains('radio-feed-cat-'+cat)) {els[i].style.display = 'block';}
			else {els[i].style.display = 'none';}
		}
		/* document.getElementById('radio-feed-cat-'+cat).style.display = ''; */
	}
	</script>" . "\n";
	
}

// ----------
// Fetch Feed
// ----------
function radio_station_fetch_feed( $rss_url ) {
	if ( !class_exists( 'SimplePie' ) ) {
		$simple_pie = ABSPATH . WPINC . '/SimplePie/autoloader.php';
		if ( !file_exists( $simple_pie ) ) {
			return false;
		}
		require_once( $simple_pie );
	}
	$feed = new SimplePie();
	$feed->set_feed_url( $rss_url );
	$feed->set_item_limit( 100 );
	$feed->set_curl_options( array(	CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 10 ) );
	$feed->init();
	
	return $feed;
}

// ----------------
// Process RSS Feed
// ----------------
function radio_station_process_feed_items( $rss ) {

	// --- get RSS items ---
	$rss_items = $rss->get_items();

	// --- convert to array ---
	$items = array();
	if ( count( $rss_items ) > 0 ) {

		if ( RADIO_STATION_DEBUG ) {
			echo '<span style="display: none;">Radio Station Feed Item Count: ' . count( $rss_items ) . '</span>';
		}

		foreach ( $rss_items as $item ) {

			// if ( RADIO_STATION_DEBUG ) {
				// echo '<span style="display: none;">Radio Station Feed Item: ' . print_r( $item, true ) . '</span>';
			// }
			
			// --- check for content ---
			$content = trim( $item->get_content() );
			$has_content = ( '' != $content ) ? '1' : '0';

			// --- get catogory terms ---
			$cats = $item->get_categories();
			$categories = array();
			foreach ( $cats as $cat ) {
				$categories[] = sanitize_title( $cat->get_label() );
			}

			// --- get custom field values ---
			$custom_fields = array();
			$custom_field_keys = array( 'starts', 'ends', 'banner_url', 'banner_link', 'content' );
			foreach ( $custom_field_keys as $custom_field_key ) {
				$custom_value = $item->get_item_tags( 'https://radiostation.pro/feed/', $custom_field_key );
				if ( $custom_value ) {
					$custom_fields[$custom_field_key] = $custom_value[0]['data'];
				}
			}

			// --- create unique ID ---
			$id = md5( $item->get_id() );

			// --- add item data ---
			$items[] = array(
				'id'        => $id,
				'title'		=> $item->get_title(),
				'permalink' => $item->get_permalink(),
				'content'   => $has_content,
				'date'		=> $item->get_date( 'j F Y | g:i a' ),
				'cats'		=> $categories,
				'custom'	=> $custom_fields,
			);
		}
	}

	// --- return items ---
	if ( count( $items ) > 0 ) {
		return $items;
	}
	return false;
}

// ------------------
// Feed Widget Styles
// ------------------
function radio_station_feed_styles() {

	$css = '.radio-feed-button {display: inline-block; cursor: pointer; margin-right: 20px; padding: 3px 7px;}
	.radio-feed-button.active {font-weight: bold; border-bottom: 2px solid #BF003d;}
	.radio-feed-cat {list-style: disc; padding-left: 20px; text-align: left;}
	.radio-feed-link {color: #bf003d; font-size: 12px;}
	.radio-feed-link {text-decoration: none;}
	.radio-feed-link:hover {color: #bf003d; text-decoration: underline !important;}
	.radio-feed-more-link {width: 100%; text-align: right; max-width: 450px;}
	' . "\n";
	
	return $css;
}

