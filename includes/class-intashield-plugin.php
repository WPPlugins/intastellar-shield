<?php
/**
 * Bootstrap: widget script, the widget markup, shared helpers, integrations.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything up.
 */
class IntaShield_Plugin {

	const SCRIPT_HANDLE = 'intashield-widget';

	/**
	 * Start.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_script' ) );
		add_action( 'login_init', array( __CLASS__, 'register_script' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'script_tag' ), 10, 2 );
		add_shortcode( 'intastellar_shield', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_content' ) );

		if ( is_admin() ) {
			IntaShield_Admin::init();
		}

		// Until both keys are saved, protect nothing.
		if ( ! IntaShield_Settings::is_configured() ) {
			return;
		}

		foreach ( self::integrations() as $file => $class ) {
			require_once INTASHIELD_DIR . 'includes/integrations/' . $file;
			call_user_func( array( $class, 'init' ) );
		}
	}

	/**
	 * Integration files and classes.
	 *
	 * @return array
	 */
	public static function integrations() {
		return array(
			'class-intashield-comments.php'      => 'IntaShield_Comments',
			'class-intashield-login.php'         => 'IntaShield_Login',
			'class-intashield-registration.php'  => 'IntaShield_Registration',
			'class-intashield-lost-password.php' => 'IntaShield_Lost_Password',
			'class-intashield-cf7.php'           => 'IntaShield_CF7',
			'class-intashield-wpforms.php'       => 'IntaShield_WPForms',
			'class-intashield-gravity-forms.php' => 'IntaShield_Gravity_Forms',
			'class-intashield-elementor.php'     => 'IntaShield_Elementor',
			'class-intashield-woocommerce.php'   => 'IntaShield_WooCommerce',
		);
	}

	/**
	 * Register the widget script everywhere; integrations enqueue it only
	 * when they print a protected form.
	 */
	public static function register_script() {
		if ( wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			return;
		}
		// The URL must stay exact, so no version query string (null).
		wp_register_script(
			self::SCRIPT_HANDLE,
			INTASHIELD_WIDGET_URL,
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			version_compare( get_bloginfo( 'version' ), '6.3', '>=' )
				? array(
					'strategy'  => 'async',
					'in_footer' => true,
				)
				: true
		);
	}

	/**
	 * WordPress before 6.3 has no loading strategies: add async by hand.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function script_tag( $tag, $handle ) {
		if ( self::SCRIPT_HANDLE !== $handle || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}
		return str_replace( ' src=', ' async defer src=', $tag );
	}

	/**
	 * The widget markup. Nothing in it depends on the visitor, so it works
	 * on fully cached pages.
	 *
	 * @param array $args Optional: 'mode' => 'manual'.
	 * @return string
	 */
	public static function widget_html( $args = array() ) {
		$site_key = IntaShield_Settings::site_key();
		if ( '' === $site_key ) {
			return '';
		}

		self::register_script();
		wp_enqueue_script( self::SCRIPT_HANDLE );

		$mode = ( isset( $args['mode'] ) && 'manual' === $args['mode'] ) ? ' data-mode="manual"' : '';

		return '<div class="inta-shield" data-sitekey="' . esc_attr( $site_key ) . '"' . $mode . '></div>';
	}

