<?php
/**
 * WPeMatico plugin for WordPress
 * WPeMatico_Cron
 * Contains all the methods to run scheduled campaign from external call.
 * @package   wpematico
 * @link      https://github.com/etruel/wpematico
 * @author    Esteban Truelsegaard <etruel@etruel.com>
 * @copyright 2006-2018 Esteban Truelsegaard
 * @license   GPL v2 or later
 */

// don't load directly
if ( !defined('ABSPATH') ){
	header( 'Status: 403 Forbidden' );
	header( 'HTTP/1.1 403 Forbidden' );
	exit();
}

if ( ! class_exists( 'WPeMatico_Cron' ) )  {

	class WPeMatico_Cron {

		public static function hooks() {
			add_action('admin_post_wpematico_cron', array(__CLASS__, 'cron_http'));
			add_action( 'admin_post_nopriv_wpematico_cron', array(__CLASS__, 'cron_http') );

		}

		public static function cron_http() {

			$cfg = WPeMatico::check_options( get_option( 'WPeMatico_Options' ) );

			if($cfg['logexternalcron']) {
				$upload_dir = wp_upload_dir(); 
				//try open log file on uploads dir 
				if($upload_dir['error']==FALSE) {
					$filedir = $upload_dir['basedir'].'/';
				}else {  //if can't open in uploads dir try in this dir
					$filedir = '';	
				}
			}

			/**
			 *  check password only when set_cron_code=true
			 */
			if( $cfg['set_cron_code'] ) {
				$code = isset($_REQUEST['code']) && is_string($_REQUEST['code']) ? sanitize_text_field(wp_unslash($_REQUEST['code'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the external cron is authenticated by its secret code.
				if ( '' === $code || !hash_equals( (string) $cfg['cron_code'], $code ) ) {
					die('Warning! cron.php was called with the wrong password or without one!');
				}
			}
			

			/**
			 * WP Cron deactivated, works in normal way with campaign squeduler cronnextrun
			 */
			$disablewpcron = false;
			if($cfg['disablewpcron']) {
				$disablewpcron = true;
			}
			/**
			 * WPeMatico schedulers deactivated, works running all campaigns at once without check cronnextrun
			 * @todo check parameters to run every campaign individually with a campaign ID and a password
			 */
			$dontruncron = false;
			if($cfg['dontruncron']) { 
				$dontruncron = true;
			}

			/**
			 * 
			 */
			if(!$disablewpcron && !$dontruncron) {
				die( "To use this file you must deactivate cron on WPeMatico Settings Page in WordPress admin." );
			}
			$file_handle = false;
			$args = array( 'post_type' => 'wpematico', 'orderby' => 'ID', 'order' => 'ASC', 'numberposts' => -1 );
			$campaigns = get_posts( $args );
			foreach( $campaigns as $post ) {
				$campaign = WPeMatico :: get_campaign( $post->ID );
				$activated = $campaign['activated'];
				$cronnextrun = $campaign['cronnextrun'];
				if ( !$activated )
					continue;
				if ( $cronnextrun <= time() || $dontruncron ) {
					if($cfg['logexternalcron']) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming log of the external cron.
						@$file_handle = fopen($filedir.sanitize_file_name($post->post_title.".txt.log"), "w+");  //wpemextcron.txt.log
						$msg = 'Running WPeMatico external WP-Cron'."\n";
						self::log($file_handle , $msg.PHP_EOL); 
						$msg = $post->post_title.' '."\n";
						self::log($file_handle , $msg.PHP_EOL); 
						
					}
					$msg = WPeMatico::wpematico_dojob( $post->ID );
					
					if($cfg['logexternalcron']) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- the line break at the end has to stay.
						$msg = html_entity_decode(strip_tags($msg), ENT_QUOTES, 'UTF-8');
						$msg .= "\n";
						self::log($file_handle , $msg . PHP_EOL); 
						
					}	
				}
			}

			if($cfg['logexternalcron'] && $file_handle != false ) {
				$msg = ' Success !'."\n";
				self::log($file_handle , $msg.PHP_EOL); echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed plain text.
				if($file_handle!==FALSE) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- streaming log of the external cron.
					fclose($file_handle ); 
				}
			}

			die('Completed.');
		}

		public static function log($handle, $msg) {

			if($handle!==FALSE) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- streaming log of the external cron.
				fwrite($handle , $msg . PHP_EOL);
			}
			echo '<pre>' . esc_html($msg) . '</pre>';
		}

	}

}
WPeMatico_Cron::hooks();