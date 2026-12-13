<?php
/**
 * Login (wp-login.php).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Protects the wp-login.php form only. Never locks admins out: if the
 * service can't be reached or the secret is wrong, logins go through, and
 * INTA_SHIELD_DISABLE_LOGIN in wp-config.php turns the check off.
 */
class IntaShield_Login {

	const FORM = 'login';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( self::disabled_by_constant() ) {
			return;
		}
		add_action( 'login_form', array( __CLASS__, 'render' ) );
		add_filter( 'authenticate', array( __CLASS__, 'verify' ), 25, 1 );
	}

	/**
	 * Whether INTA_SHIELD_DISABLE_LOGIN is set.
	 *
	 * @return bool
	 */
	public static function disabled_by_constant() {
		return defined( 'INTA_SHIELD_DISABLE_LOGIN' ) && INTA_SHIELD_DISABLE_LOGIN;
	}

	/**
	 * Print the widget in the login form.
	 */
	public static function render() {
		if ( IntaShield_Plugin::protects( self::FORM, false ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Whether this is a POST from wp-login.php's own form (not XML-RPC, REST,
	 * application passwords or WP-CLI).
	 *
	 * @return bool
	 */
	public static function is_login_form_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- wp-login.php has no nonce; this only reads which form was sent.
		return isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow']
			&& isset( $_POST['log'] )
			&& ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			&& ! ( defined( 'WP_CLI' ) && WP_CLI );
		// phpcs:enable
	}

	/**
	 * Check the login.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function verify( $user ) {
		if ( ! self::is_login_form_request() || ! IntaShield_Plugin::protects( self::FORM, false ) ) {
			return $user;
		}

		$result = self::check( self::FORM );
		if ( ! empty( $result['success'] ) ) {
			return $user;
		}

		return new WP_Error( 'intastellar_shield', esc_html( IntaShield_Plugin::error_message( self::FORM, $result ) ) );
	}

	/**
	 * Verify a login form. The logged result is what actually happened:
	 * a login let through because of a problem on our side shows as passed.
	 *
	 * @param string $form Form key (login or woo_login).
	 * @return array siteverify result, with success set to the outcome.
	 */
	public static function check( $form ) {
		$result = IntaShield_Verifier::verify(
			$form,
			array(),
			array(
				'fail_open' => true,
				'log'       => false,
			)
		);

		$result['success'] = self::passes( $result );
		IntaShield_Log::add( $form, $result['success'], array_merge( (array) $result['error-codes'], (array) $result['reasons'] ) );
		return $result;
	}

	/**
	 * Logins pass when Shield says so, and also when the problem is on our
	 * side (service unreachable, wrong or removed secret), so a site owner
	 * can always log in to fix it.
	 *
	 * @param array $result siteverify result.
	 * @return bool
	 */
	public static function passes( $result ) {
		if ( ! empty( $result['success'] ) ) {
			return true;
		}
		$config_errors = array( 'service-unavailable', 'invalid-input-secret', 'missing-input-secret' );
		return (bool) array_intersect( $config_errors, (array) $result['error-codes'] );
	}
}
