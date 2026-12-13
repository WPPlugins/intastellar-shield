/* Intastellar Shield admin: "Test connection" and the setup notice. No dependencies. */
( function () {
	'use strict';

	var cfg = window.intashieldAdmin;
	if ( ! cfg ) {
		return;
	}

	function post( data ) {
		var body = new URLSearchParams();
		Object.keys( data ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );
		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} ).then( function ( res ) {
			return res.json();
		} );
	}

	var button = document.getElementById( 'intashield-test' );
	var output = document.getElementById( 'intashield-test-result' );

	if ( button && output ) {
		button.addEventListener( 'click', function () {
			var siteKey = document.getElementById( 'intashield-site-key' );
			var secret = document.getElementById( 'intashield-secret' );

			button.disabled = true;
			output.className = 'intashield-test-result';
			output.textContent = cfg.testing;

			post( {
				action: 'intashield_test_connection',
				nonce: cfg.testNonce,
				site_key: siteKey ? siteKey.value : '',
				secret: secret && ! secret.readOnly ? secret.value : ''
			} ).then( function ( res ) {
				output.textContent = res && res.data && res.data.message ? res.data.message : cfg.failed;
				output.className = 'intashield-test-result ' + ( res && res.success ? 'is-ok' : 'is-error' );
			} ).catch( function () {
				output.textContent = cfg.failed;
				output.className = 'intashield-test-result is-error';
			} ).then( function () {
				button.disabled = false;
			} );
		} );
	}

	// Remember the dismissed setup notice (core adds the X button).
	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( target && target.classList && target.classList.contains( 'notice-dismiss' ) && target.closest( '.intashield-setup-notice' ) ) {
			post( { action: 'intashield_dismiss_notice', nonce: cfg.dismissNonce } );
		}
	} );
}() );
