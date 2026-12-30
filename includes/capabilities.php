<?php
/**
 * Who can manage campaigns.
 *
 * Campaigns have their own capabilities. A user of an allowed role gets each of
 * them when the same capability over posts is theirs, so a role does with
 * campaigns what it does with entries. Nothing is written to the roles.
 *
 * @package WPeMatico
 */

defined('ABSPATH') || exit;

class WPeMatico_Capabilities {

	const SINGULAR = 'wpematico_campaign';
	const PLURAL   = 'wpematico_campaigns';

	/** Capability to create and run campaigns. */
	const MANAGE = 'edit_wpematico_campaigns';

	/** Set by the update while its notice has not been dismissed. */
	const NOTICE_OPTION = 'wpematico_roles_notice';

	public static function hooks() {
		add_filter('user_has_cap', array(__CLASS__, 'grant'), 10, 4);
		add_action('admin_notices', array(__CLASS__, 'notice'));
		add_action('wp_ajax_wpematico_dismiss_roles_notice', array(__CLASS__, 'dismiss_notice'));
	}

	/**
	 * Roles that can manage campaigns. The administrator is always one of them.
	 *
	 * @return string[]
	 */
	public static function roles() {
		$cfg   = get_option('WPeMatico_Options');
		$roles = (is_array($cfg) && isset($cfg['campaign_roles'])) ? (array) $cfg['campaign_roles'] : array();
		/**
		 * Filters the roles that can manage campaigns.
		 *
		 * @param string[] $roles Role slugs.
		 */
		$roles = (array) apply_filters('wpematico_campaign_roles', array_values($roles));
		$roles[] = 'administrator';
		return array_values(array_unique($roles));
	}

	/**
	 * Adds the campaign capabilities asked for to the users who have access.
	 */
	public static function grant($allcaps, $caps, $args, $user) {
		$suffix = '_' . self::PLURAL;
		$wanted = array();
		foreach ((array) $caps as $cap) {
			if (is_string($cap) && substr($cap, -strlen($suffix)) === $suffix) {
				$wanted[] = $cap;
			}
		}
		if (!$wanted) {
			return $allcaps;
		}
		if (empty($allcaps['manage_options']) && !array_intersect((array) $user->roles, self::roles())) {
			return $allcaps;
		}
		foreach ($wanted as $cap) {
			$post_cap = substr($cap, 0, -strlen($suffix)) . '_posts';
			if (!empty($allcaps[$post_cap])) {
				$allcaps[$cap] = true;
			}
		}
		return $allcaps;
	}

	/**
	 * Roles ticked when a site updates from a version without this setting: the
	 * editor, and every role that owns campaigns.
	 *
	 * @return string[]
	 */
	public static function roles_in_use() {
		global $wpdb;
		$roles   = array('administrator', 'editor');
		$authors = $wpdb->get_col("SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_type = 'wpematico' AND post_status NOT IN ('trash', 'auto-draft')"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API covers this query.
		foreach ($authors as $author) {
			$user = get_userdata((int) $author);
			if ($user) {
				$roles = array_merge($roles, (array) $user->roles);
			}
		}
		return array_values(array_unique($roles));
	}

	/** Keeps a site that updates working as it did. */
	public static function migrate() {
		$cfg = get_option('WPeMatico_Options');
		if (!is_array($cfg) || isset($cfg['campaign_roles'])) {
			return;
		}
		$cfg['campaign_roles'] = self::roles_in_use();
		update_option('WPeMatico_Options', $cfg);
		if (array_diff($cfg['campaign_roles'], array('administrator'))) {
			update_option(self::NOTICE_OPTION, 1);
		}
	}

	public static function settings_url() {
		return admin_url('admin.php?page=wpematico_settings&section=backend_tools#wpematico-campaign-access');
	}

	public static function notice() {
		if (!get_option(self::NOTICE_OPTION) || !current_user_can('manage_options')) {
			return;
		}
		$names = array();
		foreach (self::roles() as $role) {
			if (isset(wp_roles()->role_names[$role])) {
				$names[] = translate_user_role(wp_roles()->role_names[$role]);
			}
		}
		?>
		<div class="notice notice-warning is-dismissible" id="wpematico-roles-notice" data-nonce="<?php echo esc_attr(wp_create_nonce('wpematico-roles-notice')); ?>">
			<p><strong><?php esc_html_e('WPeMatico: you now decide who can manage campaigns.', 'wpematico'); ?></strong></p>
			<p>
				<?php
				/* translators: %s: list of role names. */
				echo esc_html(sprintf(__('Roles with access today: %s.', 'wpematico'), implode(', ', $names)));
				echo ' ';
				esc_html_e('Nothing changed for your users. Untick the roles that should not create or run campaigns.', 'wpematico');
				?>
			</p>
			<p><a class="button button-primary" href="<?php echo esc_url(self::settings_url()); ?>"><?php esc_html_e('Review access', 'wpematico'); ?></a></p>
		</div>
		<script>
		document.addEventListener('click', function (e) {
			var box = e.target.closest && e.target.closest('#wpematico-roles-notice .notice-dismiss');
			if (!box) {
				return;
			}
			var data = new FormData();
			data.append('action', 'wpematico_dismiss_roles_notice');
			data.append('nonce', document.getElementById('wpematico-roles-notice').getAttribute('data-nonce'));
			window.fetch(window.ajaxurl, {method: 'POST', body: data, credentials: 'same-origin'});
		});
		</script>
		<?php
	}

	public static function dismiss_notice() {
		if (!check_ajax_referer('wpematico-roles-notice', 'nonce', false) || !current_user_can('manage_options')) {
			wp_send_json_error(null, 403);
		}
		delete_option(self::NOTICE_OPTION);
		wp_send_json_success();
	}
}

WPeMatico_Capabilities::hooks();
