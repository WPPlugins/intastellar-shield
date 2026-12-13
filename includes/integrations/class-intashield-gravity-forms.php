<?php
/**
 * Gravity Forms. Written from the Gravity Forms documentation; not tested
 * against a real Gravity Forms install (it's a paid plugin).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget before the submit button (gform_submit_button, so only on the last
 * page of multi-page forms); check in gform_validation.
 */
class IntaShield_Gravity_Forms {

	const FORM = 'gravityforms';

	/**
	 * The result of a blocked submission, by form ID.
	 *
	 * @var array
	 */
	private static $blocked = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! class_exists( 'GFForms' ) ) {
			return;
		}
		add_filter( 'gform_submit_button', array( __CLASS__, 'render' ), 10, 2 );
		add_filter( 'gform_validation', array( __CLASS__, 'verify' ), 20 );
		add_filter( 'gform_validation_message', array( __CLASS__, 'message' ), 20, 2 );
	}

	/**
	 * Prepend the widget to the submit button.
	 *
	 * @param string $button Button markup.
	 * @param array  $form   Form.
	 * @return string
	 */
	public static function render( $button, $form ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! IntaShield_Plugin::protects( self::FORM ) ) {
			return $button;
		}
		return IntaShield_Plugin::widget_html() . $button;
	}

	/**
	 * Check the final submission (not "Next" on a multi-page form).
	 *
	 * @param array $validation_result is_valid, form, failed_validation_page.
	 * @return array
	 */
	public static function verify( $validation_result ) {
		$form = isset( $validation_result['form'] ) ? $validation_result['form'] : array();
		$id   = isset( $form['id'] ) ? absint( $form['id'] ) : 0;

		if ( ! $id || ! IntaShield_Plugin::protects( self::FORM ) || empty( $validation_result['is_valid'] ) ) {
			return $validation_result;
		}

		// A target page other than 0 means "Next" or "Previous", not submit.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Gravity Forms handles its own submission; this only reads the page number.
		$target = isset( $_POST[ 'gform_target_page_number_' . $id ] ) ? absint( $_POST[ 'gform_target_page_number_' . $id ] ) : 0;
		if ( 0 !== $target ) {
			return $validation_result;
		}

		$result = IntaShield_Verifier::verify( self::FORM, self::fields( $form ) );
		if ( empty( $result['success'] ) ) {
			self::$blocked[ $id ]          = $result;
			$validation_result['is_valid'] = false;
		}
		return $validation_result;
	}

	/**
	 * Show the shared message at the top of the form.
	 *
	 * @param string $message Validation message markup.
	 * @param array  $form    Form.
	 * @return string
	 */
	public static function message( $message, $form ) {
		$id = isset( $form['id'] ) ? absint( $form['id'] ) : 0;
		if ( ! isset( self::$blocked[ $id ] ) ) {
			return $message;
		}
		return '<h2 class="gform_submission_error hide_summary">'
			. esc_html( IntaShield_Plugin::error_message( self::FORM, self::$blocked[ $id ] ) )
			. '</h2>';
	}

	/**
	 * Field label => value, for the content check.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function fields( $form ) {
		$out  = array();
		$skip = array( 'password', 'creditcard', 'stripe_creditcard', 'square_creditcard', 'fileupload', 'captcha', 'hidden', 'html', 'section', 'page', 'consent' );

		foreach ( isset( $form['fields'] ) ? (array) $form['fields'] : array() as $field ) {
			if ( ! is_object( $field ) || in_array( $field->type, $skip, true ) || ! method_exists( $field, 'get_value_submission' ) ) {
				continue;
			}
			$value = $field->get_value_submission( array() );
			if ( is_array( $value ) ) {
				$value = implode( ' ', array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) );
			}
			if ( '' === (string) $value ) {
				continue;
			}
			$label = '' !== (string) $field->label ? (string) $field->label : $field->type . '_' . $field->id;

			$out[ $label ] = (string) $value;
		}
		return $out;
	}
}
