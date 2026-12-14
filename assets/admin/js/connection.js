/**
 * CF7 Monday Connection Script
 *
 * Handles:
 * - Connection Verify
 * - Test Connection Check
 * - Disconnection of Monday CRM
 * - Validation of Auth 
 *
 * Uses jQuery and WordPress AJAX.
 *
 * @package CF7MONDAY
 * @since 1.0
 */

jQuery(document).ready(function ($) {

	/**
	 * Initialize script and global variables
	 */
	let cf7mondayMessage = $( '#monday-message' );	

	/**
	 * Initialize plugin on document ready
	 */
	init();

	/**
	 * Initial loader function
	 * Binds UI events and sets up handlers
	 */
	function init() {
		bindEvents();
		
		/**
		 * Copy redirect URL to clipboard
		 */
		$( '.monday-copy-btn svg' ).on( 'click', function() {
			const input = $('#monday-client-redirect-url');
			navigator.clipboard.writeText( input.val()).then(() => {
				$('.monday-copy-status').fadeIn(200);
				setTimeout(() => {
					$( '.monday-copy-status' ).fadeOut(200);
				}, 1500 );
			});
		});

		/**
		 * Toggle show or hide client ID and secret
		 */
		$( '.monday-client-id-show-btn, .monday-client-secret-show-btn' ).on('click', function() {
			const $button = $(this);
			const $input = $button.siblings('input[type="password"], input[type="text"]');
			const isPassword = $input.attr('type') === 'password';
			
			$input.attr('type', isPassword ? 'text' : 'password');
			$showKey = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path><path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path></svg>';
			$hideKey = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"/><path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"/><line x1="4.35872" y1="4.55266" x2="19.7384" y2="19.9323" stroke="#646970" stroke-width="2"/></svg>';
			$button.html(isPassword ? $hideKey : $showKey);
		});
	}

	/**
	 * Bind click and input related events
	 */
	function bindEvents() {
		$( document ).on( 'click', '#monday-connection-verify', mondayVerifyConnection ); // Verify Connection
		$( document ).on( 'click', '#monday-disconnection', mondayVerifyDisconnection ); // Disconnection
		$( document ).on( 'click', '#monday-test-connection', mondayTestconnection ); // Test Connection
		$( document ).on( 'click', '.account-save-changes', mondayAccountSavechanges ); // Account Save Changes
		/**
		 * Remove error state when user starts typing
		 */
		$( '.regular-text' ).on( 'keyup focus', function( e ) {
			$( this ).removeClass( 'inputerror' );
		});
	}
	
	/**
	 * Display validation error for a field
	 */
	function showFieldError($field, message) {
		$field.addClass('inputerror');
		$field.parents( '.form-row').find('.monday-validation-msg').text(message).show();
	}

	/**
	 * Clear validation error for a field
	 */
	function clearFieldError($field) {
		$field.removeClass('inputerror');
		$field.parents( '.form-row').find('.monday-validation-msg').text('').hide();
	}

	/**
	 * Check if string contains emoji
	 */
	function containsEmoji(str) {
		return /[\p{Emoji_Presentation}\p{Extended_Pictographic}]/u.test(str);
	}

	/**
	 * Validate URL format
	 */
	function isValidURL(url) {
		try {
			const parsed = new URL(url);
			return parsed.protocol === 'http:' || parsed.protocol === 'https:';
		} catch (e) {
			return false;
		}
	}

	/**
	 * Base64url-encode binary data for PKCE.
	 *
	 * @param {ArrayBuffer|Uint8Array} buffer Binary input.
	 * @returns {string}
	 */
	function base64UrlEncode(buffer) {
		const bytes = buffer instanceof Uint8Array ? buffer : new Uint8Array(buffer);
		let binary = '';
		for (let i = 0; i < bytes.length; i++) {
			binary += String.fromCharCode(bytes[i]);
		}
		return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
	}

	/**
	 * Generate monday.com OAuth 2.1 PKCE verifier and S256 challenge.
	 *
	 * @returns {Promise<{codeVerifier: string, codeChallenge: string}>}
	 */
	function generatePkcePair() {
		const randomBytes = crypto.getRandomValues(new Uint8Array(32));
		const codeVerifier = base64UrlEncode(randomBytes);

		return crypto.subtle.digest('SHA-256', new TextEncoder().encode(codeVerifier)).then(function (digest) {
			return {
				codeVerifier: codeVerifier,
				codeChallenge: base64UrlEncode(digest)
			};
		});
	}

	/**
	 * Save Monday account settings
	 */
	function mondayAccountSavechanges(e) {
		// Reset errors
		$( '.monday-validation-msg' ).hide();
		$( '.inputerror' ).removeClass( 'inputerror' );

		let hasError = false;
		const $accountName = $('#monday-account-name');

		/* ===============================
		 * Account Name
		 * =============================== */
		let accountName = $accountName.val().trim();
		if ( accountName === '' ) {
			showFieldError($accountName, cf7mondayData.i18n.account_name_required || 'Account name is required.' );
			hasError = true;
		} else if (containsEmoji(accountName)) {
			showFieldError($accountName, cf7mondayData.i18n.emojis_not_allowed || 'Emojis are not allowed.' );
			hasError = true;
		} else if (/[^a-zA-Z0-9 _\-#]/.test(accountName)) {
			showFieldError($accountName, cf7mondayData.i18n.name_validation || 'Only letters, numbers, space, -, _ and # allowed.' );
			hasError = true;
		}

		if ( hasError ) {
			return false;
		} else {
			return true;
		}
	}
	/**
	 * Verify Monday Connection and initiate OAuth / API Key flow
	 */
	function mondayVerifyConnection(e) {
		e.preventDefault();

		$('.monday-validation-msg').hide();
		$('.inputerror').removeClass('inputerror');

		let hasError = false;

		const $accountName = $('#monday-account-name');
		const $clientId    = $('#monday-client-id');
		const $clientSecret= $('#monday-client-secret');
		const $redirectURL = $('#monday-client-redirect-url');
		const $userEmail   = $('#monday_error_email');

		let accountName = $accountName.val().trim();
		let userEmail = $userEmail.val().trim();
		if (accountName === '') {
			showFieldError($accountName, 'Account name is required.');
			hasError = true;
		}

		let clientId = $clientId.val().trim();
		if (clientId === '') {
			showFieldError($clientId, 'Client ID is required.');
			hasError = true;
		}

		let clientSecret = $clientSecret.val().trim();
		if (clientSecret === '') {
			showFieldError($clientSecret, 'Client Secret is required.');
			hasError = true;
		}

		let redirectURL = $redirectURL.val().trim();
		if (redirectURL === '') {
			showFieldError($redirectURL, 'Redirect URL is required.');
			hasError = true;
		} else if (!isValidURL(redirectURL)) {
			showFieldError($redirectURL, 'Enter a valid HTTPS URL.');
			hasError = true;
		}

		if (hasError) return false;

		if ( ! window.crypto || ! window.crypto.subtle ) {
			CF7MONDAY.Utils.displayNotice(
				'This browser cannot generate the OAuth security challenge (PKCE). Please use a modern browser over HTTPS.',
				'error'
			);
			return false;
		}

		// Clear any old OAuth data from previous attempts
		localStorage.removeItem('cf7monday_oauth_code');

		CF7MONDAY.Utils.showLoader();
		cf7mondayMessage.empty();

		const redirectUri = encodeURIComponent(
			cf7mondayData.rest_oauth_url
		);

		/*
		* monday.com permission scopes
		* Add/remove depending on what your CF7 integration needs
		*/
		const scopes = [
			'me:read',
			'users:read',
			'boards:read',
			'boards:write',
			'updates:read',
			'updates:write'
		];

		generatePkcePair().then(function (pkce) {
			const state = base64UrlEncode(crypto.getRandomValues(new Uint8Array(16)));
			const authorizationUrl =
				`https://auth.monday.com/oauth2/authorize?` +
				`client_id=${encodeURIComponent(clientId)}` +
				`&redirect_uri=${redirectUri}` +
				`&scope=${encodeURIComponent(scopes.join(' '))}` +
				`&response_type=code` +
				`&state=${encodeURIComponent(state)}` +
				`&code_challenge=${encodeURIComponent(pkce.codeChallenge)}` +
				`&code_challenge_method=S256`;

			const win = window.open(authorizationUrl, '_blank');

			if (!win) {
				alert('Popup blocked. Please allow popups.');
				CF7MONDAY.Utils.hideLoader();
				return;
			}

			let isAuthorizationHandled = false;
			let oauthPollInterval = null;
			let oauthTimeout = null;

			const stopOAuthWatchers = () => {
				if (oauthPollInterval) {
					clearInterval(oauthPollInterval);
					oauthPollInterval = null;
				}
				if (oauthTimeout) {
					clearTimeout(oauthTimeout);
					oauthTimeout = null;
				}
				window.removeEventListener('message', messageHandler);
			};

			const handleCallbackPayload = (payload) => {
				if (isAuthorizationHandled || !payload || payload.type !== 'oauth_callback') {
					return;
				}

				isAuthorizationHandled = true;
				stopOAuthWatchers();
				localStorage.removeItem('cf7monday_oauth_code');

				if (payload.error) {
					CF7MONDAY.Utils.displayNotice(payload.error, 'error');
					CF7MONDAY.Utils.hideLoader();
					return;
				}

				if (!payload.authorizationCode) {
					CF7MONDAY.Utils.displayNotice('Authorization code is missing.', 'error');
					CF7MONDAY.Utils.hideLoader();
					return;
				}

				if (win && !win.closed) {
					win.close();
				}

				processAuthorizationCode(payload.authorizationCode, pkce.codeVerifier);
			};

			const messageHandler = function (event) {
				if (event.origin !== window.location.origin) {
					return;
				}

				handleCallbackPayload(event.data);
			};

			// Helper to process authorization code with PKCE verifier.
			const processAuthorizationCode = (authCode, codeVerifier) => {
				$.ajax({
					url: cf7mondayData.ajax_url,
					type: 'POST',
					data: {
						action: 'cf7monday_verify_connection',
						nonce: cf7mondayData.nonce,
						client_id: clientId,
						client_secret: clientSecret,
						authorization_code: authCode,
						code_verifier: codeVerifier,
						account_name: accountName,
						integration_method: 'oauth',
						useremail: userEmail,
					},
					success(response) {
						if (response.success) {
							CF7MONDAY.Utils.displayNotice(response.data, 'success');
							scrollToTop();
							setTimeout(function () {
								window.location.href = cf7mondayData.admin_url + '?page=cf7monday-test-connections';
							}, 2000);
						} else {
							CF7MONDAY.Utils.displayNotice(response.data, 'error');
						}
					},
					error() {
						CF7MONDAY.Utils.displayNotice('Connection failed. Please try again.', 'error');
					},
					complete() {
						CF7MONDAY.Utils.hideLoader();
					}
				});
			};

			// Set up postMessage listener and localStorage polling
			window.addEventListener('message', messageHandler);

			oauthPollInterval = setInterval(function () {
				if (isAuthorizationHandled) {
					return;
				}

				const localStorageData = localStorage.getItem('cf7monday_oauth_code');
				if (!localStorageData) {
					return;
				}

				try {
					const callbackData = JSON.parse(localStorageData);
					handleCallbackPayload(callbackData);
				} catch (e) {
					localStorage.removeItem('cf7monday_oauth_code');
				}
			}, 500);

			oauthTimeout = setTimeout(function () {
				stopOAuthWatchers();
				if (win && !win.closed) {
					win.close();
				}
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice('Authorization timed out. Try again.', 'error');
			}, 60000);
		}).catch(function () {
			CF7MONDAY.Utils.hideLoader();
			CF7MONDAY.Utils.displayNotice(
				'Unable to start the monday.com OAuth security challenge. Please try again.',
				'error'
			);
		});
	}

	/**
	 * Disconnect Monday account
	 */
	function mondayVerifyDisconnection(e) {
		e.preventDefault();
		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_disconnection',
				nonce: cf7mondayData.nonce,
			},
			success( response ) {				
				if ( response.success ) {
					CF7MONDAY.Utils.displayNotice( response.data.message, 'success');
					scrollToTop();

					// Optionally redirect the page.
					setTimeout( function () {
						window.location.replace( cf7mondayData.admin_url + '?page=cf7monday' );
					}, 2500 );
				} else {
				  CF7MONDAY.Utils.displayNotice( response.data.message, 'error' );
				  scrollToTop();
				}
			},
			error: function () {
				CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_disconnection, 'error' );
				CF7MONDAY.Utils.hideLoader();
				scrollToTop();
			},
			complete: function () {
				CF7MONDAY.Utils.hideLoader();
				scrollToTop();
			}
		});
	}

	/**
	 * Test Monday Connection status
	 */
	function mondayTestconnection(e) {
		e.preventDefault();

		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_test_connection',
				nonce: cf7mondayData.nonce,
			},
			success( response ) {				
				if ( response.success ) {
					CF7MONDAY.Utils.displayNotice( response.data, 'success' );
				} else {
					CF7MONDAY.Utils.displayNotice( response.data, 'error' );
				}

				CF7MONDAY.Utils.hideLoader();
				scrollToTop();
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_connection, 'error' );
				scrollToTop();
			},
			complete: function () {
				CF7MONDAY.Utils.hideLoader();
			}
		});
	}

	/**
	 * Scroll to the top
	 */
	function scrollToTop(speed = 500) {
		$('html, body').animate({ scrollTop: 0 }, speed );
	}
});
