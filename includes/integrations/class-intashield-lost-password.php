<?php
/**
 * Lost password (wp-login.php and WooCommerce My Account).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Both forms end in core's lostpassword_post action, so one check covers
 * them; WooCommerce's form is told apart by its wc_reset_password field.
 */
class IntaShield_Lost_Password {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lostpassword_form', array( __CLASS__, 'render' ) );
		add_action( 'woocommerce_lostpassword_form', array( __CLASS__, 'render_woo' ) );
		add_action( 'lostpassword_post', array( __CLASS__, 'verify' ), 10, 1 );
	}

	/**
	 * Print the widget on wp-login.php?action=lostpassword.
	 */
	public static function render() {
		if ( IntaShield_Plugin::protects( 'lostpassword', false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Print the widget on WooCommerce's lost password form.
	 */
	public static function render_woo() {
		if ( IntaShield_Plugin::protects( 'woo_lostpassword', false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Which form sent this request, or '' for none we protect (e.g. an
	 * admin sending a reset link from the Users screen).
	 *
	 * @return string
	 */
	private static function form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks its own nonce; this only reads which form was sent.
		if ( isset( $_POST['wc_reset_password'] ) ) {
			return 'woo_lostpassword';
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return 'lostpassword';
		}
		return '';
	}

	/**
	 * Check the request.
	 *
	 * @param WP_Error $errors Errors so far.
	 */
	public static function verify( $errors ) {
		$form = self::form();
		if ( '' === $form || ! is_wp_error( $errors ) || ! IntaShield_Plugin::protects( $form, false ) ) {
			return;
		}

		$result = IntaShield_Verifier::verify( $form, array() );
		if ( empty( $result['success'] ) ) {
			$errors->add( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( $form, $result ) ) );
		}
	}
}
