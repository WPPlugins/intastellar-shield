<?php
/**
 * Contact Form 7.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the widget to every CF7 form (unless the form has the
 * [intastellar_shield] form-tag already) and checks in wpcf7_spam.
 * CF7 sends with fetch after the submit event, so no manual mode is needed.
 */
class IntaShield_CF7 {

	const FORM = 'cf7';

	/**
	 * Whether this request's submission was blocked by Shield.
	 *
	 * @var array|null
	 */
	private static $blocked = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			return;
		}
		add_action( 'wpcf7_init', array( __CLASS__, 'register_tag' ) );
		add_filter( 'wpcf7_form_elements', array( __CLASS__, 'render' ), 20 );
		add_filter( 'wpcf7_spam', array( __CLASS__, 'verify' ), 20, 2 );
		add_filter( 'wpcf7_display_message', array( __CLASS__, 'message' ), 10, 2 );
	}

	/**
	 * The [intastellar_shield] form-tag, to place the widget yourself.
	 */
	public static function register_tag() {
		wpcf7_add_form_tag( 'intastellar_shield', array( __CLASS__, 'tag_html' ) );
	}

	/**
	 * Form-tag output.
	 *
	 * @return string
	 */
	public static function tag_html() {
		return IntaShield_Plugin::protects( self::FORM ) ? IntaShield_Plugin::widget_html() : '';
	}

	/**
	 * Add the widget before the submit button, unless it's already there.
	 *
	 * @param string $html Form elements.
	 * @return string
	 */
	public static function render( $html ) {
		if ( ! IntaShield_Plugin::protects( self::FORM ) || false !== strpos( $html, 'class="inta-shield"' ) ) {
			return $html;
		}

		$widget = IntaShield_Plugin::widget_html();

		// Before the <p> that wraps the submit button, or before the button itself.
		$count = 0;
		$html  = preg_replace(
			'/(<p>\s*)?(<(?:input|button)\b[^>]*\btype="submit")/i',
			$widget . '$1$2',
			$html,
			1,
			$count
		);
		if ( ! $count ) {
			$html .= $widget;
		}
		return $html;
	}

	/**
	 * Check the submission.
	 *
	 * @param bool             $spam       Already spam.
	 * @param WPCF7_Submission $submission Submission.
	 * @return bool
	 */
	public static function verify( $spam, $submission ) {
		if ( $spam || ! IntaShield_Plugin::protects( self::FORM ) ) {
			return $spam;
		}

		$fields = is_object( $submission ) && method_exists( $submission, 'get_posted_data' )
			? (array) $submission->get_posted_data()
			: null;

		$result = IntaShield_Verifier::verify( self::FORM, $fields );
		if ( ! empty( $result['success'] ) ) {
			return false;
		}

		self::$blocked = $result;
		if ( is_object( $submission ) && method_exists( $submission, 'add_spam_log' ) ) {
			$codes = array_merge( (array) $result['error-codes'], (array) $result['reasons'] );
			$submission->add_spam_log(
				array(
					'agent'  => 'intastellar-shield',
					'reason' => sprintf(
						/* translators: 1: product name, 2: reason codes */
						__( '%1$s blocked this submission: %2$s', 'intastellar-shield' ),
						INTASHIELD_PRODUCT_NAME,
						implode( ', ', $codes )
					),
				)
			);
		}
		return true;
	}

	/**
	 * Show the shared message instead of CF7's spam message.
	 *
	 * @param string $message Message.
	 * @param string $status  Status.
	 * @return string
	 */
	public static function message( $message, $status ) {
		if ( 'spam' === $status && null !== self::$blocked ) {
			return IntaShield_Plugin::error_message( self::FORM, self::$blocked );
		}
		return $message;
	}
}
