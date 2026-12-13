<?php
/**
 * Server-side check: a WordPress port of the IntaShield.php reference.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calls siteverify and returns its answer as an array:
 * success, challenge_ts, hostname, score, reasons, error-codes.
 */
class IntaShield_Verifier {

	/** Hidden field the widget fills with the single-use token. */
	const FIELD = 'inta-shield-response';

	/** Seconds before giving up on the service. */
	const TIMEOUT = 5;

	/**
	 * Fields never sent for the content check: the Shield fields, passwords,
	 * card numbers, nonces and tokens. Same pattern as IntaShield.php.
	 */
	const SKIP_FIELD = '/^inta[-_]shield|pass(word)?|pwd|card|cc[-_]?num|cvc|cvv|iban|csrf|token|nonce/i';

	/**
	 * Results already fetched in this request, by token. A token verifies
	 * only once, so a second check in the same request (WooCommerce login
	 * runs the authenticate filter too, for example) reuses the answer.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Check the current submission.
	 *
	 * @param string     $form   Form key for the log and the filters, e.g. "comments".
	 * @param array|null $fields Fields for the content check (name => value). null = $_POST.
	 * @param array      $args   Optional: 'token' (string), 'fail_open' (bool), 'log' (bool).
	 * @return array siteverify result.
	 */
	public static function verify( $form, $fields = null, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'token'     => null,
				'fail_open' => (bool) IntaShield_Settings::get( 'fail_open' ),
				'log'       => true,
			)
		);

		$token = null === $args['token'] ? self::posted_token() : (string) $args['token'];

		if ( '' !== $token && isset( self::$memo[ $token ] ) ) {
			return self::$memo[ $token ];
		}

		if ( '' === $token ) {
			$result = self::result( false, array( 'missing-input-response' ) );
		} else {
			$result = self::request( $token, self::content_fields( $form, $fields ), $args['fail_open'] );

			self::$memo[ $token ] = $result;
		}

		if ( $args['log'] ) {
			IntaShield_Log::add(
				$form,
				! empty( $result['success'] ),
				array_merge( (array) $result['error-codes'], (array) $result['reasons'] )
			);
		}

		/**
		 * Fires after every check.
		 *
		 * @param array  $result The siteverify result.
		 * @param string $form   Which form was checked.
		 */
		do_action( 'intastellar_shield_result', $result, $form );

		return $result;
	}

	/**
	 * The token from the submitted form.
	 *
	 * @return string
	 */
	public static function posted_token() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The token is the request's proof; forms on cached pages carry no nonce.
		if ( ! isset( $_POST[ self::FIELD ] ) || ! is_string( $_POST[ self::FIELD ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
	}

	/**
	 * What to send for the content check, or null to skip it.
	 *
	 * @param string     $form   Form key.
	 * @param array|null $fields Fields, or null for $_POST.
	 * @return array|null
	 */
	private static function content_fields( $form, $fields ) {
		if ( ! IntaShield_Settings::get( 'content_check' ) ) {
			return null;
		}
		if ( null === $fields ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See posted_token().
			$fields = self::sanitize_fields( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_fields().
		}

		/**
		 * Filters the fields sent for the written-content check.
		 *
		 * Return an empty array to skip the content check for this form.
		 *
		 * @param array  $fields Field name => value.
		 * @param string $form   Which form is checked.
		 */
		$fields = apply_filters( 'intastellar_shield_fields', (array) $fields, $form );

		$out = array();
		foreach ( (array) $fields as $name => $value ) {
			if ( preg_match( self::SKIP_FIELD, (string) $name ) ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$value = array_values( array_filter( $value, 'is_scalar' ) );
			} elseif ( ! is_scalar( $value ) ) {
				continue;
			}
			$out[ (string) $name ] = $value;
		}
		return $out ? $out : null;
	}

	/**
	 * Sanitize submitted fields: names as text, values as multi-line text
	 * (line breaks matter for the content check). Nested arrays are kept
	 * one level deep, as lists of scalar values.
	 *
	 * @param mixed $fields Raw, unslashed fields.
	 * @return array
	 */
	private static function sanitize_fields( $fields ) {
		$out = array();
		foreach ( (array) $fields as $name => $value ) {
			$name = sanitize_text_field( (string) $name );
			if ( '' === $name ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$list = array();
				foreach ( $value as $item ) {
					if ( is_scalar( $item ) ) {
						$list[] = sanitize_textarea_field( (string) $item );
					}
				}
				$out[ $name ] = $list;
			} elseif ( is_scalar( $value ) ) {
				$out[ $name ] = sanitize_textarea_field( (string) $value );
			}
		}
		return $out;
	}

	/**
	 * POST to siteverify.
	 *
	 * @param string     $token     Token.
	 * @param array|null $fields    Content fields or null.
	 * @param bool       $fail_open Let the submission through if the service can't be reached.
	 * @return array
	 */
	private static function request( $token, $fields, $fail_open ) {
		$request = array(
			'secret'   => IntaShield_Settings::secret_key(),
			'response' => $token,
		);
		if ( null !== $fields ) {
			$request['fields'] = (object) $fields;
		}

		$response = self::post( $request );
		if ( is_wp_error( $response ) ) {
			return self::result( $fail_open, array( 'service-unavailable' ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) || $status >= 500 || 0 === $status ) {
			return self::result( $fail_open, array( 'service-unavailable' ) );
		}

		$data['success'] = ! empty( $data['success'] );
		foreach ( array( 'error-codes', 'reasons' ) as $key ) {
			$data[ $key ] = isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array();
		}
		if ( ! isset( $data['score'] ) ) {
			$data['score'] = null;
		}
		return $data;
	}

	/**
	 * The raw HTTP call, also used by "Test connection".
	 *
	 * @param array $request Body (secret, response, fields).
	 * @return array|WP_Error wp_remote_post() result.
	 */
	public static function post( $request ) {
		// Invalid UTF-8 in a field would make the encoding (and the check
		// with it) fail: substitute it, and drop the fields if it still fails.
		$body = wp_json_encode( $request, JSON_INVALID_UTF8_SUBSTITUTE );
		if ( false === $body ) {
			unset( $request['fields'] );
			$body = wp_json_encode( $request );
		}

		return wp_remote_post(
			self::verify_url(),
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'        => $body,
			)
		);
	}

	/**
	 * The siteverify URL.
	 *
	 * @return string
	 */
	public static function verify_url() {
		/**
		 * Filters the siteverify URL, e.g. to point at a local API.
		 *
		 * @param string $url The URL.
		 */
		return (string) apply_filters( 'intastellar_shield_verify_url', INTASHIELD_VERIFY_URL );
	}

	/**
	 * A result made here rather than by the service.
	 *
	 * @param bool  $success Passed.
	 * @param array $codes   Error codes.
	 * @return array
	 */
	public static function result( $success, $codes ) {
		return array(
			'success'     => (bool) $success,
			'error-codes' => $codes,
			'score'       => null,
			'reasons'     => array(),
		);
	}

	/**
	 * Forget the per-request results (tests).
	 */
	public static function reset() {
		self::$memo = array();
	}
}
