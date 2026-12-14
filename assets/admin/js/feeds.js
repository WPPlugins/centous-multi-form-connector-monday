/**
 * Feeds page functionality
 * Handles select all checkboxes, bulk actions, and feed interactions
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/assets/admin/js
 */

jQuery(document).ready(function($) {

	// Store data for delete confirmation
	let pendingDeleteData = {
		action: null,
		feedIds: [],
		feedpage: null
	};

	// Store data for delete confirmation
	let pendingStatusData = {
		action: null,
		feedIds: [],
		feedpage: null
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
		$(document).on('change', '#select-all-feeds', function() {
			const isChecked = $(this).is(':checked');
			$('#feeds-table-body .feed-checkbox').prop('checked', isChecked);
		});

		/**
		 * Uncheck select-all if any individual checkbox is unchecked
		 */
		$(document).on('change', '#feeds-table-body .feed-checkbox', function() {
			const totalCheckboxes   = $('#feeds-table-body .feed-checkbox').length;
			const checkedCheckboxes = $('#feeds-table-body .feed-checkbox:checked').length;
			
			if (checkedCheckboxes === totalCheckboxes && totalCheckboxes > 0) {
				$('#select-all-feeds').prop('checked', true);
			} else {
				$('#select-all-feeds').prop('checked', false);
			}
		});

		/**
		 * Allow search on Enter key press
		 */
		$(document).on('keypress', '#search-feeds-input', function(e) {
			if (e.which === 13) {
				e.preventDefault();
				$('#search-feeds-btn').click();
			}
		});

		/**
		 * Delete feed handler
		 */
		$(document).on('click', '.delete-feed-btn', function(e) {
			e.preventDefault();
			const feedId   = $(this).data('feed-id');
			const feedpage = $(this).data('page');

			// Show delete confirmation modal
			showDeleteConfirmModal('delete', feedId, feedpage);
		});

		/**
		 * Modal confirmation handler - Confirm Delete Button
		 */
		$(document).on('click', '#cf7monday-confirm-delete-btn', function() {
			// Close modal
			$('#cf7monday-confirm-delete-modal').hide();

			// Perform delete action
			if (pendingDeleteData.feedIds.length > 0) {
				performDelete( pendingDeleteData.action, pendingDeleteData.feedIds);
				
				// Reset pending data
				pendingDeleteData.action  = null;
				pendingDeleteData.feedIds = [];
			}
		});

		/**
		 * Modal cancel button handler - Confirm Delete popup
		 */
		$(document).on('click', '#cf7monday-cancel-btn', function() {
			// Close modal
			$('#cf7monday-confirm-delete-modal').hide();

			// Reset pending data
			pendingDeleteData.action = null;
			pendingDeleteData.feedIds = [];
		});

		/**
		 * Close modal when clicking outside of it - Confirm Delete popup
		 */
		$(document).on('click', '#cf7monday-confirm-delete-modal', function(e) {
			if ($(e.target).is('#cf7monday-confirm-delete-modal')) {
				$(this).hide();
				pendingDeleteData.action = null;
				pendingDeleteData.feedIds = [];
			}
		});

		/**
		 * Modal confirmation handler - Confirm status Button
		 */
		$(document).on('click', '#cf7monday-confirm-status-btn', function() {
			// Close modal
			$('#cf7monday-confirm-status-modal').hide();

			// Perform status action
			if (pendingStatusData.feedIds.length > 0) {
				performStatusUpdate( pendingStatusData.action, pendingStatusData.feedIds);
				
				// Reset pending data
				pendingStatusData.action  = null;
				pendingStatusData.feedIds = [];
			}
		});


		/**
		 * Modal cancel button handler - Confirm status popup
		 */
		$(document).on('click', '#cf7monday-status-cancel-btn', function() {
			// Close modal
			$('#cf7monday-confirm-status-modal').hide();

			// Reset pending data
			pendingStatusData.action  = null;
			pendingStatusData.feedIds = [];
		});

		/**
		 * Close modal when clicking outside of it- Confirm status popup
		 */
		$(document).on('click', '#cf7monday-confirm-status-modal', function(e) {
			if ($(e.target).is('#cf7monday-confirm-status-modal')) {
				$(this).hide();
				// Reset pending data
				pendingStatusData.action  = null;
				pendingStatusData.feedIds = [];
			}
		});

		$( document ).on( 'click', '#search-feeds-btn', searchFeeds ); // Search feeds
		$( document ).on( 'click', '#apply-bulk-action-feed', feedBulkAction ); // Apply bulk action
		$( document ).on( 'click', '#filter-btn', filterFeeds ); // Filter button
	}

	/**
	 * Show delete confirmation modal
	 * @param {string} action - The action to perform ('delete')
	 * @param {array|number} feedIds - Single feed ID or array of feed IDs
	 * @param {string} feedpage - The page from which the delete action originated
	 */
	function showDeleteConfirmModal(action, feedIds, feedpage) {
		// Convert single ID to array
		if (!Array.isArray(feedIds)) {
			feedIds = [feedIds];
		}

		// Store the data
		pendingDeleteData.action   = action;
		pendingDeleteData.feedIds  = feedIds;
		pendingDeleteData.feedpage = feedpage;

		// Show the confirmation modal
		$('#cf7monday-confirm-delete-modal').show();
	}

	/**
	 * Show delete confirmation modal
	 * @param {string} action - The action to perform ('delete')
	 * @param {array|number} feedIds - Single feed ID or array of feed IDs
	 * @param {string} feedpage - The page from which the delete action originated
	 */
	function showStatusConfirmModal(action, feedIds, feedpage) {
		// Convert single ID to array
		if (!Array.isArray(feedIds)) {
			feedIds = [feedIds];
		}

		// Store the data
		pendingStatusData.action   = action;
		pendingStatusData.feedIds  = feedIds;
		pendingStatusData.feedpage = feedpage;

		// Show the confirmation modal
		$('#cf7monday-confirm-status-modal').show();
	}

	/**
	 * Search feeds handler
	 */
	function searchFeeds (e) {
		e.preventDefault();
		const searchQuery     = $('#search-feeds-input').val();
		const feedTypesFilter = $('#form-feed-types-filter').val();

		// Get current filters from URL
		const urlParams = new URLSearchParams(window.location.search);
		const status = urlParams.get('status') || 'all';
		const form = urlParams.get('form') || '';

		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_search_feeds',
				search_query: searchQuery,
				status: status,
				feedTypesFilter: feedTypesFilter,
				nonce: cf7mondayData.cf7monday_search_feeds_nonce,
			},
			success: function(response) {
				if (response.success) {
					// Update table with new results
					$('#feeds-table-body').html(response.data.html);
					
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					
					// Reset checkboxes
					$('#select-all-feeds').prop('checked', false);
					
					// Show success message if needed
					if (response.data.message) {
						CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
					}
				} else {
					CF7MONDAY.Utils.displayNotice(response.data.message || 'Error searching feeds', 'error');
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.failed_ajax_request, 'error');
			},
			complete: function() {
				CF7MONDAY.Utils.hideLoader();
			}
		});
	}

	/**
	 * Apply bulk action
	 */
	function feedBulkAction(e) {
		e.preventDefault();
		const action = $('#bulk-action').val();

		if (!action) {
			CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.no_action_selected, 'error');
			return;
		}

		const checkedCheckboxes = $('#feeds-table-body .feed-checkbox:checked');

		if (checkedCheckboxes.length === 0) {
			CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.no_entries_selected, 'error');
			return;
		}

		// Store feed IDs for deletion
		const feedIds = [];
		checkedCheckboxes.each(function() {
			feedIds.push($(this).val());
		});

		const feedpage = "";

		switch (action) {
			case 'active':
			case 'inactive':				
				// Show the confirmation modal
				showStatusConfirmModal(action, feedIds, feedpage);
				break;
			case 'delete':
				// Show the confirmation modal
				showDeleteConfirmModal(action, feedIds, feedpage);
				break;
		}
	}

	/**
	 * Perform delete operation (single or bulk)
	 * @param {string} action - The action type ('delete')
	 * @param {array} feedIds - Array of feed IDs to delete
	 */
	function performDelete(action, feedIds) {
		// Check if this is a single delete or bulk
		const isSingleDelete = feedIds.length === 1;

		if (isSingleDelete) {
			performSingleDelete(feedIds[0]);
		} else {
			bulkAction(action, feedIds);
		}
	}

	/**
	 * Perform feed status operation (single or bulk)
	 * @param {string} action - The action type ('delete')
	 * @param {array} feedIds - Array of feed IDs to delete
	 */
	function performStatusUpdate(action, feedIds) {	
		// Check if this is a single feed status or bulk
		const isSingleStatus = feedIds.length === 1;

		if ( isSingleStatus ) {
			performSingleStatusUpdate(action, feedIds[0]);
		} else {
			bulkAction(action, feedIds);
		}
	}	

	/**
	 * Delete a single feed
	 * @param {number} feedId - The feed ID to delete
	 */
	function performSingleDelete(feedId) {
		
		CF7MONDAY.Utils.showLoader();

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_delete_feed',
				feed_id: feedId,
				nonce: cf7mondayData.cf7monday_delete_feed_nonce,
				feedpage: pendingStatusData.feedpage,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();

				if (response.success) {
					CF7MONDAY.Utils.displayNotice( cf7mondayData.i18n.feed_deleted, 'success' );
					const $row = $('tr[data-feed-id="' + feedId + '"]');
					if ($row.length) {
						$row.fadeOut(300, function() {
							$(this).remove();
							if ($('#feeds-table-body tr').length === 0) {
								setTimeout(function() {
									location.reload();
								}, 1500 );
							}
						});
					}
					$('.feed-subsubsub').html(response.data.counter);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
				} else {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_delete_feed, 'error' );
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_delete_feed, 'error' );
			}
		});
	}

	/**
	 * Feed status a single feed
	 * @param {number} feedId - The feed ID to delete
	 */
	function performSingleStatusUpdate(feedAction, feedId) {
		CF7MONDAY.Utils.showLoader();
		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_feed_status_update',
				feed_id: feedId,
				feedAction: feedAction,
				nonce: cf7mondayData.cf7monday_update_status_feed_nonce,
				feedpage: pendingStatusData.feedpage,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					// Update table with new results
					$('#feeds-table-body').html(response.data.html);
					// Update count with new results
					$('.feed-subsubsub').html(response.data.counter);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					// Show success message if needed
					if (response.data.message) {
						CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
					}
				} else {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.failed_feed_data, 'error' );
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.failed_ajax_request, 'error' );
			}
		});
	}

	/**
	 * Bulk action (delete, status feeds)
	 */
	function bulkAction(actionBulk, feedIds) {
		CF7MONDAY.Utils.showLoader();
		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_bulk_action_feed',
				bulk_action: actionBulk,
				feed_ids: feedIds,
				nonce: cf7mondayData.cf7monday_bulk_action_nonce,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					// Update table with new results
					$('#feeds-table-body').html(response.data.html);
					// Update count with new results
					$('.feed-subsubsub').html(response.data.counter);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					// Show success message if needed
					if (response.data.message) {
						CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
						$('#select-all-feeds').prop('checked', false);
						scrollToTop();
					}
				} else {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_bulk_action_feed, 'error' );
					scrollToTop();
				}
			},
			error: function() {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.error_bulk_action_feed, 'error' );
				scrollToTop();
			},
			complete: function() {
				CF7MONDAY.Utils.hideLoader();
				scrollToTop();
			}
		});
	}

	/**
	 * Filter feeds handler
	 */
	function filterFeeds(e) {
		e.preventDefault();
		const feedTypesFilter = $('#form-feed-types-filter').val();
		// Get current filters from URL
		const urlParams = new URLSearchParams(window.location.search);
		const status = urlParams.get('status') || 'all';
		const search = urlParams.get('s') || '';
		CF7MONDAY.Utils.showLoader();	

		$.ajax({
			url: cf7mondayData.ajax_url,
			type: 'POST',
			data: {
				action: 'cf7monday_filter_feeds',
				feedTypesFilter: feedTypesFilter,
				status: status,
				nonce: cf7mondayData.cf7monday_filter_feeds_nonce,
			},
			success: function(response) {
				CF7MONDAY.Utils.hideLoader();
				if (response.success) {
					// Update table with new results
					$('#feeds-table-body').html(response.data.html);
					// Update pagination info and buttons
					$('.crm-pagination').html(response.data.pagination);
					// Show success message if needed
					if (response.data.message) {
						CF7MONDAY.Utils.displayNotice(response.data.message, 'success');
					}
				} else {
					CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.failed_feed_data, 'error' );
				}
			},
			error: function(response) {
				CF7MONDAY.Utils.hideLoader();
				CF7MONDAY.Utils.displayNotice(cf7mondayData.i18n.failed_ajax_request, 'error' );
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
