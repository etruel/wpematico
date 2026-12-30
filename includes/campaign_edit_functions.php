<?php 
// don't load directly 
if ( !defined('ABSPATH') ) {
	header( 'Status: 403 Forbidden' );
	header( 'HTTP/1.1 403 Forbidden' );
	exit();
}

if ( class_exists( 'WPeMatico_Campaign_edit_functions' ) ) return;

class WPeMatico_Campaign_edit_functions {

	public static function create_meta_boxes() {
		global $post, $current_screen, $campaign_data, $cfg,$helptip;
		require( dirname( __FILE__ ) . '/campaign_help.php' );
		$campaign_data = WPeMatico :: get_campaign ($post->ID); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- local scope of a file included inside a function.
//		$campaign_data = apply_filters('wpematico_check_campaigndata', $campaign_data);
		$cfg = get_option(WPeMatico :: OPTION_KEY); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- local scope of a file included inside a function.
		$cfg = apply_filters('wpematico_check_options', $cfg); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- local scope of a file included inside a function.

		do_action('wpematico_create_metaboxes_before', $campaign_data, $cfg); 
	//	add_meta_box( $id, $title, $callback, $post_type, $context, $priority, $callback_args );
		add_meta_box( 'campaign_types', '<span class="dashicons dashicons-tickets-alt"> </span> '.__( 'Campaign Type','wpematico'),  array('WPeMatico_Campaign_edit', 'campaign_type_box'), 'wpematico', 'side', 'high' );
		if ( current_theme_supports( 'post-formats' ) )
		add_meta_box( 'post_format-box', '<span class="dashicons dashicons-format-status"> </span> '.__('Campaign Posts Format','wpematico'). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['postformat'].'" title="'.$helptip['postformat'].'"></span>', array( 'WPeMatico_Campaign_edit' ,'format_box'),'wpematico','side', 'default' );
		add_meta_box( 'category-box', '<span class="dashicons dashicons-category"> </span> '.__('Campaign Categories','wpematico'). '<span class="dashicons dashicons-warning help_tip"  title-heltip="'.$helptip['category'].'"   title="'. $helptip['category'].'"></span>', array( 'WPeMatico_Campaign_edit' ,'cat_box'),'wpematico','side', 'default' );
		add_meta_box( 'post_tag-box', '<span class="dashicons dashicons-tag"> </span> '.__('Tags generation', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['tags'].'" title="'. $helptip['tags'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'tags_box' ),'wpematico','side', 'default' );
		add_meta_box( 'log-box', '<span class="dashicons dashicons-paperclip"> </span> '.__('Send log', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['sendlog'].'"  title="'. $helptip['sendlog'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'log_box' ),'wpematico','side', 'default' );

		add_meta_box( 'feeds-box', '<span class="dashicons dashicons-rss"> </span> '.__('Feeds for this Campaign', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['feeds'].'" title="'. $helptip['feeds'].'"></span>', array( 'WPeMatico_Campaign_edit'  ,'feeds_box' ),'wpematico','normal', 'default' );
		add_meta_box( 'youtube-box', '<span class="dashicons dashicons-video-alt3"> </span> '.__('YouTube feeds for this Campaign', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['feed_url'].'" title="'. $helptip['feed_url'].'"></span>', array( 'WPeMatico_Campaign_edit'  ,'youtube_box' ),'wpematico','normal', 'high' );
		
		add_meta_box( 'bbpress-box', '<span class="dashicons dashicons-bbpress-logo"> </span> '.__('bbPress Forums Options', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['bbpress'].'" title="'. $helptip['bbpress'].'"></span>', array( 'WPeMatico_Campaign_edit'  ,'bbpress_box' ),'wpematico','normal', 'high' );
		
		add_meta_box( 'xml-campaign-box', '<span class="dashicons dashicons-rss"> </span> '.__('XML Campaign Type', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['XML Campaign Type Box'].'" title="'. $helptip['XML Campaign Type Box'].'"></span>', array( 'WPeMatico_XML_Importer'  ,'metabox' ),'wpematico','normal', 'high' );

		add_meta_box( 'options-box', '<span class="dashicons dashicons-admin-settings"> </span> '.__('Options for this campaign', 'wpematico' ), array(  'WPeMatico_Campaign_edit'  ,'options_box' ),'wpematico','normal', 'default' );
		add_meta_box( 'cron-box', '<span class="dashicons dashicons-backup"> </span> '.__('Schedule Cron', 'wpematico' ), array(  'WPeMatico_Campaign_edit'  ,'cron_box' ),'wpematico','normal', 'default' );
		add_meta_box( 'images-box', '<span class="dashicons dashicons-images-alt2"> </span> '.__('Options for images', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['imgoptions'].'"  title="'. $helptip['imgoptions'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'images_box' ),'wpematico','normal', 'default' );
		add_meta_box( 'audios-box', '<span class="dashicons dashicons-media-audio"> </span> '.__('Options for audios', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['audio_options'].'"  title="'. $helptip['audio_options'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'audio_box' ),'wpematico','normal', 'default' );
		add_meta_box( 'videos-box', '<span class="dashicons dashicons-media-video"> </span> '.__('Options for videos', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['video_options'].'"  title="'. $helptip['video_options'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'video_box' ),'wpematico','normal', 'default' );

		add_meta_box( 'duplicate-box', '<span class="dashicons dashicons-feedback"> </span> '.__('Duplicate controls', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['duplicate_options'].'"  title="'. $helptip['duplicate_options'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'duplicate_box' ),'wpematico','normal', 'default' );
		
		add_meta_box( 'template-box', '<span class="dashicons dashicons-layout"> </span> '.__('Post Template', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['postemplate'].'" title="'. $helptip['postemplate'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'template_box' ),'wpematico','normal', 'default' );
		if ($cfg['enableword2cats'])   // Shown only when enabled in the settings. 
		add_meta_box( 'word2cats-box', '<span class="dashicons dashicons-category"> </span> '.__('Word to Category options', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['wordcateg'].'"   title="'. $helptip['wordcateg'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'word2cats_box' ),'wpematico','normal', 'default' );
		if ($cfg['enablerewrite'])   // Shown only when enabled in the settings. 
		add_meta_box( 'rewrite-box', '<span class="dashicons dashicons-image-rotate-right"> </span> '.__('Rewrite options', 'wpematico' ). '<span class="dashicons dashicons-warning help_tip" title-heltip="'.$helptip['rewrites'].'" title="'. $helptip['rewrites'].'"></span>', array(  'WPeMatico_Campaign_edit'  ,'rewrite_box' ),'wpematico','normal', 'default' );
		//***** Call nonstatic
		// Publish Meta_box edited
		add_action('post_submitbox_start', array( __CLASS__ ,'post_submitbox_start'), 10, 0); 
		add_action('post_submitbox_start', array(__CLASS__, 'campaign_run_details'), 11, 0);
		//Feed URLs columns
		add_action('wpematico_campaign_feed_header_column', array(__CLASS__, 'headerfeedURL'),10 );
		add_action('wpematico_campaign_feed_body_column', array(__CLASS__, 'bodyfeedURL'),10,3 );
		//wizard script
		add_action('admin_footer',array(__CLASS__,'campaign_wizard'));
		do_action('wpematico_create_metaboxes',$campaign_data,$cfg); 

	}
	
	/**
	* Static function headerfeedURL
	* @access public
	* @return void
	* @since 2.1
	*/
	public static function headerfeedURL() {
		?><div class="feed_column"><?php esc_html_e('Feed URL', 'wpematico'  ) ?></div><?php
	}
	
	/**
	* Static function bodyfeedURL
	* @access public
	* @return void
	* @since 2.1
	*/
	public static function bodyfeedURL($feed, $cfg, $i ) {
		// Tools lives under the WPeMatico menu since 2.9: the old edit.php?post_type=…
		// address answers "Cannot load wpematico_tools." add_query_arg() also encodes
		// the feed URL, which the hand-built string did not, so a feed carrying its own
		// query string used to truncate the link.
		$feedViewer = add_query_arg(array(
			'page'	   => 'wpematico_tools',
			'tab'	   => 'tools',
			'section'  => 'feed_viewer',
			'feedlink' => $feed,
				), admin_url('admin.php'));
		?>
		<div class="feed_column" id="">
			<input name="campaign_feeds[<?php echo esc_attr($i); ?>]" type="text" value="<?php echo (isset($feed)) ? esc_url($feed) : '';  ?>" class="large-text feedinput"/> <a href="<?php echo esc_url("$feedViewer") ?>" title="<?php esc_attr_e('Feed Viewer', 'wpematico')?>" target="_Blank" class="wpefeedlink href-eye"><span class="dashicons dashicons-visibility"></span></a><a href="<?php echo (isset($feed)) ? esc_url($feed) : '';  ?>" title="<?php esc_html_e('Open URL in a new browser tab', 'wpematico' ); ?>" target="_Blank" class="wpefeedlink"><span class="dashicons dashicons-external"></span></a>
		</div>
		<?php
	}
	
	/**
	* Static function submitbox
	* @access public
	* @return void
	* @since 1.8.0
	*/
	public static function campaign_run_details() {
		global $post, $campaign_data;
		$activated = (bool)$campaign_data['activated']; 
		$lastrun = get_post_meta($post->ID, 'lastrun', true);
		$lastrun = (isset($lastrun) && !empty($lastrun) ) ? $lastrun :  $campaign_data['lastrun']; 
		$lastruntime = (isset($campaign_data['lastruntime'])) ? $campaign_data['lastruntime'] : ''; 
		
		$postscount = get_post_meta($post->ID, 'postscount', true);
		$lastpostscount = get_post_meta($post->ID, 'lastpostscount', true);
		
		$starttime = WPeMatico::get_campaign_running_since($post->ID);  // run lock drives running state
		// Reading the lock above also clears it when stale and records the timeout.
		$last_timeout = WPeMatico::get_campaign_last_timeout($post->ID);
			//print_r($campaign_data);
			$activated = (bool)$campaign_data['activated']; 
			$atitle = ( $activated ) ? __('Stop and deactivate this campaign', 'wpematico') : __('Activate the schedule', 'wpematico');
			if ($starttime>0) {  // Running play verde & grab rojo & stop gris
				$runtime=time()-$starttime;

				$lbotones = '<button type="button" disabled class="cpanelbutton dashicons dashicons-controls-play green"></button>';
				if ($activated) { // Active play green & grab rojo & stop gris
					$lbotones.= '<button type="button" disabled class="cpanelbutton dashicons dashicons-update red"></button>'; // To activate
				} else {  // Inactive play verde & grab black & stop grey
					$lbotones.= '<button type="button" class="cpanelbutton dashicons dashicons-update" btn-href="'.WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','toggle').'&campaign_edit=true" title="' . $atitle . '"></button>'; // To activate
				}
//				$lbotones.= "<span class='cpanelbutton stop grey'></span>"; // To stop				
				$lbotones.= '<button type="button" class="cpanelbutton dashicons dashicons-controls-pause" btn-href="'.WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','clear').'&campaign_edit=true" title="' . __('Break fetching and restore campaign', 'wpematico') . '"></button>'; // To deactivate
				
			}elseif ($activated) { // Running play gris & grab rojo & stop gris
				$lbotones = '<button type="button" class="cpanelbutton dashicons dashicons-controls-play" id="run_now" title="' . esc_attr(__('Run Once', 'wpematico')) . '"></button>';// To run now
				$lbotones.= '<button type="button" disabled class="cpanelbutton dashicons dashicons-update red"></button>'; // To stop
				$lbotones.= '<button type="button" class="cpanelbutton dashicons dashicons-controls-pause" btn-href="'.WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','toggle').'&campaign_edit=true" title="' . $atitle . '"></button>'; // To deactivate
				
			} else {  // Inactive play gris & grab gris & stop black
				$lbotones = '<button type="button" class="cpanelbutton dashicons dashicons-controls-play" id="run_now" title="' . esc_attr(__('Run Once', 'wpematico')) . '"></button>';// To run now
				$lbotones.= '<button type="button" class="cpanelbutton dashicons dashicons-update" btn-href="'.WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','toggle').'&campaign_edit=true" title="' . $atitle . '"></button>'; // To activate
				$lbotones.= '<button type="button" disabled class="cpanelbutton dashicons dashicons-controls-pause grey"></button>'; // To stop
				
			}
		?>
		<div class="wpematico_campaign_details postbox">
			<div class="feed_header">Campaign Control Panel</div>
			<table class="table_wpematico_details">
				<?php 
				if ($activated) : 
					$cronnextrun = WPeMatico :: time_cron_next($campaign_data['cron']);
					$cronnextrun = (isset($cronnextrun) && !empty($cronnextrun) && ($cronnextrun > 0 ) ) ? $cronnextrun : $campaign_data['cronnextrun']; 
				?>
				<tr>
					<td><?php esc_html_e('Next Run:', 'wpematico'); ?></td>
					<td><b class="red wpe_nextrun_date"><?php echo esc_html(wp_date( get_option('date_format').' '. get_option('time_format'), $cronnextrun )); ?></b></td>
				</tr>
				<?php endif; ?>
				<?php // Printed even before the first run, so a manual run can fill them in place.
				$lastrun_style = $lastrun ? '' : ' style="display:none;"'; ?>
				<tr class="wpe_lastrun_row"<?php echo $lastrun_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static style attribute. ?>>
					<td><?php esc_html_e('Last run:', 'wpematico'); ?></td>
					<td class="wpe_lastrun"><?php echo $lastrun ? esc_html(wp_date( get_option('date_format').' '. get_option('time_format'), $lastrun )) : ''; ?></td>
				</tr>
				<tr class="wpe_lastrun_row"<?php echo $lastrun_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static style attribute. ?>>
					<td><?php esc_html_e('Time taken:', 'wpematico'); ?></td>
					<td><span id="lastruntime"><?php echo esc_html($lastruntime); ?></span> <?php esc_html_e('sec.', 'wpematico' ); ?></td>
				</tr>
				<?php if ($starttime <= 0 && !empty($last_timeout)) : ?>
				<tr>
					<td><?php esc_html_e('Run status:', 'wpematico'); ?></td>
					<td><span class="wpe_run_timeout" style="color:red;"><?php
						/* translators: %1$s Seconds the dead run had been holding the lock. %2$s Date and time it was detected. */
						echo esc_html(sprintf(
							/* translators: %1$s: seconds, %2$s: date and time. */ __('Timed out after %1$s sec. on %2$s', 'wpematico'),
							$last_timeout['runtime'],
							wp_date(get_option('date_format') . ' ' . get_option('time_format'), $last_timeout['time'])
						));
					?></span></td>
				</tr>
				<?php endif; ?>
				<tr>
					<td><?php esc_html_e('Last Fetched:', 'wpematico'); ?></td>
					<td><?php echo (int) (!empty($lastpostscount) ? $lastpostscount : $campaign_data['lastpostscount']); ?></td>
				</tr>
				<tr>
					<td><?php esc_html_e('Total fetched:', 'wpematico'); ?></td>
					<td><?php echo (int) (!empty($postscount) ? $postscount : $campaign_data['postscount']); ?></td>
				</tr>
				<?php do_action('wpematico_table_details'); ?>
			</table>
			<table class="wpematico_current_state">
				<tr>
					<td>
					<div id="wpematico_current_state_actions">
						<?php echo $lbotones; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buttons built above with escaped values. ?>
						<button type="button" class="cpanelbutton dashicons dashicons-backup" id="campaign_edit_reset" btn-action='<?php echo esc_url(WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','reset')); ?>&campaign_edit=true' title="<?php esc_html_e('Reset post count', 'wpematico'); ?>"></button>
						<button type="button" class="cpanelbutton dashicons dashicons-editor-unlink" id="campaign_edit_del_hash" btn-action='<?php echo esc_url(WPeMatico_Campaigns::wpematico_action_link( $post->ID , 'display','delhash')); ?>&campaign_edit=true' title="<?php esc_html_e('Delete hash code for duplicates', 'wpematico'); ?>"></button>
						<button type="button" class="cpanelbutton dashicons dashicons-clipboard" id="campaign_edit_see_logs" title="<?php esc_html_e('See last log. (Open a PopUp window)', 'wpematico'); ?>"></button>
						<button type="button" class="cpanelbutton dashicons dashicons-visibility" id="campaign_edit_preview" title="<?php esc_html_e('Preview Campaign', 'wpematico'); ?>"></button>
						<?php do_action('wpematico_current_state_actions'); ?>
					</div>
					</td>
				</tr>
			</table>
			<div class="cpanel-footer"><div id="cpanelnotebar"> </div></div>
		</div>
		
		<?php
	}
	
		//*************************************************************************************
	static function campaign_type_box() {
		global $post, $campaign_data;
		$options = self::campaign_type_options();
		$readonly = ( count($options) == 1 ) ? 'disabled' : '';			
		$echoHtml = '<select id="campaign_type" '.$readonly.' name="campaign_type" style="display:inline;">';
		foreach($options as $key => $option) {
			$echoHtml .= '<option value="'.esc_attr($option["value"]).'"'.  selected( $option["value"], $campaign_data["campaign_type"], false ).'>'.esc_html($option["text"]).'</option>';
		}
		$echoHtml .= '</select>';

		echo $echoHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- select built above with escaped values.
	}
	static function campaign_type_options() {
		$options=array(
			array( 'value'=> 'feed', 'text' => __('Feed (default)', 'wpematico' ), "show"=>array('feeds-box', 'audios-box','videos-box','cron-box','template-box', 'images-box') ),
			array( 'value'=> 'youtube','text' => __('YouTube', 'wpematico' ), "show"=>array('feeds-box','youtube-box', 'audios-box','videos-box', 'cron-box','template-box', 'images-box') ),
			array( 'value'=> 'bbpress','text' => __('bbPress Forums', 'wpematico' ), "show"=>array('feeds-box','bbpress-box', 'audios-box','videos-box','cron-box','template-box', 'images-box') ),
			array( 'value'=> 'xml','text' => __('XML Campaign Type', 'wpematico' ), "show"=>array('xml-campaign-box', 'audios-box','videos-box','cron-box','template-box', 'images-box') ),
			);
		$options = apply_filters('wpematico_campaign_type_options', $options);

		return $options;
	}	
	static function get_campaign_type_by_field($value, $field='value', $return='text') {
		$options =  self::campaign_type_options();
		foreach($options as $key => $option) {
			if ($option[$field]==$value) {
				if($return=='key') return $key;
				else return $option[$return];
			}
		}
		return FALSE;
	}	
	
	
		//*************************************************************************************
	public static function format_box( $post, $box ) {
		global $post, $campaign_data, $helptip;
		if ( current_theme_supports( 'post-formats' ) ) :
			$post_formats = get_theme_support( 'post-formats' );
		$campaign_post_format = $campaign_data['campaign_post_format'];

		if ( is_array( $post_formats[0] ) ) :
			$campaign_post_format = ( @!$campaign_post_format )? '0' : $campaign_data['campaign_post_format'];
		?>
		<div id="post-formats-select">
			<input type="radio" name="campaign_post_format" class="post-format" id="post-format-0" value="0" <?php checked( $campaign_post_format, '0' ); ?> /> <label for="post-format-0" class="post-format-icon post-format-standard"><?php echo esc_html(get_post_format_string( 'standard' )); ?></label>
			<?php foreach ( $post_formats[0] as $format ) : ?>
				<br /><input type="radio" name="campaign_post_format" class="post-format" id="post-format-<?php echo esc_attr( $format ); ?>" value="<?php echo esc_attr( $format ); ?>" <?php checked( $campaign_post_format, $format ); ?> /> <label for="post-format-<?php echo esc_attr( $format ); ?>" class="post-format-icon post-format-<?php echo esc_attr( $format ); ?>"><?php echo esc_html( get_post_format_string( $format ) ); ?></label>
			<?php endforeach; ?><br />
		</div>
	<?php endif; endif;
}

		//************************************************************************************* 
public static function rewrite_box( $post ) {
    global $post, $campaign_data, $helptip;

    // Make sure $campaign_data has the expected structure.
    $campaign_rewrites = isset( $campaign_data['campaign_rewrites'] ) && is_array( $campaign_data['campaign_rewrites'] )
        ? $campaign_data['campaign_rewrites']
        : array( 'origin'=>array(), 'regex'=>array(), 'title'=>array(), 'rewrite'=>array(), 'relink'=>array() );

    ?>
    <p class="he20">
        <span class="left"><?php esc_html_e('Replace words or phrases with your own text, or turn a word into a link.', 'wpematico' ); ?></span>
    </p>
    <div id="rewrites_edit" class="inlinetext">
        <?php for ( $i = 0; $i < count( $campaign_rewrites['origin'] ); $i++ ) : ?>
            <div class="jobtype-select p7 rewrite-row" id="nuevorew" style="display: block;">
                <div id="rw1" class="wi28-inline left-important p4">
                    <div>
                        <span class="left-important"><?php esc_html_e('Origin:','wpematico') ?>&nbsp;&nbsp;</span>

                        <label class="left-important">
                            <input name="campaign_word_option_title[<?php echo esc_attr($i); ?>]"
                                   class="campaign_word_option_title"
                                   type="checkbox"
                                   value="1"
                                   <?php checked( ! empty( $campaign_rewrites['title'][$i] ), true ); ?> />
                            <?php esc_html_e('Title','wpematico') ?>
                        </label>

                        &nbsp;
                        <label class="left-important">
                            <input name="campaign_word_option_regex[<?php echo esc_attr($i); ?>]"
                                   class="campaign_word_option_regex"
                                   type="checkbox"
                                   value="1"
                                   <?php checked( ! empty( $campaign_rewrites['regex'][$i] ), true ); ?> />
                            <?php esc_html_e('RegEx','wpematico') ?>
                        </label>
                    </div>

                    <!-- IMPORTANT: textarea must NOT be self-closed; use esc_textarea() inside -->
                   <textarea class="large-text he35 campaign_word_origin"
						name="campaign_word_origin[<?php echo esc_attr($i); ?>]"><?php
					echo esc_textarea( stripslashes( $campaign_rewrites['origin'][$i] ?? '' ) );
				?></textarea>
                </div>

                <div class="wi28-inline left-important p4">
                    <?php esc_html_e('Rewrite to:','wpematico') ?>
                    <textarea class="large-text he35"
						id="campaign_word_rewrite_<?php echo esc_attr($i); ?>"
						name="campaign_word_rewrite[<?php echo esc_attr($i); ?>]"><?php
					echo esc_textarea( stripslashes( $campaign_rewrites['rewrite'][$i] ?? '' ) );
				?></textarea>
                </div>

                <div id="rw3" class="wi28-inline left-important p4">
                    <?php esc_html_e('ReLink to:','wpematico') ?>
                    <textarea class="large-text he35"
						id="campaign_word_relink_<?php echo esc_attr($i); ?>"
						name="campaign_word_relink[<?php echo esc_attr($i); ?>]"><?php
					echo esc_textarea( stripslashes( $campaign_rewrites['relink'][$i] ?? '' ) );
				?></textarea>
                </div>

                <div class="rowactions-rewrite">
                    <span id="w2cactions">
                        <label title="<?php esc_html_e('Delete this item', 'wpematico' ); ?>"
                               onclick=" jQuery(this).closest('.rewrite-row').find('.campaign_word_origin').val(''); jQuery(this).closest('.rewrite-row').fadeOut(); disable_run_now();"
                               class="bicon delete left"></label>
                    </span>
                </div>
            </div>
        <?php endfor; ?>

        <input id="rew_max" value="<?php echo esc_attr( max(0, $i - 1) ); ?>" type="hidden" name="rew_max" />
    </div>

    <div class="clear"></div>
    <div id="paging-box">
        <a href="javascript:void(0);" class="button-primary add" id="addmorerew" style="font-weight: bold; text-decoration: none;">
            <?php esc_html_e('Add more', 'wpematico' ); ?>.
        </a>
    </div>

    <?php
}

	//**************************************************************************
public static function word2cats_box( $post ) {
	global $post, $campaign_data, $helptip;
	$campaign_wrd2cat = $campaign_data['campaign_wrd2cat'];
	$campaign_w2c_only_use_a_category = $campaign_data['campaign_w2c_only_use_a_category']; 
	$campaign_w2c_the_category_most_used = $campaign_data['campaign_w2c_the_category_most_used']; 
	?>
	<p class="he20">
		<span class="left"><?php esc_html_e('Assign a category when a given word appears in the content.', 'wpematico') ?></span> 
	</p>
	<br/>

	<input name="campaign_w2c_only_use_a_category" id="campaign_w2c_only_use_a_category" class="checkbox" value="1" type="checkbox" <?php checked($campaign_w2c_only_use_a_category, true); ?> />
	<label for="campaign_w2c_only_use_a_category"><?php esc_html_e('Only one category per post', 'wpematico' ); ?></label>
	<!-- <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['audio_cache']); ?>"></span> -->
	<div id="div_campaign_w2c_only_use_a_category" style="margin-left: 20px; <?php if (!$campaign_w2c_only_use_a_category) echo 'display:none;';?>">
			
			<p>
				<input name="campaign_w2c_the_category_most_used" id="campaign_w2c_the_category_most_used" class="checkbox left" value="1" type="checkbox" <?php checked($campaign_w2c_the_category_most_used,true); ?> />
				<label for="campaign_w2c_the_category_most_used"><?php esc_html_e('Use the most repeated word instead of the first one', 'wpematico' ); ?></label> <!-- <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['audio_cache']); ?>"></span> -->
			</p>

	</div>

	<br/>	
	<div id="wrd2cat_edit" class="inlinetext">		
		<?php foreach ($campaign_wrd2cat['word'] as $i => $value) :  ?>

			<div id="w2c_ID<?php echo esc_attr($i); ?>" class="row_word_to_cat">
				<div class="pDiv jobtype-select p7" id="nuevow2c">
					<div id="w1">
						<label><?php esc_html_e('Word:', 'wpematico') ?> <input type="text" size="25" class="regular-text" id="campaign_wrd2cat" name="campaign_wrd2cat[word][<?php echo esc_attr($i); ?>]" value="<?php echo esc_attr(stripslashes(htmlspecialchars_decode(@$campaign_wrd2cat['word'][$i]))); ?>" /></label><br />
						<label><input name="campaign_wrd2cat[title][<?php echo esc_attr($i); ?>]" id="campaign_wrd2cat_title" class="checkbox w2ctitle" value="1" type="checkbox"<?php checked($campaign_wrd2cat['title'][$i],true) ?> /><?php esc_html_e('In the title', 'wpematico'); ?>&nbsp;&nbsp;</label>
						<label><input name="campaign_wrd2cat[regex][<?php echo esc_attr($i); ?>]" id="campaign_wrd2cat_regex" class="checkbox w2cregex" value="1" type="checkbox"<?php checked($campaign_wrd2cat['regex'][$i],true) ?> /><?php esc_html_e('RegEx', 'wpematico'); ?>&nbsp;&nbsp;</label>
						<label><input <?php echo ($campaign_wrd2cat['regex'][$i]) ? 'disabled' : '';?> name="campaign_wrd2cat[cases][<?php echo esc_attr($i); ?>]" id="campaign_wrd2cat_cases" class="checkbox w2ccases" value="1" type="checkbox"<?php checked($campaign_wrd2cat['cases'][$i],true) ?> /><?php esc_html_e('Case sensitive', 'wpematico'); ?>&nbsp;&nbsp;</label>
					</div>
					<div id="c1">
						<?php esc_html_e('To Category:', 'wpematico'); echo ' ';
						wp_dropdown_categories( array(
											'show_option_all'    => '',
											'show_option_none'   => __('Select category', 'wpematico' ),
											'hide_empty'         => 0, 
											'child_of'           => 0,
											'echo'               => 1,
											'selected'           => $campaign_wrd2cat['w2ccateg'][$i],
											'hierarchical'       => 1, 
											'name'               => 'campaign_wrd2cat[w2ccateg]['.$i.']',
											'class'              => 'form-no-clear',
											'id'           		 => 'campaign_wrd2cat_category_'.$i,
											'hide_if_empty'      => false
										));
						?>
					</div>
					<span class="wi10" id="w2cactions">
						<label title="<?php esc_html_e('Delete this item', 'wpematico'); ?>"  class="bicon delete left btn_delete_w2c"></label>
					</span>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<input id="wrd2cat_max" value="<?php echo (int) $i; ?>" type="hidden" name="wrd2cat_max">
	<div class="clear"></div>
	<div id="paging-box">
		<a href="#" class="button-primary add" id="addmorew2c"> <?php esc_html_e('Add more', 'wpematico'); ?></a>
	</div>

	
	<br/>
	<?php 
}


	//*************************************************************************************
public static function template_box( $post ) { 
	global $post, $campaign_data, $cfg, $helptip;
		/**
		 * An action to allow Addons inserts fields before the post template textarea
		 */
		do_action('wpematico_before_template_box',$post, $cfg);
		/**
		 * 
		 */
		
		$campaign_enable_template = $campaign_data['campaign_enable_template'];
		$campaign_template = stripslashes($campaign_data['campaign_template']);
		$template_html	   = esc_textarea($campaign_template);
		if ('' === $template_html && '' !== $campaign_template) {
			// Bytes that are not valid in the site's charset: replace only those, as the browser does.
			$template_html = htmlspecialchars($campaign_template, ENT_QUOTES | ENT_SUBSTITUTE, get_option('blog_charset'));
		}
		//$cfg = get_option(WPeMatico :: OPTION_KEY);
		?>
		<p class="he20"><b><?php esc_html_e('Build every post around the text the feed brings, adding content of your own.', 'wpematico' ) ?></b></p>
		<div id="wpe_post_template_edit" class="inlinetext" style="background: #c1fefe;;padding: 0.5em;">
			<label for="campaign_enable_template">
				<input name="campaign_enable_template" id="campaign_enable_template" class="checkbox" value="1" type="checkbox"<?php checked($campaign_enable_template,true) ?> /> <?php esc_html_e('Use custom posts template', 'wpematico' ) ?>
			</label>
			<div id="postemplatearea" style="<?php echo (checked($campaign_enable_template,true))?'':'display:none'; ?>">
				<textarea class="widefat" rows="5" id="campaign_template" name="campaign_template"><?php echo $template_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_textarea() above. ?></textarea><br/>
				<span class="description"><?php esc_html_e('{content} has to be in the template, or the post is published without the text from the feed. The template is applied after the options above.', 'wpematico' ); ?></span>
				<p class="he20" id="tags_note" class="note left"><?php esc_html_e('Allowed tags', 'wpematico' ); ?>: </p>
				<p id="tags_list" style="border-left: 3px solid #EEEEEE; color: #999999; font-size: 11px; padding-left: 6px;margin-top: 0;">
					<?php
						$tags_array = array();
						$tags_array[] = '{title}';
						$tags_array[] = '{content}';
						$tags_array[] = '{itemcontent}';
						$tags_array[] = '{image}';
						$tags_array[] = '{author}';
						$tags_array[] = '{authorlink}';
						$tags_array[] = '{permalink}';
						$tags_array[] = '{feedurl}';
						$tags_array[] = '{feedtitle}';
						$tags_array[] = '{feeddescription}';
						$tags_array[] = '{feedlogo}';
						$tags_array[] = '{feedfavicon}';
						$tags_array[] = '{campaigntitle}';
						$tags_array[] = '{campaignid}';
						$tags_array[] = '{item_date}';
						$tags_array[] = '{item_time}';
						$tags_on_campaign_edit = apply_filters('wpematico_template_tags_campaign_edit', $tags_array);
						foreach ($tags_on_campaign_edit as $tag) {
							echo '<span class="tag">'.esc_html($tag).'</span>';
							$array_slice = (array_slice($tags_on_campaign_edit, -1));
							$lastEl = array_pop($array_slice);
							if ($tag != $lastEl) {
								echo ', ';
							}
						}
					?>
					
				</p>
			</div>
			<p><a href="javascript:void(0);" title="<?php esc_html_e('Click to Show/Hide the examples', 'wpematico' ); ?>" onclick="jQuery('#tags_note,#tags_list').fadeToggle('fast'); jQuery('#tags_list_det').fadeToggle();" class="m4">
				<?php esc_html_e('Click here to see more info of the template feature.','wpematico'); ?>
			</a>
		</p>
		<div id="tags_list_det" style="display: none;">
			<b><?php esc_html_e('Supported tags', 'wpematico' ); ?></b>
			<p><?php esc_html_e('A tag is a piece of text that gets replaced dynamically when the post is created. Currently, these tags are supported:', 'wpematico' ); ?></p>
			<ul style='list-style-type: square;margin:0 0 5px 20px;font:0.92em "Lucida Grande","Verdana";'>
				<li><strong class="tag">{title}</strong> <?php esc_html_e('The feed item title.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{content}</strong> <?php esc_html_e('The parsed post content.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{itemcontent}</strong> <?php esc_html_e('The feed item description.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{image}</strong> <?php esc_html_e('Put the featured image on content.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{author}</strong> <?php esc_html_e('The feed item author.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{authorlink}</strong> <?php esc_html_e('The feed item author link (If exist).', 'wpematico' ); ?> </li>
				<li><strong class="tag">{permalink}</strong> <?php esc_html_e('The feed item permalink.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{feedurl}</strong> <?php esc_html_e('The feed URL.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{feedtitle}</strong> <?php esc_html_e('The feed title.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{feeddescription}</strong> <?php esc_html_e('The description of the feed.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{feedlogo}</strong> <?php esc_html_e('The feed\'s logo image URL.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{feedfavicon}</strong> <?php esc_html_e('The feed\'s Favicon URL.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{campaigntitle}</strong> <?php esc_html_e('This campaign title', 'wpematico' ); ?> </li>
				<li><strong class="tag">{campaignid}</strong> <?php esc_html_e('This campaign ID.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{item_date}</strong> <?php esc_html_e('The date of the post item.', 'wpematico' ); ?> </li>
				<li><strong class="tag">{item_time}</strong> <?php esc_html_e('The time of the post item.', 'wpematico' ); ?> </li>
				<?php do_action('wpematico_print_template_tags', $campaign_data); ?>
			</ul>
			<p><b><?php esc_html_e('Examples:', 'wpematico' ); ?></b></p>
			<div id="tags_list_examples" style="display: block;">
				<span><?php esc_html_e('To close every post with a link to the source and the author name:', 'wpematico' ); ?></span>
				<div class="code">{content}<br>&lt;a href="{permalink}"&gt;<?php esc_html_e('Go to Source', 'wpematico' ); ?>&lt;/a&gt;&lt;br /&gt;<br>Author: {author}</div>
				<p><em>{content}</em> <?php esc_html_e('becomes the feed item content', 'wpematico' ); ?>, <em>{permalink}</em> <?php esc_html_e('the address of the original article, which turns it into a working link, and', 'wpematico' ); ?> <em>{author}</em> <?php esc_html_e('the author of the feed item.', 'wpematico' ); ?></p>
				<span><?php esc_html_e('To add a gallery of three columns with every image of the post, above that link:', 'wpematico' ); ?></span>
				<div class="code">{content}<br>[gallery link="file" columns="3"]<br>&lt;a href="{permalink}"&gt;<?php esc_html_e('Go to Source', 'wpematico' ); ?>&lt;/a&gt;&lt;br /&gt;<br>Author: {author}</div>
				<p><em>[gallery link="file" columns="3"]</em> <?php esc_html_e('is the WordPress gallery shortcode. Any shortcode works here: WordPress runs it when the post is displayed.', 'wpematico' ); ?></p>
					<p><?php esc_html_e('To show the videos or audios of the post as a player, the playlist shortcode does the same for media files:', 'wpematico' ); ?></p>
					<div class="code">[playlist type="video" style="dark"]</div>
					<p><?php esc_html_e('Read more at', 'wpematico' ); ?> <a title="<?php esc_attr_e('How to use the Post template feature', 'wpematico' ); ?>" href="https://etruel.com/question/how-to-use-post-template-feature/" target="_blank"><?php esc_html_e('How to use the Post template feature', 'wpematico' ); ?></a>.</p>
			</div>
		</div>

	</div>
		<?php //if( $cfg['nonstatic'] ) { WPeMaticoPRO_Helpers :: last_html_tag($post, $cfg); } 
		do_action('wpematico_after_template_box',$post, $cfg);
		?>
		

		<?php
	}
	//*************************************************************************************
	public static function images_box( $post ) { 
		global $post, $campaign_data, $cfg, $helptip;
		$fifu_activated 						 = defined( 'FIFU_PLUGIN_DIR' );

		$campaign_imgcache						 = $campaign_data['campaign_imgcache'];
		$campaign_no_setting_img				 = $campaign_data['campaign_no_setting_img'];
		$campaign_nolinkimg						 = $campaign_data['campaign_nolinkimg'];
		$campaign_attach_img					 = $campaign_data['campaign_attach_img'];
		$campaign_image_srcset					 = $campaign_data['campaign_image_srcset'];
		$campaign_featuredimg					 = $campaign_data['campaign_featuredimg'];
		$campaign_attr_images   				 = $campaign_data['campaign_attr_images'];
		$campaign_fifu							 = ($fifu_activated) ? $campaign_data['campaign_fifu'] : false;
		$campaign_fifu_video					 = ($fifu_activated) ? $campaign_data['campaign_fifu_video'] : false;
		$campaign_rmfeaturedimg					 = $campaign_data['campaign_rmfeaturedimg'];
		$campaign_customupload					 = $campaign_data['campaign_customupload'];
		$campaign_enable_featured_image_selector = $campaign_data['campaign_enable_featured_image_selector'];
		$campaign_featured_selector_index		 = $campaign_data['campaign_featured_selector_index'];
		$campaign_featured_selector_ifno		 = $campaign_data['campaign_featured_selector_ifno'];
		if(!$campaign_no_setting_img) {
			$campaign_imgcache		 = $cfg['imgcache'];
			$campaign_nolinkimg		 = $cfg['gralnolinkimg'];
			$campaign_attach_img	 = $cfg['imgattach'];
			$campaign_image_srcset	 = $cfg['image_srcset'];
			$campaign_featuredimg	 = $cfg['featuredimg'];
			$campaign_attr_images    = $cfg['save_attr_images'];
			$campaign_fifu			 = ($fifu_activated) ? $cfg['fifu'] : false;
			$campaign_fifu_video	 = ($fifu_activated) ? $cfg['fifu-video'] : false;
			$campaign_rmfeaturedimg	 = $cfg['rmfeaturedimg'];
			$campaign_customupload	 = $cfg['customupload'];
		}
		?>
		
		<input name="campaign_no_setting_img" id="campaign_no_setting_img" class="checkbox" value="1" type="checkbox" <?php checked($campaign_no_setting_img,true); ?> />
		<label for="campaign_no_setting_img"><?php echo esc_html__("Use custom settings for this campaign", 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['imgoptions']); ?>"></span>
		
		<div id="div_no_setting_img" style="margin-left: 20px; <?php if (!$campaign_no_setting_img) echo 'display:none;';?>">
			<p>
				<input name="campaign_imgcache" id="campaign_imgcache" class="checkbox left" value="1" type="checkbox" <?php checked($campaign_imgcache,true); ?> />
				<b><label for="campaign_imgcache"><?php echo esc_html__('Store images locally', 'wpematico' ); ?></label></b> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['imgcache']); ?>"></span>
			</p>
			<div id="nolinkimg" style="margin-left: 20px; <?php if (!$campaign_imgcache) echo 'display:none;';?>">
				
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_attach_img,true); ?> name="campaign_attach_img" id="campaign_attach_img" /><b>&nbsp;<label for="campaign_attach_img"><?php esc_html_e('Attach images to posts', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['imgattach']); ?>"></span><br/>

				<p class="campaign_attr_image_p" style="margin-top:-2px;"><input class="checkbox" value="1" type="checkbox" <?php checked($campaign_attr_images, true); ?>  name="campaign_attr_images" id="campaign_attr_images" /><b>&nbsp;<label for="campaign_attr_images"><?php esc_html_e('Save image attributes on WP Media', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['save_attr_images']); ?>"></span></p>
				
				<input name="campaign_nolinkimg" id="campaign_nolinkimg" class="checkbox" value="1" type="checkbox" <?php checked($campaign_nolinkimg,true); ?> />&nbsp;<label for="campaign_nolinkimg"><?php esc_html_e('Remove link to source images', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['gralnolinkimg']); ?>"></span><br/>
				
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_image_srcset,true); ?> name="campaign_image_srcset" id="campaign_image_srcset" /><b>&nbsp;<label for="campaign_image_srcset"><?php esc_attr_e('Read the srcset attribute of the <img> tag', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['image_srcset']); ?>"></span><br/>
				
			</div>
			<p></p>
			<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_featuredimg, true); ?> name="campaign_featuredimg" id="campaign_featuredimg" /><b>&nbsp;<label for="campaign_featuredimg"><?php esc_html_e('Set the first image as featured', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['featuredimg']); ?>"></span>
			<br />
			<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_enable_featured_image_selector,true); ?> name="campaign_enable_featured_image_selector" id="campaign_enable_featured_image_selector" /><b>&nbsp;<label for="campaign_enable_featured_image_selector"><?php esc_html_e('Choose which image is the featured one', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['enable_featured_image_selector']); ?>"></span>
				<div id="featured_img_selector_div" style="padding-left:20px; <?php if (!$campaign_enable_featured_image_selector) echo 'display:none;';?>">
					<b><label for="featured_selector_index"><?php esc_html_e('Use image number', 'wpematico' ); ?>:</label></b>
					<input name="campaign_featured_selector_index" type="number" min="0" value="<?php echo (int) $campaign_featured_selector_index; ?>" id="campaign_featured_selector_index"/><br />
					<b><label for="campaign_featured_selector_ifno"><?php esc_html_e('If there is no such image', 'wpematico' ); ?>:</label></b>
					<select name="campaign_featured_selector_ifno" id="campaign_featured_selector_ifno"> 
						<option value="first" <?php selected('first', $campaign_featured_selector_ifno, true); ?>>First image</option>
						<option value="last" <?php selected('last', $campaign_featured_selector_ifno, true); ?>>Last image</option>
					</select>

			</div>
			<br />

			<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_rmfeaturedimg, true); ?> name="campaign_rmfeaturedimg" id="campaign_rmfeaturedimg" /><b>&nbsp;<label for="campaign_rmfeaturedimg"><?php esc_html_e('Remove the featured image from the content', 'wpematico' ); ?></label></b> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['rmfeaturedimg']); ?>"></span>
			<p></p>
			<div id="custom_uploads" style="<?php if (!$campaign_imgcache && !$campaign_featuredimg) echo 'display:none;';?>">
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_customupload, true); ?> name="campaign_customupload" id="campaign_customupload" /><b>&nbsp;<label for="campaign_customupload"><?php esc_html_e('Use custom upload', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['customupload']); ?>"></span>
				<br/>
			</div>
			<?php
				do_action('wpematico_image_box_setting_after');
			?>
			<h3 class="subsection"><?php esc_html_e('Featured Image From URL', 'wpematico' ); ?></h3>
			<div id="fifu_options_campaign">
				<p><input class="checkbox" value="1" type="checkbox" <?php checked($campaign_fifu); ?> name="campaign_fifu" id="campaign_fifu" <?php disabled(!$fifu_activated); ?>/><b>&nbsp;<label for="campaign_fifu"><?php esc_html_e('Use Featured Image from URL', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['fifu']); ?>"></span>
				<br />
				<?php
					if(!$fifu_activated){
						echo '<small>';
						/* translators: %s link to the Featured Image from URL plugin. */
						printf(esc_html__('%s has to be installed and activated for this to work.', 'wpematico'), '<a href="https://wordpress.org/plugins/featured-image-from-url/" rel="nofollow" target="_Blank">' . esc_html__('Featured Image from URL', 'wpematico') . '</a>');
						echo '</small><br />';
					}
				?>
				</p>
				<div id="fifu_campaign_extra_options" style="padding-left: 20px; <?php if (!$campaign_fifu) echo 'display:none;';?>"">
					<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_fifu_video); ?> name="campaign_fifu_video" id="campaign_fifu_video" <?php disabled(!$fifu_activated); ?>/><b>&nbsp;<label for="campaign_fifu_video"><?php esc_html_e('Use the video link as featured when available', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['fifu']); ?>"></span>
				</div>
				
			</div>
		</div>
		
		<?php 
			if(wpematico_is_pro_active(true)):
		?>
		<h3 class="subsection"><?php esc_html_e('Advanced Options', 'wpematico' ); ?></h3>
		<?php do_action('wpematico_image_box_out_setting'); ?>


		<?php 
			else:
		?>
		
		<h3 class="subsection"><span class="dashicons dashicons-awards"></span> <?php esc_html_e('Do you need advanced features? Take a look at the', 'wpematico' ); ?> <a href="https://etruel.com/downloads/wpematico-professional/" target="_blank" style="text-decoration: none;"><?php esc_html_e('Professional addon', 'wpematico' ); ?><span class="dashicons dashicons-external"></span></a></h3>
		<div class="wpe_pro-features">
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Strip query variables.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Determine image extension.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Image renamer.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Images from enclosure/media tags.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Strip all images from content.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Discard the post when the content has no images.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('A default featured image when the content brings none.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Keep or skip images by their dimensions.', 'wpematico' ); ?></p>
			<p><span class="dashicons dashicons-yes"></span> <a href="https://etruel.com/downloads/wpematico-professional/" target="_blank" style="text-decoration: none;"><?php esc_html_e('and more...', 'wpematico' ); ?></a></p>
		</div>
		<?php

			endif;
	}
	/**
	* Static function audio_box
	* Create a meta-box on campaigns for audios management.
	* @access public
	* @return void
	* @since 1.7.0
	*/
	public static function audio_box( $post ) { 
		global $post, $campaign_data, $cfg, $helptip;
		$campaign_no_setting_audio = $campaign_data['campaign_no_setting_audio'];
		$campaign_audio_cache = $campaign_data['campaign_audio_cache'];
		$campaign_nolink_audio = $campaign_data['campaign_nolink_audio'];
		$campaign_attach_audio = $campaign_data['campaign_attach_audio'];
		$campaign_customupload_audio = $campaign_data['campaign_customupload_audio'];


		?>
		
		<input name="campaign_no_setting_audio" id="campaign_no_setting_audio" class="checkbox" value="1" type="checkbox" <?php checked($campaign_no_setting_audio, true); ?> />
		<label for="campaign_no_setting_audio"><?php echo esc_html__("Use custom settings for this campaign", 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['audio_options']); ?>"></span>
		
		<div id="div_no_setting_audio" style="margin-left: 20px; <?php if (!$campaign_no_setting_audio) echo 'display:none;';?>">
			<?php
				do_action('wpematico_audio_box_setting_before');
			?>
			<p>
				<input name="campaign_audio_cache" id="campaign_audio_cache" class="checkbox left" value="1" type="checkbox" <?php checked($campaign_audio_cache,true); ?> />
				<b><label for="campaign_audio_cache"><?php echo esc_html__('Store audios locally', 'wpematico' ); ?></label></b> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['audio_cache']); ?>"></span>
			</p>
			<div id="nolink_audio" style="margin-left: 20px; <?php if (!$campaign_audio_cache) echo 'display:none;';?>">
				
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_attach_audio,true); ?> name="campaign_attach_audio" id="campaign_attach_audio" /><b>&nbsp;<label for="campaign_attach_audio"><?php esc_html_e('Attach audios to posts', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['audio_attach']); ?>"></span><br/>
				
				<input name="campaign_nolink_audio" id="campaign_nolink_audio" class="checkbox" value="1" type="checkbox" <?php checked($campaign_nolink_audio,true); ?> />
				<?php echo '<label for="campaign_nolink_audio">' . esc_html__('Remove link to source audios', 'wpematico' ) . '</label>'; ?> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['gralnolink_audio']); ?>"></span>
				
			</div>
			<p></p>
			<div id="custom_uploads_audios" style="<?php if (!$campaign_audio_cache) echo 'display:none;';?>">
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_customupload_audio, true); ?> name="campaign_customupload_audio" id="campaign_customupload_audio" /><b>&nbsp;<label for="campaign_customupload_audio"><?php esc_html_e('Use custom upload', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['customupload_audios']); ?>"></span>
				<br/>
			</div>
			<?php
				do_action('wpematico_audio_box_setting_after');
			?>
		</div>
		
		<?php
		do_action('wpematico_audio_box_out_setting');
	}
	/**
	* Static function video_box
	* Create a meta-box on campaigns for videos management.
	* @access public
	* @return void
	* @since 1.7.0
	*/
	public static function video_box( $post ) { 
		global $post, $campaign_data, $cfg, $helptip;
		$campaign_no_setting_video = $campaign_data['campaign_no_setting_video'];
		$campaign_video_cache = $campaign_data['campaign_video_cache'];
		$campaign_nolink_video = $campaign_data['campaign_nolink_video'];
		$campaign_attach_video = $campaign_data['campaign_attach_video'];
		$campaign_customupload_video = $campaign_data['campaign_customupload_video'];

		?>
		
		<input name="campaign_no_setting_video" id="campaign_no_setting_video" class="checkbox" value="1" type="checkbox" <?php checked($campaign_no_setting_video, true); ?> />
		<label for="campaign_no_setting_video"><?php echo esc_html__("Use custom settings for this campaign", 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['video_options']); ?>"></span>
		
		<div id="div_no_setting_video" style="margin-left: 20px; <?php if (!$campaign_no_setting_video) echo 'display:none;';?>">
			<p>
				<input name="campaign_video_cache" id="campaign_video_cache" class="checkbox left" value="1" type="checkbox" <?php checked($campaign_video_cache,true); ?> />
				<b><label for="campaign_video_cache"><?php echo esc_html__('Store videos locally', 'wpematico' ); ?></label></b> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['video_cache']); ?>"></span>
			</p>
			<div id="nolink_video" style="margin-left: 20px; <?php if (!$campaign_video_cache) echo 'display:none;';?>">
				
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_attach_video,true); ?> name="campaign_attach_video" id="campaign_attach_video" /><b>&nbsp;<label for="campaign_attach_video"><?php esc_html_e('Attach videos to posts', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['video_attach']); ?>"></span><br/>
				
				<input name="campaign_nolink_video" id="campaign_nolink_video" class="checkbox" value="1" type="checkbox" <?php checked($campaign_nolink_video,true); ?> />
				<?php echo '<label for="campaign_nolink_video">' . esc_html__('Remove link to source videos', 'wpematico' ) . '</label>'; ?> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['gralnolink_video']); ?>"></span>
				