	/**
	 * Print the widget markup.
	 *
	 * @param array $args See widget_html().
	 */
	public static function render( $args = array() ) {
		echo self::widget_html( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in widget_html().
	}

	/**
	 * The [intastellar_shield] shortcode, for custom forms.
	 *
	 * @param array|string $atts Attributes: mode="manual".
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'mode' => '' ), $atts, 'intastellar_shield' );
		return self::widget_html( array( 'mode' => sanitize_key( $atts['mode'] ) ) );
	}

	/**
	 * Whether a form should be protected now: keys saved, switched on, not
	 * skipped for logged-in users and not skipped by the filter.
	 *
	 * @param string $form           Form key.
	 * @param bool   $logged_in_skip Whether "Skip for logged-in users" applies to this form.
	 * @return bool
	 */
	public static function protects( $form, $logged_in_skip = true ) {
		if ( ! IntaShield_Settings::is_configured() || ! IntaShield_Settings::protects( $form ) ) {
			return false;
		}

		$skip = $logged_in_skip && IntaShield_Settings::get( 'skip_logged_in' ) && is_user_logged_in();

		/**
		 * Filters whether to skip the check for a form.
		 *
		 * Runs when the form is printed and when it's submitted, so return
		 * the same value both times.
		 *
		 * @param bool   $skip Skip the check.
		 * @param string $form Which form: comments, login, register, lostpassword,
		 *                     cf7, wpforms, gravityforms, elementor, woo_login,
		 *                     woo_register, woo_lostpassword, woo_checkout.
		 */
		return ! apply_filters( 'intastellar_shield_skip', $skip, $form );
	}

	/**
	 * The message visitors see when a submission is blocked.
	 *
	 * @param string $form   Form key.
	 * @param array  $result siteverify result.
	 * @return string Plain text.
	 */
	public static function error_message( $form = '', $result = array() ) {
		/**
		 * Filters the message shown when a submission is blocked.
		 *
		 * @param string $message Plain text.
		 * @param string $form    Which form.
		 * @param array  $result  The siteverify result.
		 */
		return (string) apply_filters(
			'intastellar_shield_error_message',
			__( 'Your message couldn\'t be sent. Please try again.', 'intastellar-shield' ),
			$form,
			$result
		);
	}

	/**
	 * Human names for the form keys.
	 *
	 * @param string $form Form key.
	 * @return string
	 */
	public static function form_label( $form ) {
		$labels = array(
			'comments'         => __( 'Comments', 'intastellar-shield' ),
			'login'            => __( 'Login', 'intastellar-shield' ),
			'register'         => __( 'Registration', 'intastellar-shield' ),
			'lostpassword'     => __( 'Lost password', 'intastellar-shield' ),
			'cf7'              => 'Contact Form 7',
			'wpforms'          => 'WPForms',
			'gravityforms'     => 'Gravity Forms',
			'elementor'        => __( 'Elementor Pro forms', 'intastellar-shield' ),
			'woo_login'        => __( 'WooCommerce login', 'intastellar-shield' ),
			'woo_register'     => __( 'WooCommerce registration', 'intastellar-shield' ),
			'woo_lostpassword' => __( 'WooCommerce lost password', 'intastellar-shield' ),
			'woo_checkout'     => __( 'WooCommerce checkout', 'intastellar-shield' ),
			'custom'           => __( 'Custom form', 'intastellar-shield' ),
		);
		return isset( $labels[ $form ] ) ? $labels[ $form ] : $form;
	}

	/**
	 * Suggested text for the site's privacy policy.
	 */
	public static function privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$name = INTASHIELD_PRODUCT_NAME;

		$paragraphs = array(
			/* translators: %s: product name */
			sprintf( __( 'We use %s to protect forms on this site (such as comments, login and contact forms) from spam. It is provided by Intastellar Solutions and runs on servers in the EU (Frankfurt, Germany).', 'intastellar-shield' ), $name ),
			__( 'When you open a page with a protected form, your browser loads a small script from analytics.consentsmanagement.com. It solves a small calculation in the background. It sets no cookies and stores nothing on your device. Mouse and keyboard use is reduced to counts in your browser; what you type is not recorded.', 'intastellar-shield' ),
			__( 'When you send the form, this website sends a single-use token and the text of the form to Intastellar to check whether it is spam. Passwords and payment details are never sent. The text is checked in memory and not stored; only a similarity fingerprint is kept, from which the text cannot be rebuilt, so that the same spam is recognised when it is sent again.', 'intastellar-shield' ),
			__( 'Your IP address is only kept as a hash that changes every day, for rate limiting, and is deleted after 30 days.', 'intastellar-shield' ),
			__( 'The spam check is designed to work without a cookie consent.', 'intastellar-shield' ),
		);

		$content = '';
		foreach ( $paragraphs as $paragraph ) {
			$content .= '<p>' . esc_html( $paragraph ) . '</p>';
		}
		$content .= '<p>' . sprintf(
			/* translators: %s: link to Intastellar's privacy policy */
			esc_html__( 'Intastellar privacy policy: %s', 'intastellar-shield' ),
			'<a href="https://www.intastellar.eu/legal/privacy">https://www.intastellar.eu/legal/privacy</a>'
		) . '</p>';

		wp_add_privacy_policy_content( $name, wp_kses_post( $content ) );
	}
}
