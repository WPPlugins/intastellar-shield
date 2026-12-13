<?php
/**
 * WooCommerce: My Account login and registration, and the classic checkout
 * (opt-in). The lost-password form is in class-intashield-lost-password.php.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce forms. The block checkout isn't covered in this version.
 */
class IntaShield_WooCommerce {

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'woocommerce_login_form', array( __CLASS__, 'render_login' ) );
		add_filter( 'woocommerce_process_login_errors', array( __CLASS__, 'verify_login' ), 10, 1 );

		add_action( 'woocommerce_register_form', array( __CLASS__, 'render_register' ) );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'verify_register' ), 10, 1 );

		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'render_checkout' ) );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'verify_checkout' ), 10, 2 );
	}

	/**
	 * Login form (My Account and the checkout's "Click here to login").
	 */
	public static function render_login() {
		if ( IntaShield_Plugin::protects( 'woo_login', false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Check the login. Like wp-login.php, logins pass when the problem is on
	 * our side (service unreachable, wrong secret).
	 *
	 * @param WP_Error $errors Errors.
	 * @return WP_Error
	 */
	public static function verify_login( $errors ) {
		if ( ! is_wp_error( $errors ) || ! IntaShield_Plugin::protects( 'woo_login', false ) ) {
			return $errors;
		}
		$result = IntaShield_Login::check( 'woo_login' );
		if ( empty( $result['success'] ) ) {
			$errors->add( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( 'woo_login', $result ) ) );
		}
		return $errors;
	}

	/**
	 * Registration form.
	 */
	public static function render_register() {
		if ( IntaShield_Plugin::protects( 'woo_register', false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Check the registration.
	 *
	 * @param WP_Error $errors Errors.
	 * @return WP_Error
	 */
	public static function verify_register( $errors ) {
		if ( ! is_wp_error( $errors ) || ! IntaShield_Plugin::protects( 'woo_register', false ) ) {
			return $errors;
		}
		$result = IntaShield_Verifier::verify( 'woo_register', array() );
		if ( empty( $result['success'] ) ) {
			$errors->add( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( 'woo_register', $result ) ) );
		}
		return $errors;
	}

	/**
	 * Classic checkout: widget before "Place order".
	 */
	public static function render_checkout() {
		if ( IntaShield_Plugin::protects( 'woo_checkout' ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Check the classic checkout. Only the order notes go to the content
	 * check; addresses and payment details are never sent.
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Errors.
	 */
	public static function verify_checkout( $data, $errors ) {
		if ( ! is_wp_error( $errors ) || ! IntaShield_Plugin::protects( 'woo_checkout' ) ) {
			return;
		}
		$fields = array();
		if ( ! empty( $data['order_comments'] ) && is_string( $data['order_comments'] ) ) {
			$fields['order_comments'] = $data['order_comments'];
		}

		$result = IntaShield_Verifier::verify( 'woo_checkout', $fields );
		if ( empty( $result['success'] ) ) {
			$errors->add( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( 'woo_checkout', $result ) ) );
		}
	}
}