			</div>
			<p></p>
			<div id="custom_uploads_videos" style="<?php if (!$campaign_video_cache) echo 'display:none;';?>">
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_customupload_video, true); ?> name="campaign_customupload_video" id="campaign_customupload_video" /><b>&nbsp;<label for="campaign_customupload_video"><?php esc_html_e('Use custom upload', 'wpematico' ); ?></label></b><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['customupload_videos']); ?>"></span>
				<br/>
			</div>
			<?php
				do_action('wpematico_video_box_setting_after');
			?>
		</div>
		
		<?php
		do_action('wpematico_video_box_out_setting');
	}
	/**
	* Static function video_box
	* Create a meta-box on campaigns for videos management.
	* @access public
	* @return void
	* @since 2.0
	*/
	public static function duplicate_box( $post ) { 
		global $post, $campaign_data, $cfg, $helptip;
		$campaign_no_setting_duplicate = $campaign_data['campaign_no_setting_duplicate'];
		$campaign_allowduplicates = $campaign_data['campaign_allowduplicates'];
		$campaign_allowduptitle = $campaign_data['campaign_allowduptitle'];
		$campaign_allowduphash = $campaign_data['campaign_allowduphash'];
		$campaign_add_ext_duplicate_filter_ms = $campaign_data['campaign_add_ext_duplicate_filter_ms'];
		$campaign_jumpduplicates = $campaign_data['campaign_jumpduplicates'];


		?>
		
		<input name="campaign_no_setting_duplicate" id="campaign_no_setting_duplicate" class="checkbox" value="1" type="checkbox" <?php checked($campaign_no_setting_duplicate, true); ?> />
		<label for="campaign_no_setting_duplicate"><?php echo esc_html__("Use custom settings for this campaign", 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['duplicate_options']); ?>"></span>
		
		<div id="div_no_setting_duplicate" style="margin-left: 20px; <?php if (!$campaign_no_setting_duplicate) echo 'display:none;';?>">
			
			<p></p>
			<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_allowduplicates, true); ?> name="campaign_allowduplicates" id="campaign_allowduplicates" /><b> <label for="campaign_allowduplicates"> <?php esc_html_e('Allow duplicate posts', 'wpematico'); ?></label> </b>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['allowduplicates']); ?>"></span>
			<br>
			<div id="enadup" style="padding-left:20px; <?php if(!$campaign_allowduplicates) echo 'display:none;'; ?>">
				<small><?php esc_html_e('With both checks off, every item is published again on every run, for ever. To publish items that share a title, use "Allow duplicate titles" and leave this one alone.', 'wpematico'); ?></small><br />
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_allowduptitle, true); ?> name="campaign_allowduptitle" id="campaign_allowduptitle" /><b>&nbsp;<?php echo '<label for="campaign_allowduptitle">' . esc_html__('Allow duplicate titles', 'wpematico') . '</label>'; ?></b><br />
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_allowduphash, true); ?> name="campaign_allowduphash" id="campaign_allowduphash" /><b>&nbsp;<?php echo '<label for="campaign_allowduphash">' . esc_html__('Allow duplicate hashes (not recommended)', 'wpematico') . '</label>'; ?></b>
			</div>
			<div id="div_add_extra_duplicate_filter_meta_source" <?php if($cfg['disableccf'] || $campaign_allowduptitle) echo 'style="display:none;"' ?>>
				<input name="campaign_add_ext_duplicate_filter_ms" id="campaign_add_ext_duplicate_filter_ms" class="checkbox" value="1" type="checkbox" <?php checked($campaign_add_ext_duplicate_filter_ms, true); ?> />
				<label for="campaign_add_ext_duplicate_filter_ms"><b><?php esc_html_e('Also check duplicates by source permalink', 'wpematico'); ?></b></label>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['add_extra_duplicate_filter_meta_source']); ?>"></span>
				<br /> 
			</div>
			<p></p>
			<input name="campaign_jumpduplicates" id="campaign_jumpduplicates" class="checkbox" value="1" type="checkbox" <?php checked($campaign_jumpduplicates, true); ?> />
			<label for="campaign_jumpduplicates"><b><?php esc_html_e('Keep reading past a duplicate', 'wpematico'); ?></b></label>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['jumpduplicates']); ?>"></span>
			<p></p>
			<?php
				do_action('wpematico_duplicate_box_setting_after');
			?>
		</div>
		
		<?php
		do_action('wpematico_video_box_out_setting');
	}
	//*************************************************************************************
