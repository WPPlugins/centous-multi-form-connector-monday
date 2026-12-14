/**
 * Logs page functionality
 * Handles select all checkboxes, bulk actions, and log interactions
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/assets/admin/js
 */

jQuery(document).ready(function($) {

	// Store data for delete confirmation
	let pendingDeleteData = {
		action: null,
		logIds: [],
		logpage: null
	};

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
	}

	/**
	 * Bind click and input related events
	 */
	function bindEvents() {
		/**
		 * Select all checkboxes functionality
		 */
		$(document).on('change', '#select-all-logs', function() {
			const isChecked = $(this).is(':checked');
			$('#logs-table-body .log-checkbox').prop('checked', isChecked);
		});

		/**
		 * Uncheck select-all if any individual checkbox is unchecked
		 */
		$(document).on('change', '#logs-table-body .log-checkbox', function() {
			const totalCheckboxes = $('#logs-table-body .log-checkbox').length;
			const checkedCheckboxes = $('#logs-table-body .log-checkbox:checked').length;
			
			if (checkedCheckboxes === totalCheckboxes && totalCheckboxes > 0) {
				$('#select-all-logs').prop('checked', true);
			} else {
				$('#select-all-logs').prop('checked', false);
			}
		});
		/**
		 * Allow search on Enter key press
		 */
		$(document).on('keypress', '#search-logs-input', function(e) {
			if (e.which === 13) {
				e.preventDefault();
				$('#search-logs-btn').click();
			}
		});

		/**
		 * Delete log handler
		 */
		$(document).on('click', '.delete-log-btn', function(e) {
			e.preventDefault();
			const logId   = $(this).data('log-id');
			const logpage = $(this).data('page');

			// Show delete confirmation modal
			showDeleteConfirmModal('delete', logId, logpage);
		});

		/**
		 * Delete Monday note handler
		 */
		$( document ).on( 'click', '#monday-delete-note-btn', function(e) {
			e.preventDefault();
			// Show delete Monday note confirmation modal
			showDeleteHubspotNoteConfirmModal();
		});

		/**
		 * Modal confirmation handler - Confirm Delete Button
		 */
		$(document).on('click', '#cf7monday-confirm-note-delete-btn', function(e) {
			e.preventDefault();
			mondayDeleteNotes();
		});

		/**
		 * Modal confirmation handler - Confirm Delete Button
		 */
		$(document).on('click', '#cf7monday-confirm-delete-btn', function() {
			// Close modal
			$('#cf7monday-confirm-delete-modal').hide();

			// Perform delete action
			if (pendingDeleteData.logIds.length > 0) {
				performDelete(pendingDeleteData.action, pendingDeleteData.logIds);
				
				// Reset pending data
				pendingDeleteData.action = null;
				pendingDeleteData.logIds = [];
			}
		});

		/**
		 * Modal cancel button handler
		 */
		$(document).on('click', '#cf7monday-cancel-btn', function() {
			// Close modal
			$('#cf7monday-confirm-delete-modal').hide();

			// Reset pending data
			pendingDeleteData.action = null;
			pendingDeleteData.logIds = [];
		});

		/**
		 * Modal record note cancel button handler
		 */
		$(document).on('click', '#cf7monday-note-cancel-btn', function() {
			// Close modal
			$('#cf7monday-confirm-note-delete-modal').hide();
		});

		/**
		 * Close modal when clicking outside of it
		 */
		$(document).on('click', '#cf7monday-confirm-delete-modal', function(e) {
			if ($(e.target).is('#cf7monday-confirm-delete-modal')) {
				$(this).hide();
				pendingDeleteData.action = null;
				pendingDeleteData.logIds = [];
			}
		});

		$( document ).on( 'click', '#search-logs-btn', searchLogs ); // Search logs
		$( document ).on( 'change', '#date-filter', searchLogs ); // Date Filter logs
		$( document ).on( 'click', '#apply-bulk-action', logBulkAction ); // Apply bulk action
		$( document ).on( 'click', '#filter-btn', searchLogs ); // Filter button
		$( document ).on( 'click', '#monday-send-note-btn', mondaySendNotes ); // Send Notes to HubSpot
	}

	// Function to show the field Errors.
	function showFieldError($field, message) {
		$field.addClass('inputerror');
		$field.siblings('.monday-validation-msg').text(message).show();
	}

	// Function to Check if string contains emoji
	function containsEmoji(str) {
		return /[\p{Emoji_Presentation}\p{Extended_Pictographic}]/u.test(str);
	}

	/**
	 * Send note to Monday and local db
	 */
	function mondaySendNotes(e) {
		e.preventDefault();

		let hasError = false;

		const $note                = $('#monday_send_note_content');
		const entryId              = $('#monday-entry-id').val();
		const cf7monday_record_id = $('#monday-record-id').val();

		if ( cf7monday_record_id === 0 ) {
			showFieldError( $note, cf7mondayData.i18n.record_id_invalid || 'Monday CRM record not found.' );
			hasError = true;
		}

		let note = $note.val().trim();

		if ( note === '' ) {
			showFieldError( $note, cf7mondayData.i18n.mondaynote_required || 'Note can not be empty.' );
			hasError = true;
		}

		// Allow letters, numbers, emojis, spaces, and listed special characters (EXCEPT < >)
		const allowedPattern = /^[\p{L}\p{N}\p{Emoji}\s!@#$%^&*<>()_+\-={}[\]|:";?,./'’]+$/u;

		// Must contain at least one letter or number
		const hasText = /[\p{L}\p{N}]/u.test(note);

		if ( !allowedPattern.test(note) || !hasText ) {
			showFieldError( $note, cf7mondayData.i18n.invalid_note_error || 'Invalid Monday note.' );
			hasError = true;
		}

		const cf7monday_monday_module  = $('#monday-module').val();

		if ( hasError ) {
			return false;
		} else {
		    CF7MONDAY.Utils.showLoader();

		    $.ajax({
		        url: cf7mondayData.ajax_url,
		        type: 'POST',
		        data: {
		            action: 'cf7monday_send_notes',
		            nonce: cf7mondayData.nonce,
		            entry_id: entryId,
		            record_id: cf7monday_record_id,
		            monday_module: cf7monday_monday_module,		            
		            note: $note.val(),
		        },
		        success(response) {
		            if (response.success) {
		                CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
		                setTimeout(function() {
							location.reload();
						}, 1500);
		            } else {
		                CF7MONDAY.Utils.displayNotice(response.data.message, 'error');
		                scrollToTop();
		            }
		            CF7MONDAY.Utils.hideLoader();
		            setTimeout( function() {
		            	$('#monday_send_note_content').val('');
		            }, 1500);
		        },
		        error() {
		        	CF7MONDAY.Utils.hideLoader();
		            CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_ajax_request || 'AJAX request failed', 'error');
		            $('#monday_send_note_content').val('');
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
	 * Delete note to Monday and local db
	 */	
	function mondayDeleteNotes() {

		CF7MONDAY.Utils.showLoader();

	    $.ajax({
	        url: cf7mondayData.ajax_url,
	        type: 'POST',
	        data: {
	            action: 'cf7monday_delete_note',
	           	nonce: cf7mondayData.nonce,
	            entry_id: $('#monday-entry-id').val(),
	            monday_note_id: $('#monday-note-id').val(),
	            monday_module: $('#monday-module').val(),
	            monday_record_id: $('#monday-record-id').val(),
	        },
	        success(response) {
	            if (response.success) {
	                CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
	                location.reload(); // or remove note DOM
	            } else {
	            	CF7MONDAY.Utils.hideLoader();
	                CF7MONDAY.Utils.displayNotice(response.data.message, 'error');
	            }
	            scrollToTop();
	        },
	        error() {
	        	CF7MONDAY.Utils.hideLoader();
	            CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_ajax_request || 'AJAX request failed', 'error');
	            $('#cf7monday-confirm-note-delete-modal').hide();
	            scrollToTop();
	        },
	        complete() {
	            CF7MONDAY.Utils.hideLoader();
	            $('#cf7monday-confirm-note-delete-modal').hide();
	            scrollToTop();
	        }
	    });
	}

	/**
	 * Show delete confirmation modal
	 * @param {string} action - The action to perform ('delete')
	 * @param {array|number} logIds - Single log ID or array of log IDs
	 * @param {string} logpage - The page from which the delete action originated
	 */
	function showDeleteConfirmModal(action, logIds, logpage) {
		// Convert single ID to array
		if (!Array.isArray(logIds)) {
			logIds = [logIds];
		}

		// Store the data
		pendingDeleteData.action = action;
		pendingDeleteData.logIds = logIds;
		pendingDeleteData.logpage = logpage;

		// Show the confirmation modal
		$('#cf7monday-confirm-delete-modal').show();
	}

	/**
	 * Show delete Monday Note confirmation modal
	 */
	function showDeleteHubspotNoteConfirmModal() {
		// Show the confirmation modal
		$('#cf7monday-confirm-note-delete-modal').show();
	}

	/**
	 * Search logs handler
	 */
	function searchLogs (e) {
		e.preventDefault();
		const searchQuery = $('#search-logs-input').val();
		const feedquery = $('#form-filter').val();
		const dateRange = $('#date-filter').val();

		// Get current filters from URL
		const urlParams = new URLSearchParams(window.location.search);
		const status = urlParams.get('status') || 'all';
		const form = urlParams.get('form') || '';

		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_search_logs',
				search_query: searchQuery,
				feedquery: feedquery,
				dateRange: dateRange,
				status: status,
				form_id: form,
				nonce: cf7mondayData.cf7monday_search_logs_nonce,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					// Update table with new results
					$('#logs-table-body').html(response.data.html);
					
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					
					// Reset checkboxes
					$('#select-all-logs').prop('checked', false);
					
					// Show success message if needed
					if (response.data.message) {
						CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
					}
				} else {
					CF7MONDAY.Utils.displayNotice( response.data.message || 'Error searching logs', 'error');
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_ajax_request || 'AJAX request failed', 'error');
			}
		});
	}

	/**
	 * Apply bulk action
	 */
	function logBulkAction(e) {
		e.preventDefault();
		const action = $('#bulk-action').val();

		if (!action) {
			CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.no_action_selected, 'error');
			return;
		}

		const checkedCheckboxes = $('#logs-table-body .log-checkbox:checked');
		if (checkedCheckboxes.length === 0) {
			CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.no_entries_selected, 'error');
			return;
		}

		// Store log IDs for deletion
		const logIds = [];
		checkedCheckboxes.each(function() {
			logIds.push($(this).val());
		});
		const logpage = "";
		// Show the confirmation modal
		showDeleteConfirmModal(action, logIds, logpage);
	}

	/**
	 * Perform delete operation (single or bulk)
	 * @param {string} action - The action type ('delete')
	 * @param {array} logIds - Array of log IDs to delete
	 */
	function performDelete(action, logIds) {
		// Check if this is a single delete or bulk
		const isSingleDelete = logIds.length === 1;

		if (isSingleDelete) {
			performSingleDelete(logIds[0]);
		} else {
			bulkAction(action, logIds);
		}
	}

	/**
	 * Delete a single log
	 * @param {number} logId - The log ID to delete
	 */
	function performSingleDelete(logId) {
		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_delete_log',
				log_id: logId,
				nonce: cf7mondayData.cf7monday_delete_log_nonce,
				logpage: pendingDeleteData.logpage,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.log_deleted, 'success' );
					const $row = $('tr[data-log-id="' + logId + '"]');
					if ($row.length) {
						$row.fadeOut(300, function() {
							$(this).remove();
							if ($('#logs-table-body tr').length === 0) {
								setTimeout(function() {
									location.reload();
								}, 1500);
							}
						});
					}
					$('.feed-subsubsub').html(response.data.counter);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);

					if (response.data.redirect !== '') {
						window.location.href = response.data.redirect;
					}
					scrollToTop();
				} else {
					CF7MONDAY.Utils.hideLoader();
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_delete_log, 'error' );
					scrollToTop();
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_delete_log, 'error' );
				scrollToTop();
			}
		});
	}

	/**
	 * Bulk action (delete logs)
	 */
	function bulkAction(action, logIds) {
		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_bulk_action',
				bulk_action: action,
				log_ids: logIds,
				nonce: cf7mondayData.cf7monday_bulk_action_nonce,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					// Update table with new results
					$('#logs-table-body').html(response.data.html);
					// Update count with new results
					$('.feed-subsubsub').html(response.data.counter);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
					$('#select-all-logs').prop('checked', false);
					scrollToTop();
				} else {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_bulk_action_log, 'error' );
					scrollToTop();
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_bulk_action_log, 'error' );
				scrollToTop();
			},
			complete: function() {
				CF7MONDAY.Utils.hideLoader();
				scrollToTop();
			}
		});
	}

	/**
	 * Scroll to the top
	 */
	function scrollToTop(speed = 500) {
	    $('html, body').animate({ scrollTop: 0 }, speed);
	}
});
