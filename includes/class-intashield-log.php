<?php
/**
 * Recent checks: the last 50 results, without any form content.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the last results in one option. Each entry holds the time, which
 * form, passed or blocked, and the reason codes: no form content, no IP
 * addresses, no email addresses.
 */
class IntaShield_Log {

	const OPTION = 'intashield_log';

	const MAX = 50;

	/**
	 * Add one result.
	 *
	 * @param string $form    Form key (see IntaShield_Plugin::form_label()).
	 * @param bool   $success Passed or blocked.
	 * @param array  $codes   Error codes and reasons from siteverify.
	 */
	public static function add( $form, $success, $codes ) {
		$entries = self::entries();
		$codes   = array_values( array_unique( array_filter( array_map( array( __CLASS__, 'clean_code' ), (array) $codes ) ) ) );

		array_unshift(
			$entries,
			array(
				't'     => time(),
				'form'  => sanitize_key( $form ),
				'ok'    => (bool) $success,
				'codes' => array_slice( $codes, 0, 10 ),
			)
		);

		update_option( self::OPTION, array_slice( $entries, 0, self::MAX ), false );
	}

	/**
	 * Reason codes are short slugs; anything else is dropped.
	 *
	 * @param mixed $code Code from the API.
	 * @return string
	 */
	private static function clean_code( $code ) {
		if ( ! is_string( $code ) ) {
			return '';
		}
		$code = strtolower( substr( $code, 0, 40 ) );
		return preg_match( '/^[a-z0-9_-]+$/', $code ) ? $code : '';
	}

	/**
	 * Stored entries, newest first.
	 *
	 * @return array
	 */
	public static function entries() {
		$entries = get_option( self::OPTION, array() );
		return is_array( $entries ) ? $entries : array();
	}

	/**
	 * Remove all entries.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}

	/**
	 * Human label for a reason or error code.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function code_label( $code ) {
		$labels = array(
			'missing-input-response' => __( 'Sent without a token (usually a bot posting directly)', 'intastellar-shield' ),
			'invalid-input-response' => __( 'Invalid token, or a token from another site', 'intastellar-shield' ),
			'timeout-or-duplicate'   => __( 'Token expired or already used', 'intastellar-shield' ),
			'missing-input-secret'   => __( 'No secret key', 'intastellar-shield' ),
			'invalid-input-secret'   => __( 'Wrong secret key', 'intastellar-shield' ),
			'low-score'              => __( 'Low score', 'intastellar-shield' ),
			'service-unavailable'    => __( 'Spam check unreachable', 'intastellar-shield' ),
			'honeypot'               => __( 'Filled in a hidden field', 'intastellar-shield' ),
			'too-fast'               => __( 'Sent too fast', 'intastellar-shield' ),
			'webdriver'              => __( 'Automated browser', 'intastellar-shield' ),
			'bot-ua'                 => __( 'Bot user agent', 'intastellar-shield' ),
			'no-interaction'         => __( 'No mouse or keyboard use', 'intastellar-shield' ),
			'hosting-network'        => __( 'Sent from a hosting network', 'intastellar-shield' ),
			'rate-limited'           => __( 'Too many attempts', 'intastellar-shield' ),
			'spam-content'           => __( 'Spam message', 'intastellar-shield' ),
			'sales-pitch'            => __( 'Sales pitch', 'intastellar-shield' ),
			'promotes-own-site'      => __( 'Advertises the sender\'s website', 'intastellar-shield' ),
			'fake-phone'             => __( 'Fake phone number', 'intastellar-shield' ),
			'many-links'             => __( 'Many links', 'intastellar-shield' ),
			'known-spam'             => __( 'Same text as known spam', 'intastellar-shield' ),
			'mass-sent'              => __( 'Same text sent to many sites', 'intastellar-shield' ),
		);
		return isset( $labels[ $code ] ) ? $labels[ $code ] : $code;
	}
}