public static function options_box( $post ) { 
	global $post, $campaign_data, $cfg, $helptip ;
	$campaign_max				= $campaign_data['campaign_max'];
	$campaign_feed_order_date	= $campaign_data['campaign_feed_order_date'];
	$campaign_feeddate			= $campaign_data['campaign_feeddate'];
	$campaign_feeddate_forced		 = $campaign_data['campaign_feeddate_forced'];
	$campaign_author				 = $campaign_data['campaign_author'];
	$campaign_linktosource			 = $campaign_data['campaign_linktosource'];
	$copy_permanlink_source			 = $campaign_data['copy_permanlink_source'];
	$avoid_search_redirection		 = $campaign_data['avoid_search_redirection'];
	$campaign_commentstatus			 = $campaign_data['campaign_commentstatus'];
	$campaign_allowpings			 = $campaign_data['campaign_allowpings'];
	$campaign_woutfilter			 = $campaign_data['campaign_woutfilter'];
	$campaign_strip_links			 = $campaign_data['campaign_strip_links'];
	$campaign_strip_links_options	 = $campaign_data['campaign_strip_links_options'];
	$campaign_striphtml				 = $campaign_data['campaign_striphtml'];
	$campaign_get_excerpt			 = $campaign_data['campaign_get_excerpt'];

	$campaign_enable_convert_utf8 = $campaign_data['campaign_enable_convert_utf8'];
	?>
		<div id="optionslayer" class="ibfix vtop">
			<p>
				<input name="campaign_max" type="number" min="0" size="3" value="<?php echo esc_attr($campaign_max); ?>" class="small-text" id="campaign_max"/> 
				<label for="campaign_max"><?php echo esc_html__('Max items per fetch', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['itemfetch']); ?>"></span>
			</p>
			<p>
				<input class="checkbox" type="checkbox"<?php checked($campaign_feed_order_date, true); ?> name="campaign_feed_order_date" value="1" id="campaign_feed_order_date"/>
				<label for="campaign_feed_order_date"><?php echo esc_html__('Order the items by date first', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['feed_order_date']); ?>"></span>
			</p>
			<p>
				<input class="checkbox" type="checkbox"<?php checked($campaign_feeddate, true); ?> name="campaign_feeddate" value="1" id="campaign_feeddate"/>
				<label for="campaign_feeddate"><?php echo esc_html__('Use the feed item date', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['itemdate']); ?>"></span>
			<div id="div_campaign_feeddate_options" style="margin-left:15px;<?php echo (($campaign_feeddate) ? '' : 'display:none;'); ?>">
				<input class="checkbox" type="checkbox"<?php checked($campaign_feeddate_forced, true); ?> name="campaign_feeddate_forced" value="1" id="campaign_feeddate_forced"/> 
				<label for="campaign_feeddate_forced"><?php esc_html_e('Force the item date', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['campaign_feeddate_forced']); ?>"></span>
				<br />
				<?php do_action('wpematico_feeddate_tools', $campaign_data, $cfg); ?>
			</div>
		</p>
		<p>
			<input class="checkbox" type="checkbox"<?php checked($campaign_allowpings ,true);?> name="campaign_allowpings" value="1" id="campaign_allowpings"/> 
			<label for="campaign_allowpings"><?php echo esc_html__('Pingbacks and trackbacks', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['allowpings']); ?>"></span>
		</p>

		<p>
			<input class="checkbox" type="checkbox"<?php checked($campaign_enable_convert_utf8, true);?> name="campaign_enable_convert_utf8" value="1" id="campaign_enable_convert_utf8"/> 
			<label for="campaign_enable_convert_utf8"><?php echo esc_html__('Convert the encoding to UTF-8', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['convert_utf8']); ?>"></span>
		</p>

		<p>
			<label for="campaign_commentstatus"><?php echo esc_html__('Comments:', 'wpematico' ); ?></label>
			<select id="campaign_commentstatus" name="campaign_commentstatus">
				<option value="open"<?php echo ($campaign_commentstatus =="open" || $campaign_commentstatus =="") ? 'SELECTED' : ''; ?> >Open</option>
				<option value="closed" <?php echo ($campaign_commentstatus =="closed") ? 'SELECTED' : ''; ?> >Closed</option>
				<option value="registered_only" <?php echo ($campaign_commentstatus =="registered_only") ? 'SELECTED' : ''; ?> >Registered only</option>
			</select>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['commentstatus']); ?>"></span>
		</p>
		<p>
			<label for="campaign_author"><?php echo esc_html__('Author:', 'wpematico' ); ?></label> 
			<?php wp_dropdown_users(array('name' => 'campaign_author','selected' => $campaign_author )); ?> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['postsauthor']); ?>"></span>
		</p>
	</div>	
	<div id="optionslayer-right" class="ibfix vtop">
		<p><input class="checkbox" type="checkbox"<?php checked($campaign_get_excerpt,true);?> name="campaign_get_excerpt" value="1" id="campaign_get_excerpt"/>
			<label for="campaign_get_excerpt"><?php echo esc_html__('Fill the excerpt from the feed', 'wpematico' ); ?></label>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['get_excerpt']); ?>"></span>
		</p>
		
		<p><input class="checkbox" type="checkbox"<?php checked($campaign_striphtml,true);?> name="campaign_striphtml" value="1" id="campaign_striphtml"/>
			<label for="campaign_striphtml"><?php echo esc_html__('Strip all HTML tags', 'wpematico' ); ?></label>  <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['striphtml']); ?>"></span>
		</p>

		<?php do_action('wpematico_striptags_tools',$campaign_data,$cfg);  ?>
		
		<div id="div_campaign_strip_links" style="<?php echo ((!$campaign_striphtml)?'':'display:none;'); ?>">
			<p>
				<input class="checkbox" type="checkbox"<?php checked($campaign_strip_links ,true);?> name="campaign_strip_links" value="1" id="campaign_strip_links"/> 
				<label for="campaign_strip_links"><?php echo esc_html__('Strip links from the content', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['striplinks']); ?>"></span>
				<div id="div_campaign_strip_links_options" style="margin-left:15px;<?php echo (($campaign_strip_links)?'':'display:none;'); ?>">
					<input class="checkbox" type="checkbox"<?php checked($campaign_strip_links_options['a'] ,true);?> name="campaign_strip_links_options[a]" value="1" id="campaign_strip_links_options_a"/> 
					<label for="campaign_strip_links_options[a]"><?php echo esc_html__('Strip ', 'wpematico') . '&lt;a&gt;.'; ?></label> <br/>
					<?php //This is a filter for add the two strip checks aditionals
					do_action('wpematico_campaing_pro_strip_links', $campaign_strip_links_options);
					?>
					<input class="checkbox" type="checkbox"<?php checked($campaign_strip_links_options['iframe'] ,true);?> name="campaign_strip_links_options[iframe]" value="1" id="campaign_strip_links_options_iframe"/> 
					<label for="campaign_strip_links_options[iframe]"><?php echo esc_html__('Strip ', 'wpematico') . '&lt;iframe&gt;.'; ?></label> <br/>
					<input class="checkbox" type="checkbox"<?php checked($campaign_strip_links_options['script'] ,true);?> name="campaign_strip_links_options[script]" value="1" id="campaign_strip_links_options_script"/> 
					<label for="campaign_strip_links_options[script]"><?php echo esc_html__('Strip ', 'wpematico') . '&lt;script&gt;.'; ?></label> 
					<p class="description">
						<?php esc_html_e('With none selected, all of them apply.', 'wpematico' ); ?>
					</p>
				</div>
			</p>
		</div>
		<?php if ($cfg['woutfilter']) : ?>
			<p>
				<input class="checkbox" value="1" type="checkbox" <?php checked($campaign_woutfilter,true); ?> name="campaign_woutfilter" id="campaign_woutfilter" /> 
				<label for="campaign_woutfilter"><?php echo esc_html__('Store the content unfiltered', 'wpematico' ); ?></label><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['woutfilter']); ?>"></span>
			</p>
		<?php endif; ?>
		<p>
			<input class="checkbox" type="checkbox"<?php checked($campaign_linktosource ,true);?> name="campaign_linktosource" value="1" id="campaign_linktosource"/> 
			<label for="campaign_linktosource"><?php echo esc_html__('Post title links to the source', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['linktosource']); ?>"></span>
			<?php if($cfg['disableccf']) echo '<br /><small>'. esc_html__('Turned off in Settings: this one needs the plugin custom fields.', 'wpematico' ).'</small>'; ?>
		</p>
		<p>
			<input <?php echo (($campaign_data['campaign_type']!='youtube')?'':'disabled="disabled"'); ?>" class="checkbox" type="checkbox"<?php checked($copy_permanlink_source ,true);?> name="copy_permanlink_source" value="1" id="copy_permanlink_source"/> 
			<label for="copy_permanlink_source"><?php echo esc_html__('Copy the permalink from the source', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['copy_permanlink_source']); ?>"></span>
		</p>


		<p>
			<input class="checkbox" type="checkbox"<?php checked($avoid_search_redirection ,true);?> name="avoid_search_redirection" value="1" id="avoid_search_redirection"/> 
			<label for="avoid_search_redirection"><?php echo esc_html__('Do not follow redirects to find the permalink', 'wpematico' ); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['avoid_search_redirection']); ?>"></span>
		</p>
		<?php do_action('wpematico_permalinks_tools',$campaign_data,$cfg);  ?>
	</div>
	<?php
}
	//*************************************************************************************
