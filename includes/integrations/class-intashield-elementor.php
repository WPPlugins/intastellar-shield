<?php
/**
 * Elementor Pro forms. Written from Elementor Pro's documentation and the
 * free Elementor source; not tested against Elementor Pro (it's paid).
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget before the submit button of the Form widget; check in
 * elementor_pro/forms/validation.
 */
class IntaShield_Elementor {

	const FORM = 'elementor';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		add_filter( 'elementor/widget/render_content', array( __CLASS__, 'render' ), 10, 2 );
		add_action( 'elementor_pro/forms/validation', array( __CLASS__, 'verify' ), 10, 2 );
	}

	/**
	 * Put the widget before the submit button's field group.
	 *
	 * @param string                 $content Widget HTML.
	 * @param \Elementor\Widget_Base $widget  Widget.
	 * @return string
	 */
	public static function render( $content, $widget ) {
		if (
			! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || 'form' !== $widget->get_name()
			|| false !== strpos( $content, 'class="inta-shield"' )
			|| ! IntaShield_Plugin::protects( self::FORM )
		) {
			return $content;
		}

		$widget_html = '<div class="elementor-field-group elementor-column elementor-col-100">' . IntaShield_Plugin::widget_html() . '</div>';

		$count   = 0;
		$content = preg_replace(
			'/(<div[^>]*\belementor-field-type-submit\b)/',
			$widget_html . '$1',
			$content,
			1,
			$count
		);
		if ( ! $count ) {
			$content = preg_replace( '#</form>#', $widget_html . '</form>', $content, 1 );
		}
		return $content;
	}

	/**
	 * Check the submission.
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Handler.
	 */
	public static function verify( $record, $ajax_handler ) {
		if ( ! IntaShield_Plugin::protects( self::FORM ) ) {
			return;
		}

		$result = IntaShield_Verifier::verify( self::FORM, self::fields( $record ) );
		if ( ! empty( $result['success'] ) ) {
			return;
		}

		$message = IntaShield_Plugin::error_message( self::FORM, $result );
		if ( method_exists( $ajax_handler, 'add_error' ) ) {
			$ajax_handler->add_error( 'inta_shield', $message );
		}
		if ( method_exists( $ajax_handler, 'add_error_message' ) ) {
			$ajax_handler->add_error_message( $message );
		}
	}

	/**
	 * Field title => value, for the content check.
	 *
	 * @param object $record Record.
	 * @return array
	 */
	private static function fields( $record ) {
		$out  = array();
		$skip = array( 'password', 'upload', 'hidden', 'recaptcha', 'recaptcha_v3', 'honeypot', 'step', 'html' );

		$fields = is_object( $record ) && method_exists( $record, 'get' ) ? (array) $record->get( 'fields' ) : array();
		foreach ( $fields as $id => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( in_array( $type, $skip, true ) || ! isset( $field['value'] ) || ! is_scalar( $field['value'] ) ) {
				continue;
			}
			$label = ! empty( $field['title'] ) ? $field['title'] : (string) $id;

			$out[ $label ] = (string) $field['value'];
		}
		return $out;
	}
}
