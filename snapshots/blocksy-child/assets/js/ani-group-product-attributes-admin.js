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
		remove.setAttribute( 'aria-label', 'Remove' );
		var removeIcon = document.createElement( 'span' );
		removeIcon.className = 'dashicons dashicons-no-alt';
		remove.appendChild( removeIcon );

		li.appendChild( handle );
		li.appendChild( labelSpan );
		li.appendChild( slug );
		li.appendChild( input );
		li.appendChild( remove );

		li.addEventListener( 'dragstart', function ( e ) {
			dragged = li;
			if ( e.dataTransfer ) {
				e.dataTransfer.effectAllowed = 'move';
			}
			li.classList.add( 'ani-gpa-attribute--dragging' );
		} );

		li.addEventListener( 'dragend', function () {
			li.classList.remove( 'ani-gpa-attribute--dragging' );
			dragged = null;
		} );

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

		// Toggle reveal/hide of the group selector and Load button (D37).
		$toggle.on( 'change', function () {
			$controls.toggle( this.checked );
		} );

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
		 * @param {jQuery} $row The new attribute row.
		 */
		function showAndHideControls( $row ) {
			var product_type = $( '#product-type' ).val();
			var is_virtual = $( 'input#virtual' ).is( ':checked' );
			var is_downloadable = $( 'input#downloadable' ).is( ':checked' );

			$( '.show_if_variable', $row ).toggle( 'variable' === product_type );
			$( '.hide_if_variable', $row ).toggle( 'variable' !== product_type );
			$( '.show_if_downloadable', $row ).toggle( is_downloadable );
			$( '.hide_if_downloadable', $row ).toggle( ! is_downloadable );
			$( '.show_if_virtual', $row ).toggle( is_virtual );
			$( '.hide_if_virtual', $row ).toggle( ! is_virtual );

			if ( wc.product_types ) {
				$.each( wc.product_types, function ( key ) {
					$( '.show_if_' + key, $row ).toggle( key === product_type );
					$( '.hide_if_' + key, $row ).toggle( key !== product_type );
				} );
			}
		}

		/**
		 * Replicate the native `update_attribute_row_indexes`.
		 */
		function updateAttributeRowIndexes() {
			$( '.product_attributes .woocommerce_attribute' ).each( function ( index, el ) {
				$( '.attribute_position', el ).val( index );
			} );
		}

		/**
		 * Add a native attribute row via the native `woocommerce_add_attribute`
		 * AJAX action. The row is structurally identical to a native row (D29).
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
					product_type: $( '#product-type' ).val(),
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
					if ( $.fn.maybe_disable_save_button ) {
						$.fn.maybe_disable_save_button();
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

				// Insert new rows sequentially in group order.
				function insertNext( index ) {
					if ( index >= attributes.length ) {
						// Done.
						if ( added.length > 0 ) {
							statusParts.push( ( i18n.added || 'Added: %s' ).replace( '%s', added.join( ', ' ) ) );
						}
						if ( skipped.length > 0 ) {
							statusParts.push( ( i18n.skipped || 'Skipped (already present): %s' ).replace( '%s', skipped.join( ', ' ) ) );
						}
						if ( added.length === 0 && skipped.length === 0 ) {
							statusParts.push( i18n.noneAdded || 'No new attributes were added (all were already present).' );
						}
						statusParts.push( i18n.selectValues || 'Select terms/values for the loaded attributes, then use the native “Save attributes” button.' );
						$status.text( statusParts.join( ' ' ) );
						$loadBtn.prop( 'disabled', false );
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
				$loadBtn.prop( 'disabled', false );
			} );
		} );
	}
} )();