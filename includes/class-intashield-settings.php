<?php
/**
 * Reads the plugin's settings.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings live in one option, `intashield_settings`.
 */
class IntaShield_Settings {

	const OPTION = 'intashield_settings';

	const SITE_KEY_PATTERN = '/^shk_[0-9a-f]{32}$/';

	const SECRET_PATTERN = '/^shs_[0-9a-f]{48}$/';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'site_key'       => '',
			'secret_key'     => '',
			'protect'        => array(
				'comments'         => true,
				'login'            => true,
				'register'         => true,
				'lostpassword'     => true,
				'cf7'              => true,
				'wpforms'          => true,
				'gravityforms'     => true,
				'elementor'        => true,
				'woo_login'        => true,
				'woo_register'     => true,
				'woo_lostpassword' => true,
				'woo_checkout'     => false,
			),
			'content_check'  => true,
			'fail_open'      => true,
			'skip_logged_in' => true,
		);
	}

	/**
	 * All settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved    = get_option( self::OPTION, array() );
			$saved    = is_array( $saved ) ? $saved : array();
			$defaults = self::defaults();
			$merged   = array_merge( $defaults, $saved );

			$merged['protect'] = array_merge(
				$defaults['protect'],
				isset( $saved['protect'] ) && is_array( $saved['protect'] ) ? $saved['protect'] : array()
			);
			self::$cache       = $merged;
		}
		return self::$cache;
	}

	/**
	 * Forget the cached settings (after saving).
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * The public site key.
	 *
	 * @return string
	 */
	public static function site_key() {
		return (string) self::get( 'site_key' );
	}

	/**
	 * Whether the secret comes from the INTA_SHIELD_SECRET constant.
	 *
	 * @return bool
	 */
	public static function secret_from_constant() {
		return defined( 'INTA_SHIELD_SECRET' ) && '' !== (string) INTA_SHIELD_SECRET;
	}

	/**
	 * The secret key: the wp-config.php constant wins over the saved one.
	 *
	 * @return string
	 */
	public static function secret_key() {
		if ( self::secret_from_constant() ) {
			return trim( (string) INTA_SHIELD_SECRET );
		}
		return (string) self::get( 'secret_key' );
	}

	/**
	 * Both keys are there. Until then the plugin protects nothing.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return '' !== self::site_key() && '' !== self::secret_key();
	}

	/**
	 * Whether a form type is switched on in "What to protect".
	 *
	 * @param string $form Form key, e.g. "comments".
	 * @return bool
	 */
	public static function protects( $form ) {
		$protect = self::get( 'protect' );
		return ! empty( $protect[ $form ] );
	}

	/**
	 * Whether the site key looks right.
	 *
	 * @param string $key Site key.
	 * @return bool
	 */
	public static function valid_site_key( $key ) {
		return (bool) preg_match( self::SITE_KEY_PATTERN, (string) $key );
	}

	/**
	 * Whether the secret key looks right.
	 *
	 * @param string $key Secret key.
	 * @return bool
	 */
	public static function valid_secret( $key ) {
		return (bool) preg_match( self::SECRET_PATTERN, (string) $key );
	}
}
