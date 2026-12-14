/**
 * CF7 Monday Admin Script
 *
 * Handles:
 * - Global utilities (loaders, notices)
 * - Page-specific body classes
 * - Feed creation & validation
 * - Monday field loading and CF7 field mapping
 * - Logs page actions (delete, bulk delete)
 *
 * Uses jQuery and WordPress AJAX.
 *
 * @package CF7MONDAY
 * @since 1.0
 */

jQuery(document).ready(function($) {
	'use strict';

	/**
	 * Create global namespace if it does not exist.
	 *
	 * @since 1.0
	 */
	window.CF7MONDAY = window.CF7MONDAY || {};
	window.CF7MONDAY.Utils = window.CF7MONDAY.Utils || {};

	/**
	 * Initialize globally used utilities and page-specific logic.
	 *
	 * @since 1.0
	 */
	globalUtilizedInit();
	addPageClassToBody();

	/**
	 * Initialize global utility functions.
	 *
	 * Exposes:
	 * - CF7MONDAY.Utils.showLoader()
	 * - CF7MONDAY.Utils.hideLoader()
	 * - CF7MONDAY.Utils.showAjaxLoader()
	 * - CF7MONDAY.Utils.hideAjaxLoader()
	 *
	 * @since 1.0
	 */
	function globalUtilizedInit() {

		/**
		 * Display the full-page loader.
		 *
		 * @since 1.0
		 */
		window.CF7MONDAY.Utils.showLoader = function () {

			if ($('#cf7monday-loader').length === 0) {
				// Get the dynamic plugin URL from localized data with fallback
				let pluginUrl = cf7mondayData.base_url || cf7mondayData.plugin_url || '';

				// Ensure trailing slash
				if (pluginUrl && !pluginUrl.endsWith('/')) {
					pluginUrl += '/';
				}

				const loaderImageUrl = pluginUrl + 'assets/admin/images/grey_style.gif';

				const loaderHtml = `
					<div id="cf7monday-loader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999999; display: flex; align-items: center; justify-content: center;">
						<div style="background: white; padding: 30px; border-radius: 10px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
							<div class="def7p-spinner-container" style="margin-bottom: 15px;">
								<img src="${loaderImageUrl}" alt="Loading..." style="width: 32px; height: 32px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';" />
								<div class="def7p-css-spinner" style="display: none; width: 32px; height: 32px; border: 3px solid #f3f3f3; border-top: 3px solid #3498db; border-radius: 50%; animation: def7p-spin 1s linear infinite; margin: 0 auto;"></div>
							</div>
							<div style="font-size: 14px; color: #333; font-weight: 500;">Loading...</div>
						</div>
					</div>
					<style>
						@keyframes def7p-spin {
							0% { transform: rotate(0deg); }
							100% { transform: rotate(360deg); }
						}
					</style>
				`;

				$('body').append(loaderHtml);
			} else {
				$('#cf7monday-loader').show();
			}
		}

		/**
		 * Hide the full-page loader.
		 *
		 * @since 1.0
		 */
		window.CF7MONDAY.Utils.hideLoader = function () {
			$('#cf7monday-loader').hide();
		};

		/**
		 * Generate and return an AJAX loader HTML.
		 *
		 * @since 1.0
		 * @returns {string|undefined}
		 */
		window.CF7MONDAY.Utils.showAjaxLoader = function () {
			// Add a simple loader if it doesn't exist
			if ( $( '#cf7monday-ajax-loader').length === 0 ) {
				// Get the dynamic plugin URL from localized data with fallback
				let pluginUrl = cf7mondayData.base_url || cf7mondayData.plugin_url || '';

				// Ensure trailing slash
				if (pluginUrl && !pluginUrl.endsWith('/')) {
					pluginUrl += '/';
				}

				// Construct image URL
				const loaderAjaxImageUrl = pluginUrl + 'assets/admin/images/loader.gif';

				const loaderAjaxHtml = `
					<div id="cf7monday-ajax-loader" class="cf7monday-loader">
						<img src="${loaderAjaxImageUrl}" alt="Loading...">
					</div>
				`;

				return loaderAjaxHtml;
			}
		}

		/**
		 * Remove AJAX loader from DOM.
		 *
		 * @since 1.0
		 */
		window.CF7MONDAY.Utils.hideAjaxLoader = function () {
			$( '#cf7monday-ajax-loader' ).remove();
		};

		/**
		 * Generate and add an notice or error HTML.
		 *
		 * @since 1.0
		 */
		window.CF7MONDAY.Utils.displayNotice = function (message, type = 'error') {
			const noticeClass = type === 'success' ? 'notice-success' : 'notice-error';

			const $container = $('#monday-message');

			// Create notice safely
			const $notice = $('<div>', {
				class: `notice ${noticeClass}`
			}).append(
				$('<p>').text( message ) // prevents XSS
			);

			// Replace existing notices (intentional behavior)
			$container.empty().append($notice);

			// Auto-remove error notices
			clearTimeout(window.CF7MONDAY.noticeTimeout);
			window.CF7MONDAY.noticeTimeout =  setTimeout(() => {
				$notice.fadeOut(300, function () {
					$(this).remove();
				});
			}, 3500);
		};
	}

	/**
	 * Check if URL contains query parameters other than "page".
	 *
	 * @since 1.0
	 * @returns {boolean}
	 */
	function hasOtherQueryParams() {
		const urlParams = new URLSearchParams(window.location.search);
		const params = Array.from(urlParams.keys());
		
		// If no params or only 'page' param exists, return false
		if (params.length === 0 || (params.length === 1 && params.includes('page'))) {
			return false;
		}
		
		// If there are params other than 'page', return true
		return true;
	}

	/**
	 * Retrieve current page slug from URL.
	 *
	 * @since 1.0
	 * @returns {string|null}
	 */
	function getPageName() {
		const urlParams = new URLSearchParams(window.location.search);
		return urlParams.get('page') || null;
	}

	/**
	 * Remove existing cf7monday-page-* classes from body.
	 *
	 * @since 1.0
	 */
	function removePageClasses() {
		const bodyClasses = $('body').attr('class') || '';
		const classes = bodyClasses.split(/\s+/);
		const pageClasses = classes.filter(function(cls) {
			return cls.indexOf('cf7monday-page-') === 0;
		});
		
		if (pageClasses.length > 0) {
			$('body').removeClass(pageClasses.join(' '));
		}
	}

	/**
	 * Add page-specific body class based on admin page slug.
	 *
	 * @since 1.0
	 */
	function addPageClassToBody() {
		// Remove any existing page classes first
		removePageClasses();
		
		// Check if there are query parameters other than 'page'
		if (hasOtherQueryParams()) {
			// Don't add class if there are other query parameters
			return;
		}
		
		const pageName = getPageName();
		
		if (pageName) {
			// Convert page name to a valid CSS class name
			// Remove special characters, keep alphanumeric and hyphens
			const className = 'cf7monday-page-' + pageName.replace(/[^a-z0-9-]/gi, '');

			$('body').addClass(className);
	
			const $mainMenu = $('#toplevel_page_cf7monday');
			if ($mainMenu.length && pageName === 'cf7monday') {
				$mainMenu.addClass(className);
			}

			const $submenuItem = $('#toplevel_page_cf7monday .wp-submenu a[href*="page=' + pageName + '"]');        
			if ($submenuItem.length) {
				// Add class to parent li element
				$submenuItem.closest('li').addClass(className);
			}
		}
	}

	/**
	 * Initial entry point.
	 *
	 * @since 1.0
	 */
	init();

	/**
	 * Initialize Events in this function.
	 *
	 * @since 1.0
	 */
	function init() {
		bindEvents();
		syncSelectedFormType();

		if ( cf7mondayData.is_edit_feed && cf7mondayData.saved_form_id ) {
			$('#cf7_form_select').val( String( cf7mondayData.saved_form_id ) );
		}

		if ( cf7mondayData.is_edit_feed && cf7mondayData.saved_form_type ) {
			$('#form_type').val( cf7mondayData.saved_form_type );
		}

		const mondayModule = $('#monday_module').val();
		const formId        = $('#cf7_form_select').val();

		loadMondayFields(mondayModule);
	}

	/**
	 * Bind DOM events.
	 *
	 * @since 1.0
	 */
	function bindEvents() {	
		// On form change
		$(document).on('change', '#cf7_form_select', function () {
			syncSelectedFormType();
			loadCF7FieldsIntoDropdowns();
		});
		$(document).on('change', '#form_type', function () {
			const selectedType = $(this).val();
			const $formSelect = $('#cf7_form_select');
			const $matchingOption = $formSelect.find('option[data-form-type="' + selectedType + '"]').first();

			if ( ! cf7mondayData.is_edit_feed && $matchingOption.length ) {
				$formSelect.val($matchingOption.val());
			}

			loadCF7FieldsIntoDropdowns();
		});
		$(document).on( 'change', '#monday_module', function () {
			loadMondayFields($(this).val());
		});

		$(document).on( 'click', '#save-new-feed', handleSaveNewFeed );

		$(document).on('click', '.remove-icon', function () {
			$(this)
				.closest('.map-col')
				.find('select.cf7-field-select')
				.val('')
				.trigger('change');
		});
	}
	
	// Function to show the field Errors.
	function showFieldError($field, message) {
		$field.addClass('inputerror');
		$field.siblings('.monday-validation-msg').text(message).show();
	}

	// Function to Clear the field Errors.
	function clearFieldError($field) {
		$field.removeClass('inputerror');
		$field.siblings('.monday-validation-msg').text('').hide();
	}
	// Function to sync the selected form type
	function syncSelectedFormType() {
		const formType = $('#cf7_form_select option:selected').data('form-type');

		if ( formType ) {
			$('#form_type').val(formType);
		}
	}
	// Function to Check if string contains emoji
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

	// Ajax callback for save new feed.
	function handleSaveNewFeed(e) {
		e.preventDefault();

		let fieldsMap  = {};

		// Reset errors
		$( '.monday-validation-msg' ).hide();
		$( '.inputerror' ).removeClass( 'inputerror' );

		let hasError = false;

		const $feedName      = $('#monday-feed-name');
		const $mondayModule = $('#monday_module');
		const feed_id        = $('#cf7monday_feed_id').val() || 0;

		/* ===============================
		 * Feed Name
		 * =============================== */
		let feedName = $feedName.val().trim();
		if ( feedName === '' ) {
			showFieldError($feedName, cf7mondayData.i18n.feed_name_required || 'Feed name is required.');
			hasError = true;
		} else if (containsEmoji(feedName)) {
			showFieldError($feedName, cf7mondayData.i18n.emojis_not_allowed || 'Emojis are not allowed.');
			hasError = true;
		} else if (/[^a-zA-Z0-9 _\-#]/.test(feedName)) {
			showFieldError($feedName, cf7mondayData.i18n.name_validation || 'Only letters, numbers, space, -, _ and # allowed.');
			hasError = true;
		}

		/* ===============================
		 * Module
		 * =============================== */
		let mondayModule = $mondayModule.val().trim();
		if ( mondayModule === '' ) {
			showFieldError($mondayModule,  cf7mondayData.i18n.module_required || 'Module is required.');
			hasError = true;
		} else if (containsEmoji(mondayModule)) {
			showFieldError($mondayModule, cf7mondayData.i18n.emojis_not_allowed || 'Emojis are not allowed.');
			hasError = true;
		}

		/* ===============================
		 * Feed Name
		 * =============================== */
		$('.cf7-field-select[required]').each(function () {
			const $field = $(this);
			const value  = $field.val();

			if (!value) {
				showFieldError($field, cf7mondayData.i18n.field_is_required || 'This field is required.');
				hasError = true;
			}
		});

		if ( hasError ) {
			return false;
		} else {

			$('.cf7-field-select').each(function () {

				const cf7Field = $(this).val();
				
				if (!cf7Field) {
					return;
				}

				const apiName = $(this).data('api-name');
				const label     = $(this).data('label');

				let required = 0;
				if ( $(this).data('required') ) {
					required = 1;
				}

				if (!apiName) {
					return;
				}

				fieldsMap[apiName] = {
					cf7_field: cf7Field,
					label: label,
					required: required
				};
			});

			let data = {
				action: 'cf7monday_save_feed',
				nonce: cf7mondayData.nonce_save_feeds,
				form_id: $('#cf7_form_select').val(),
				form_type: ($('#cf7_form_select option:selected').data('form-type') || $('#form_type').val() || 'cf7'),
				feed_name: $('#monday-feed-name').val(),
				monday_module: $('#monday_module').val(),
				cf7monday_user_id: $('#cf7monday_user_id').val(),
				fields_map: fieldsMap,
				feed_id: feed_id,
				status: $('.toggle-switch input').is(':checked') ? 1 : 0,
			};

			CF7MONDAY.Utils.showLoader();

			$.ajax({
				url: cf7mondayData.ajax_url,
				type: 'POST',
				data: data,
				success( response ) {
					if (response.success) {
						CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.feed_saved, 'success' );
						scrollToTop();

						if ( ! $( '.add-new-feeds' ).hasClass('edit-feed-cf7monday') ) {
							setTimeout( function () {
								let currentUrl = cf7mondayData.admin_url + '?page=cf7monday-feeds';
								window.location.href = currentUrl;
							}, 1000 );
						}
					} else {
						CF7MONDAY.Utils.displayNotice( response.data.message || cf7mondayData.i18n.failed_feed_saved, 'error' );
						scrollToTop();
					}
				},
				error: function ( jqXHR, textStatus, errorThrown ) {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.failed_feed_saved, 'error' );
					scrollToTop();
				},
				complete: function () {
					CF7MONDAY.Utils.hideLoader();
					scrollToTop();
				}
			});
		}
	}

	/**
	 * Get the Monday fields based on module
	 */
	function loadMondayFields( mondayModule ) {
		if ( ! mondayModule ) {
			$('#monday-fields-body').empty();
			return;
		}

		CF7MONDAY.Utils.showLoader();

		$.post(
			cf7mondayData.ajax_url,
			{
				action: 'cf7monday_get_fields',
				nonce: cf7mondayData.nonce_save_feeds,
				module: mondayModule
			}
		)
		.done(function (res) {
			if ( ! res.success ) {
				var errorMsg = ( res.data && res.data.message )
					? res.data.message
					: cf7mondayData.i18n.failed_load_crm_fields;
				$('#monday-fields-body').html(
					'<div class="map-table-row"><em>' + errorMsg + '</em></div>'
				);
				return;
			}

			renderMondayFields(res.data);
		})
		.fail(function () {
			$('#monday-fields-body').html(
				'<div class="map-table-row"><em>' + cf7mondayData.i18n.failed_ajax_request + '</em></div>'
			);
		})
		.always(function () {
			CF7MONDAY.Utils.hideLoader();
		});
	}

	/**
	 * Render Monday fields
	 */
	function renderMondayFields(fields) {
		const $container = $('#monday-fields-body');
		$container.empty();

		if ( ! fields || ! fields.length) {
			$container.append(
				'<div class="map-table-row"><em>' + cf7mondayData.i18n.empty_crm_fields + '</em></div>'
			);
			return;
		}

		fields.forEach(field => {

			const required = field.required ? ' required' : '';

			const row = `
				<div class="map-table-row">
					<div class="map-col${required}">
						${field.label}
					</div>

					<div class="map-col">
						<div class="form-row">
							<div class="field-wrap">
								<select name="field_map[${field.name}]" class="form-select cf7-field-select"
										data-api-name="${field.name}" data-label="${field.label}" data-type="${field.type}" data-required="${field.required}" ${required}>
									<option value="">${cf7mondayData.i18n.cf7_field_dropdown}</option>
								</select>
								<small class="monday-validation-msg"></small>	
							</div>
						</div>

						${field.required ? '' : '<span class="remove-icon">×</span>'}
					</div>
				</div>
			`;

			$container.append(row);
		});

		loadCF7FieldsIntoDropdowns();
		setTimeout( applySavedFieldMapping, 1000 );
	}

	/**
	 * Load Contact Form 7 field into mapping Dropdown
	 */
	function loadCF7FieldsIntoDropdowns() {
		/* REMOVE PREVIOUS FORM FIELDS */
		$('.cf7-field-select').each(function () {
			$(this).find('option:not(:first)').remove();
		});

		const $formSelect = $('#cf7_form_select');
		const selectedFormType = $formSelect.find('option:selected').data('form-type') || $('#form_type').val() || 'cf7';

		$.post(
			cf7mondayData.ajax_url,
			{
				action: 'cf7monday_cf7Fields',
				nonce: cf7mondayData.nonce_form_fields,
				form_id: $formSelect.val(),
				form_type: selectedFormType
			}
		)
		.done(function (res) {
			if (!res.success) {
				return;
			}

			const options = res.data.map(f =>
				`<option value="${f.name}">${f.label}</option>`
			).join('');

			$('.cf7-field-select').each(function () {
				$(this).append( options );
			});
			
		})
		.fail(function () {
			$('#monday-fields-body').html(
				'<div class="map-table-row"><em>' + cf7mondayData.i18n.failed_ajax_request + '</em></div>'
			);
		})
		.always( function () {
			CF7MONDAY.Utils.hideLoader();
		});
	}

	/**
	 * Apply saved field mapping if available
	 */
	function applySavedFieldMapping() {
		if ( typeof cf7mondayData === 'undefined' || ! cf7mondayData.fields_map ) {
			return;
		}

		const savedMap = cf7mondayData.fields_map;

		Object.entries(savedMap).forEach(([apiName, mapping]) => {
			if ( ! mapping.cf7_field ) {
				return;
			}

			const $select = $('.cf7-field-select[data-api-name="' + apiName + '"]');

			if ( ! $select.length ) {
				return;
			}		

			if ( $select.find('option[value="' + mapping.cf7_field + '"]').length === 0 ) {
				return;
			}
			
			$select.val(mapping.cf7_field);
			if ( $select.hasClass('select2-hidden-accessible') ) {
				$select.trigger('change.select2');
			} else {
				$select.trigger('change');
			}
		});
	}

	/**
	 * scroll to the top
	 */
	function scrollToTop(speed = 500) {
		$('html, body').animate({ scrollTop: 0 }, speed);
	}
});
