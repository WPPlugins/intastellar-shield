<?php
/**
 * PHP API for custom forms and themes.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'intastellar_shield_render' ) ) {
	/**
	 * Print the widget inside a custom form, before its submit button.
	 *
	 *     <form method="post">
	 *         ...
	 *         <?php intastellar_shield_render(); ?>
	 *         <button type="submit">Send</button>
	 *     </form>
	 *
	 * Prints nothing until both keys are saved.
	 *
	 * @param array $args Optional: 'mode' => 'manual' for forms sent without a
	 *                    submit event (then call `await IntaShield.execute(form)`).
	 */
	function intastellar_shield_render( $args = array() ) {
		IntaShield_Plugin::render( $args );
	}
}

if ( ! function_exists( 'intastellar_shield_verify' ) ) {
	/**
	 * Check a custom form's submission. Reads the token from
	 * $_POST['inta-shield-response'].
	 *
	 *     $check = intastellar_shield_verify();
	 *     if ( ! $check['success'] ) {
	 *         wp_die( esc_html( $check['message'] ) );
	 *     }
	 *
	 * Until both keys are saved it returns success with the error code
	 * "not-configured", like every built-in form.
	 *
	 * @param array|null $fields Fields for the written-content check (name => value).
	 *                           null sends $_POST (without passwords, card numbers,
	 *                           nonces and tokens); array() skips the content check.
	 * @return array success, score, reasons, error-codes (and challenge_ts, hostname
	 *               when the service answered), plus 'message' for visitors.
	 */
	function intastellar_shield_verify( $fields = null ) {
		if ( ! IntaShield_Settings::is_configured() ) {
			$result = IntaShield_Verifier::result( true, array( 'not-configured' ) );
		} else {
			$result = IntaShield_Verifier::verify( 'custom', $fields );
		}
		$result['message'] = $result['success'] ? '' : IntaShield_Plugin::error_message( 'custom', $result );
		return $result;
	}
}
