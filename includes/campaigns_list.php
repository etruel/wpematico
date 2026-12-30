<?php
// don't load directly 
if (!defined('ABSPATH')) {
	header('Status: 403 Forbidden');
	header('HTTP/1.1 403 Forbidden');
	exit();
}

if (!class_exists('WPeMatico_Campaigns')) :

	class WPeMatico_Campaigns {

		public static function hooks() {
            // Global actions & filters (always loaded)
            add_filter('post_updated_messages', array(__CLASS__, 'wpematico_updated_messages'));
            add_action('admin_notices', array(__CLASS__, 'wpematico_debug_notice'));
            add_action('admin_notices', array(__CLASS__, 'overdue_schedule_notice'));
            add_action('admin_action_wpematico_copy_campaign', array(__CLASS__, 'wpematico_copy_campaign'));
            add_action('admin_action_wpematico_toggle_campaign', array(__CLASS__, 'wpematico_toggle_campaign'));
            add_action('admin_action_wpematico_reset_campaign', array(__CLASS__, 'wpematico_reset_campaign'));
            add_action('admin_action_wpematico_clear_campaign', array(__CLASS__, 'wpematico_clear_campaign'));
            add_action('admin_action_wpematico_delhash_campaign', array(__CLASS__, 'wpematico_delhash_campaign'));
            add_action('in_admin_header', array(__CLASS__, 'campaigns_list_help'));

            add_action('wp_ajax_manage_wpematico_save_bulk_edit', array(__CLASS__, 'manage_wpematico_save_bulk_edit'));
            add_action('wp_ajax_get_wpematico_categ_bulk_edit', array(__CLASS__, 'get_wpematico_categ_bulk_edit'));

            // Hooks specific to campaigns list view
            add_action('admin_init', array(__CLASS__, 'register_list_hooks'));
        }

        /**
         * Register hooks for the campaigns list screen only
         */
        public static function register_list_hooks() {
            global $pagenow;

            // Quick Edit saves through admin-ajax.php and core answers with the row
            // rendered again (wp_ajax_inline_save -> display_rows). That request is
            // not edit.php and carries no post_type in the query string, so without
            // this the row came back with none of our columns and, worse, without the
            // hidden campaign data the Quick Edit form reads: reopening it showed
            // empty values and saving would have stored them.
            if (self::is_inline_save_request()) {
                self::register_row_hooks();
                return;
            }

            // Only on edit.php for wpematico post type
            if ($pagenow !== 'edit.php' || empty($_GET['post_type']) || $_GET['post_type'] !== 'wpematico') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
                return;
            }

            // Bulk actions
            add_filter('bulk_actions-edit-wpematico', array(__CLASS__, 'bulk_actions'), 10, 1);
            add_filter('handle_bulk_actions-edit-wpematico', array(__CLASS__, 'bulk_action_handler'), 10, 3);

            // Columns & sorting
            self::register_row_hooks();
            add_filter('manage_edit-wpematico_sortable_columns', array(__CLASS__, 'sortable_columns'));
            add_action('pre_get_posts', array(__CLASS__, 'column_orderby'));

            // Filters & query
            add_action('restrict_manage_posts', array(__CLASS__, 'custom_filters'));
            add_action('pre_get_posts', array(__CLASS__, 'query_set_custom_filters'));

            // Views & dropdowns
            add_filter('views_edit-wpematico', array(__CLASS__, 'my_views_filter'));
            add_filter('disable_months_dropdown', array(__CLASS__, 'disable_list_filters'), 10, 2);
            add_filter('disable_categories_dropdown', array(__CLASS__, 'disable_list_filters'), 10, 2);

            // Styles and scripts
            add_action('admin_print_styles-edit.php', array(__CLASS__, 'list_admin_styles'));
            add_action('admin_print_scripts-edit.php', array(__CLASS__, 'list_admin_scripts'));

            // Quick & bulk edit
            add_action('quick_edit_custom_box', array(__CLASS__, 'wpematico_add_to_quick_edit_custom_box'), 10, 2);
            add_action('bulk_edit_custom_box', array(__CLASS__, 'wpematico_add_to_bulk_edit_custom_box'), 10, 2);

            // Run campaigns button
            add_action('restrict_manage_posts', array(__CLASS__, 'run_selected_campaigns'), 1, 2);
        }

        /**
         * Hooks that rendering one row of the campaigns list needs, on the list
         * screen and on the Quick Edit AJAX save, which renders the row again.
         */
        private static function register_row_hooks() {
            add_filter('manage_edit-wpematico_columns', array(__CLASS__, 'set_edit_wpematico_columns'));
            add_action('manage_wpematico_posts_custom_column', array(__CLASS__, 'custom_wpematico_column'), 10, 2);
            add_filter('post_row_actions', array(__CLASS__, 'wpematico_quick_actions'), 10, 2);
            add_filter('wp_kses_allowed_html', array(__CLASS__, 'custom_wpematico_kses_rules'), 10, 2);
            // Carries the campaign data of the row inside core's hidden inline div.
            add_filter('editable_slug', array(__CLASS__, 'inline_custom_fields'), 999, 1);
        }

        /**
         * Whether this request is core's Quick Edit save for a campaign.
         */
        private static function is_inline_save_request() {
            return wp_doing_ajax()
                && isset($_POST['action'], $_POST['post_type']) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
                && 'inline-save' === $_POST['action'] // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
                && 'wpematico' === $_POST['post_type']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
        }

		/**
		 * 
		 * @param type $actions
		 */
		public static function wpematico_debug_notice() {
			global $post_type, $current_screen;
			if ($post_type != 'wpematico')
				return;
			$danger_options = WPeMatico::get_danger_options();
			if ($danger_options['wpe_debug_logs_campaign']) {
				$class	 = 'notice notice-warning notice-alt';
				$message = esc_html__('WARNING! WPeMatico Debug mode has been activated at Tools->System Status->Danger Zone.', 'wpematico') . '<br />'
						. esc_html__('Be sure to deactivate it after your tests to avoid performance issues.', 'wpematico');
				printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), $message); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		/**
		 * Active campaigns whose scheduled run is long past: nothing is running them.
		 *
		 * Derived from the cronnextrun meta every run rewrites, so it needs no state of
		 * its own and costs one query, only on the campaigns list and the dashboard.
		 *
		 * @return void
		 */
		public static function overdue_schedule_notice() {
			$screen = get_current_screen();
			if (empty($screen) || !in_array($screen->id, array('edit-wpematico', 'toplevel_page_wpematico_dashboard'), true)) {
				return;
			}
			if (!current_user_can('manage_options')) {
				return;
			}

			global $wpdb, $cfg;
			$overdue = (int) $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API covers this query.
					"SELECT COUNT(*)
					 FROM {$wpdb->postmeta} nr
					 INNER JOIN {$wpdb->postmeta} act ON act.post_id = nr.post_id AND act.meta_key = 'activated' AND act.meta_value = '1'
					 INNER JOIN {$wpdb->posts} p ON p.ID = nr.post_id AND p.post_type = 'wpematico' AND p.post_status = 'publish'
					 WHERE nr.meta_key = 'cronnextrun' AND CAST(nr.meta_value AS UNSIGNED) > 0 AND CAST(nr.meta_value AS UNSIGNED) < %d",
					time() - 2 * DAY_IN_SECONDS
			));
			if (!$overdue) {
				return;
			}

			$settings = admin_url('admin.php?page=wpematico_settings#disabwpcron');
			$text     = sprintf(
					/* translators: %d: number of campaigns */
					_n('%d active campaign has been waiting for its scheduled run for more than two days.', '%d active campaigns have been waiting for their scheduled run for more than two days.', $overdue, 'wpematico'),
					$overdue
			);
			if (!empty($cfg['dontruncron'])) {
				$text .= ' ' . sprintf(
						/* translators: 1: the option's name, 2: the external cron address */
						__('%1$s is on, so campaigns run only when %2$s is called. If your server cron calls wp-cron.php instead, turn that option off.', 'wpematico'),
						'<a href="' . esc_url($settings) . '"><strong>' . esc_html__('Disable WPeMatico schedules', 'wpematico') . '</strong></a>',
						'<code>' . esc_html(admin_url('admin-post.php?action=wpematico_cron')) . '</code>'
				);
			} else {
				$text .= ' ' . esc_html__('Check that WordPress scheduled tasks (WP-Cron) run on this site: if DISABLE_WP_CRON is set, a server cron has to call wp-cron.php.', 'wpematico');
			}

			printf('<div class="notice notice-warning"><p>%s</p></div>', wp_kses_post($text));
		}

		/**
		 * Static function bulk_actions
		 * @access public
		 * @return $actions Array of all actions 
		 * @since 1.8.5
		 */
		public static function bulk_actions($actions) {

			$current_screen = get_current_screen();
			if (!empty($current_screen)) {
				if ($current_screen->id == 'edit-wpematico' && (!empty($_GET['post_status']) && $_GET['post_status'] == 'trash' )) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
					return $actions;
				}
			}

			$new_actions					= array();
			$new_actions['start_campaigns'] = __('Start campaigns', 'wpematico');
			$new_actions['stop_campaigns']	= __('Stop campaigns', 'wpematico');
			$actions						= array_merge($new_actions, $actions);

			return $actions;
		}

		/**
		 * Static function bulk_action_handler
		 * @access public
		 * @return $redirect_to String with the URL to redirect 
		 * @since 1.8.5
		 */
		public static function bulk_action_handler($redirect_to, $doaction, $post_ids) {

			switch ($doaction) {
				case 'start_campaigns':
					foreach ($post_ids as $post_id) {
						self::bulk_toggle_campaign($post_id, 'activate');
					}
					/* translators: %s Integer. Number of activated campaigns */
					WPeMatico::add_wp_notice(array('text' => sprintf(__('%s Campaigns activated', 'wpematico'), count($post_ids)), 'below-h2' => false));
					break;
				case 'stop_campaigns':
					foreach ($post_ids as $post_id) {
						self::bulk_toggle_campaign($post_id, 'deactivate');
					}
					/* translators: %s Integer. Number of deactivated campaigns */
					WPeMatico::add_wp_notice(array('text' => sprintf(__('%s Campaigns deactivated', 'wpematico'), count($post_ids)), 'below-h2' => false));
					break;
			}
			$redirect_to = add_query_arg('bulk_wpematico', count($post_ids), $redirect_to);
			return $redirect_to;
		}

		/**
		 * Static function bulk_stop_start_campaign
		 * @access public
		 * @return void
		 * @since 1.8.5
		 */
		public static function bulk_toggle_campaign($id, $action) {
			$campaign_data = WPeMatico::get_campaign($id);
			if ($action == 'activate') {
				if (empty($campaign_data['activated'])) {
					$campaign_data['activated'] = !$campaign_data['activated'];
					WPeMatico::update_campaign($id, $campaign_data);
				}
			} else {
				if (!empty($campaign_data['activated'])) {
					$campaign_data['activated'] = !$campaign_data['activated'];
					WPeMatico::update_campaign($id, $campaign_data);
				}
			}
		}

		public static function campaigns_list_help() {
			global $post_type, $current_screen;
			if ($post_type != 'wpematico')
				return;
			if ($current_screen->id == 'edit-wpematico')
				require( dirname(__FILE__) . '/campaigns_list_help.php' );
		}

		public static function custom_filters($options) {
			global $typenow, $wp_query, $current_user, $pagenow, $cfg;
			if ($pagenow == 'edit.php' && is_admin() && $typenow == 'wpematico') {

				$options = WPeMatico_Campaign_edit::campaign_type_options();
				$readonly = ( count($options) == 1 ) ? 'disabled' : '';
				$campaign_type = (isset($_GET['campaign_type']) && !empty($_GET['campaign_type']) ) ? sanitize_text_field(wp_unslash($_GET['campaign_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
				?>
				<div style="display: inline-block;">
					<?php // Not id="campaign_type": that is the id of the column header of the
					// table below, and of the campaign type select on the edit screen. ?>
					<select id="wpem_filter_campaign_type" name="campaign_type" style="display:inline-block; vertical-align:top;" <?php echo esc_attr($readonly); ?>>
						<option value="" <?php selected('', $campaign_type); ?>>
							<?php esc_html_e('Campaign Type', 'wpematico'); ?>
						</option>
						<?php foreach ($options as $key => $option) : ?>
							<option value="<?php echo esc_attr($option['value']); ?>" <?php selected($option['value'], $campaign_type); ?>>
								<?php echo esc_html($option['text']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
			}
		}

		// Show only posts and media related to logged in author
		public static function query_set_custom_filters($wp_query) {
			global $current_user, $pagenow, $typenow;
			if ($pagenow == 'edit.php' && is_admin() && $typenow == 'wpematico') {
				$campaign_type = (isset($_GET['campaign_type']) && !empty($_GET['campaign_type']) ) ? sanitize_text_field(wp_unslash($_GET['campaign_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.

				$filtering = false;
				if (!empty($campaign_type)) {
					$filtering	  = true;
					$meta_query[] = array(
						array(
							'key'	  => 'campaign_data',
							// Key and value together: campaign_data also holds a key named
							// "feed", which the bare serialized value matches in every campaign.
							'value'	  => serialize('campaign_type') . serialize($campaign_type),
							'compare' => 'LIKE'
						)
					);
				}
				if ($filtering) {
					$wp_query->set('meta_query', $meta_query);
//				add_filter('views_edit-wpsellerevents',  array(__CLASS__,'fix_post_counts'));				
				}
			}
		}

		public static function run_selected_campaigns($post_type, $which) {
			global $typenow, $post_type, $pagenow;
			if ($post_type != 'wpematico')
				return;
			// Don't show on trash page
			if (isset($_REQUEST['post_status']) && $_REQUEST['post_status'] == 'trash') // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
				return;
			// Don't show if current user is not allowed to edit other's posts for this post type
			if (empty($typenow))
				$typenow = $post_type;
			if (!current_user_can(get_post_type_object($typenow)->cap->edit_others_posts))
				return;

			?><div style="margin: 1px 5px 0 0; float: left; background-color: #EB9600; color: #fff; border-color: #b97600 #b97600 #b97600; box-shadow: 0 1px 0 #b97600; text-decoration: none; text-shadow: 0 -1px 1px #b97600,1px 0 1px #b97600,0 1px 1px #b97600,-1px 0 1px #b97600;" id="run_all" onclick="run_all();" class="button">
				<?php esc_html_e('Run Selected Campaigns', 'wpematico'); ?> <span style="line-height: 1.4em;" class="dashicons dashicons-controls-forward"></span>
			</div><?php
			//self::bulk_actions($which);
		}

		public static function disable_list_filters($disable, $post_type) {
			global $post_type;
			if ($post_type == 'wpematico')
				return true;
			else
				return $disable;
		}

		public static function my_views_filter($links) {
			global $post_type;
			if ($post_type != 'wpematico')
				return $links;
			$links['wpematico'] = __('Visit', 'wpematico') . ' <a href="http://www.wpematico.com" target="_Blank" class="wpelinks">www.wpematico.com<span class="dashicons dashicons-external"></span></a> ';
			$links['etruelcom'] = ' <a href="https://etruel.com" target="_Blank" class="wpelinks">AddOns Store<span class="dashicons dashicons-external"></span></a>';
			return $links;
		}

		public static function list_admin_styles() {
			global $post_type;
			if ($post_type != 'wpematico')
				return;
			wp_enqueue_style('campaigns-list', WPeMatico::$uri . 'assets/css/campaigns_list.css', array(), WPEMATICO_VERSION);
			wp_enqueue_style('wpematstyles', WPeMatico::$uri . 'assets/css/wpemat_styles.css', array('wffmodalpop'), WPEMATICO_VERSION);
		}

		public static function list_admin_scripts() {
			global $post_type;

			if ($post_type != 'wpematico')
				return;

			wp_enqueue_script('wpematico-Date.phpformats', WPeMatico::$uri . 'assets/js/Date.phpformats.js', array('jquery'), WPEMATICO_VERSION, true);
			wp_enqueue_script('wpematico-bulk-quick-edit', WPeMatico::$uri . 'assets/js/bulk_quick_edit.js', array('jquery', 'inline-edit-post'), WPEMATICO_VERSION, true);
			wp_enqueue_script('wpematico-wpe-hooks', WPeMatico::$uri . 'assets/js/wpe_hooks.js', array(), WPEMATICO_VERSION, true);
			wp_enqueue_script('wpematico-campaign-list', WPeMatico::$uri . 'assets/js/campaign_list.js', array('jquery'), WPEMATICO_VERSION, true);

			$wpematico_object = array(
				'date_format'					=> get_option('date_format') . ' ' . get_option('time_format'),
				'i18n_date_format'				=> date_i18n(get_option('date_format') . '-' . get_option('time_format')),
				'i18n_site_time'				=> __('Current time of the site', 'wpematico'),
				'wp_timezone_offset_seconds'	=> wp_timezone()->getOffset( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) ),
				'text_running_campaign'			=> __('Running Campaign...', 'wpematico'),
				'text_select_a_campaign_to_run' => __('Please select campaign(s) to Run.', 'wpematico'),
				'text_slug'						=> __('Slug', 'wpematico'),
				'text_password'					=> __('Password', 'wpematico'),
				'text_date'						=> __('Date', 'wpematico'),
				'run_now_list_nonce'			=> wp_create_nonce('wpematico-run-now-nonce'),
				'Notification_Hidding'			=> __('Hiding...', 'wpematico'),
				'Notification_Dismissed'		=> __('Dismissed', 'wpematico'),
				'campaigns_list_nonce'		=> wp_create_nonce('wpematico-campaigns-list-nonce'),
				// Read by the quick/bulk edit taxonomy readers (fetch_taxonomies, fetch_tags),
				// which Professional's bulk_quick_edit.js calls.
				'quick_edit_tax_nonce'		=> wp_create_nonce('wpematico-quick-edit-tax'),
			);
			wp_localize_script('wpematico-campaign-list', 'wpematico_object', $wpematico_object);
		}

		/**
		 * ***********ACCION COPIAR 
		 */
		public static function copy_duplicate_campaign($post, $status = '', $parent_id = '') {
			if ($post->post_type != 'wpematico')
				return;
			$prefix = "";
			$suffix = __("(Copy)", 'wpematico');
			if (!empty($prefix))
				$prefix .= " ";
			if (!empty($suffix))
				$suffix = " " . $suffix;
			$status = 'publish';

			$new_post = array(
				'menu_order'	 => $post->menu_order,
				'guid'			 => $post->guid,
				'comment_status' => $post->comment_status,
				'ping_status'	 => $post->ping_status,
				'pinged'		 => $post->pinged,
				'post_author'	 => @$post->author,
				'post_content'	 => $post->post_content,
				'post_excerpt'	 => $post->post_excerpt,
				'post_mime_type' => $post->post_mime_type,
				'post_parent'	 => $post->post_parent,
				'post_password'	 => $post->post_password,
				'post_status'	 => $status,
				'post_title'	 => $prefix . $post->post_title . $suffix,
				'post_type'		 => $post->post_type,
				'to_ping'		 => $post->to_ping,
				'post_date'		 => $post->post_date,
				'post_date_gmt'	 => get_gmt_from_date($post->post_date)
			);

			$new_post_id = wp_insert_post($new_post);

			$post_meta_keys = get_post_custom_keys($post->ID);
			if (!empty($post_meta_keys)) {
				foreach ($post_meta_keys as $meta_key) {
					$meta_values = get_post_custom_values($meta_key, $post->ID);

					foreach ($meta_values as $meta_value) {
						$meta_value = maybe_unserialize($meta_value);

						add_post_meta($new_post_id, $meta_key, $meta_value);
					}
				}
			}
			$campaign_data				= WPeMatico::get_campaign($new_post_id);
			$campaign_data['activated'] = false;

			foreach ($campaign_data as $key => $value) {
				// Check if the key is a string and contains the literal string "regex"
				if (is_string($key) && strpos($key, 'regex') !== false) {
					//if the $value is string continue
					if (is_string($value))
					// Apply addslashes to the corresponding value
						$campaign_data[$key] = addslashes($value);
				}

				// If the value is an array, recursively apply the logic
				if (is_array($value)) {
					foreach ($value as $subKey => $subValue) {
						// Check if the subKey is a string and contains the literal string "regex"
						if (is_string($subKey) && strpos($subKey, 'regex') !== false) {
							//if the $subValue is string continue
							if (is_string($subValue))
							// Apply addslashes to the corresponding subValue
								$campaign_data[$key][$subKey] = addslashes($subValue);
						}

						if(is_array($campaign_data[$key][$subKey])){
							$lastValue = $campaign_data[$key][$subKey];
							foreach ($lastValue as $lastKey => $last ) {
								if(strpos($last, '\\'))
									$campaign_data[$key][$subKey][$lastKey] = addslashes($last);
							}	
						}
					}
				}
			}

			WPeMatico::update_campaign($new_post_id, $campaign_data);

			// If the copy is not a draft or a pending entry, we have to set a proper slug.
			/* if ($new_post_status != 'draft' || $new_post_status != 'auto-draft' || $new_post_status != 'pending' ){
			  $post_name = wp_unique_post_slug($post->post_name, $new_post_id, $new_post_status, $post->post_type, $new_post_parent);

			  $new_post = array();
			  $new_post['ID'] = $new_post_id;
			  $new_post['post_name'] = $post_name;

			  // Update the post into the database
			  wp_update_post( $new_post );
			  } */

			return $new_post_id;
		}

		public static function wpematico_copy_campaign($status = '') {
			if (!( isset($_GET['post']) || isset($_POST['post']) || ( isset($_REQUEST['action']) && 'wpematico_copy_campaign' == $_REQUEST['action'] ) )) {
				wp_die(esc_html__('No campaign ID has been supplied!', 'wpematico'));
			}
			$nonce = '';
			if (isset($_REQUEST['nonce'])) {
				$nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
			}
			if (!wp_verify_nonce($nonce, 'wpe-action-nonce')) {
				wp_die('Are you sure?');
			}
			// Get the original post
			$id	  = (isset($_GET['post']) ? absint($_GET['post']) : absint($_POST['post']) );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpematico' ) );
			}
			$post = get_post($id);

			// Copy the post and insert it
			if (isset($post) && $post != null) {
				$new_id = self::copy_duplicate_campaign($post, $status);

				if ($status == '') {
					// Redirect to the post list screen
					wp_safe_redirect(admin_url('edit.php?post_type=' . $post->post_type));
				} else {
					// Redirect to the edit screen for the new draft post
					wp_safe_redirect(admin_url('post.php?action=edit&post=' . $new_id));
				}
				exit;
			} else {
				wp_die( esc_html__('Copy campaign failed, could not find original:', 'wpematico') . ' ' . esc_html($id) );
			}
		}

		/**
		 * ***********FIN ACCION COPIAR 
		 */

		/**
		 * ***********ACCION TOGGLE 
		 */
		public static function wpematico_toggle_campaign($status = '') {
			if (!( isset($_GET['post']) || isset($_POST['post']) || ( isset($_REQUEST['action']) && 'wpematico_toggle_campaign' == $_REQUEST['action'] ) )) {
				wp_die(esc_html__('No campaign ID has been supplied!', 'wpematico'));
			}
			$nonce = '';
			if (isset($_REQUEST['nonce'])) {
				$nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
			}
			if (!wp_verify_nonce($nonce, 'wpe-action-nonce')) {
				wp_die('Are you sure?');
			}
			// Get the original post
			$id = (isset($_GET['post']) ? absint($_GET['post']) : absint($_POST['post']) );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpematico' ) );
			}

			$campaign_data				= WPeMatico::get_campaign($id);
			$campaign_data['activated'] = !$campaign_data['activated'];
			WPeMatico::update_campaign($id, $campaign_data);

			$notice = ($campaign_data['activated']) ? __('Campaign activated', 'wpematico') : __('Campaign deactivated', 'wpematico');
			WPeMatico::add_wp_notice(array('text' => $notice . ' <b>' . get_the_title($id) . '</b>', 'below-h2' => false));

			// Redirect to the post list screen
			if (isset($_GET['campaign_edit'])) {
				wp_safe_redirect(admin_url('post.php?action=edit&post=' . $id));
			} else {
				wp_safe_redirect(admin_url('edit.php?post_type=wpematico'));
			}
		}

		/*		 * *******FIN ACCION TOGGLE 	 */

		/**		 * ***********ACCION RESET 	 */
		public static function wpematico_reset_campaign($status = '') {
			if (!( isset($_GET['post']) || isset($_POST['post']) || ( isset($_REQUEST['action']) && 'wpematico_reset_campaign' == $_REQUEST['action'] ) )) {
				wp_die(esc_html__('No campaign ID has been supplied!', 'wpematico'));
			}
			$nonce = '';
			if (isset($_REQUEST['nonce'])) {
				$nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
			}
			if (!wp_verify_nonce($nonce, 'wpe-action-nonce')) {
				wp_die('Are you sure?');
			}
			// Get the original post
			$id								 = (isset($_GET['post']) ? absint($_GET['post']) : absint($_POST['post']) );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpematico' ) );
			}
			$campaign_data					 = WPeMatico::get_campaign($id);
			$campaign_data['postscount']	 = 0;
			$campaign_data['lastpostscount'] = 0;
			$campaign_data['cronnextrun']	 = WPeMatico::time_cron_next($campaign_data['cron']); //set next run
			WPeMatico::update_campaign($id, $campaign_data);
			delete_post_meta($id, 'last_campaign_log');

			WPeMatico::add_wp_notice(array('text' => __('Reset Campaign', 'wpematico') . ' <b>' . get_the_title($id) . '</b>', 'below-h2' => false));
			// Redirect to the post list screen
			if (isset($_GET['campaign_edit'])) {
				wp_safe_redirect(admin_url('post.php?action=edit&post=' . $id));
			} else {
				wp_safe_redirect(admin_url('edit.php?post_type=wpematico'));
			}
		}

		/*		 * ************FIN ACCION RESET 	 */

		/**		 * ***********ACCION DELHASH	 	 */
		public static function wpematico_delhash_campaign() {
			if (!( isset($_GET['post']) || isset($_POST['post']) || ( isset($_REQUEST['action']) && 'wpematico_delhash_campaign' == $_REQUEST['action'] ) )) {
				wp_die(esc_html__('No campaign ID has been supplied!', 'wpematico'));
			}
			$nonce = '';
			if (isset($_REQUEST['nonce'])) {
				$nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
			}
			if (!wp_verify_nonce($nonce, 'wpe-action-nonce')) {
				wp_die('Are you sure?');
			}
			// Get the original post
			$id			   = (isset($_GET['post']) ? absint($_GET['post']) : absint($_POST['post']) );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpematico' ) );
			}
			$campaign_data = WPeMatico::get_campaign($id);
			foreach ($campaign_data['campaign_feeds'] as $feed) { // Store the last hash of every feed as 0
				$campaign_data[wpematico_feed_hash_key('campaign', $feed)]['lasthash'] = "0";
				$lasthashvar					  = '_lasthash_' . sanitize_file_name($feed);
				add_post_meta($id, $lasthashvar, "0", true) or
						update_post_meta($id, $lasthashvar, "0");

				$last_hashes_name = '_lasthashes_' . sanitize_file_name($feed);
				delete_post_meta($id, $last_hashes_name);
			}
			WPeMatico::update_campaign($id, $campaign_data);
			WPeMatico::add_wp_notice(array('text' => __('Hash deleted on campaign', 'wpematico') . ' <b>' . get_the_title($id) . '</b>', 'below-h2' => false));

			// Redirect to the post list screen
			if (isset($_GET['campaign_edit'])) {
				wp_safe_redirect(admin_url('post.php?action=edit&post=' . $id));
			} else {
				wp_safe_redirect(admin_url('edit.php?post_type=wpematico'));
			}
		}

		/*		 * ************FIN ACCION DELHASH	 */

		/**		 * ***********ACCION CLEAR: ABORT CAMPAIGN	 	 */
		public static function wpematico_clear_campaign() {
			if (!( isset($_GET['post']) || isset($_POST['post']) || ( isset($_REQUEST['action']) && 'wpematico_clear_campaign' == $_REQUEST['action'] ) )) {
				wp_die(esc_html__('No campaign ID has been supplied!', 'wpematico'));
			}
			$nonce = '';
			if (isset($_REQUEST['nonce'])) {
				$nonce = sanitize_text_field(wp_unslash($_REQUEST['nonce']));
			}
			if (!wp_verify_nonce($nonce, 'wpe-action-nonce')) {
				wp_die('Are you sure?');
			}

			// Get the original post
			$id			   = (isset($_GET['post']) ? absint($_GET['post']) : absint($_POST['post']) );
			if ( ! current_user_can( 'edit_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpematico' ) );
			}
			$campaign_data = WPeMatico::get_campaign($id);

			// Take the real start of the run from the lock BEFORE releasing it. The legacy
			// in-array 'starttime' is always 0, which used to leave lastrun empty and
			// lastruntime holding a full timestamp ("Runtime: 1785000000 sec.").
			// All timestamps here are real UTC (time()), rendered later with wp_date().
			$starttime					  = WPeMatico::get_campaign_running_since($id);
			$campaign_data['cronnextrun'] = WPeMatico::time_cron_next($campaign_data['cron']); //set next run
			$campaign_data['stoptime']	  = time();
			if ($starttime > 0) {
				$campaign_data['lastrun']	  = $starttime;
				$campaign_data['lastruntime'] = $campaign_data['stoptime'] - $starttime;
			}
			$campaign_data['starttime']	  = '';

			WPeMatico::update_campaign($id, $campaign_data);
			WPeMatico::release_campaign($id);  // release the run lock so the campaign can run again
			WPeMatico::clear_campaign_last_timeout($id);  // manually cleared: drop any stale timeout marker
			WPeMatico::add_wp_notice(array('text' => __('Campaign cleared', 'wpematico') . ' <b>' . get_the_title($id) . '</b>', 'below-h2' => false));

			// Redirect to the post list screen
			if (isset($_GET['campaign_edit'])) {
				wp_safe_redirect(admin_url('post.php?action=edit&post=' . $id));
			} else {
				wp_safe_redirect(admin_url('edit.php?post_type=wpematico'));
			}
		}

		/*		 * ************FIN ACCION DELHASH	 */

		public static function wpematico_updated_messages($messages) {
			global $post, $post_ID;
			$messages['wpematico'] = array(
				0  => '', // Unused. Messages start at index 1.
				1  => __('Campaign updated.', 'wpematico'),
				2  => __('Custom field updated.', 'wpematico'),
				3  => __('Custom field deleted.', 'wpematico'),
				4  => __('Campaign updated.', 'wpematico'),
				/* translators: %s: date and time of the revision */
				5  => isset($_GET['revision']) ? sprintf(__('Campaign restored to revision from %s', 'wpematico'), wp_post_revision_title(absint($_GET['revision']), false)) : false, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
				6  => __('Campaign published.', 'wpematico'),
				7  => __('Campaign saved.', 'wpematico'),
				8  => __('Campaign submitted.', 'wpematico'),
						// translators: %1$s date as string, %2$s Preview campaign Link
				9  => sprintf(__('Campaign scheduled for: %1$s.', 'wpematico') . '<a target="_blank" href="%2$s">' . __('Preview campaign', 'wpematico') . '</a>',
						// translators: Publish box date format, see http://php.net/date
						date_i18n( __('M j, Y @ G:i', 'wpematico'), strtotime($post->post_date) ), 
						esc_url(add_query_arg('preview', 'true', get_permalink($post_ID))) ),
						// translators: %s Preview campaign Link
				10 => sprintf(__('Campaign draft updated. ', 'wpematico') . '<a target="_blank" href="%s">' . __('Preview campaign', 'wpematico') . '</a>', esc_url(add_query_arg('preview', 'true', get_permalink($post_ID)))),
			);

			return $messages;
		}

		public static function wpematico_action_link($id = 0, $context = 'display', $actionslug = '') {
			global $post;
			if (!$post == get_post($id))
				return;
			switch ($actionslug) {
				case 'copy':
					$action_name = "wpematico_copy_campaign";
					break;
				case 'toggle':
					$action_name = "wpematico_toggle_campaign";
					break;
				case 'reset':
					$action_name = "wpematico_reset_campaign";
					break;
				case 'delhash':
					$action_name = "wpematico_delhash_campaign";
					break;
				case 'clear':
					$action_name = "wpematico_clear_campaign";
					break;
			}
			$nonce	= wp_create_nonce('wpe-action-nonce');
			if ('display' == $context)
				$action = '?action=' . $action_name . '&amp;post=' . $post->ID . '&amp;nonce=' . $nonce;
			else
				$action = '?action=' . $action_name . '&post=' . $post->ID . '&nonce=' . $nonce;

			$post_type_object = get_post_type_object($post->post_type);
			if (!$post_type_object)
				return;

			return apply_filters('wpematico_action_link', admin_url("admin.php" . $action), $post->ID, $context);
		}

		//change actions from custom post type list
		static function wpematico_quick_actions($actions) {
			global $post, $post_type_object;
			if ($post->post_type == 'wpematico') {
				$can_edit_post = current_user_can('edit_post', $post->ID);
				$cfg		   = get_option(WPeMatico::OPTION_KEY);
//	//		unset( $actions['edit'] );
//			unset( $actions['view'] );
//	//		unset( $actions['trash'] );
//	//		unset( $actions['inline hide-if-no-js'] );
//			unset( $actions['clone'] );
//			unset( $actions['edit_as_new_draft'] );
				$actions	   = array();
				if ($can_edit_post && 'trash' != $post->post_status) {
					$actions['edit']				 = '<a href="' . get_edit_post_link($post->ID, true) . '" title="' . esc_attr(__('Edit this item', 'wpematico')) . '">' . __('Edit', 'wpematico') . '</a>';
					$actions['inline hide-if-no-js'] = '<a href="#" class="editinline" title="' . esc_attr(__('Edit this item inline', 'wpematico')) . '">' . __('Quick Edit', 'wpematico') . '</a>';
				}
				if (current_user_can('delete_post', $post->ID)) {
					if ('trash' == $post->post_status)
						$actions['untrash'] = "<a title='" . esc_attr(__('Restore this item from the Trash', 'wpematico')) . "' href='" . wp_nonce_url(admin_url(sprintf($post_type_object->_edit_link . '&amp;action=untrash', $post->ID)), 'untrash-post_' . $post->ID) . "'>" . __('Restore', 'wpematico') . "</a>";
					elseif (EMPTY_TRASH_DAYS)
						$actions['trash']	= "<a class='submitdelete' title='" . esc_attr(__('Move this item to the Trash', 'wpematico')) . "' href='" . get_delete_post_link($post->ID) . "'>" . __('Trash', 'wpematico') . "</a>";
					if ('trash' == $post->post_status || !EMPTY_TRASH_DAYS)
						$actions['delete']	= "<a class='submitdelete' title='" . esc_attr(__('Delete this item permanently', 'wpematico')) . "' href='" . get_delete_post_link($post->ID, '', true) . "'>" . __('Delete Permanently', 'wpematico') . "</a>";
				}
				if ('trash' != $post->post_status) {
					//++++++Toggle
					$campaign_data = WPeMatico::get_campaign($post->ID);
					
					$brokenCampaign = false;
					// Check if $campaign_data is a WP_Error object
					if (is_wp_error($campaign_data)) {
						$brokenCampaign = true;
						// Remove Professional filters for quick actions to allow only trash the broken campaign
						remove_filter('post_row_actions', array('WPeMaticoPRO_Helpers', 'wpematico_quick_actions'), 30);
						
					}
					if($brokenCampaign){
						unset($actions['edit']);
						unset($actions['inline hide-if-no-js']);
					}else{
						// Running state is driven by the run lock, not by the legacy in-array
						// 'starttime' (never persisted with a value > 0, so this branch was dead
						// and "Clear campaign" never showed up in the row actions).
						$starttime	   = WPeMatico::get_campaign_running_since($post->ID);
						if (empty($starttime)) {
							/* 					$acnow = (bool)$campaign_data['activated'];
							  $atitle = ( $acnow ) ? esc_attr(__("Deactivate this campaign", 'wpematico')) : esc_attr(__("Activate schedule", 'wpematico'));
							  $alink = ($acnow) ? __("Deactivate", 'wpematico'): __("Activate",'wpematico');
							  $actions['toggle'] = '<a href="'.self :: wpematico_action_link( $post->ID , 'display','toggle').'" title="' . $atitle . '">' .  $alink . '</a>';
							 */
							//++++++Copy
							$actions['copy']	= '<a href="' . self::wpematico_action_link($post->ID, 'display', 'copy') . '" title="' . esc_attr(__("Clone this item", 'wpematico')) . '">' . __('Copy', 'wpematico') . '</a>';
							//++++++Reset
							$actions['reset']	= '<a href="' . self::wpematico_action_link($post->ID, 'display', 'reset') . '" title="' . esc_attr(__("Reset post count", 'wpematico')) . '">' . __('Reset', 'wpematico') . '</a>';
							//++++++runnow
							//$actions['runnow'] = '<a href="JavaScript:run_now(' . $post->ID . ');" title="' . esc_attr(__("Run Once", 'wpematico')) . '">' .  __('Run Now', 'wpematico') . '</a>';
							//++++++delhash
							if (@$cfg['enabledelhash']) // Shown only when enabled in the settings. 
								$actions['delhash'] = '<a href="' . self::wpematico_action_link($post->ID, 'display', 'delhash') . '" title="' . esc_attr(__("Delete hash code for duplicates", 'wpematico')) . '">' . __('Del Hash', 'wpematico') . '</a>';
							//++++++seelog
							// Offered to users who can edit the campaign.
							if (@$cfg['enableseelog'] && $can_edit_post) {   // Shown only when enabled in the settings. 
								$nonce	   = wp_create_nonce(wpematico_campaign_screen_nonce_action('clog-nonce', $post->ID));
								$nombre	   = get_the_title($post->ID);
								$actionurl = admin_url('admin-post.php?action=wpematico_campaign_log&p=' . $post->ID . '&_wpnonce=' . $nonce);
								$actionjs  = "javascript:window.open('$actionurl','$nombre','toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=yes, width=700, height=600');";

								$actions['seelog'] = '<a href="#" onclick="' . $actionjs . ' return false;" title="' . esc_attr(__("See last log of campaign. (Open a PopUp window)", 'wpematico')) . '">' . __('See Log', 'wpematico') . '</a>';
							}
						} else {  // Está en ejecución o quedó a la mitad
							unset($actions['edit']);
							unset($actions['inline hide-if-no-js']);
							$actions['clear'] = '<a href="' . self::wpematico_action_link($post->ID, 'display', 'clear') . '" title="' . esc_attr(__("Clear fetching and restore campaign", 'wpematico')) . '">' . __('Clear campaign', 'wpematico') . '</a>';
						}
					} // else $brokenCampaign
				}
			}
			return $actions;
		}

		static function inline_custom_fields($text) {
			global $post, $pagenow;
			if (($pagenow == 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] == 'wpematico' ) || ($pagenow == 'admin-ajax.php' && isset($post) && $post->post_type == 'wpematico' )) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request value.
				$campaign_data = WPeMatico::get_campaign($post->ID);

				// Check if $campaign_data is a WP_Error object
				if (is_wp_error($campaign_data)) {
					// Handle error appropriately, possibly logging it and/or setting default values
					// $errorCode = "23456";
					// $errorMessage = "We'll just return here printing the error msg on its campaign row.";

					$errorCode	  = $campaign_data->get_error_code();
					$errorMessage = $campaign_data->get_error_message();

					// We'll just return here printing the error msg on hidden div.
					$text .= '</div>
						<div class="post_id">' . $post->ID . '</div>
						<div class="error_code">' . esc_html("Error retrieving campaign data: " . $errorMessage) . '</div>
						<div class="error_message">' . esc_html($errorMessage);
					return $text;
				}

				/* Custom inline data for wpematico */
				$campaign_max			 = $campaign_data['campaign_max'];
				$campaign_feeddate		 = $campaign_data['campaign_feeddate'];
				$campaign_author		 = $campaign_data['campaign_author'];
				$campaign_linktosource	 = $campaign_data['campaign_linktosource'];
				$campaign_commentstatus	 = $campaign_data['campaign_commentstatus'];
				$campaign_allowpings	 = $campaign_data['campaign_allowpings'];
				$campaign_woutfilter	 = $campaign_data['campaign_woutfilter'];
				$campaign_strip_links	 = $campaign_data['campaign_strip_links'];
				$campaign_customposttype = $campaign_data['campaign_customposttype'];
				$campaign_posttype		 = $campaign_data['campaign_posttype'];
				$campaign_post_format	 = (isset($campaign_data['campaign_post_format']) && !empty($campaign_data['campaign_post_format']) ) ? $campaign_data['campaign_post_format'] : '0';
				$campaign_categories	 = (is_array($campaign_data['campaign_categories'])) ? $campaign_data['campaign_categories'] : array();
				$campaign_tags			 = (isset($campaign_data['campaign_tags'])) ? $campaign_data['campaign_tags'] : '';

				/* Concatenation of the $text variable with HTML elements and campaign data */
				$text .= '</div>
					<div class="post_id">' . (int) $post->ID . '</div>
					<div class="campaign_max">' . esc_html($campaign_max) . '</div>
					<div class="campaign_feeddate">' . esc_html($campaign_feeddate) . '</div>
					<div class="campaign_author">' . esc_html($campaign_author) . '</div>
					<div class="campaign_linktosource">' . esc_html($campaign_linktosource) . '</div>
					<div class="campaign_commentstatus">' . esc_html($campaign_commentstatus) . '</div>
					<div class="campaign_allowpings">' . esc_html($campaign_allowpings) . '</div>
					<div class="campaign_woutfilter">' . esc_html($campaign_woutfilter) . '</div>
					<div class="campaign_strip_links">' . esc_html($campaign_strip_links) . '</div>
					<div class="campaign_customposttype">' . esc_html($campaign_customposttype) . '</div>
					<div class="campaign_posttype">' . esc_html($campaign_posttype) . '</div>
					<div class="campaign_post_format">' . esc_html($campaign_post_format) . '</div>
					<div class="campaign_categories">' . implode(',', array_map('absint', $campaign_categories)) . '</div>
					<div class="campaign_tags">' . esc_html(stripslashes($campaign_tags));
			}
			return $text;
		}

		static function set_edit_wpematico_columns($columns) { //this function display the columns headings
			return array(
				'cb'			=> '<input type="checkbox" />',
				'title'			=> __('Campaign Name', 'wpematico'),
				'status'		=> __('Publish as', 'wpematico'),
				'campaign_type' => __('Campaign Type', 'wpematico'),
				'next'			=> __('Current State', 'wpematico'),
				'last'			=> __('Last Run', 'wpematico'),
				'count'			=> __('Posts', 'wpematico'),
			);
		}

		static function custom_wpematico_column($column, $post_id) {
			$cfg			= get_option(WPeMatico::OPTION_KEY);
			$campaign_data	= WPeMatico::get_campaign($post_id);
			$brokenCampaign = false;

			// Check if $campaign_data is a WP_Error object
			if (is_wp_error($campaign_data)) {
				$brokenCampaign = true;
				// Handle error appropriately, possibly logging it and/or setting default values
				//$errorCode		= "23456";
				//$errorMessage	= "We'll just return here printing the error msg on its campaign row.";
				$errorCode		= $campaign_data->get_error_code();
				$errorMessage	= $campaign_data->get_error_message();
			}

			if ($brokenCampaign) {
				switch ($column) {

					case 'name':
					case 'title':
						?><div class="error_code"><?php echo esc_html__("Error retrieving campaign data: ", 'wpematico') . esc_html($errorCode); ?></div>
						<div class="error_message"><?php echo esc_html($errorMessage); ?></div><?php
						break;

					case 'campaign_type':
						echo '<div id="campaign_broken-' . esc_html($post_id) . '" style="color:#b32d2e;" value="">' . esc_html__('Broken campaign :(', 'wpematico') . '</div>';

						break;
				}
			} else {
				switch ($column) {
					case 'aaaaaaaaaa_name':

						//			$taxonomy_names = get_object_taxonomies( $campaign_customposttype );
						//			foreach ( $taxonomy_names as $taxonomy_name) {
						//				$taxonomy = get_taxonomy( $taxonomy_name );
						//
						//				if ( $taxonomy->hierarchical && $taxonomy->show_ui ) {
						//
						//					$terms = get_object_term_cache( $post_id, $taxonomy_name );
						//					if ( false === $terms ) {
						//						$terms = wp_get_object_terms( $post_id, $taxonomy_name );
						//						wp_cache_add( $post_id, $terms, $taxonomy_name . '_relationships' );
						//					}
						//					$term_ids = empty( $terms ) ? array() : wp_list_pluck( $terms, 'term_id' );
						//
						//					echo '<div class="post_category" id="' . $taxonomy_name . '_' . $post_id . '">' . implode( ',', $campaign_categories ) . '</div>';
						//
						//				} elseif ( $taxonomy->show_ui ) {
						//
						//					echo '<div class="tags_input" id="'.$taxonomy_name.'_'.$post_id.'">'
						//						. esc_html( str_replace( ',', ', ', get_terms_to_edit( $post_id, $taxonomy_name ) ) ) . '</div>';
						//
						//				}
						//			}

						break;
					case 'status':
						$get_post_type_object = isset(get_post_type_object($campaign_data['campaign_customposttype'])->labels->singular_name) ? get_post_type_object($campaign_data['campaign_customposttype'])->labels->singular_name : '';
						echo '<div id="campaign_posttype-' . esc_html($post_id) . '" value="' . esc_attr($campaign_data['campaign_posttype']) . '">' . esc_html($get_post_type_object) . '<br />';
						echo '' . esc_html(get_post_status_object($campaign_data['campaign_posttype'])->label) . '</div>';
						break;
					case 'campaign_type':
						$CampaignTypestr	  = WPeMatico_Campaign_edit::get_campaign_type_by_field($campaign_data['campaign_type']);
						// Provenance badge (static SVG + escaped attrs, echoed outside wp_kses_post
						// which would strip the inline <svg>) before the campaign-type label.
						$provenance			  = class_exists('WPeMatico_Migration_Toolkit') ? WPeMatico_Migration_Toolkit::provenance_badge($post_id) : '';
						echo '<div class="center" id="campaign_type-' . esc_html($post_id) . '" value="' . esc_attr($campaign_data['campaign_type']) . '">' . $provenance . esc_html(str_replace(array(' (Default)', 'Fetcher'), '', $CampaignTypestr)) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the badge escapes its own parts.
						break;
					case 'count':
						$postscount			  = get_post_meta($post_id, 'postscount', true);
						$postscount			  = (isset($postscount) && !empty($postscount) ) ? $postscount : $campaign_data['postscount'];
						/**
						 * The figure under "Posts" and the tooltip that explains it. A campaign
						 * type that inserts no posts reports 0 here for ever, which says nothing
						 * about whether the campaign is working — it answers with its own count
						 * instead, the same way it rewrites the run summary through
						 * wpematico_fetch_posts_summary.
						 *
						 * Sorting still runs on the postscount meta, so a type answering with
						 * another number is sorted by the posts it did not insert.
						 */
						$countcell			  = apply_filters('wpematico_campaign_count_column', array(
							'count' => $postscount,
							'title' => __('Posts imported by this campaign.', 'wpematico'),
								), $campaign_data, $post_id);
						echo '<span title="' . esc_attr($countcell['title']) . '">' . esc_html($countcell['count']) . '</span>';
						break;
					case 'next':   // 'Current State' column
						// Running state is driven by the run lock (auto-clears stale/orphaned locks).
						$starttime			  = WPeMatico::get_campaign_running_since($post_id);
						//print_r($campaign_data);
						$activated			  = (bool) $campaign_data['activated'];
						$atitle				  = ( $activated ) ? __("Stop and deactivate this campaign", 'wpematico') : __("Start/Activate Campaign Scheduler", 'wpematico');

						// NEW BUTTONS
						if ($starttime > 0) {  // Running play verde & grab rojo & stop gris
							$runtime = time() - $starttime;
							$ltitle	  = __('Running since:', 'wpematico') . ' ' . $runtime . ' ' . __('sec.', 'wpematico');
							$lbotones = '<button type="button" disabled class="state_buttons cpanelbutton dashicons dashicons-controls-play green"></button>';
							if ($activated) { // Active play green & grab rojo & stop gris
								$lbotones .= '<button type="button" disabled class="state_buttons cpanelbutton dashicons dashicons-update red"></button>'; // To activate
							} else {  // Inactive play verde & grab black & stop grey
								$lbotones .= '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-update" btn-href="' . WPeMatico_Campaigns::wpematico_action_link($post_id, 'display', 'toggle') . '" title="' . $atitle . '"></button>'; // To activate
							}

							$lbotones .= '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-controls-pause" btn-href="' . WPeMatico_Campaigns::wpematico_action_link($post_id, 'display', 'clear') . '" title="' . __('Stop the run and release the campaign', 'wpematico') . '"></button>'; // To deactivate
						} elseif ($activated) { // Running play gris & grab rojo & stop gris
							$cronnextrun = WPeMatico::time_cron_next($campaign_data['cron']);
							$cronnextrun = (isset($cronnextrun) && !empty($cronnextrun) && ($cronnextrun > 0 ) ) ? $cronnextrun : $campaign_data['cronnextrun'];
							$ltitle		 = __('Next Run:', 'wpematico') . ' ' . wp_date(get_option('date_format') . ' ' . get_option('time_format'), $cronnextrun);
							$lbotones	 = '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-controls-play" title="' . esc_attr(__('Run Once', 'wpematico')) . '"></button>'; // To run now
							$lbotones	 .= '<button type="button" disabled class="state_buttons cpanelbutton dashicons dashicons-update red"></button>'; // To stop
							$lbotones	 .= '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-controls-pause" btn-href="' . WPeMatico_Campaigns::wpematico_action_link($post_id, 'display', 'toggle') . '" title="' . $atitle . '"></button>'; // To deactivate
						} else {  // Inactive play gris & grab gris & stop black
							$ltitle	  = __('Inactive', 'wpematico');
							$lbotones = '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-controls-play" title="' . esc_attr(__('Run Once', 'wpematico')) . '"></button>'; // To run now
							$lbotones .= '<button type="button" class="state_buttons cpanelbutton dashicons dashicons-update" btn-href="' . WPeMatico_Campaigns::wpematico_action_link($post_id, 'display', 'toggle') . '" title="' . $atitle . '"></button>'; // To activate
							$lbotones .= '<button type="button" disabled class="state_buttons cpanelbutton dashicons dashicons-controls-pause grey"></button>'; // To stop
						}


						echo '<div class="row-actions2" title="' . esc_attr($ltitle) . '">' . wp_kses_post($lbotones) . '</div>';
						break;
					case 'last':
						$lastrun	 = get_post_meta($post_id, 'lastrun', true);
						$lastrun	 = (isset($lastrun) && !empty($lastrun) ) ? $lastrun : $campaign_data['lastrun'];
						$lastruntime = (isset($campaign_data['lastruntime'])) ? $campaign_data['lastruntime'] : '';
						// Both spans are always printed, so a manual run can fill them in place.
						echo '<span class="wpe_lastrun">' . esc_html($lastrun ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $lastrun) : __('None', 'wpematico')) . '</span>';
						echo '<span class="wpe_lastruntime"' . (($lastrun && '' !== (string) $lastruntime) ? '' : ' style="display:none;"') . '> : ' . esc_html__('Runtime:', 'wpematico') . ' <span id="lastruntime">' . esc_html($lastruntime) . '</span> ' . esc_html__('sec.', 'wpematico') . '</span>';
						// Reading the lock first also clears it when stale and records the timeout.
						$starttime	  = WPeMatico::get_campaign_running_since($post_id);
						$activated	  = (bool) $campaign_data['activated'];
						$last_timeout = WPeMatico::get_campaign_last_timeout($post_id);
						if ($starttime > 0) {  // Running play verde & grab rojo & stop gris
							$runtime = time() - $starttime;
							$ltitle	 = __('Running since:', 'wpematico') . ' ' . $runtime . ' ' . __('sec.', 'wpematico');
						} elseif ($activated) { // Running play gris & grab rojo & stop gris
							$cronnextrun = get_post_meta($post_id, 'cronnextrun', true);
							$cronnextrun = (isset($cronnextrun) && !empty($cronnextrun) && ($cronnextrun > 0 ) ) ? $cronnextrun : $campaign_data['cronnextrun'];
							$ltitle		 = WPeMatico::next_run_html($cronnextrun);
						} else {  // Inactive play gris & grab gris & stop black
							$ltitle = '';
						}
						?><div class="wpe_nextrun"><?php echo wp_kses_post($ltitle); ?></div><?php
						if ($starttime <= 0 && !empty($last_timeout)) {
							/* translators: %1$s Seconds the dead run had been holding the lock. %2$s Date and time it was detected. */
							$timeout_text = sprintf(
								/* translators: %1$s: seconds, %2$s: date and time. */ __('Timed out after %1$s sec. on %2$s', 'wpematico'),
								$last_timeout['runtime'],
								wp_date(get_option('date_format') . ' ' . get_option('time_format'), $last_timeout['time'])
							);
							echo '<div class="wpe_run_timeout" style="color:red;">' . esc_html($timeout_text) . '</div>';
						}

						break;
						
				} // switch $column
			} // else brokenCampaign
		}

		// Make these columns sortable
		static function sortable_columns() {
			return array(
				'title' => 'title',
				'count' => 'count',
				'next'	=> 'next',
				'last'	=> 'last'
			);
		}

		static function custom_wpematico_kses_rules($tags, $context) {
			if ($context === 'post') {
				global $post_type;
				// A filter must hand back what it was given: returning nothing here left
				// wp_kses() with no allowed tags at all for the rest of the request.
				// The post_type global is not set during the Quick Edit save, which
				// renders the row again and needs these same attributes.
				if ($post_type != 'wpematico' && !self::is_inline_save_request())
					return $tags;
				$tags['button']['btn-href'] = true;  // TODO: drop btn-href once the JS moves to data-href.
				$tags['button']['data-href'] = true;  // allow data-href
				$tags['button']['title'] = true;      // allow the title attribute
				$tags['button']['disabled'] = true;   // allow disabled
				$tags['button']['type'] = true;       // Permitir type
				$tags['button']['class'] = true;      // Permitir class
			}
			return $tags;
		}

		/** Meta keys collected by column_orderby() for the query it is about to run. */
		private static $count_row_meta_keys = array();

		/**
		 * Sorts the "Posts" column by the number of stored rows when the campaign has
		 * any, and by `postscount` when it has none — the two figures the column itself
		 * shows. Correlated subqueries rather than a join and a GROUP BY, which would
		 * reshape the whole query for a rarely used sort; the campaigns of a site are
		 * few and both lookups are on the `post_id, meta_key` index.
		 */
		public static function count_column_clauses($clauses, $query) {
			global $wpdb;
			remove_filter('posts_clauses', array(__CLASS__, 'count_column_clauses'), 10);
			if (empty(self::$count_row_meta_keys))
				return $clauses;

			$in				 = implode("','", array_map('esc_sql', self::$count_row_meta_keys));
			$order			 = ('asc' === strtolower((string) $query->get('order'))) ? 'ASC' : 'DESC';
			$rows			 = "(SELECT COUNT(*) FROM {$wpdb->postmeta} wpem_i WHERE wpem_i.post_id = {$wpdb->posts}.ID AND wpem_i.meta_key IN ('{$in}'))";
			$posts			 = "(SELECT CAST(wpem_p.meta_value AS SIGNED) FROM {$wpdb->postmeta} wpem_p WHERE wpem_p.post_id = {$wpdb->posts}.ID AND wpem_p.meta_key = 'postscount' LIMIT 1)";
			$clauses['orderby'] = "COALESCE(NULLIF({$rows}, 0), {$posts}, 0) {$order}, {$wpdb->posts}.post_title ASC";

			return $clauses;
		}

		public static function column_orderby($query) {
			global $pagenow, $post_type;
			$orderby = $query->get('orderby');
			if ('edit.php' != $pagenow || empty($orderby) || $post_type != 'wpematico')
				return;
			switch ($orderby) {
				case 'count':
					/**
					 * Campaign types whose figure under "Posts" is the number of post meta
					 * rows they keep, one per stored item, rather than `postscount` — the
					 * repeated meta key is the value. Declared here because ORDER BY runs in
					 * SQL and cannot call `wpematico_campaign_count_column` per row, so
					 * without this a type answering that filter sorts by the posts it never
					 * inserted. RSS Feed Reader registers `feed_items`.
					 */
					$row_keys = array_filter(array_map('sanitize_key',
							(array) apply_filters('wpematico_campaign_count_row_meta_keys', array())));
					if (empty($row_keys)) {
						$meta_group = array('key' => 'postscount', 'type' => 'numeric');
						$query->set('meta_query', array('sort_column' => 'count', $meta_group));
						$query->set('meta_key', 'postscount');
						$query->set('orderby', 'meta_value_num');
						break;
					}
					// Ordered in posts_clauses instead: it takes both figures, and a campaign
					// with no `postscount` meta at all still comes back, where the meta_key
					// above joins it out of the list.
					self::$count_row_meta_keys = $row_keys;
					$query->set('orderby', 'none');
					add_filter('posts_clauses', array(__CLASS__, 'count_column_clauses'), 10, 2);

					break;
				case 'next':
					$meta_group = array('key' => 'cronnextrun', 'type' => 'numeric');
					$query->set('meta_query', array('sort_column' => 'next', $meta_group));
					$query->set('meta_key', 'cronnextrun');
					$query->set('orderby', 'meta_value_num');

					break;
				case 'last':
					$meta_group = array('key' => 'lastrun', 'type' => 'numeric');
					$query->set('meta_query', array('sort_column' => 'last', $meta_group));
					$query->set('meta_key', 'lastrun');
					$query->set('orderby', 'meta_value_num');

					break;

				default:
					break;
			}
		}

		static function get_wpematico_categ_bulk_edit($post_id, $post_type) {
			$post_id   = ( isset($_POST['post_id']) && !empty($_POST['post_id']) ) ? absint($_POST['post_id']) : $post_id; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
			$post_type = ( isset($_POST['campaign_posttype']) && !empty($_POST['campaign_posttype']) ) ? sanitize_text_field(wp_unslash($_POST['campaign_posttype'])) : $post_type; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
		}

		public static function wpematico_add_to_quick_edit_custom_box($column_name, $post_type) {
			
			if($post_type != 'wpematico') return;
			
			$post			  = get_default_post_to_edit($post_type);
			$post_type_object = get_post_type_object('post');

			$taxonomy_names			 = get_object_taxonomies('post');
			$hierarchical_taxonomies = array();
			$flat_taxonomies		 = array();
			foreach ($taxonomy_names as $taxonomy_name) {
				$taxonomy = get_taxonomy($taxonomy_name);
				if (!$taxonomy->show_ui)
					continue;

				if ($taxonomy->hierarchical)
					$hierarchical_taxonomies[] = $taxonomy;
				else
					$flat_taxonomies[]		   = $taxonomy;
			}

			switch ($post_type) {
				case 'wpematico':
					switch ($column_name) {
						case 'status':
							static $printNonce = TRUE;
							if ($printNonce) {
								$printNonce = FALSE;
								wp_nonce_field(plugin_basename(__FILE__), 'wpematico_edit_nonce');
								// The form declares which campaign fields it carries, and the save
								// writes only those. Deriving a field from an absent $_POST key is
								// what silently reset settings the form never showed.
								echo '<input type="hidden" name="wpematico_quick_edit_fields" value="' . esc_attr(implode(',', self::quick_edit_fields())) . '" />';
							}
							?>
							<fieldset class="" id="optionscampaign" style="display:none;">
								<div class="inline-edit-col">
									<h4><?php esc_html_e('Campaign Options', 'wpematico'); ?></h4>
									<div class="inline-edit-group wpematico-quick-fields">
										<label>
											<span class="title"><?php esc_html_e('Items per fetch', 'wpematico'); ?></span>
											<input type="number" min="0" name="campaign_max" class="campaign_max" value="">
										</label>
										<label>
											<span class="title"><?php esc_html_e('Author', 'wpematico'); ?></span>
											<?php wp_dropdown_users(array('name' => 'campaign_author')); ?>
										</label>
										<label>
											<span class="title"><?php esc_html_e('Discussion', 'wpematico'); ?></span>
											<select class="campaign_commentstatus" name="campaign_commentstatus">
												<?php
												$options = array(
													'open'			  => __('Open', 'wpematico'),
													'closed'		  => __('Closed', 'wpematico'),
													'registered_only' => __('Registered only', 'wpematico')
												);
												foreach ($options as $key => $value) {
													echo '<option value="' . esc_attr($key) . '">' . esc_html($value) . '</option>';
												}
												?>
											</select>
										</label>
										<label>
											<span class="title"><?php esc_html_e('Post type', 'wpematico'); ?></span>
											<select name="campaign_customposttype">
												<?php
												$post_types = get_post_types(array('public' => true), 'names', 'and');
												foreach ($post_types as $posttype) {
													if ($posttype == 'wpematico') {
														continue;
													}
													echo '<option value="' . esc_attr($posttype) . '">' . esc_html($posttype) . '</option>';
												}
												?>
											</select>
										</label>
										<label>
											<span class="title"><?php esc_html_e('Status', 'wpematico'); ?></span>
											<select name="campaign_posttype">
												<?php
												// Grouped by the domain each status comes from, the way the
												// radio list used to print it as a heading.
												$status_domain = '';
												$statuses	   = WPeMatico_functions::getAllStatuses();
												foreach ($statuses as $key => $status) {
													if ($status_domain != $status->label_count['domain']) {
														if ('' !== $status_domain) {
															echo '</optgroup>';
														}
														$status_domain = $status->label_count['domain'];
														echo '<optgroup label="' . esc_attr($status_domain) . '">';
													}
													/**
													 * TODO: Allow Scheduled status with datime in the future by hours
													 */
													if (in_array($status->name, array('future', ''))) {
														continue;
													}
													echo '<option value="' . esc_attr($status->name) . '">' . esc_html($status->label) . '</option>';
												}
												if ('' !== $status_domain) {
													echo '</optgroup>';
												}
												?>
											</select>
										</label>
										<?php if (current_theme_supports('post-formats')) :
											$post_formats = get_theme_support('post-formats');
											if (is_array($post_formats[0])) : ?>
										<label>
											<span class="title"><?php esc_html_e('Post format', 'wpematico'); ?></span>
											<select name="campaign_post_format" id="post-formats-select">
												<option value="0"><?php echo esc_html(get_post_format_string('standard')); ?></option>
												<?php foreach ($post_formats[0] as $format) : ?>
													<option value="<?php echo esc_attr($format); ?>"><?php echo esc_html(get_post_format_string($format)); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<?php endif; endif; ?>
									</div>
									<div class="inline-edit-group wpematico-quick-checks">
										<label>
											<input type="checkbox" name="campaign_feeddate" value="1">
											<span class="checkbox-title"><?php esc_html_e('Use feed date', 'wpematico'); ?></span>
										</label>
										<label>
											<input type="checkbox" name="campaign_allowpings" value="1">
											<span class="checkbox-title"><?php esc_html_e('Allow pings', 'wpematico'); ?></span>
										</label>
										<label>
											<input type="checkbox" name="campaign_linktosource" value="1">
											<span class="checkbox-title"><?php esc_html_e('Title links to source', 'wpematico'); ?></span>
										</label>
										<label>
											<input type="checkbox" name="campaign_strip_links" value="1">
											<span class="checkbox-title"><?php esc_html_e('Strip links', 'wpematico'); ?></span>
										</label>
									</div>
								</div>
							</fieldset>	
							
							<?php if(defined('WPEMATICOPRO_VERSION')): ?>		
							<fieldset class="inline-edit-col-center inline-edit-categories">
								<div class="inline-edit-col" id="taxonomies_container">
										<!-- Div to add the taxonomies -->
								</div>
							</fieldset>
							<?php else: ?>	
								<?php if (count($hierarchical_taxonomies)) : ?>					
									<fieldset class="inline-edit-col-center inline-edit-categories">
										<div class="inline-edit-col">
											<?php foreach ($hierarchical_taxonomies as $taxonomy) : ?>

												<span class="title inline-edit-categories-label"><?php echo esc_html($taxonomy->labels->name) ?></span>
												<input type="hidden" name="<?php echo ( $taxonomy->name == 'category' ) ? 'post_category[]' : 'tax_input[' . esc_attr($taxonomy->name) . '][]'; ?>" value="0" />
												<ul class="cat-checklist <?php echo esc_attr($taxonomy->name) ?>-checklist">
													<?php wp_terms_checklist(null, array('taxonomy' => $taxonomy->name)) ?>
												</ul>

											<?php endforeach; //$hierarchical_taxonomies as $taxonomy      ?>
										</div>
									</fieldset>
								<?php endif; // count( $hierarchical_taxonomies ) && !$bulk   ?>
							<?php endif; ?>	
							<fieldset class="inline-edit-col-right">
								<?php if(defined('WPEMATICOPRO_VERSION')): ?>	
									<div class="inline-edit-col" id="tags_container">
										<!-- Div to add the tags -->
									</div>
								<?php else: ?>
										<?php if (count($flat_taxonomies)) : ?>
											<div class="inline-edit-col">
												<?php foreach ($flat_taxonomies as $taxonomy) : ?>
													<?php if (current_user_can($taxonomy->cap->assign_terms)) : ?>
														<label class="inline-edit-tags">
															<span class="title"><?php echo esc_html($taxonomy->labels->name) ?></span>
															<textarea cols="22" rows="1" name="campaign_tags" class="tax_input_<?php echo esc_attr($taxonomy->name) ?>"></textarea>
														</label>
													<?php endif; ?>
												<?php endforeach; //$flat_taxonomies as $taxonomy    ?>
											</div>
										<?php endif; // count( $flat_taxonomies ) && !$bulk      ?>
								<?php endif; ?>	

							</fieldset>
							<?php
							break;

						case 'title': // No entra en title		
							break;
						case 'others':
							/*               ?><fieldset class="inline-edit-col-right">
							  <div class="inline-edit-col">
							  <label>
							  <span class="title">Release Date</span>
							  <input type="text" name="next" value="" />
							  </label>
							  </div>
							  </fieldset><?php
							 */
							break;
					}
					break;  //		case 'wpematico'
			}
		}

		/**
		 * Campaign options in the Bulk Edit row.
		 *
		 * Every control defaults to "No change" and the ones left that way are not
		 * sent, so a bulk edit only writes what was actually chosen. The Quick Edit
		 * fieldset is not reused here on purpose: a checkbox cannot say "leave this
		 * alone", so copying it over meant every bulk edit turned those options off
		 * on all the selected campaigns.
		 *
		 * @param string $column_name
		 * @param string $post_type
		 */
		public static function wpematico_add_to_bulk_edit_custom_box($column_name, $post_type) {
			if ('wpematico' !== $post_type || 'status' !== $column_name) {
				return;
			}
			$no_change = __('&mdash; No change &mdash;', 'wpematico');
			$booleans  = array(
				'campaign_feeddate'		=> __('Use feed date', 'wpematico'),
				'campaign_allowpings'	=> __('Allow pings', 'wpematico'),
				'campaign_linktosource' => __('Title links to source', 'wpematico'),
				'campaign_strip_links'	=> __('Strip links', 'wpematico'),
			);
			?>
			<fieldset class="inline-edit-col-right wpematico-bulk-options">
				<div class="inline-edit-col">
					<h4><?php esc_html_e('Campaign Options', 'wpematico'); ?></h4>
					<label>
						<span class="title"><?php esc_html_e('Items per fetch', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<input type="number" min="0" name="campaign_max" class="campaign_max" value="" placeholder="<?php echo esc_attr__('No change', 'wpematico'); ?>">
						</span>
					</label>
					<label>
						<span class="title"><?php esc_html_e('Author', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<?php
							wp_dropdown_users(array(
								'name'				=> 'campaign_author',
								'show_option_none'	=> $no_change,
								'option_none_value' => '',
								'selected'			=> '',
							));
							?>
						</span>
					</label>
					<label>
						<span class="title"><?php esc_html_e('Discussion', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<select name="campaign_commentstatus">
								<option value=""><?php echo esc_html($no_change); ?></option>
								<option value="open"><?php esc_html_e('Open', 'wpematico'); ?></option>
								<option value="closed"><?php esc_html_e('Closed', 'wpematico'); ?></option>
								<option value="registered_only"><?php esc_html_e('Registered only', 'wpematico'); ?></option>
							</select>
						</span>
					</label>
					<label>
						<span class="title"><?php esc_html_e('Post type', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<select name="campaign_customposttype">
								<option value=""><?php echo esc_html($no_change); ?></option>
								<?php
								foreach (get_post_types(array('public' => true), 'names', 'and') as $posttype) {
									if ($posttype == 'wpematico') {
										continue;
									}
									echo '<option value="' . esc_attr($posttype) . '">' . esc_html($posttype) . '</option>';
								}
								?>
							</select>
						</span>
					</label>
					<label>
						<span class="title"><?php esc_html_e('Status', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<select name="campaign_posttype">
								<option value=""><?php echo esc_html($no_change); ?></option>
								<?php
								foreach (WPeMatico_functions::getAllStatuses() as $status) {
									if (in_array($status->name, array('future', ''))) {
										continue;
									}
									echo '<option value="' . esc_attr($status->name) . '">' . esc_html($status->label) . '</option>';
								}
								?>
							</select>
						</span>
					</label>
					<?php if (current_theme_supports('post-formats')) :
						$post_formats = get_theme_support('post-formats');
						if (is_array($post_formats[0])) : ?>
					<label>
						<span class="title"><?php esc_html_e('Post format', 'wpematico'); ?></span>
						<span class="input-text-wrap">
							<select name="campaign_post_format">
								<option value=""><?php echo esc_html($no_change); ?></option>
								<option value="0"><?php echo esc_html(get_post_format_string('standard')); ?></option>
								<?php foreach ($post_formats[0] as $format) : ?>
									<option value="<?php echo esc_attr($format); ?>"><?php echo esc_html(get_post_format_string($format)); ?></option>
								<?php endforeach; ?>
							</select>
						</span>
					</label>
					<?php endif; endif; ?>
					<?php foreach ($booleans as $field => $label) : ?>
						<label>
							<span class="title"><?php echo esc_html($label); ?></span>
							<span class="input-text-wrap">
								<select name="<?php echo esc_attr($field); ?>">
									<option value=""><?php echo esc_html($no_change); ?></option>
									<option value="1"><?php esc_html_e('Yes', 'wpematico'); ?></option>
									<option value="0"><?php esc_html_e('No', 'wpematico'); ?></option>
								</select>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<?php
		}

		static function save_quick_edit_post($post_id) {
			//wp_die('save_quick_edit_post'.print_r($_POST,1));
			$slug  = 'wpematico';
			if (!isset($_POST['post_type']) || ( $slug !== $_POST['post_type'] ))
				return $post_id;
			if (!current_user_can('edit_post', $post_id))
				return $post_id;
			$_POST += array("{$slug}_edit_nonce" => '');
			if (!wp_verify_nonce(sanitize_key(wp_unslash($_POST["{$slug}_edit_nonce"])), plugin_basename(__FILE__))) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- defaulted on the line above.
				wp_die('No verify nonce' /* .print_r($_POST,1) */);
				return;
			}

			$nivelerror = error_reporting(E_ERROR | E_WARNING | E_PARSE); // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- the campaign log sets its own error level during a run.

			$campaign = WPeMatico::get_campaign($post_id);
			$posdata  = $_POST;

			foreach (self::posted_quick_edit_fields() as $field) {
				switch ($field) {
					// Rendered only under a condition (the theme supports post formats,
					// the post type has categories), so an absent key means the form did
					// not offer the control, not that the value was cleared. The category
					// checklist always posts its hidden 0, so it is there when shown.
					case 'campaign_post_format':
					case 'post_category':
						if (!isset($posdata[$field])) {
							break;
						}
						// The checklist always posts a hidden 0 as its marker; it is not a term.
					$campaign[$field] = ('post_category' === $field)
							? array_values(array_filter(array_map('absint', (array) $posdata[$field])))
							: sanitize_text_field($posdata[$field]);
						break;

					case 'campaign_max':
					case 'campaign_author':
						$campaign[$field] = isset($posdata[$field]) ? absint($posdata[$field]) : 0;
						break;

					// A post type and a post status are registered as keys, so they are read
					// as keys; the other two are free text.
					case 'campaign_customposttype':
					case 'campaign_posttype':
						$defaults		  = array(
							'campaign_customposttype' => 'post',
							'campaign_posttype'		  => 'publish',
						);
						$campaign[$field] = isset($posdata[$field]) ? sanitize_key($posdata[$field]) : $defaults[$field];
						if (empty($campaign[$field])) {
							$campaign[$field] = $defaults[$field];
						}
						break;

					case 'campaign_commentstatus':
					case 'campaign_tags':
						$defaults		  = array(
							'campaign_commentstatus' => 'closed',
							'campaign_tags'			 => '',
						);
						$campaign[$field] = isset($posdata[$field]) ? sanitize_text_field($posdata[$field]) : $defaults[$field];
						break;

					// Checkboxes: the form renders them, so an absent key is an unchecked box.
					default:
						$campaign[$field] = !empty($posdata[$field]);
						break;
				}
			}

			$campaign = apply_filters('wpematico_check_campaigndata', $campaign);

			error_reporting($nivelerror); // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- the campaign log sets its own error level during a run.

			// The status and the author of the imported posts are settled against the rights
			// of the user saving the campaign.
			$campaign = wpematico_apply_campaign_editing_rights($campaign);

			WPeMatico::update_campaign($post_id, $campaign);

			return $post_id;
		}

		/**
		 * Campaign fields the Quick Edit form renders, and the only ones its save
		 * may write. A field missing from this list keeps its stored value.
		 *
		 * @return string[]
		 */
		private static function quick_edit_fields() {
			return array(
				'campaign_max',
				'campaign_author',
				'campaign_commentstatus',
				'campaign_customposttype',
				'campaign_posttype',
				'campaign_post_format',
				'campaign_tags',
				'campaign_feeddate',
				'campaign_allowpings',
				'campaign_linktosource',
				'campaign_strip_links',
				'post_category',
			);
		}

		/**
		 * The fields the submitted form declared it carries, always narrowed to the
		 * ones Quick Edit owns. An older cached form without the marker is taken to
		 * carry all of them, which is what it did.
		 *
		 * @return string[]
		 */
		private static function posted_quick_edit_fields() {
			if (!isset($_POST['wpematico_quick_edit_fields'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
				return self::quick_edit_fields();
			}
			$declared = explode(',', sanitize_text_field(wp_unslash($_POST['wpematico_quick_edit_fields']))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.

			return array_intersect(self::quick_edit_fields(), $declared);
		}

		/**
		 * Saving the 'Bulk Edit' data is a little trickier because we have
		 * to get JavaScript involved. WordPress saves their bulk edit data
		 * via AJAX so, guess what, so do we.
		 *
		 * Your javascript will run an AJAX function to save your data.
		 * This is the WordPress AJAX function that will handle and save your data.
		 */
		static function manage_wpematico_save_bulk_edit() {
			// Verify user permissions and nonce
			if (!is_user_logged_in() || !current_user_can(WPeMatico_Capabilities::MANAGE) || !isset($_POST['wpnonce']) || !wp_verify_nonce(sanitize_key(wp_unslash($_POST['wpnonce'])), 'wpematico-campaigns-list-nonce')) {
				wp_send_json_error(__('Security check failed.', 'wpematico'), 403);
			}

			// Retrieve post IDs
			$post_ids = isset($_POST['post_ids']) && is_array($_POST['post_ids']) ? array_map('absint', $_POST['post_ids']) : null;

			if (empty($post_ids)) {
				wp_send_json_error(__('No post IDs provided.', 'wpematico'), 400);
			}

			// Prepare data to update. Every control of the Bulk Edit row defaults to
			// "No change" and is left out of the request when it is still on it, so
			// an absent or empty field is null here and the stored value is kept.
			// Reading them as "unchecked" / 0 / "closed" instead is what made a bulk
			// edit reset these options on every campaign selected.
			$statuses = wp_list_pluck(WPeMatico_functions::getAllStatuses(), 'name');
			$formats  = current_theme_supports('post-formats') ? (array) get_theme_support('post-formats')[0] : array();

			$update_data = [
				'campaign_max'           => self::bulk_edit_int('campaign_max'),
				'campaign_author'        => self::bulk_edit_int('campaign_author'),
				'campaign_commentstatus' => self::bulk_edit_text('campaign_commentstatus', array('open', 'closed', 'registered_only')),
				'campaign_customposttype'=> self::bulk_edit_text('campaign_customposttype', array_values(get_post_types(array('public' => true), 'names', 'and'))),
				'campaign_posttype'      => self::bulk_edit_text('campaign_posttype', array_values($statuses)),
				'campaign_post_format'   => self::bulk_edit_text('campaign_post_format', array_merge(array('0'), $formats)),
				'campaign_feeddate'      => self::bulk_edit_bool('campaign_feeddate'),
				'campaign_allowpings'    => self::bulk_edit_bool('campaign_allowpings'),
				'campaign_linktosource'  => self::bulk_edit_bool('campaign_linktosource'),
				'campaign_strip_links'   => self::bulk_edit_bool('campaign_strip_links'),
			];

			if (!array_filter($update_data, function ($value) {
					return !is_null($value);
				})) {
				wp_send_json_error(__('Nothing to change: every option was left on "No change".', 'wpematico'), 400);
			}

			// Update each campaign
			foreach ($post_ids as $post_id) {
				if ('wpematico' !== get_post_type($post_id) || !current_user_can('edit_post', $post_id)) {
					continue;
				}

				$campaign = WPeMatico::get_campaign($post_id);

				if (is_wp_error($campaign)) {
					continue; // Skip if campaign data is invalid
				}

				// Update campaign data
				foreach ($update_data as $key => $value) {
					if (!is_null($value)) {
						$campaign[$key] = $value;
					}
				}

				// Apply filters and save campaign
				$campaign = apply_filters('wpematico_check_campaigndata', $campaign);

				// The status and the author of the imported posts are settled against the
				// rights of the user saving the campaign, as on every other campaign save.
				$campaign = wpematico_apply_campaign_editing_rights($campaign);

				$campaign = apply_filters('wpematico_presave_campaign', $campaign);
				WPeMatico::update_campaign($post_id, $campaign);
			}
			WPeMatico::add_wp_notice([ 'text' => __('Campaigns updated successfully.', 'wpematico'), 'below-h2' => false]);
			// Send success response
			wp_send_json_success(__('Campaigns updated successfully.', 'wpematico'), 200);
		}

		/**
		 * Bulk Edit field readers. They all answer null for "No change", which the
		 * update loop skips, so an option nobody touched keeps its stored value.
		 */
		private static function bulk_edit_int($field) {
			return (isset($_POST[$field]) && '' !== $_POST[$field]) ? absint($_POST[$field]) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
		}

		private static function bulk_edit_text($field, array $allowed) {
			$value = isset($_POST[$field]) ? sanitize_text_field(wp_unslash($_POST[$field])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.

			return in_array($value, $allowed, true) ? $value : null;
		}

		private static function bulk_edit_bool($field) {
			if (!isset($_POST[$field]) || '' === $_POST[$field]) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
				return null;
			}

			return '1' === sanitize_key(wp_unslash($_POST[$field])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
		}
	}

	endif;
// class
WPeMatico_Campaigns::hooks();
?>