<?php
/**
 * Plugin Name: ClickSyncr for Drip – Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable & Forminator
 * Plugin URI: https://clicksyncr.com/integrations/drip
 * Description: Connect your forms to Drip. Sync every submission from Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable, or Forminator to a Drip email series campaign as a subscriber, with custom-field mapping and consent control.
 * Version: 26.12.17.15
 * Author: ClickSyncr
 * Author URI: https://profiles.wordpress.org/clicksyncr
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clicksyncr-for-drip
 * Domain Path: /languages
 * Requires at least: 6.7
 * Requires PHP: 7.4
 *
 * @package ClickSyncr_Drip
 * @since 26.08.19.14
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


define( 'SYNCR_DR_FILE', __FILE__ );
define( 'SYNCR_DR_DIR', plugin_dir_path( __FILE__ ) );
define( 'SYNCR_DR_URL', plugin_dir_url( __FILE__ ) );
define( 'SYNCR_DR_BASENAME', plugin_basename( __FILE__ ) );


require_once SYNCR_DR_DIR . 'includes/bootstrap.php';