public static function cron_box( $post ) { 
	global $post, $campaign_data, $helptip, $wp_locale;
	$activated = $campaign_data['activated'];
	$cron	   = $campaign_data['cron'] ? $campaign_data['cron'] : WPeMatico_Schedule::DEFAULT_PERIOD;
	$sched	   = WPeMatico_Schedule::from_period($cron);
	$times	   = $sched['times'] ? $sched['times'] : array('03:00');

	// Schedules an add-on offers on top of the ones the fields below already cover.
	$core_presets = array('every5', 'every15', 'every60', 'every3h', 'every6h', 'every12h', 'every1day');
	$presets	  = array_diff_key((array) apply_filters('wpematico_cronperiods', array()), array_flip($core_presets));
	?>
<div class="wpematico-schedule-box">
	<p>
		<input class="checkbox" value="1" type="checkbox" <?php checked($activated,true); ?> name="activated" id="activated" /> <label for="activated"><?php esc_html_e('Activate scheduling', 'wpematico' ); ?></label><span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['schedule']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"></span>
	</p>
	<input type="hidden" name="cron" value="<?php echo esc_attr($cron); ?>" />
	<div class="wpematico-schedule" <?php echo $activated ? '' : 'hidden'; ?>>
		<p class="wpematico-sched-row">
			<label for="sched_mode" class="wpematico-sched-label"><?php esc_html_e('How often', 'wpematico'); ?></label>
			<select name="sched_mode" id="sched_mode">
				<option value="interval" <?php selected($sched['mode'], 'interval'); ?>><?php esc_html_e('At regular intervals', 'wpematico'); ?></option>
				<option value="days" <?php selected($sched['mode'], 'days'); ?>><?php esc_html_e('On certain days of the week', 'wpematico'); ?></option>
				<option value="month" <?php selected($sched['mode'], 'month'); ?>><?php esc_html_e('Once a month', 'wpematico'); ?></option>
				<option value="custom" <?php selected($sched['mode'], 'custom'); ?>><?php esc_html_e('Advanced: cron expression', 'wpematico'); ?></option>
			</select>
			<span class="wpematico-sched-part" data-modes="interval">
				<label for="sched_every" class="screen-reader-text"><?php esc_html_e('Interval', 'wpematico'); ?></label>
				<select name="sched_every" id="sched_every">
					<?php foreach (array_keys(WPeMatico_Schedule::intervals()) as $key) : ?>
						<option value="<?php echo esc_attr($key); ?>" <?php selected($sched['every'], $key); ?>><?php echo esc_html(WPeMatico_Schedule::interval_label($key)); ?></option>
					<?php endforeach; ?>
				</select>
			</span>
			<span class="wpematico-sched-part" data-modes="month">
				<label for="sched_mday"><?php esc_html_e('on day', 'wpematico'); ?></label>
				<select name="sched_mday" id="sched_mday">
					<?php for ($d = 1; $d <= 28; $d++) : ?>
						<option value="<?php echo (int) $d; ?>" <?php selected((int) $sched['mday'], $d); ?>><?php echo (int) $d; ?></option>
					<?php endfor; ?>
				</select>
				<?php esc_html_e('of every month', 'wpematico'); ?>
			</span>
		</p>
		<fieldset class="wpematico-sched-row wpematico-sched-part" data-modes="days">
			<legend class="wpematico-sched-label"><?php esc_html_e('Days', 'wpematico'); ?></legend>
			<?php foreach (WPeMatico_Schedule::week_order() as $d) : ?>
				<label class="wpematico-sched-day"><input type="checkbox" name="sched_days[]" value="<?php echo (int) $d; ?>" <?php checked(in_array($d, $sched['days'], true)); ?> /> <span title="<?php echo esc_attr($wp_locale->get_weekday($d)); ?>"><?php echo esc_html($wp_locale->get_weekday_abbrev($wp_locale->get_weekday($d))); ?></span></label>
			<?php endforeach; ?>
			<span class="wpematico-sched-presets">
				<button type="button" class="button-link" data-days="0,1,2,3,4,5,6"><?php esc_html_e('Every day', 'wpematico'); ?></button>
				<button type="button" class="button-link" data-days="1,2,3,4,5"><?php esc_html_e('Weekdays', 'wpematico'); ?></button>
				<button type="button" class="button-link" data-days="0,6"><?php esc_html_e('Weekends', 'wpematico'); ?></button>
			</span>
		</fieldset>
		<div class="wpematico-sched-row wpematico-sched-part" data-modes="days month" role="group" aria-labelledby="wpematico-times-label">
			<span id="wpematico-times-label" class="wpematico-sched-label"><?php echo esc_html_x('At', 'time of the day', 'wpematico'); ?></span>
			<span class="wpematico-time-list">
				<?php foreach ($times as $i => $time) : ?>
					<span class="wpematico-time">
						<input type="time" name="sched_times[]" value="<?php echo esc_attr($time); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: number of the time. */ __('Time %s', 'wpematico'), $i + 1)); ?>" />
						<button type="button" class="button-link wpematico-time-remove" aria-label="<?php esc_attr_e('Remove this time', 'wpematico'); ?>" <?php echo count($times) > 1 ? '' : 'hidden'; ?>>&times;</button>
					</span>
				<?php endforeach; ?>
			</span>
			<button type="button" class="button-link wpematico-time-add" <?php echo count($times) >= WPeMatico_Schedule::MAX_TIMES ? 'hidden' : ''; ?>><?php esc_html_e('+ Add a time', 'wpematico'); ?></button>
		</div>
		<div class="wpematico-sched-row wpematico-sched-part" data-modes="custom">
			<label for="cron_expr" class="wpematico-sched-label"><?php esc_html_e('Cron expression', 'wpematico'); ?></label>
			<input type="text" name="cron_expr" id="cron_expr" value="<?php echo esc_attr($cron); ?>" class="code regular-text" spellcheck="false" autocomplete="off" aria-describedby="wpematico-cron-help wpematico-sched-preview" />
			<?php if ($presets) : ?>
				<label for="cronperiod" class="screen-reader-text"><?php esc_html_e('Preset schedules', 'wpematico'); ?></label>
				<select id="cronperiod">
					<option value=""><?php esc_html_e('Preset schedules', 'wpematico'); ?></option>
					<?php foreach ($presets as $preset) : ?>
						<option value="<?php echo esc_attr(implode(' ', array($preset['min'], $preset['hours'], $preset['days'], $preset['months'], $preset['weeks']))); ?>"><?php echo esc_html($preset['text']); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<p id="wpematico-cron-help" class="description">
				<?php
				echo wp_kses(
					/* translators: 1, 2: examples of cron expressions. */
					sprintf(__('Five parts separated by spaces: minute, hour, day of the month, month and day of the week. For example, %1$s runs every Monday at 02:30 and %2$s runs on the 1st and 15th of every month at 06:00.', 'wpematico'), '<code>30 2 * * 1</code>', '<code>0 6 1,15 * *</code>'),
					array('code' => array())
				);
				?>
			</p>
		</div>
		<div class="wpematico-sched-preview" id="wpematico-sched-preview" aria-live="polite">
			<?php
			$preview = WPeMatico_Schedule::preview(WPeMatico_Schedule::validate($cron));
			if ($preview['valid']) : ?>
				<p class="wpematico-sched-summary"><?php echo esc_html($preview['summary']); ?></p>
				<p class="wpematico-sched-next-title"><?php esc_html_e('Next runs:', 'wpematico'); ?></p>
				<ul class="wpematico-sched-next">
					<?php foreach ($preview['next'] as $when) : ?>
						<li><?php echo esc_html($when); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="wpematico-sched-error"><?php echo esc_html($preview['message']); ?></p>
			<?php endif; ?>
		</div>
		<p class="description">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: 1: time zone name; 2: link to Settings > General. */
					__('Times use the site time zone (%1$s). %2$s', 'wpematico'),
					esc_html(wp_timezone_string()),
					'<a href="' . esc_url(admin_url('options-general.php#timezone_string')) . '">' . esc_html__('Change it', 'wpematico') . '</a>'
				),
				array('a' => array('href' => array()))
			);
			?>
		</p>
	</div>
