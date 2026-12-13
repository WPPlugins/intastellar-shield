<?php
/**
 * Plugin Name:       Intastellar Shield
 * Plugin URI:        https://www.intastellarconsents.com/shield
 * Description:       Free spam protection for comments, login, registration and contact forms. No puzzles, no cookies, data stored in the EU.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Intastellar Solutions
 * Author URI:        https://www.intastellar.eu
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       intastellar-shield
 * Domain Path:       /languages
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

define( 'INTASHIELD_VERSION', '1.0.0' );
define( 'INTASHIELD_FILE', __FILE__ );
define( 'INTASHIELD_DIR', plugin_dir_path( __FILE__ ) );
define( 'INTASHIELD_URL', plugin_dir_url( __FILE__ ) );

/*
 * The product name in one place (a working name). Strings shown to people
 * use it through sprintf(), so renaming the product means changing this line
 * and the "Plugin Name" header above.
 */
define( 'INTASHIELD_PRODUCT_NAME', 'Intastellar Shield' );

define( 'INTASHIELD_WIDGET_URL', 'https://analytics.consentsmanagement.com/api/shield-widget' );
define( 'INTASHIELD_VERIFY_URL', 'https://analytics.consentsmanagement.com/api/shield-siteverify' );
define( 'INTASHIELD_KEYS_URL', 'https://inta.dev/account/shield' );
define( 'INTASHIELD_ACTIVITY_URL', 'https://www.intastellarconsents.com/shield/activity' );

require_once INTASHIELD_DIR . 'includes/class-intashield-settings.php';
require_once INTASHIELD_DIR . 'includes/class-intashield-log.php';
require_once INTASHIELD_DIR . 'includes/class-intashield-verifier.php';
require_once INTASHIELD_DIR . 'includes/class-intashield-plugin.php';
require_once INTASHIELD_DIR . 'includes/functions.php';

if ( is_admin() ) {
	require_once INTASHIELD_DIR . 'includes/class-intashield-admin.php';
}

add_action( 'plugins_loaded', array( 'IntaShield_Plugin', 'init' ) );
