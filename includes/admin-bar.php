<?php
/**
 * WPeMatico shortcuts in the toolbar, for site administrators, on the admin and the frontend.
 *
 * @package WPeMatico
 */
if (!defined('ABSPATH')) {
	exit;
}

class WPeMatico_Admin_Bar {

	const CHECKOUT_URL = 'https://wpematico.com/site-checkout/';

	private static $modal_printed = false;

	public static function hooks() {
		add_action('admin_bar_menu', array(__CLASS__, 'menu'), 90);
		add_action('admin_bar_init', array(__CLASS__, 'assets'));
	}

	private static function visible() {
		return is_admin_bar_showing() && current_user_can('manage_options');
	}

	private static function shows_upgrade() {
		return !defined('WPEMATICOPRO_VERSION') && !defined('WPEFULLCONTENT_VERSION');
	}

	public static function items() {
		$tools = admin_url('admin.php?page=wpematico_tools');
		$items = array(
			'dashboard'   => array(__('Dashboard', 'wpematico'), admin_url('admin.php?page=wpematico_dashboard')),
			'campaigns'   => array(__('Campaigns', 'wpematico'), admin_url('edit.php?post_type=wpematico')),
			'feed-list'   => array(__('Feed List', 'wpematico'), add_query_arg(array('tab' => 'tools', 'section' => 'feed_list'), $tools)),
			'settings'    => array(__('Settings', 'wpematico'), admin_url('admin.php?page=wpematico_settings')),
			'status'      => array(__('System Status', 'wpematico'), add_query_arg(array('tab' => 'debug_info', 'section' => 'debug_file'), $tools)),
			'extensions'  => array(__('Extensions', 'wpematico'), admin_url('plugins.php?page=wpemaddons')),
		);
		if (self::shows_upgrade()) {
			$items['upgrade'] = array(__('Upgrade', 'wpematico'), self::CHECKOUT_URL);
		}
		return $items;
	}

	public static function menu($wp_admin_bar) {
		if (!self::visible()) {
			return;
		}
		$wp_admin_bar->add_node(array(
			'id'    => 'wpematico',
			'title' => '<span class="wpematico-ab-icon" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('WPeMatico', 'wpematico') . '</span>',
			'href'  => admin_url('admin.php?page=wpematico_dashboard'),
		));
		foreach (self::items() as $id => $item) {
			$node = array(
				'parent' => 'wpematico',
				'id'     => 'wpematico-' . $id,
				'title'  => esc_html($item[0]),
				'href'   => $item[1],
			);
			if ('upgrade' === $id) {
				$node['meta'] = array('target' => '_blank', 'rel' => 'noopener');
			}
			$wp_admin_bar->add_node($node);
		}
	}

	public static function assets() {
		if (!self::visible()) {
			return;
		}
		$hook = is_admin() ? 'admin_enqueue_scripts' : 'wp_enqueue_scripts';
		add_action($hook, array(__CLASS__, 'styles'));
		if (self::shows_upgrade()) {
			add_action(is_admin() ? 'admin_footer' : 'wp_footer', array(__CLASS__, 'checkout_modal'));
		}
	}

	public static function styles() {
		$icon = esc_url(WPEMATICO_PLUGIN_URL . 'images/robotico-helmet.png');
		wp_add_inline_style('admin-bar', "#wpadminbar #wp-admin-bar-wpematico > .ab-item .wpematico-ab-icon{display:inline-block;width:20px;height:20px;vertical-align:middle;background:url({$icon}) center/contain no-repeat;}"
			. "#wpadminbar #wp-admin-bar-wpematico-extensions > .ab-item{color:#7cc048;}");
		if (self::shows_upgrade()) {
			wp_enqueue_style('wpematico-modalpop', WPEMATICO_PLUGIN_URL . 'assets/css/modalpop.css', array(), WPEMATICO_VERSION);
		}
	}

	/**
	 * The membership checkout, in a popup. Shared by the toolbar and the Dashboard card.
	 */
	public static function checkout_modal() {
		if (self::$modal_printed) {
			return;
		}
		self::$modal_printed = true;
		?>
		<div id="wpe-site-checkout" class="wpe_modal_log-box fade" style="display:none;">
			<div id="wpe-site-checkout-content" class="wpe_modal_log-body">
				<a href="#" class="wpe_modal_log-close" aria-label="<?php esc_attr_e('Close', 'wpematico'); ?>"><span class="dashicons dashicons-no-alt"></span></a>
				<div class="wpe-iframe-container"></div>
			</div>
		</div>
		<script>
		(function () {
			var modal = document.getElementById('wpe-site-checkout');
			function close() {
				modal.style.display = 'none';
				modal.classList.remove('active');
				document.body.classList.remove('wpe_modal_log-is-active');
				modal.querySelector('.wpe-iframe-container').innerHTML = '';
			}
			document.addEventListener('click', function (e) {
				var link = e.target.closest('.wpe-site-checkout-link, #wp-admin-bar-wpematico-upgrade > a');
				if (link) {
					e.preventDefault();
					var frame = document.createElement('iframe');
					frame.title = 'OnSite Checkout';
					frame.width = '100%';
					frame.height = '100%';
					frame.src = <?php echo wp_json_encode(self::CHECKOUT_URL); ?>;
					frame.setAttribute('frameborder', '0');
					frame.setAttribute('allowfullscreen', '');
					modal.querySelector('.wpe-iframe-container').replaceChildren(frame);
					modal.style.display = '';
					modal.classList.add('active');
					document.body.classList.add('wpe_modal_log-is-active');
				} else if (e.target === modal || e.target.closest('#wpe-site-checkout .wpe_modal_log-close')) {
					e.preventDefault();
					close();
				}
			});
		})();
		</script>
		<?php
	}
}

WPeMatico_Admin_Bar::hooks();