</div>
<?php
}

	//*************************************************************************************
public static function feeds_box( $post ) {  
	global $post, $campaign_data, $cfg, $helptip;

	$campaign_feeds = $campaign_data['campaign_feeds'];
	?>  
	<div class="feed_content">
		<div class="feed_header">
			<?php /*
				 * Action to print each column title
				 * Complete since 2.1
				 */
				do_action('wpematico_campaign_feed_header_column'); 
			?>
			<label id="msgdrag"></label>
			<div class="right ">
				<div style="float:left;margin-left:2px;">
					<input id="psearchtext" name="psearchtext" class="srchbdr0" type="text" value=''>
				</div>
				<div id="productsearch" class="left dashicons dashicons-search" style="color:coral;"></div>
			</div>
		</div>
		<div id="feeds_list" class="maxhe290" data-callback="jQuery('#msgdrag').html('<?php esc_html_e('Update Campaign to save Feeds order', 'wpematico'  ); ?>').fadeIn();"> <!-- callback script to run on successful sort -->
			<?php //foreach($campaign_feeds as $i => $feed):
			for ($i = 0; $i <= count(@$campaign_feeds); $i++) {
				$feed = isset($campaign_feeds[$i]) ? $campaign_feeds[$i] : '';
				$lastitem = $i==count(@$campaign_feeds); ?>
			<div id="feed_ID<?php echo esc_attr($i); ?>" class="sortitem <?php if($lastitem) echo 'feed_new_field'; ?> " <?php if($lastitem) echo 'style="display:none;"'; ?> > <!-- sort item -->
				<div class="sorthandle"> </div> <!-- sort handle -->
				<?php /*
				 * Action to print each column value
				 * Complete since 2.1
				 */
				do_action('wpematico_campaign_feed_body_column',$feed,$cfg, $i);
				?>
				<div class="" id="feed_actions">
					<?php do_action('wpematico_campaign_feed_actions_1',$feed,$cfg, $i); ?>
					<button type="button" title="<?php esc_html_e('Check if this feed works', 'wpematico' ); ?>" id="checkfeed" class="check1feed dashicons dashicons-editor-spellcheck"></button>
					<button type="button" title="<?php esc_html_e('Delete this item',  'wpematico'  ); ?>" id="deletefeed_<?php echo esc_attr($i); ?>" data='#feed_ID<?php echo esc_attr($i); ?>' class="deletefeed dashicons dashicons-trash red"></button>
					<?php do_action('wpematico_campaign_feed_actions_2',$feed,$cfg, $i); ?>
				</div>
			</div>
			<?php $a=$i;
			}?>
		</div>
		<input id="feedfield_max" value="<?php echo (int) $a; ?>" type="hidden" name="feedfield_max">
		<?php do_action('wpematico_campaign_feed_panel'); ?>
	</div>
	<div id="paging-box">		  
		<a href="JavaScript:void(0);" class="button-primary add" id="addmorefeed" style="font-weight: bold; text-decoration: none;"> <?php esc_html_e('Add Feed', 'wpematico'  ); ?>.</a>
		<span class="button-primary" id="checkfeeds" style="font-weight: bold; text-decoration: none;" ><?php esc_html_e('Check all feeds', 'wpematico' ); ?>.</span>
		<?php do_action('wpematico_campaign_feed_panel_buttons'); ?>
		<?php // if($cfg['nonstatic']){WPeMaticoPRO_Helpers::bimport();} ?>
		<div class="pbfeet right">
			<?php esc_html_e('Displaying', 'wpematico' ); ?> <span id="pb-totalrecords" class="b"><?php echo esc_html($i-1); ?></span>&nbsp;<span id="pb-ptext">feeds </span>
			<label id="scrollfeeds" class="iconbutton right dashicons dashicons-arrow-down-alt2" title="<?php esc_html_e('Display all feeds', 'wpematico' ); ?>" titleoff="<?php esc_html_e('Display all feeds', 'wpematico' ); ?>" titleon="<?php esc_html_e('Scroll the feeds list', 'wpematico' ); ?>"></label>
		</div>
	</div>
	<?php
	}

	
	//********************************
	public static function youtube_box( $post ) {
		global $post, $campaign_data, $helptip;
		$campaign_youtube_embed = $campaign_data['campaign_youtube_embed'];
		$campaign_youtube_sizes = $campaign_data['campaign_youtube_sizes'];
		$campaign_youtube_width = $campaign_data['campaign_youtube_width'];
		$campaign_youtube_height = $campaign_data['campaign_youtube_height'];
		$campaign_youtube_ign_image = $campaign_data['campaign_youtube_ign_image'];
		$campaign_youtube_image_only_featured = $campaign_data['campaign_youtube_image_only_featured'];
		$campaign_youtube_ign_description = $campaign_data['campaign_youtube_ign_description'];
		$campaign_youtube_only_shorts = $campaign_data['campaign_youtube_only_shorts'];;
		$campaign_youtube_ign_shorts = $campaign_data['campaign_youtube_ign_shorts'];;
		?><div class="ytpreview">
			<h4 id="titlefeatured" style="display: <?php echo ($campaign_youtube_ign_image && !$campaign_youtube_image_only_featured)? 'none' : 'flex'; ?>;">Featured Image</h4>
			<div class="featured-box" style="display: <?php echo ($campaign_youtube_ign_image && !$campaign_youtube_image_only_featured)? 'none' : 'flex'; ?>;">
				<span id="imgfeatured" class="dashicons dashicons-format-image"></span>
			</div>

			<h4 id="titlecontent">Post Title</h4>
			<div class="images-box" style="display: <?php echo ($campaign_youtube_ign_image)? 'none' : 'flex'; ?>;">
				<span id="imgcontent" class="dashicons dashicons-format-image" ></span>
			</div>

			<div class="ytvideo-box">
				<span id="videocontent" class="dashicons dashicons-controls-play"></span>
			</div>
			<div id="descritptioncontent" class="" style="display: <?php echo ($campaign_youtube_ign_description)? 'none' : 'flex'; ?>;">
				Lorem ipsum dolor sit amet, duo cibo voluptua platonem ne, veritus volutpat constituto est.
			</div>	
		</div>
		
		<div class="yt-help">
			<?php echo wp_kses_post(html_entity_decode($helptip['feed_url'])); ?>
			<p></p>
			<label><input class="checkbox" <?php checked($campaign_youtube_embed, true); ?> type="checkbox" name="campaign_youtube_embed" value="1" id="campaign_youtube_embed"> <?php esc_html_e('Use the [embed] shortcode instead of the YouTube iframe', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['youtube_embed']); ?>"></span><br />
			<label><input class="checkbox" <?php checked($campaign_youtube_sizes, true); ?> type="checkbox" value="1" id="campaign_youtube_sizes" name="campaign_youtube_sizes"> <?php esc_html_e('Set the player size', 'wpematico'); ?></label> <span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['youtube_sizes']); ?>"></span><br />
			<div id="div_campaign_youtube_sizes" style="margin-left: 17px; <?php echo (!($campaign_youtube_sizes)? 'display: none;' : ''); ?> ">
				<label><?php echo esc_html__('Width:', 'wpematico'); ?> <input name="campaign_youtube_width" type="number" min="0" size="3" value="<?php echo esc_attr($campaign_youtube_width); ?>" class="small-text" id="campaign_youtube_width"/></label><br />
				<label><?php echo esc_html__('Height:', 'wpematico'); ?> <input name="campaign_youtube_height" type="number" min="0" size="3" value="<?php echo esc_attr($campaign_youtube_height); ?>" class="small-text" id="campaign_youtube_height"/></label>
			</div>
			<p><strong><?php esc_html_e('Short videos options:', 'wpematico'); ?></strong></p>

			<label><input class="checkbox" <?php checked($campaign_youtube_only_shorts, true); ?> type="checkbox" name="campaign_youtube_only_shorts" value="1" id="campaign_youtube_only_shorts"> <?php esc_html_e('Only shorts', 'wpematico'); ?></label><br />

			<label><input class="checkbox" <?php checked($campaign_youtube_ign_shorts, true); ?> type="checkbox" name="campaign_youtube_ign_shorts" value="1" id="campaign_youtube_ign_shorts"> <?php esc_html_e('Skip shorts', 'wpematico'); ?></label>

			<p><strong><?php esc_html_e('Ignore:', 'wpematico'); ?></strong></p>
			
			<label><input class="checkbox" <?php checked($campaign_youtube_ign_image, true); ?> type="checkbox" name="campaign_youtube_ign_image" value="1" id="campaign_youtube_ign_image"> <?php esc_html_e('Image', 'wpematico'); ?></label><br />
			<div id="div_youtube_img_feature" style="margin-left: 17px; <?php echo (empty($campaign_youtube_ign_image)? 'display: none;' : ''); ?> ">
				<label><input class="checkbox" <?php checked($campaign_youtube_image_only_featured, true); ?> type="checkbox" name="campaign_youtube_image_only_featured" value="1" id="campaign_youtube_image_only_featured"> <?php esc_html_e('Use only as featured image', 'wpematico'); ?></label><br />
			</div>
			<label><input class="checkbox" <?php checked($campaign_youtube_ign_description, true); ?> type="checkbox" name="campaign_youtube_ign_description" value="1" id="campaign_youtube_ign_description"> <?php esc_html_e('Hide description', 'wpematico'); ?></label><br />

			
		</div>
		<?php
	}

	public static function bbpress_box( $post ) {
		global $post, $campaign_data, $helptip;
		$campaign_bbpress_forum = $campaign_data['campaign_bbpress_forum'];
		$campaign_bbpress_topic = $campaign_data['campaign_bbpress_topic'];

		?>
		<?php if (!class_exists('bbPress')) : ?>
			<p style="color: red;"><?php esc_html_e('This campaign type needs the bbPress plugin installed and active.', 'wpematico'); ?></p>
			<p style="color: red;"><?php esc_html_e('Install it from Plugins &rsaquo; Add New, activate it, and come back to this campaign.', 'wpematico'); ?></p>
		<?php else: ?>
		<p><?php esc_html_e('Pick a forum and each item becomes a topic inside it. Pick none and each item creates its own forum.', 'wpematico' ); ?></p>
		<p>
			<strong class="label"><?php esc_html_e('Forum', 'wpematico'); ?>:</strong>
			<label class="screen-reader-text" for="parent_id"><?php esc_html_e('Forum', 'wpematico'); ?></label>
			<?php bbp_dropdown( array(
				'post_type'          => bbp_get_forum_post_type(),
				'selected'           => $campaign_bbpress_forum,
				'numberposts'        => -1,
				'orderby'            => 'title',
				'order'              => 'ASC',
				'walker'             => '',

				// Output-related
				'select_id'          => 'campaign_bbpress_forum',
				'tab'                => bbp_get_tab_index(),
				'options_only'       => false,
				'show_none'          => __( '- Create new forums -', 'wpematico' ),
				'disable_categories' => false,
				'disabled'           => ''
			) ); ?>	
		</p>
		<div id="inside_forums" style="margin-left: 30px; <?php echo (empty($campaign_bbpress_forum)? 'display: none;' : ''); ?>">
			<p>
				<strong class="label"><?php esc_html_e('Topic', 'wpematico'); ?>:</strong>
				<label class="screen-reader-text" for="parent_id"><?php esc_html_e('Topic', 'wpematico'); ?></label>
				<?php bbp_dropdown( array(
					'post_type'          => bbp_get_topic_post_type(),
					'selected'           => $campaign_bbpress_topic,
					'numberposts'        => -1,
					'orderby'            => 'title',
					'order'              => 'ASC',
					'walker'             => '',

					// Output-related
					'select_id'          => 'campaign_bbpress_topic',
					'tab'                => bbp_get_tab_index(),
					'options_only'       => false,
					'show_none'          => __( '- Create new topics -', 'wpematico' ),
					'disable_categories' => false,
					'disabled'           => ''
				) ); ?>	
			</p>

		</div>

		<?php endif; 
	}

	//********************************
	public static function log_box( $post ) {
		global $post, $campaign_data, $helptip;
		$mailaddresslog = $campaign_data['mailaddresslog'];
		$mailerroronly = $campaign_data['mailerroronly'];
		?>
		<?php esc_html_e('Email address:', 'wpematico' ); ?>
		<input name="mailaddresslog" id="mailaddresslog" type="text" value="<?php echo esc_attr($mailaddresslog); ?>" class="large-text" /><br />
		<input class="checkbox" value="1" type="checkbox" <?php checked($mailerroronly,true); ?> name="mailerroronly" /> <?php esc_html_e('Only email me when something fails', 'wpematico' ); ?>
		<?php
	}

	//********************************
	public static function tags_box( $post ) {
		global $post, $campaign_data, $cfg, $helptip;
		$campaign_tags = $campaign_data['campaign_tags'];
		
			do_action('wpematico_pre_tags_settings', $post);
		
		?>
		<p><b><?php echo '<label for="campaign_tags">' . esc_html__('Tags:', 'wpematico' ) . '</label>'; ?></b>
		<textarea style="" class="large-text" id="campaign_tags" name="campaign_tags"><?php echo esc_textarea(stripslashes($campaign_tags)); ?></textarea><br />
		<?php echo esc_html__('Separate the tags with commas.', 'wpematico' ); ?></p>
		<?php do_action('wpematico_pos_tags_settings', $post); ?>
		<?php
	}

	//********************************
	public static function cat_box( $post ) {
		global $post, $campaign_data, $helptip;
		$campaign_categories = $campaign_data['campaign_categories'];
		$campaign_autocats = $campaign_data['campaign_autocats'];
		$campaign_parent_autocats = $campaign_data['campaign_parent_autocats'];
		$campaign_category_limit = $campaign_data['campaign_category_limit'];
		$max_categories =  $campaign_data['max_categories'];
//get_categories()
		$args = array(
			'descendants_and_self' => 0,
			'selected_cats' => array_map('intval', $campaign_categories),
			'popular_cats' => false,
			'walker' => null,
			'taxonomy' => 'category',
			'checked_ontop' => true
			);

//$aa = wp_terms_checklist( 0, $args );
			?>
			<input class="checkbox" type="checkbox"<?php checked($campaign_autocats ,true);?> name="campaign_autocats" value="1" id="campaign_autocats"/> 
			<b><?php echo '<label for="campaign_autocats">' . esc_html__('Add auto categories', 'wpematico' ) . '</label>'; ?></b>
			<span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['autocats']); ?>"></span>
			<br/>

			<input style="margin-left:15px;" class="checkbox" type="checkbox" name="campaign_category_limit" value="1" id="campaign_category_limit" <?php checked($campaign_category_limit, true); ?>> 
			<b><?php echo '<label for="campaign_category_limit">' . esc_html__('Limit of new categories', 'wpematico') . '</label>'; ?></b>
			<span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['category_limit']); ?>"></span>
				<p style="margin-left:38px; margin-top: 0;" id="max_categories_wrapper">
					<input name="max_categories" type="number" min="1" size="3" value="<?php echo isset($max_categories) ? esc_attr($max_categories) : 5; ?>" class="small-text" id="max_categories" data-np-intersection-state="visible"> 
				</p>
			<br/>

			<?php do_action('wpematico_print_category_options', $campaign_data); ?>
			
			<div id="autocats_container" <?php if(!$campaign_autocats) echo 'style="display:none;"';?>>
				<br/>
				<b><?php echo '<label for="campaign_parent_autocats">' . esc_html__('Parent of the auto categories', 'wpematico' ) . '</label>'; ?></b>
				<span class="dashicons dashicons-warning help_tip" title="<?php echo esc_attr($helptip['parent_autocats']); ?>"></span> <br/>
				<?php 
				wp_dropdown_categories( array(
					'show_option_all'    => '',
					'show_option_none'   => __('No parent category', 'wpematico' ),
					'orderby'            => 'name', 
					'order'              => 'ASC',
					'show_count'         => 0,
					'hide_empty'         => 0, 
					'child_of'           => 0,
					'echo'               => 1,
					'selected'           => $campaign_parent_autocats,
					'hierarchical'       => 1, 
					'name'               => 'campaign_parent_autocats',
					'class'              => 'form-no-clear',
					'id'				 => 'campaign_parent_autocats',
					'depth'              => 3,
					'tab_index'          => 0,
					'taxonomy'           => 'category',
					'hide_if_empty'      => false
					));
					?>
					<br/>
					<br/>
				</div>

		<div class="inside" style="overflow-y: scroll; overflow-x: hidden; max-height: 250px;">
			<b><?php esc_html_e('Current Categories', 'wpematico' ); ?></b>
			<div class="right ">
				<div style="float:left;margin-left:2px;display:none;" id="catfield">
					<input id="psearchcat" name="psearchcat" class="srchbdr0" type="text" value=''>
				</div>
				<div id="catsearch" class="left mya4_sprite searchIco" style="margin-top:4px;"></div>
			</div>

			<ul id="categories" style="font-size: 11px;">
				<?php 
				wp_terms_checklist( 0, $args );
				?>
			</ul> 
		</div>
		<div id="major-publishing-actions">
			<a href="JavaScript:void(0);" id="quick_add" onclick="arand=Math.floor(Math.random()*101);jQuery('#categories').append('&lt;li&gt;&lt;input type=&quot;checkbox&quot; name=&quot;campaign_newcat[]&quot; checked=&quot;checked&quot;&gt; &lt;input type=&quot;text&quot; id=&quot;campaign_newcatname'+arand+'&quot; class=&quot;input_text&quot; name=&quot;campaign_newcatname[]&quot;&gt;&lt;/li&gt;');jQuery('#campaign_newcatname'+arand).trigger('focus');" style="font-weight: bold; text-decoration: none;" ><?php esc_html_e('Quick add',  'wpematico' ); ?>.</a>
		</div>
		<?php
	}

	// Action handler - The 'Save' button is about to be drawn on the advanced edit screen.
	public static function post_submitbox_start()	{
		global $post, $campaign_data, $helptip;
		if($post->post_type != 'wpematico') return $post->ID;
		
		$campaign_posttype = $campaign_data['campaign_posttype'];
		$campaign_customposttype = $campaign_data['campaign_customposttype'];
		wp_nonce_field( 'edit-campaign', 'wpematico_nonce' ); 
		$statuses = WPeMatico_functions::getAllStatuses();
		?>
		<div class="clear"></div><div class="publish_status">
		<div class="postbox inside">
			<b><?php esc_html_e('Status',  'wpematico' ); ?></b><br />
			<div id="stati_options">
			<?php 
				$status_domain ='';
				echo "<select id='campaign_statuses' name='campaign_posttype' >";
				foreach ($statuses  as $key=>$status ) {
					if($status_domain != $status->label_count['domain']){
						$status_domain = $status->label_count['domain'];
						//echo "<b>$status_domain</b><br />";
						echo "<option disabled='disabled' value='' /> " . esc_html($status_domain) . "</option>";
					}
					$status_name = $status->name;
					$status_label = $status->label;
					/**
					 * TODO: Allow Scheduled status with datime in the future by hours 
					 */
					if (in_array($status_name, array('future','')) ) continue;
					
					//echo "<label><input type='radio' name='campaign_posttype' ".checked($status_name, $campaign_posttype, false)." value='$status_name' /> $status_label</label><br />";
					echo "<option ".selected($status_name, $campaign_posttype, false)." value='" . esc_attr($status_name) . "' /> " . esc_html($status_label) . "</option>";
				}
				echo '</select>';
				//print_r($statuses); 

			?>
			<div id="loadingstatus" class="ruedita"></div></div>
		</div>
		<div class="clear"></div>
		<div class="postbox inside">
			<b><?php esc_html_e('Post type',  'wpematico' ); ?></b><br />
			<?php
			$args=array(
				'public'   => true
				); 
			$output = 'names'; // names or objects, note names is the default
			$output = 'objects'; // names or objects, note names is the default
			$operator = 'and'; // 'and' or 'or'
			$post_types=get_post_types($args,$output,$operator);

			/* ?><pre><?php print_r($post_types); ?></pre><?php  */
//			echo "<select name='campaign_customposttype' >";
			foreach ($post_types  as $post_type_obj ) {
				$post_type = $post_type_obj->name;
				$post_label = $post_type_obj->labels->name;
				if ($post_type == 'wpematico') continue;
				echo '<input class="radio cpt_radio" type="radio" '.checked($post_type,$campaign_customposttype,false).' name="campaign_customposttype" value="'. esc_attr($post_type). 
					'" id="customtype_'. esc_attr($post_type). '" /> <label for="customtype_'. esc_attr($post_type). '">' . esc_html( $post_label ) .' (' . esc_html( $post_type ) .')</label><br />';
//				echo "<option ".selected($post_type,$campaign_customposttype, false)." value='$post_type' /> " . __( $post_label ) ."</option>";
			}

			do_action('wpematico_print_additional_options', $campaign_data);

//			echo '</select>';
			?>
			</div>
		</div><div class="clear"></div>	<?php 
	}

	//campaing wizard
		public static function campaign_wizard(){
			?>
			<div id="wpematico-wizard">
				<div class="wizard-window" role="dialog" aria-modal="true" aria-labelledby="wpematico-wizard-name" tabindex="-1">
					<div class="wizard-header">
						<div class="wizard-brand">
							<img src="<?php echo esc_url(WPEMATICO_PLUGIN_URL . 'images/robotico-helmet.png'); ?>" alt="">
							<strong id="wpematico-wizard-name"><?php esc_html_e('Campaign Wizard', 'wpematico'); ?></strong>
						</div>
						<div class="wizard-title"></div>
						<button type="button" class="wizard-close" aria-label="<?php esc_attr_e('Close', 'wpematico'); ?>">&times;</button>
					</div>
					<div class="wizard-main">
						<ol class="wizard-steps"></ol>
						<div class="wizard-body">
							<h3 class="wizard-heading" data-all="<?php esc_attr_e('All steps', 'wpematico'); ?>"></h3>
							<p class="wizard-help"></p>
							<div class="wizard-slot"></div>
						</div>
					</div>
					<div class="wizard-footer">
						<span class="wizard-progress"></span>
						<button type="button" class="button wizard-prev">&larr; <?php esc_html_e('Previous', 'wpematico'); ?></button>
						<span class="wizard-count" data-text="<?php /* translators: 1: current step, 2: number of steps. */ esc_attr_e('Step %1$s of %2$s', 'wpematico'); ?>"></span>
						<button type="button" class="button button-primary wizard-next"><?php esc_html_e('Next', 'wpematico'); ?> &rarr;</button>
					</div>
				</div>
			</div>
			<?php
		}

}
?>