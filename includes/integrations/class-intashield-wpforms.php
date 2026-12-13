<?php
/**
 * WPForms (Lite and Pro).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget before the submit button; check in wpforms_process_before.
 */
class IntaShield_WPForms {

	const FORM = 'wpforms';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! function_exists( 'wpforms' ) ) {
			return;
		}
		add_action( 'wpforms_display_submit_before', array( __CLASS__, 'render' ) );
		add_action( 'wpforms_process_before', array( __CLASS__, 'verify' ), 10, 2 );
	}

	/**
	 * Print the widget.
	 */
	public static function render() {
		if ( IntaShield_Plugin::protects( self::FORM ) ) {
			IntaShield_Plugin::render();
		}
	}

	/**
	 * Check the submission; on failure set the form's header error.
	 *
	 * @param array $entry     Submitted data ($_POST['wpforms']).
	 * @param array $form_data Form settings and fields.
	 */
	public static function verify( $entry, $form_data ) {
		if ( ! IntaShield_Plugin::protects( self::FORM ) || empty( $form_data['id'] ) ) {
			return;
		}

		$result = IntaShield_Verifier::verify( self::FORM, self::fields( $entry, $form_data ) );
		if ( ! empty( $result['success'] ) ) {
			return;
		}

		$process = wpforms()->obj( 'process' );
		if ( $process ) {
			$process->errors[ $form_data['id'] ]['header'] = esc_html( IntaShield_Plugin::error_message( self::FORM, $result ) );
		}
	}

	/**
	 * Field label => value, for the content check.
	 *
	 * @param array $entry     Submitted data.
	 * @param array $form_data Form settings.
	 * @return array
	 */
	private static function fields( $entry, $form_data ) {
		$out  = array();
		$skip = array( 'password', 'credit-card', 'stripe-credit-card', 'square', 'authorize_net', 'paypal-commerce', 'file-upload', 'hidden', 'captcha' );

		if ( empty( $entry['fields'] ) || empty( $form_data['fields'] ) ) {
			return $out;
		}
		foreach ( (array) $form_data['fields'] as $id => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( in_array( $type, $skip, true ) || ! isset( $entry['fields'][ $id ] ) ) {
				continue;
			}
			$value = $entry['fields'][ $id ];
			if ( is_array( $value ) ) {
				$value = implode( ' ', array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) );
			}
			$label = isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $type . '_' . $id;

			$out[ $label ] = (string) $value;
		}
		return $out;
	}
}
