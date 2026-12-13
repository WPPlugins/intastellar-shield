<?php
/**
 * Comments.
 *
 * @package IntastellarShield
 */

defined( 'ABSPATH' ) || exit;

/**
 * Protects the front-end comment form.
 */
class IntaShield_Comments {

	const FORM = 'comments';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'comment_form_submit_field', array( __CLASS__, 'render' ), 10, 2 );
		add_filter( 'preprocess_comment', array( __CLASS__, 'verify' ), 1 );
	}

	/**
	 * Put the widget before the submit button.
	 *
	 * @param string $submit_field Submit button markup.
	 * @return string
	 */
	public static function render( $submit_field ) {
		if ( ! IntaShield_Plugin::protects( self::FORM ) ) {
			return $submit_field;
		}
		return IntaShield_Plugin::widget_html() . $submit_field;
	}

	/**
	 * Check new comments sent through wp-comments-post.php only: not admin
	 * replies, pingbacks, trackbacks, REST or XML-RPC.
	 *
	 * @param array $commentdata Comment data.
	 * @return array
	 */
	public static function verify( $commentdata ) {
		$type = isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '';

		if (
			! isset( $GLOBALS['pagenow'] ) || 'wp-comments-post.php' !== $GLOBALS['pagenow']
			|| in_array( $type, array( 'pingback', 'trackback' ), true )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			|| ! IntaShield_Plugin::protects( self::FORM )
		) {
			return $commentdata;
		}

		$fields = array(
			'author'  => isset( $commentdata['comment_author'] ) ? $commentdata['comment_author'] : '',
			'email'   => isset( $commentdata['comment_author_email'] ) ? $commentdata['comment_author_email'] : '',
			'url'     => isset( $commentdata['comment_author_url'] ) ? $commentdata['comment_author_url'] : '',
			'comment' => isset( $commentdata['comment_content'] ) ? $commentdata['comment_content'] : '',
		);

		$result = IntaShield_Verifier::verify( self::FORM, $fields );
		if ( empty( $result['success'] ) ) {
			wp_die(
				'<p>' . esc_html( IntaShield_Plugin::error_message( self::FORM, $result ) ) . '</p>',
				esc_html__( 'Comment Submission Failure', 'intastellar-shield' ),
				array(
					'response'  => 400,
					'back_link' => true,
				)
			);
		}

		return $commentdata;
	}
}
