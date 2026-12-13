<?php
/**
 * Registration (wp-login.php?action=register, and wp-signup.php on multisite).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Protects the core registration forms.
 */
class IntaShield_Registration {

	const FORM = 'register';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'register_form', array( __CLASS__, 'render' ) );
		add_filter( 'registration_errors', array( __CLASS__, 'verify' ), 10, 1 );

		if ( is_multisite() ) {
			add_action( 'signup_extra_fields', array( __CLASS__, 'render_signup' ) );
			add_filter( 'wpmu_validate_user_signup', array( __CLASS__, 'verify_signup' ) );
		}
	}

	/**
	 * Print the widget.
	 */
	public static function render() {
		if ( IntaShield_Plugin::protects( self::FORM, false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Print the widget in wp-signup.php.
	 *
	 * @param WP_Error $errors Errors (unused).
	 */
	public static function render_signup( $errors = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		self::render();
	}

	/**
	 * Check single-site registration from wp-login.php.
	 *
	 * @param WP_Error $errors Errors so far.
	 * @return WP_Error
	 */
	public static function verify( $errors ) {
		if (
			! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow']
			|| ! IntaShield_Plugin::protects( self::FORM, false )
		) {
			return $errors;
		}

		$result = IntaShield_Verifier::verify( self::FORM, array() );
		if ( empty( $result['success'] ) && is_wp_error( $errors ) ) {
			$errors->add( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( self::FORM, $result ) ) );
		}
		return $errors;
	}

	/**
	 * Check the first step of wp-signup.php (multisite).
	 *
	 * @param array $signup Result of wpmu_validate_user_signup().
	 * @return array
	 */
	public static function verify_signup( $signup ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core checks the signup nonce; this only reads the step.
		$stage = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';

		if (
			! isset( $GLOBALS['pagenow'] ) || 'wp-signup.php' !== $GLOBALS['pagenow']
			|| 'validate-user-signup' !== $stage
			|| ! IntaShield_Plugin::protects( self::FORM, false )
			|| ! isset( $signup['errors'] ) || ! is_wp_error( $signup['errors'] )
		) {
			return $signup;
		}

		$result = IntaShield_Verifier::verify( self::FORM, array() );
		if ( empty( $result['success'] ) ) {
			$signup['errors']->add( 'generic', esc_html( IntaShield_Plugin::error_message( self::FORM, $result ) ) );
		}
		return $signup;
	}
}
