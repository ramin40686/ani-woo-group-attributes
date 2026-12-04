/**
 * Anishop Group Product Attributes — group editor (Phase 3.2).
 *
 * Vanilla, dependency-free IIFE. Provides:
 *  - the Global Attribute picker (add to the ordered list),
 *  - per-item remove,
 *  - drag-and-drop reordering of the ordered list,
 *  - empty-state toggling.
 *
 * The ordered list is submitted as `ani_gpa_group_attributes[]` hidden inputs
 * (one per item, in DOM order). The server re-validates every entry.
 *
 * @package Anishop
 */
( function () {
	'use strict';

	// Group editor (Phase 3.2).
	var container = document.querySelector( '.ani-gpa-attributes' );
	if ( container ) {
		initGroupEditor( container );
	}

	// Product load (Phase 3.3).
	var productLoad = document.querySelector( '.ani-gpa-product-load' );
	if ( productLoad ) {
		initProductLoad( productLoad );
	}

	/**
	 * Initialize the group editor (picker + drag-and-drop).
	 *
	 * @param {HTMLElement} container The `.ani-gpa-attributes` container.
	 */
	function initGroupEditor( container ) {
	var picker = document.querySelector( '.ani-gpa-picker__select' );
	var addButton = document.querySelector( '.ani-gpa-picker__add' );
	var emptyState = document.querySelector( '.ani-gpa-empty' );
	var dragged = null;
	var gpa = window.aniGpa || {};
	var i18n = gpa.i18n || {};

	/**
	 * Toggle the empty-state message based on the number of list items.
	 */
	function refreshEmptyState() {
		if ( ! emptyState ) {
			return;
		}
		var items = container.querySelectorAll( '.ani-gpa-attribute' );
		emptyState.style.display = items.length === 0 ? '' : 'none';
	}

	/**
	 * Build a list item for a Global Attribute reference.
	 *
	 * @param {string} value The `pa_{slug}` reference.
	 * @param {string} label The human-readable label.
	 * @return {HTMLElement} The list item.
	 */
	function createItem( value, label ) {
		var li = document.createElement( 'li' );
		li.className = 'ani-gpa-attribute';
		li.setAttribute( 'draggable', 'true' );
		li.setAttribute( 'data-value', value );

		var handle = document.createElement( 'span' );
		handle.className = 'ani-gpa-attribute__handle dashicons dashicons-menu';
		handle.setAttribute( 'aria-hidden', 'true' );

		var labelSpan = document.createElement( 'span' );
		labelSpan.className = 'ani-gpa-attribute__label';
		labelSpan.textContent = label;

		var slug = document.createElement( 'code' );
		slug.className = 'ani-gpa-attribute__slug';
		slug.textContent = value;

		var input = document.createElement( 'input' );
		input.type = 'hidden';
		input.name = 'ani_gpa_group_attributes[]';
		input.value = value;

		var remove = document.createElement( 'button' );
		remove.type = 'button';
		remove.className = 'ani-gpa-attribute__remove';
		remove.setAttribute( 'aria-label', i18n.remove || 'Remove' );
		var removeIcon = document.createElement( 'span' );
		removeIcon.className = 'dashicons dashicons-no-alt';
		remove.appendChild( removeIcon );

		li.appendChild( handle );
		li.appendChild( labelSpan );
		li.appendChild( slug );
		li.appendChild( input );
		li.appendChild( remove );

		return li;
	}

	// Add button: append the selected attribute to the list (no duplicates).
	if ( picker && addButton ) {
		addButton.addEventListener( 'click', function () {
			var option = picker.options[ picker.selectedIndex ];
			if ( ! option || ! option.value ) {
				return;
			}
			var value = option.value;
			var label = option.getAttribute( 'data-label' ) || value;

			var existing = container.querySelectorAll( '.ani-gpa-attribute' );
			for ( var i = 0; i < existing.length; i++ ) {
				if ( existing[ i ].getAttribute( 'data-value' ) === value ) {
					picker.selectedIndex = 0;
					return;
				}
			}

			container.appendChild( createItem( value, label ) );
			picker.selectedIndex = 0;
			refreshEmptyState();
		} );
	}

	// Remove button (event delegation — works for server-rendered items,
	// including stale references, and for items added via the picker).
	container.addEventListener( 'click', function ( e ) {
		var target = e.target;
		var removeBtn = null;
		while ( target && target !== container ) {
			if ( target.classList && target.classList.contains( 'ani-gpa-attribute__remove' ) ) {
				removeBtn = target;
				break;
			}
			target = target.parentNode;
		}
		if ( ! removeBtn ) {
			return;
		}
		var li = removeBtn.parentNode;
		if ( li && li.classList && li.classList.contains( 'ani-gpa-attribute' ) ) {
			li.remove();
			refreshEmptyState();
		}
	} );

	// Drag-and-drop reordering (live reorder on dragover).
	// Use event delegation for dragstart/dragend so that both server-rendered
	// and picker-added items are handled uniformly (D-4.1 fix).
	container.addEventListener( 'dragstart', function ( e ) {
		var target = e.target;
		var li = null;
		while ( target && target !== container ) {
			if ( target.classList && target.classList.contains( 'ani-gpa-attribute' ) ) {
				li = target;
				break;
			}
			target = target.parentNode;
		}
		if ( ! li ) {
			return;
		}
		dragged = li;
		if ( e.dataTransfer ) {
			e.dataTransfer.effectAllowed = 'move';
		}
		li.classList.add( 'ani-gpa-attribute--dragging' );
	} );

	container.addEventListener( 'dragend', function ( e ) {
		var target = e.target;
		var li = null;
		while ( target && target !== container ) {
			if ( target.classList && target.classList.contains( 'ani-gpa-attribute' ) ) {
				li = target;
				break;
			}
			target = target.parentNode;
		}
		if ( li ) {
			li.classList.remove( 'ani-gpa-attribute--dragging' );
		}
		dragged = null;
	} );

	function getDragAfterElement( y ) {
		var elements = Array.prototype.slice.call(
			container.querySelectorAll( '.ani-gpa-attribute:not(.ani-gpa-attribute--dragging)' )
		);
		var closest = { offset: Number.NEGATIVE_INFINITY, element: null };
		elements.forEach( function ( child ) {
			var box = child.getBoundingClientRect();
			var offset = y - box.top - box.height / 2;
			if ( offset < 0 && offset > closest.offset ) {
				closest = { offset: offset, element: child };
			}
		} );
		return closest.element;
	}

	container.addEventListener( 'dragover', function ( e ) {
		e.preventDefault();
		if ( e.dataTransfer ) {
			e.dataTransfer.dropEffect = 'move';
		}
		if ( ! dragged ) {
			return;
		}
		var after = getDragAfterElement( e.clientY );
		if ( after === null ) {
			container.appendChild( dragged );
		} else {
			container.insertBefore( dragged, after );
		}
	} );

	container.addEventListener( 'drop', function ( e ) {
		e.preventDefault();
	} );

	refreshEmptyState();
	}

	/**
	 * Initialize the product load (Phase 3.3).
	 *
	 * Provides the UI-only toggle (D37), the published-group selector (D41),
	 * and the Load button. Loading a group inserts the group's Global Attribute
	 * definitions into the product's native attribute collection via the native
	 * `woocommerce_add_attribute` AJAX flow (D29). No GPA-specific product
	 * metadata is written; the product's native `_product_attributes` is the
	 * single source of truth (D30).
	 *
	 * Load-button activation is identical for new and existing products: it
	 * depends only on the group selection (disabled when no group is selected,
	 * enabled when a valid published group is selected). On the new-product
	 * screen (`post-new.php`) the product has no persistent ID yet, so clicking
	 * Load shows a "save first" message and no REST request is sent with an
	 * empty or zero product ID.
	 *
	 * Partial-failure policy: if an individual row insertion fails, the
	 * remaining attributes are still attempted (continue-on-failure). The
	 * status message reports added, skipped, and failed attributes separately.
	 * The Load button is always restored to its usable state.
	 *
	 * @param {HTMLElement} productLoad The `.ani-gpa-product-load` container.
	 */
	function initProductLoad( productLoad ) {
		if ( ! window.jQuery || ! window.woocommerce_admin_meta_boxes ) {
			return;
		}

		var $ = window.jQuery;
		var wc = window.woocommerce_admin_meta_boxes;
		var gpa = window.aniGpa || {};
		var i18n = gpa.i18n || {};

		var $toggle = $( '#ani-gpa-product-load-toggle' );
		var $controls = $( '#ani-gpa-product-load-controls' );
		var $select = $( '#ani-gpa-product-load-select' );
		var $loadBtn = $( '#ani-gpa-product-load-btn' );
		var $status = $( '#ani-gpa-product-load-status' );

		/**
		 * Enable/disable the Load button based on the group selection.
		 *
		 * A non-empty selection is a valid published group (the server only
		 * renders published groups, D41). This UI activation is identical for
		 * new and existing products — it depends only on the selection, never
		 * on whether the product has a persistent ID.
		 */
		function refreshLoadButton() {
			$loadBtn.prop( 'disabled', ! $select.val() );
		}

		// Initial state: no group selected, so Load is disabled.
		refreshLoadButton();

		// Toggle reveal/hide of the group selector and Load button (D37).
		$toggle.on( 'change', function () {
			$controls.toggle( this.checked );
		} );

		// Enable Load when a valid group is selected; disable it when the
		// selection is cleared. Identical for new and existing products.
		$select.on( 'change', refreshLoadButton );

		/**
		 * Update the disabled-items data on the global-attribute search dropdown
		 * so the just-added attribute is not selectable again (native behavior).
		 *
		 * @param {string} taxonomy The `pa_{slug}` taxonomy.
		 */
		function disableInAttributeSearch( taxonomy ) {
			var $search = $( 'select.wc-attribute-search' );
			if ( ! $search.length ) {
				return;
			}
			var disabled = $search.data( 'disabled-items' ) || [];
			if ( disabled.indexOf( taxonomy ) === -1 ) {
				disabled.push( taxonomy );
			}
			$search.data( 'disabled-items', disabled );
		}

		/**
		 * Replicate the native `show_and_hide_controls` for a new attribute row.
		 *
		 * Uses the same selectors as the native WooCommerce implementation:
		 * `select#product-type`, `input#_virtual`, `input#_downloadable`.
		 *
		 * @param {jQuery} $row The new attribute row.
		 */
		function showAndHideControls( $row ) {
			var product_type = $( 'select#product-type' ).val();
			var is_virtual = $( 'input#_virtual:checked' ).length;
			var is_downloadable = $( 'input#_downloadable:checked' ).length;

			// Show all, then hide based on rules (mirrors native logic).
			var hide_classes = '.hide_if_downloadable, .hide_if_virtual';
			var show_classes = '.show_if_downloadable, .show_if_virtual';

			if ( wc.product_types ) {
				$.each( wc.product_types, function ( index, value ) {
					hide_classes = hide_classes + ', .hide_if_' + value;
					show_classes = show_classes + ', .show_if_' + value;
				} );
			}

			$( hide_classes, $row ).show();
			$( show_classes, $row ).hide();

			if ( is_downloadable ) {
				$( '.show_if_downloadable', $row ).show();
			}
			if ( is_virtual ) {
				$( '.show_if_virtual', $row ).show();
			}
			$( '.show_if_' + product_type, $row ).show();

			if ( is_downloadable ) {
				$( '.hide_if_downloadable', $row ).hide();
			}
			if ( is_virtual ) {
				$( '.hide_if_virtual', $row ).hide();
			}
			$( '.hide_if_' + product_type, $row ).hide();
		}

		/**
		 * Replicate the native `update_attribute_row_indexes`.
		 *
		 * Uses `$(el).index('.product_attributes .woocommerce_attribute')` to
		 * compute the position, matching the native implementation exactly.
		 */
		function updateAttributeRowIndexes() {
			$( '.product_attributes .woocommerce_attribute' ).each( function ( index, el ) {
				$( '.attribute_position', el ).val(
					parseInt( $( el ).index( '.product_attributes .woocommerce_attribute' ), 10 )
				);
			} );
		}

		/**
		 * Add a native attribute row via the native `woocommerce_add_attribute`
		 * AJAX action. The row is structurally identical to a native row (D29).
		 *
		 * Post-insertion steps mirror the native `add_attribute_to_list`:
		 * 1. Append to `#product_attributes .product_attributes`.
		 * 2. `show_and_hide_controls` (product-type-dependent visibility).
		 * 3. `wc-enhanced-select-init` (Select2 initialization).
		 * 4. `update_attribute_row_indexes` (attribute_position hidden inputs).
		 * 5. Toggle expansion (click the row's h3).
		 * 6. Trigger `woocommerce_added_attribute` on document.body.
		 * 7. `jQuery.maybe_disable_save_button()` (save-button state refresh).
		 * 8. Disable the attribute in the search dropdown.
		 *
		 * @param {string} taxonomy The `pa_{slug}` taxonomy.
		 * @param {Function} callback Called with `true` on success, `false` on failure.
		 */
		function addNativeRow( taxonomy, callback ) {
			var $rows = $( '.product_attributes .woocommerce_attribute' );
			var i = $rows.length;
			$.post( {
				url: wc.ajax_url,
				data: {
					action: 'woocommerce_add_attribute',
					product_type: $( 'select#product-type' ).val(),
					taxonomy: taxonomy,
					i: i,
					security: wc.add_attribute_nonce
				}
			}, function ( newAttributeListItemHtml ) {
				if ( newAttributeListItemHtml ) {
					var $row = $( newAttributeListItemHtml ).appendTo( '#product_attributes .product_attributes' );
					showAndHideControls( $row );
					$( document.body ).trigger( 'wc-enhanced-select-init' );
					updateAttributeRowIndexes();
					$row.find( 'h3' ).trigger( 'click' );
					$( document.body ).trigger( 'woocommerce_added_attribute' );
					if ( typeof jQuery.maybe_disable_save_button === 'function' ) {
						jQuery.maybe_disable_save_button();
					}
					disableInAttributeSearch( taxonomy );
					callback( true );
				} else {
					callback( false );
				}
			} ).fail( function () {
				callback( false );
			} );
		}

		// Load the selected group.
		$loadBtn.on( 'click', function () {
			var groupId = $select.val();
			if ( ! groupId ) {
				$status.text( i18n.selectGroup || 'Please select a group.' );
				return;
			}

			// Guard: never send a REST request with an empty or zero product ID.
			// `wp_localize_script` may serialize the PHP int as a JS string
			// (e.g. "0"), so normalize with parseInt before comparing. A
			// falsy/NaN/non-positive ID means the product is not saved yet.
			var pid = parseInt( gpa.productId, 10 );
			if ( ! pid || isNaN( pid ) || pid <= 0 ) {
				$status.text( i18n.saveFirst || 'Save the product first, then load a group.' );
				return;
			}

			$loadBtn.prop( 'disabled', true );
			$status.text( i18n.loading || 'Loading…' );

			var url = gpa.restUrl + 'gpa/groups/' + groupId + '/attributes?product_id=' + gpa.productId;

			$.ajax( {
				url: url,
				method: 'GET',
				headers: { 'X-WP-Nonce': gpa.restNonce },
				dataType: 'json'
			} ).done( function ( data ) {
				var attributes = data.attributes || [];
				var stale = data.stale || [];

				// Report stale references.
				var statusParts = [];
				if ( stale.length > 0 ) {
					statusParts.push( ( i18n.stale || 'Stale references (not loaded): %s' ).replace( '%s', stale.join( ', ' ) ) );
				}

				// Detect existing rows by data-taxonomy.
				var existingTaxonomies = {};
				$( '.product_attributes .woocommerce_attribute' ).each( function () {
					var taxonomy = $( this ).data( 'taxonomy' );
					if ( taxonomy ) {
						existingTaxonomies[ taxonomy ] = true;
					}
				} );

				var added = [];
				var skipped = [];
				var failed = [];

				// Insert new rows sequentially in group order.
				// Policy: continue-on-failure. If an individual insertion fails,
				// the remaining attributes are still attempted.
				function insertNext( index ) {
					if ( index >= attributes.length ) {
						// Done: report results.
						if ( added.length > 0 ) {
							statusParts.push( ( i18n.added || 'Added: %s' ).replace( '%s', added.join( ', ' ) ) );
						}
						if ( skipped.length > 0 ) {
							statusParts.push( ( i18n.skipped || 'Skipped (already present): %s' ).replace( '%s', skipped.join( ', ' ) ) );
						}
						if ( failed.length > 0 ) {
							statusParts.push( ( i18n.failed || 'Failed to add: %s' ).replace( '%s', failed.join( ', ' ) ) );
						}
						if ( added.length === 0 && skipped.length === 0 && failed.length === 0 ) {
							statusParts.push( i18n.noneAdded || 'No new attributes were added (all were already present).' );
						}
						if ( added.length > 0 ) {
							statusParts.push( i18n.selectValues || 'Select terms/values for the loaded attributes, then use the native “Save attributes” button.' );
						}
						$status.text( statusParts.join( ' ' ) );
						refreshLoadButton();
						return;
					}

					var attr = attributes[ index ];
					if ( existingTaxonomies[ attr.taxonomy ] ) {
						skipped.push( attr.name );
						insertNext( index + 1 );
						return;
					}

					addNativeRow( attr.taxonomy, function ( success ) {
						if ( success ) {
							added.push( attr.name );
							existingTaxonomies[ attr.taxonomy ] = true;
						} else {
							failed.push( attr.name );
						}
						insertNext( index + 1 );
					} );
				}

				insertNext( 0 );
			} ).fail( function ( jqXHR ) {
				var message;
				if ( jqXHR.responseJSON && jqXHR.responseJSON.message ) {
					message = jqXHR.responseJSON.message;
				} else {
					message = ( i18n.error || 'Failed to load the group: %s' ).replace( '%s', jqXHR.status );
				}
				$status.text( message );
				refreshLoadButton();
			} );
		} );
	}
} )();