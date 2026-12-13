=== Intastellar Shield ===
Contributors: intastellar
Developer: intastellar
Tags: spam, anti-spam, captcha, contact form, comments
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free spam protection for comments, login and contact forms. No puzzles, no cookies, data stored in the EU. An alternative to reCAPTCHA.

== Description ==

**Intastellar Shield stops form spam without asking your visitors to click traffic lights.**

There's no puzzle and no checkbox. While a visitor fills in a form, their browser quietly solves a small task in the background. When they press Send, WordPress checks the result with Intastellar before it accepts the comment, login or message. Bots that post straight to your site, or fill in a form in a fraction of a second, are turned away.

= Why site owners choose it =

* **Nothing for visitors to solve.** People see a small "Protected by Intastellar Shield" badge, and that's it.
* **Free.** Create your keys on inta.dev and you're done.
* **No cookies.** The widget stores nothing on the visitor's device and is designed to work without a cookie consent.
* **Hosted in the EU.** The service runs on servers in Frankfurt, Germany.
* **Reads the message too.** Optionally, the text people write is checked for sales pitches, SEO and listing offers, fake phone numbers, link stuffing, and the same spam sent again or to many sites. The text is checked in memory and not stored.
* **Fails safe.** If Intastellar can't be reached, submissions go through by default, so you never lose a real message. You can't lock yourself out of your own login.
* **Works with page caching.** Nothing in the page depends on the visitor, so cached pages stay protected.

= Forms it protects =

