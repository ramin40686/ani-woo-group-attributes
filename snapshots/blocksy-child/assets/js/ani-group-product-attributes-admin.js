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

	var container = document.querySelector( '.ani-gpa-attributes' );
	if ( ! container ) {
		return;
	}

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
} )();