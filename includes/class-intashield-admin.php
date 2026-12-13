<?php
/**
 * The Intastellar Shield admin page, "Test connection", the setup notice.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens. Every action checks manage_options and a nonce.
 */
class IntaShield_Admin {

	const PAGE = 'intastellar-shield';

	const NOTICE_META = 'intashield_notice_dismissed';

	/** Screen ID of the admin page. */
	const SCREEN = 'toplevel_page_intastellar-shield';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'wp_ajax_intashield_test_connection', array( __CLASS__, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_intashield_dismiss_notice', array( __CLASS__, 'ajax_dismiss_notice' ) );
		add_action( 'admin_post_intashield_clear_log', array( __CLASS__, 'clear_log' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( INTASHIELD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Its own entry in the admin menu, below Settings.
	 */
	public static function menu() {
		add_menu_page(
			INTASHIELD_PRODUCT_NAME,
			INTASHIELD_PRODUCT_NAME,
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' ),
			self::menu_icon(),
			81
		);
	}

	/**
	 * Shield icon for the admin menu (WordPress recolours it to match the
	 * admin colour scheme).
	 *
	 * @return string Data URI.
	 */
	private static function menu_icon() {
		$svg = file_get_contents( INTASHIELD_DIR . 'assets/menu-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file shipped with the plugin.
		return $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-shield'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- An SVG icon, as add_menu_page() expects.
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'intastellar-shield' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the option.
	 */
	public static function register_setting() {
		register_setting(
			self::PAGE,
			IntaShield_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Clean the submitted settings.
	 *
	 * From the settings form, an empty secret field keeps the saved secret
	 * (it's never printed back), and unticked boxes mean "off". Protection
	 * boxes for plugins that aren't active aren't shown, so they keep their
	 * saved value.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$old      = IntaShield_Settings::all();
		$defaults = IntaShield_Settings::defaults();
		$is_form  = ! empty( $input['_form'] );
		$out      = array();

		// Site key.
		$site_key = isset( $input['site_key'] ) ? trim( sanitize_text_field( $input['site_key'] ) ) : $old['site_key'];
		if ( '' !== $site_key && ! IntaShield_Settings::valid_site_key( $site_key ) ) {
			add_settings_error( self::PAGE, 'site_key', __( 'The site key should be "shk_" followed by 32 letters and numbers. It wasn\'t saved.', 'intastellar-shield' ) );
			$site_key = $old['site_key'];
		}
		$out['site_key'] = $site_key;

		// Secret key.
		$secret = isset( $input['secret_key'] ) ? trim( sanitize_text_field( $input['secret_key'] ) ) : '';
		if ( ! empty( $input['remove_secret'] ) ) {
			$out['secret_key'] = '';
		} elseif ( '' === $secret ) {
			$out['secret_key'] = $is_form ? $old['secret_key'] : '';
		} elseif ( ! IntaShield_Settings::valid_secret( $secret ) ) {
			add_settings_error( self::PAGE, 'secret_key', __( 'The secret key should be "shs_" followed by 48 letters and numbers. It wasn\'t saved.', 'intastellar-shield' ) );
			$out['secret_key'] = $old['secret_key'];
		} else {
			$out['secret_key'] = $secret;
		}

		// What to protect.
		$protect = isset( $input['protect'] ) && is_array( $input['protect'] ) ? $input['protect'] : array();
		$shown   = isset( $input['protect_shown'] ) && is_array( $input['protect_shown'] ) ? $input['protect_shown'] : null;

		$out['protect'] = array();
		foreach ( $defaults['protect'] as $key => $default ) {
			if ( $is_form && null !== $shown && empty( $shown[ $key ] ) ) {
				$out['protect'][ $key ] = ! empty( $old['protect'][ $key ] );
			} elseif ( $is_form ) {
				$out['protect'][ $key ] = ! empty( $protect[ $key ] );
			} else {
				$out['protect'][ $key ] = isset( $protect[ $key ] ) ? (bool) $protect[ $key ] : (bool) $default;
			}
		}

		// Options.
		foreach ( array( 'content_check', 'skip_logged_in' ) as $key ) {
			if ( $is_form ) {
				$out[ $key ] = ! empty( $input[ $key ] );
			} else {
				$out[ $key ] = isset( $input[ $key ] ) ? (bool) $input[ $key ] : $defaults[ $key ];
			}
		}
		$out['fail_open'] = isset( $input['fail_open'] ) ? (bool) $input['fail_open'] && 'block' !== $input['fail_open'] : $defaults['fail_open'];

		IntaShield_Settings::flush();
		return $out;
	}

	/**
	 * Admin CSS/JS: on our page, and wherever the setup notice shows.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$on_page = self::SCREEN === $hook;
		if ( ! $on_page && ! self::show_notice() ) {
			return;
		}

		wp_enqueue_style( 'intashield-admin', INTASHIELD_URL . 'assets/admin.css', array(), INTASHIELD_VERSION );
		wp_enqueue_script( 'intashield-admin', INTASHIELD_URL . 'assets/admin.js', array(), INTASHIELD_VERSION, true );
		wp_localize_script(
			'intashield-admin',
			'intashieldAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'testNonce'    => wp_create_nonce( 'intashield_test_connection' ),
				'dismissNonce' => wp_create_nonce( 'intashield_dismiss_notice' ),
				'testing'      => __( 'Testing…', 'intastellar-shield' ),
				'failed'       => __( 'The test didn\'t run. Reload the page and try again.', 'intastellar-shield' ),
			)
		);
	}

	/**
	 * Whether to show the "add your keys" notice to this user here.
	 *
	 * @return bool
	 */
	private static function show_notice() {
		if ( IntaShield_Settings::is_configured() || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return ! ( $screen && self::SCREEN === $screen->id );
	}

	/**
	 * One notice until both keys are saved.
	 */
	public static function setup_notice() {
		if ( ! self::show_notice() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible intashield-setup-notice"><p>%s <a href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: product name */
					__( '%s doesn\'t protect any forms yet: add your site key and secret key.', 'intastellar-shield' ),
					INTASHIELD_PRODUCT_NAME
				)
			),
			esc_url( self::page_url() ),
			esc_html__( 'Add keys', 'intastellar-shield' )
		);
	}

	/**
	 * Remember that this user dismissed the notice.
	 */
	public static function ajax_dismiss_notice() {
		check_ajax_referer( 'intashield_dismiss_notice', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		wp_send_json_success();
	}

	/**
	 * "Clear" on Recent checks.
	 */
	public static function clear_log() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'intastellar-shield' ), 403 );
		}
		check_admin_referer( 'intashield_clear_log' );
		IntaShield_Log::clear();
		wp_safe_redirect( add_query_arg( 'intashield_cleared', '1', self::page_url() ) . '#intashield-recent' );
		exit;
	}

	/**
	 * "Test connection": call siteverify with the secret and a dummy token.
	 * 200 + invalid-input-response means the keys work.
	 */
	public static function ajax_test_connection() {
		check_ajax_referer( 'intashield_test_connection', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to do that.', 'intastellar-shield' ) ), 403 );
		}

		$site_key = isset( $_POST['site_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['site_key'] ) ) ) : '';
		$secret   = isset( $_POST['secret'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['secret'] ) ) ) : '';
		if ( '' === $site_key ) {
			$site_key = IntaShield_Settings::site_key();
		}
		if ( '' === $secret || IntaShield_Settings::secret_from_constant() ) {
			$secret = IntaShield_Settings::secret_key();
		}

		$messages = array();
		$ok       = true;

		if ( '' === $site_key ) {
			$ok         = false;
			$messages[] = __( 'Site key: missing.', 'intastellar-shield' );
		} elseif ( ! IntaShield_Settings::valid_site_key( $site_key ) ) {
			$ok         = false;
			$messages[] = __( 'Site key: this doesn\'t look like a site key ("shk_" followed by 32 letters and numbers).', 'intastellar-shield' );
		} else {
			$messages[] = __( 'Site key: format OK.', 'intastellar-shield' );
		}

		if ( '' === $secret ) {
			wp_send_json_error( array( 'message' => implode( ' ', array_merge( $messages, array( __( 'Secret key: missing.', 'intastellar-shield' ) ) ) ) ) );
		}

		$response = IntaShield_Verifier::post(
			array(
				'secret'   => $secret,
				'response' => 'intashield-connection-test',
			)
		);

		if ( is_wp_error( $response ) ) {
			$messages[] = sprintf(
				/* translators: %s: error message */
				__( 'Can\'t reach Intastellar: %s', 'intastellar-shield' ),
				$response->get_error_message()
			);
			wp_send_json_error( array( 'message' => implode( ' ', $messages ) ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		$codes  = is_array( $data ) && isset( $data['error-codes'] ) ? (array) $data['error-codes'] : array();

		if ( 200 === $status && in_array( 'invalid-input-response', $codes, true ) ) {
			$messages[] = __( 'Secret key: OK, Intastellar accepted it.', 'intastellar-shield' );
		} elseif ( 401 === $status || in_array( 'invalid-input-secret', $codes, true ) ) {
			$ok         = false;
			$messages[] = __( 'Secret key: wrong, or the site was removed. Copy it again from your Intastellar account.', 'intastellar-shield' );
		} else {
			$ok         = false;
			$messages[] = sprintf(
				/* translators: 1: HTTP status code, 2: error codes */
				__( 'Unexpected answer from Intastellar (HTTP %1$d: %2$s). Try again in a minute.', 'intastellar-shield' ),
				$status,
				$codes ? implode( ', ', array_map( 'sanitize_text_field', $codes ) ) : '-'
			);
		}

		if ( $ok ) {
			wp_send_json_success( array( 'message' => implode( ' ', $messages ) ) );
		}
		wp_send_json_error( array( 'message' => implode( ' ', $messages ) ) );
	}


	/**
	 * Protection switches in groups. Each switch: key => label, note, whether
	 * its plugin is active. Groups whose plugins are all inactive are hidden.
	 *
	 * @return array
	 */
	private static function protect_groups() {
		$woo = class_exists( 'WooCommerce' );

		return array(
			array(
				'title' => __( 'WordPress', 'intastellar-shield' ),
				'items' => array(
					'comments'     => array( __( 'Comments', 'intastellar-shield' ), '', true ),
					'login'        => array( __( 'Login', 'intastellar-shield' ), 'wp-login.php', true ),
					'register'     => array( __( 'Registration', 'intastellar-shield' ), '', true ),
					'lostpassword' => array( __( 'Lost password', 'intastellar-shield' ), '', true ),
				),
			),
			array(
				'title' => __( 'Form plugins', 'intastellar-shield' ),
				'items' => array(
					'cf7'          => array( 'Contact Form 7', __( 'Added to every form. To place it yourself, put [intastellar_shield] in the form.', 'intastellar-shield' ), defined( 'WPCF7_VERSION' ) ),
					'wpforms'      => array( 'WPForms', '', function_exists( 'wpforms' ) ),
					'gravityforms' => array( 'Gravity Forms', '', class_exists( 'GFForms' ) ),
					'elementor'    => array( __( 'Elementor Pro forms', 'intastellar-shield' ), '', defined( 'ELEMENTOR_PRO_VERSION' ) ),
				),
			),
			array(
				'title' => 'WooCommerce',
				'items' => array(
					'woo_login'        => array( __( 'Login', 'intastellar-shield' ), __( 'My Account and checkout', 'intastellar-shield' ), $woo ),
					'woo_register'     => array( __( 'Registration', 'intastellar-shield' ), '', $woo ),
					'woo_lostpassword' => array( __( 'Lost password', 'intastellar-shield' ), '', $woo ),
					'woo_checkout'     => array( __( 'Checkout', 'intastellar-shield' ), __( 'Classic checkout only: the block-based checkout isn\'t covered yet.', 'intastellar-shield' ), $woo ),
				),
			),
		);
	}

	/**
	 * How many forms are switched on (for plugins that are active).
	 *
	 * @return int
	 */
	private static function protected_count() {
		$count = 0;
		foreach ( self::protect_groups() as $group ) {
			foreach ( $group['items'] as $key => $item ) {
				if ( $item[2] && IntaShield_Settings::protects( $key ) ) {
					++$count;
				}
			}
		}
		if ( defined( 'INTA_SHIELD_DISABLE_LOGIN' ) && INTA_SHIELD_DISABLE_LOGIN && IntaShield_Settings::protects( 'login' ) ) {
			--$count;
		}
		return $count;
	}

	/**
	 * A switch (a styled checkbox).
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked Checked.
	 * @param string $label   Label.
	 * @param string $note    Optional note under the label.
	 */
	private static function toggle( $name, $checked, $label, $note = '' ) {
		?>
		<label class="intashield-toggle">
			<input type="checkbox" role="switch" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
			<span class="intashield-toggle__track" aria-hidden="true"></span>
			<span class="intashield-toggle__text">
				<span class="intashield-toggle__label"><?php echo esc_html( $label ); ?></span>
				<?php if ( '' !== $note ) : ?>
					<span class="intashield-toggle__note"><?php echo esc_html( $note ); ?></span>
				<?php endif; ?>
			</span>
		</label>
		<?php
	}

	/**
	 * The admin page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s          = IntaShield_Settings::all();
		$configured = IntaShield_Settings::is_configured();
		$constant   = IntaShield_Settings::secret_from_constant();
		$secret     = IntaShield_Settings::secret_key();
		$name       = INTASHIELD_PRODUCT_NAME;
		$opt        = IntaShield_Settings::OPTION;
		$count      = $configured ? self::protected_count() : 0;
		$login_off  = defined( 'INTA_SHIELD_DISABLE_LOGIN' ) && INTA_SHIELD_DISABLE_LOGIN;
		?>
		<div class="wrap intashield">
			<header class="intashield-hero">
				<div class="intashield-hero__brand">
					<div>
						<h1><img class="intashield-wordmark" src="<?php echo esc_url( INTASHIELD_URL . 'assets/logo-light.svg' ); ?>" width="300" height="39" alt="<?php echo esc_attr( $name ); ?>"></h1>
						<p><?php esc_html_e( 'Free spam protection for your forms. Visitors see no puzzle: their browser solves a small task in the background, and each submission is checked with Intastellar before WordPress accepts it.', 'intastellar-shield' ); ?></p>
					</div>
				</div>
				<?php if ( $configured && $count > 0 ) : ?>
					<p class="intashield-status is-on">
						<span class="intashield-status__dot" aria-hidden="true"></span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of forms */
								_n( 'Protecting %d form type', 'Protecting %d form types', $count, 'intastellar-shield' ),
								$count
							)
						);
						?>
					</p>
				<?php elseif ( $configured ) : ?>
					<p class="intashield-status is-warn"><span class="intashield-status__dot" aria-hidden="true"></span><?php esc_html_e( 'No forms switched on', 'intastellar-shield' ); ?></p>
				<?php else : ?>
					<p class="intashield-status is-warn"><span class="intashield-status__dot" aria-hidden="true"></span><?php esc_html_e( 'Not set up yet', 'intastellar-shield' ); ?></p>
				<?php endif; ?>
			</header>

			<hr class="wp-header-end">
			<?php settings_errors(); ?>

			<div class="intashield-layout">
				<form method="post" action="options.php" class="intashield-main">
					<?php settings_fields( self::PAGE ); ?>
					<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_form]" value="1">

					<section class="intashield-card" aria-labelledby="intashield-keys-title">
						<div class="intashield-card__head">
							<h2 id="intashield-keys-title"><span class="intashield-step">1</span><?php esc_html_e( 'Keys', 'intastellar-shield' ); ?></h2>
							<a class="intashield-link-button" href="<?php echo esc_url( INTASHIELD_KEYS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get free keys', 'intastellar-shield' ); ?> <span aria-hidden="true">↗</span></a>
						</div>
						<p class="intashield-muted">
							<?php
							printf(
								/* translators: 1: link to inta.dev, 2: product name */
								esc_html__( 'Get your keys for free on %1$s. Intastellar Consents customers find them in the platform under %2$s → Sites & keys.', 'intastellar-shield' ),
								'<a href="' . esc_url( INTASHIELD_KEYS_URL ) . '" target="_blank" rel="noopener">inta.dev</a>',
								esc_html( $name )
							);
							?>
						</p>

						<div class="intashield-field">
							<label for="intashield-site-key"><?php esc_html_e( 'Site key', 'intastellar-shield' ); ?></label>
							<input type="text" id="intashield-site-key" class="code" name="<?php echo esc_attr( $opt ); ?>[site_key]" value="<?php echo esc_attr( $s['site_key'] ); ?>" placeholder="shk_…" autocomplete="off" spellcheck="false">
							<p class="intashield-help"><?php esc_html_e( 'Public: it appears in your pages.', 'intastellar-shield' ); ?></p>
						</div>

						<div class="intashield-field">
							<label for="intashield-secret"><?php esc_html_e( 'Secret key', 'intastellar-shield' ); ?></label>
							<?php if ( $constant ) : ?>
								<div class="intashield-secret">
									<code><?php echo esc_html( substr( $secret, 0, 8 ) . '…' ); ?></code>
									<span class="intashield-pill"><?php echo esc_html( 'wp-config.php' ); ?></span>
								</div>
								<p class="intashield-help"><?php esc_html_e( 'Set by INTA_SHIELD_SECRET in wp-config.php. Change it there.', 'intastellar-shield' ); ?></p>
							<?php elseif ( '' !== $secret ) : ?>
								<details class="intashield-secret intashield-replace">
									<summary>
										<code><?php echo esc_html( substr( $secret, 0, 8 ) . '…' ); ?></code>
										<span class="button"><?php esc_html_e( 'Replace', 'intastellar-shield' ); ?></span>
									</summary>
									<div class="intashield-replace__body">
										<input type="password" id="intashield-secret" class="code" name="<?php echo esc_attr( $opt ); ?>[secret_key]" value="" placeholder="shs_…" autocomplete="new-password" spellcheck="false">
										<label class="intashield-remove"><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[remove_secret]" value="1"> <?php esc_html_e( 'Remove the saved secret key', 'intastellar-shield' ); ?></label>
									</div>
								</details>
								<p class="intashield-help"><?php esc_html_e( 'Saved. Only the start is shown.', 'intastellar-shield' ); ?></p>
							<?php else : ?>
								<input type="password" id="intashield-secret" class="code" name="<?php echo esc_attr( $opt ); ?>[secret_key]" value="" placeholder="shs_…" autocomplete="new-password" spellcheck="false">
								<p class="intashield-help"><?php esc_html_e( 'Private: it stays on your server. You can also set it in wp-config.php: define( \'INTA_SHIELD_SECRET\', \'shs_…\' );', 'intastellar-shield' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="intashield-callout">
							<?php
							printf(
								/* translators: %s: this site's domain */
								esc_html__( 'The keys only work on the domains listed on them: add %s (subdomains are covered). For local testing, add localhost.', 'intastellar-shield' ),
								'<code>' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</code>'
							);
							?>
						</div>

						<div class="intashield-test">
							<button type="button" class="button" id="intashield-test"><?php esc_html_e( 'Test connection', 'intastellar-shield' ); ?></button>
							<p id="intashield-test-result" class="intashield-test-result" role="status" aria-live="polite"></p>
						</div>
					</section>

					<section class="intashield-card" aria-labelledby="intashield-protect-title">
						<div class="intashield-card__head">
							<h2 id="intashield-protect-title"><span class="intashield-step">2</span><?php esc_html_e( 'What to protect', 'intastellar-shield' ); ?></h2>
						</div>
						<?php if ( ! $configured ) : ?>
							<p class="intashield-callout is-warn"><?php esc_html_e( 'Nothing is protected until both keys are saved.', 'intastellar-shield' ); ?></p>
						<?php endif; ?>

						<?php
						foreach ( self::protect_groups() as $group ) :
							$active = array_filter(
								$group['items'],
								function ( $item ) {
									return $item[2];
								}
							);
							if ( ! $active ) {
								continue;
							}
							?>
							<fieldset class="intashield-group">
								<legend><?php echo esc_html( $group['title'] ); ?></legend>
								<div class="intashield-grid">
									<?php foreach ( $active as $key => $item ) : ?>
										<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[protect_shown][<?php echo esc_attr( $key ); ?>]" value="1">
										<?php self::toggle( $opt . '[protect][' . $key . ']', ! empty( $s['protect'][ $key ] ), $item[0], $item[1] ); ?>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php endforeach; ?>

						<?php if ( $login_off ) : ?>
							<p class="intashield-callout is-warn"><?php esc_html_e( 'The login check is off: INTA_SHIELD_DISABLE_LOGIN is set in wp-config.php.', 'intastellar-shield' ); ?></p>
						<?php endif; ?>
					</section>

					<section class="intashield-card" aria-labelledby="intashield-options-title">
						<div class="intashield-card__head">
							<h2 id="intashield-options-title"><span class="intashield-step">3</span><?php esc_html_e( 'Options', 'intastellar-shield' ); ?></h2>
						</div>

						<div class="intashield-option">
							<?php self::toggle( $opt . '[content_check]', (bool) $s['content_check'], __( 'Check the written message', 'intastellar-shield' ), __( 'Send the form\'s fields to Intastellar to look for sales pitches, SEO and listing offers, fake phone numbers, link stuffing and repeated spam', 'intastellar-shield' ) ); ?>
							<p class="intashield-help"><?php esc_html_e( 'The text is checked in memory and not stored. Passwords, card numbers, nonces and tokens are never sent; login and lost-password forms send no fields.', 'intastellar-shield' ); ?></p>
						</div>

						<div class="intashield-option">
							<?php self::toggle( $opt . '[skip_logged_in]', (bool) $s['skip_logged_in'], __( 'Skip the check for logged-in users', 'intastellar-shield' ), __( 'Applies to comments, contact forms and the checkout, not to login, registration or lost password.', 'intastellar-shield' ) ); ?>
						</div>

						<fieldset class="intashield-option">
							<legend class="intashield-option__title"><?php esc_html_e( 'If Intastellar can\'t be reached', 'intastellar-shield' ); ?></legend>
							<div class="intashield-segmented">
								<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[fail_open]" value="1" <?php checked( $s['fail_open'] ); ?>><span><?php esc_html_e( 'Let submissions through (recommended)', 'intastellar-shield' ); ?></span></label>
								<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[fail_open]" value="block" <?php checked( ! $s['fail_open'] ); ?>><span><?php esc_html_e( 'Block them', 'intastellar-shield' ); ?></span></label>
							</div>
							<p class="intashield-help"><?php esc_html_e( 'Logins always go through, so you can\'t be locked out.', 'intastellar-shield' ); ?></p>
						</fieldset>
					</section>

					<div class="intashield-savebar">
						<?php submit_button( __( 'Save changes', 'intastellar-shield' ), 'primary large', 'submit', false ); ?>
					</div>
				</form>

				<aside class="intashield-side">
					<?php self::stats_card(); ?>

					<section class="intashield-card intashield-card--quiet" aria-labelledby="intashield-help-title">
						<h2 id="intashield-help-title"><?php esc_html_e( 'Good to know', 'intastellar-shield' ); ?></h2>
						<ul class="intashield-tips">
							<li><?php esc_html_e( 'If you\'re ever locked out, add define( \'INTA_SHIELD_DISABLE_LOGIN\', true ); to wp-config.php. Logins also go through when Intastellar can\'t be reached or the secret key is wrong.', 'intastellar-shield' ); ?></li>
							<li><?php esc_html_e( 'Custom forms: put [intastellar_shield] (or intastellar_shield_render()) before the submit button and check the submission with intastellar_shield_verify().', 'intastellar-shield' ); ?></li>
							<li><?php esc_html_e( 'If your site sends a Content-Security-Policy, allow https://analytics.consentsmanagement.com in script-src and connect-src.', 'intastellar-shield' ); ?></li>
						</ul>
					</section>
				</aside>
			</div>

			<?php self::recent_checks(); ?>
		</div>
		<?php
	}

	/**
	 * Numbers for the last 50 checks.
	 */
	private static function stats_card() {
		$entries = IntaShield_Log::entries();
		$passed  = 0;
		$blocked = 0;
		$reasons = array();
		foreach ( $entries as $entry ) {
			if ( ! empty( $entry['ok'] ) ) {
				++$passed;
				continue;
			}
			++$blocked;
			foreach ( (array) $entry['codes'] as $code ) {
				if ( 'low-score' === $code ) {
					continue;
				}
				$reasons[ $code ] = isset( $reasons[ $code ] ) ? $reasons[ $code ] + 1 : 1;
			}
		}
		arsort( $reasons );
		$reasons = array_slice( $reasons, 0, 3, true );
		?>
		<section class="intashield-card intashield-stats" aria-labelledby="intashield-stats-title">
			<h2 id="intashield-stats-title"><?php esc_html_e( 'Last 50 checks', 'intastellar-shield' ); ?></h2>
			<div class="intashield-stats__numbers">
				<div class="intashield-stat is-pass">
					<span class="intashield-stat__value"><?php echo esc_html( number_format_i18n( $passed ) ); ?></span>
					<span class="intashield-stat__label"><?php esc_html_e( 'Passed', 'intastellar-shield' ); ?></span>
				</div>
				<div class="intashield-stat is-block">
					<span class="intashield-stat__value"><?php echo esc_html( number_format_i18n( $blocked ) ); ?></span>
					<span class="intashield-stat__label"><?php esc_html_e( 'Blocked', 'intastellar-shield' ); ?></span>
				</div>
			</div>
			<?php if ( $reasons ) : ?>
				<h3><?php esc_html_e( 'Top reasons for blocking', 'intastellar-shield' ); ?></h3>
				<ul class="intashield-reasons">
					<?php foreach ( $reasons as $code => $n ) : ?>
						<li><span><?php echo esc_html( IntaShield_Log::code_label( $code ) ); ?></span><span class="intashield-count"><?php echo esc_html( number_format_i18n( $n ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( ! $entries ) : ?>
				<p class="intashield-muted"><?php esc_html_e( 'No checks yet.', 'intastellar-shield' ); ?></p>
			<?php endif; ?>
			<a class="intashield-link-button is-block" href="<?php echo esc_url( INTASHIELD_ACTIVITY_URL ); ?>" target="_blank" rel="noopener">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: product name */
						__( 'Open the %s dashboard', 'intastellar-shield' ),
						INTASHIELD_PRODUCT_NAME
					)
				);
				?>
				<span aria-hidden="true">↗</span>
			</a>
		</section>
		<?php
	}

	/**
	 * Recent checks table.
	 */
	private static function recent_checks() {
		$entries = IntaShield_Log::entries();
		?>
		<section class="intashield-card intashield-recent" id="intashield-recent" aria-labelledby="intashield-recent-title">
			<div class="intashield-card__head">
				<h2 id="intashield-recent-title"><?php esc_html_e( 'Recent checks', 'intastellar-shield' ); ?></h2>
				<?php if ( $entries ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="intashield_clear_log">
						<?php wp_nonce_field( 'intashield_clear_log' ); ?>
						<?php submit_button( __( 'Clear', 'intastellar-shield' ), 'secondary small', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			</div>
			<p class="intashield-muted">
				<?php esc_html_e( 'The last 50 results on this site. No form content, IP addresses or email addresses are kept here.', 'intastellar-shield' ); ?>
				<?php
				printf(
					/* translators: %s: link to the Intastellar Shield dashboard */
					esc_html__( 'To see more and mark results as "This was spam" or "This wasn\'t spam" (so the checks learn your site), open the %s.', 'intastellar-shield' ),
					'<a href="' . esc_url( INTASHIELD_ACTIVITY_URL ) . '" target="_blank" rel="noopener">' . esc_html(
						sprintf(
							/* translators: %s: product name */
							__( '%s dashboard', 'intastellar-shield' ),
							INTASHIELD_PRODUCT_NAME
						)
					) . '</a>'
				);
				?>
			</p>
			<?php if ( isset( $_GET['intashield_cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'Recent checks cleared.', 'intastellar-shield' ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $entries ) : ?>
				<div class="intashield-empty"><?php esc_html_e( 'No checks yet.', 'intastellar-shield' ); ?></div>
			<?php else : ?>
				<div class="intashield-table-wrap">
					<table class="intashield-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Time', 'intastellar-shield' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Form', 'intastellar-shield' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Result', 'intastellar-shield' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Reasons', 'intastellar-shield' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $entries as $entry ) : ?>
								<tr>
									<td class="intashield-nowrap"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['t'] ) ); ?></td>
									<td><?php echo esc_html( IntaShield_Plugin::form_label( (string) $entry['form'] ) ); ?></td>
									<td>
										<?php if ( ! empty( $entry['ok'] ) ) : ?>
											<span class="intashield-badge is-pass"><?php esc_html_e( 'Passed', 'intastellar-shield' ); ?></span>
										<?php else : ?>
											<span class="intashield-badge is-block"><?php esc_html_e( 'Blocked', 'intastellar-shield' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<?php
										$codes = (array) $entry['codes'];
										if ( ! $codes ) {
											echo '<span class="intashield-muted">&ndash;</span>';
										}
										foreach ( $codes as $code ) {
											echo '<span class="intashield-chip">' . esc_html( IntaShield_Log::code_label( (string) $code ) ) . '</span> ';
										}
										?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