* WordPress comments
* WordPress login, registration and lost password (also multisite sign-up)
* Contact Form 7
* WPForms (Lite and Pro)
* Gravity Forms
* Elementor Pro forms
* WooCommerce: My Account login, registration and lost password, and the classic checkout (off by default; the block-based checkout isn't covered yet)
* Your own forms, with the `[intastellar_shield]` shortcode or two PHP functions

Each form type has its own switch, and switches only show for the plugins you have installed.

= See what was stopped =

The Intastellar Shield page in your admin shows the last 50 checks: which form, passed or blocked, and why ("Sent without a token", "Spam message", "Sent too fast" and so on). It keeps no form content, IP addresses or email addresses. For more, the Intastellar Shield dashboard lets you mark results as "This was spam" or "This wasn't spam", so the checks learn your site.

= For developers =

Protect a custom form by printing the widget before its submit button:

`<?php intastellar_shield_render(); ?>`

Then check the submission in the code that handles it:

`$check = intastellar_shield_verify();`
`if ( ! $check['success'] ) { wp_die( esc_html( $check['message'] ) ); }`

`intastellar_shield_verify()` returns `success`, `score`, `reasons` and `error-codes`. Pass your own fields as an array (`intastellar_shield_verify( array( 'message' => $message ) )`), or `array()` to skip the content check.

Forms sent without a submit event: use `intastellar_shield_render( array( 'mode' => 'manual' ) )` and call `await IntaShield.execute( form )` in your JavaScript.

Filters and actions:

* `intastellar_shield_verify_url`: the siteverify URL (for example a local API)
* `intastellar_shield_fields`: the fields sent for the content check, per form
* `intastellar_shield_skip`: skip the check for a form (bool, form key)
* `intastellar_shield_result`: action after every check (result, form key)
* `intastellar_shield_error_message`: the message visitors see when a submission is blocked

Constants for `wp-config.php`:

* `INTA_SHIELD_SECRET`: the secret key (wins over the saved one, and keeps it out of the database)
* `INTA_SHIELD_DISABLE_LOGIN`: turns the login check off if you're ever locked out

== Installation ==

1. In your admin, go to Plugins → Add New, search for "Intastellar Shield", then install and activate it. Or upload the plugin's zip under Plugins → Add New → Upload Plugin.
2. Get your keys for free on [inta.dev](https://inta.dev/account/shield). Intastellar Consents customers find them in the platform under Intastellar Shield → Sites & keys. List your site's domain on the keys (subdomains are covered; add `localhost` for local testing).
3. Open **Intastellar Shield** in the admin menu, paste the site key and secret key, and save.
4. Click **Test connection** to check the keys.
5. Choose which forms to protect. Until both keys are saved, nothing is protected.

== Frequently Asked Questions ==

= Do visitors see a puzzle? =

No. The browser solves a small task in the background while the visitor fills in the form. Visitors only see a small "Protected by Intastellar Shield" badge.

= Is it free? =

Yes. You need a free account on inta.dev to create keys.

= Can I hide the badge? =

No. The badge tells visitors which service checks their form, so it stays visible.

= What happens if Intastellar is down? =

By default, submissions go through and the check is logged as "Spam check unreachable" under Recent checks. You can choose to block them instead. Logins always go through when Intastellar can't be reached or the secret key is wrong, so you can't be locked out. If you ever need to, add `define( 'INTA_SHIELD_DISABLE_LOGIN', true );` to `wp-config.php`.

= What doesn't it stop? =

People who are paid to fill in forms by hand. They use a real browser and type like anyone else. The written-message check catches many of their messages, but not all.

= Does it work with page caching? =

Yes. Every visitor gets the same markup; the challenge and the token come from the browser.

= Does it work with AJAX forms, pop-ups and several forms on one page? =

Yes. The widget adds a fresh token to every attempt, finds forms that appear later (in pop-ups or after a page builder renders them), and handles several forms on one page.

= Can logged-in users skip the check? =

Yes, and that's the default for comments, contact forms and the checkout. Login, registration and lost password are always checked.

= Is the WooCommerce block checkout supported? =

Not yet. This version protects the classic checkout (the `[woocommerce_checkout]` shortcode), and the checkout switch is off by default.

= Where do I see what was blocked? =

Under Recent checks on the Intastellar Shield page: the last 50 results, without form content, IP addresses or email addresses. The Intastellar Shield dashboard shows more and lets you mark results as "This was spam" or "This wasn't spam".

= My site sends a Content-Security-Policy. =

Allow `https://analytics.consentsmanagement.com` in both `script-src` and `connect-src`.

= Which languages does it come in? =

The plugin is fully translatable. Translations are managed on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/intastellar-shield/), and WordPress installs them automatically for your site's language.

== Screenshots ==

1. The Intastellar Shield page: add your keys, test the connection and choose which forms to protect.
2. Recent checks: the last 50 results with the reason for each block, without any form content.
3. A Contact Form 7 form with the "Protected by Intastellar Shield" badge. Visitors see no puzzle.
4. A sales pitch caught by the written-message check.
5. The WordPress login form, protected.

== External services ==

This plugin uses Intastellar Shield, a spam-protection service provided by Intastellar Solutions, on servers in the EU (Frankfurt, Germany). It is needed to tell people from bots.

What is sent, and when:

* **When a visitor opens a page with a protected form**, their browser loads the widget script from `https://analytics.consentsmanagement.com/api/shield-widget` and asks that server for a small task to solve. The request carries the visitor's IP address and browser information, as every web request does, and the site key. The widget sets no cookies and stores nothing on the visitor's device. Mouse and keyboard use is reduced to counts in the browser; what the visitor types is not recorded by the widget. The IP address is only kept as a hash that changes every day, for rate limiting, and is deleted after 30 days.
* **When the form is sent**, your WordPress site sends the single-use token and your secret key to `https://analytics.consentsmanagement.com/api/shield-siteverify`. If "Check the written message" is on (the default), it also sends the form's fields (for example name, email address, website and message). Passwords, card numbers, nonces and tokens are never sent, and login and lost-password forms send no fields. The text is checked in memory and not stored; only a similarity fingerprint is kept, from which the text can't be rebuilt.
* **When an administrator clicks "Test connection"**, the site sends the secret key and a dummy token to the same address.

Intastellar terms of service: https://www.intastellar.eu/legal/terms
Intastellar privacy policy: https://www.intastellar.eu/legal/privacy

== Privacy ==

The plugin adds suggested text to Settings → Privacy → Policy Guide. Recent checks on your site keep only the time, the form, passed or blocked, and the reason codes.

== Changelog ==

= 1.0.0 =
* First release: comments, login, registration, lost password, Contact Form 7, WPForms, Gravity Forms, Elementor Pro forms and WooCommerce.
* Written-message check, Recent checks, and translations for nine languages.

== Upgrade Notice ==

= 1.0.0 =
First release.
