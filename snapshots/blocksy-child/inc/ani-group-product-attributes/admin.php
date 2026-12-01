<?php
/**
 * Anishop Group Product Attributes — group editor (Phase 3.2).
 *
 * Implements the GPA group management interface:
 *  - the group list (Section A of the GPA admin page),
 *  - the group editor meta box (Global Attribute picker + drag-and-drop ordering),
 *  - the group save handler (nonce + capability + autosave/revision guards),
 *  - the attribute helpers (available attributes, validation, safe unserialization).
 *
 * Data contract:
 *  - CPT `ani_gpa_group` (native post title = group name).
 *  - Meta `_ani_gpa_group_attributes` = ordered serialized array of valid
 *    `pa_{slug}` Global Attribute definition references.
 *
 * Security:
 *  - Nonce `ani_gpa_group_meta` / field `ani_gpa_group_meta_nonce`.
 *  - Capability `edit_post` (mapped from `edit_posts` for the specific post).
 *  - Autosave / revision guards.
 *  - Sanitization: `sanitize_text_field` + `pa_{slug}` shape + registry existence.
 *  - Safe unserialization: `unserialize( $raw, array( 'allowed_classes' => false ) )`.
 *  - No `maybe_unserialize()`, no raw SQL.
 *
 * @package Anishop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the available Global Attribute definitions for the picker.
 *
 * Sourced from the live WooCommerce Global Attribute registry
 * (`wc_get_attribute_taxonomies()`). Custom product attributes are NOT in this
 * registry (they are stored per-product in `_product_attributes`), so the picker
 * is inherently limited to Global Attributes. Each entry is keyed by the
 * taxonomy name (`pa_{slug}`) and valued by the human-readable label.
 *
 * @return array<string, string> Map of `pa_{slug}` => label.
 */
function ani_gpa_get_available_attributes() {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return array();
	}

	$taxonomies = wc_get_attribute_taxonomies();
	$attributes = array();

	foreach ( $taxonomies as $taxonomy ) {
		$name = isset( $taxonomy->attribute_name ) ? sanitize_key( $taxonomy->attribute_name ) : '';
		if ( '' === $name ) {
			continue;
		}

		$taxonomy_name = 'pa_' . $name;

		// Defensive: skip if the taxonomy no longer exists.
		if ( ! taxonomy_exists( $taxonomy_name ) ) {
			continue;
		}

		$label = isset( $taxonomy->attribute_label ) && '' !== $taxonomy->attribute_label ? $taxonomy->attribute_label : $taxonomy_name;
		$attributes[ $taxonomy_name ] = $label;
	}

	ksort( $attributes );
	return $attributes;
}

/**
 * Check whether a value has the `pa_{slug}` reference shape.
 *
 * A reference-shaped value is a string of the shape `pa_{slug}` (lowercase
 * letters, numbers, hyphens, underscores). This is a pure shape check — it does
 * NOT verify that the attribute currently exists in the WooCommerce registry.
 * It is used to distinguish a (possibly stale) stored reference from malformed
 * data, and to scope the stale-reference preservation exception on save.
 *
 * @param mixed $ref The candidate reference.
 * @return bool True if the value has the `pa_{slug}` shape.
 */
function ani_gpa_is_attribute_ref_shape( $ref ) {
	return is_string( $ref ) && (bool) preg_match( '/^pa_[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $ref );
}

/**
 * Validate a single Global Attribute reference.
 *
 * A valid reference is a string of the shape `pa_{slug}` (lowercase letters,
 * numbers, hyphens, underscores) that corresponds to an existing WooCommerce
 * Global Attribute taxonomy.
 *
 * @param mixed $ref The candidate reference.
 * @return bool True if the reference is a valid Global Attribute definition.
 */
function ani_gpa_is_valid_attribute_ref( $ref ) {
	if ( ! ani_gpa_is_attribute_ref_shape( $ref ) ) {
		return false;
	}

	// Existence check: the taxonomy exists and is a WooCommerce attribute taxonomy.
	if ( ! taxonomy_exists( $ref ) ) {
		return false;
	}

	if ( ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
		return false;
	}

	return wc_attribute_taxonomy_id_by_name( $ref ) > 0;
}

/**
 * Safely unserialize a stored group-attributes meta value.
 *
 * Returns the unserialized value only when it is a well-formed serialized
 * array; otherwise returns false. This distinguishes valid serialized data
 * from malformed input so that no PHP warning or notice is emitted for
 * invalid strings, truncated data, serialized scalars, or serialized objects.
 * Object instantiation is disabled (`allowed_classes => false`).
 *
 * @param mixed $raw Raw meta value.
 * @return array|false Unserialized array, or false when not a valid serialized array.
 */
function ani_gpa_safe_unserialize_array( $raw ) {
	if ( ! is_string( $raw ) ) {
		return false;
	}

	// Only strings that begin with a serialized-array header (`a:{count}:{`)
	// are candidates. This filters out plain text, serialized scalars
	// (`s:`, `i:`, `b:`, `d:`, `N;`), and serialized objects (`O:`) before
	// unserialize() is ever called, so no warning is emitted for them.
	if ( ! preg_match( '/^a:\d+:\{/', $raw ) ) {
		return false;
	}

	// The header check alone does not guarantee the whole string is
	// well-formed (a truncated array still starts with `a:{count}:{`).
	// Suppress the residual warning and validate the result instead.
	$data = @unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- guarded by the header check above.

	return is_array( $data ) ? $data : false;
}

/**
 * Get a group's ordered Global Attribute references (safe unserialization).
 *
 * Reads `_ani_gpa_group_attributes` and returns every stored reference that has
 * the `pa_{slug}` shape, preserving the original order. This includes references
 * that are currently valid AND references that have become stale (the attribute
 * was renamed/deleted since they were saved). Stale references are never
 * silently discarded on read — the editor flags them so the admin can remove or
 * replace them. `get_post_meta( ..., true )` auto-unserializes stored arrays, so
 * the value may already be an array; when it is a string it is unserialized
 * safely via `ani_gpa_safe_unserialize_array()` (no object instantiation, no
 * PHP warnings on malformed input). Entries that are not `pa_{slug}`-shaped
 * strings (malformed data) are excluded safely. Returns an empty array when the
 * meta is absent, malformed, or not an array.
 *
 * @param int $post_id The group post ID.
 * @return string[] Ordered list of stored `pa_{slug}` references (valid + stale).
 */
function ani_gpa_get_group_attributes( $post_id ) {
	$raw = get_post_meta( $post_id, ANI_GPA_GROUP_ATTRIBUTES_META, true );

	if ( '' === $raw || null === $raw ) {
		return array();
	}

	// get_post_meta( ..., true ) auto-unserializes stored arrays. If the value
	// is already an array, use it directly; otherwise safely unserialize the
	// raw string (no object instantiation, no warnings on malformed input).
	if ( is_array( $raw ) ) {
		$data = $raw;
	} else {
		$data = ani_gpa_safe_unserialize_array( $raw );
	}

	if ( ! is_array( $data ) ) {
		return array();
	}

	// Return every stored reference that has the `pa_{slug}` shape, preserving
	// the original order. This includes currently-valid references AND stale
	// references (the attribute was renamed/deleted since they were saved).
	// Stale references are never silently discarded on read — the editor flags
	// them so the admin can remove or replace them. Entries that are not
	// `pa_{slug}`-shaped strings (malformed data) are excluded safely.
	$refs = array();
	foreach ( $data as $ref ) {
		if ( ani_gpa_is_attribute_ref_shape( $ref ) ) {
			$refs[] = $ref;
		}
	}

	return array_values( $refs );
}

/**
 * Render the group management section (Section A of the GPA admin page).
 *
 * Displays the group list (name, attribute count, status, edit + delete
 * actions) with pagination, and an "Add New" button linking to the native CPT
 * editor.
 *
 * @return void
 */
function ani_gpa_render_group_management() {
	$per_page = 20;
	$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination.

	$query = new WP_Query(
		array(
			'post_type'      => ANI_GPA_CPT,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$add_new_url = admin_url( 'post-new.php?post_type=' . ANI_GPA_CPT );
	?>
	<div class="ani-gpa-section">
		<p class="ani-gpa-list__actions">
			<a href="<?php echo esc_url( $add_new_url ); ?>" class="button button-primary"><?php esc_html_e( 'Add New Group', 'anishop' ); ?></a>
		</p>

		<?php if ( $query->have_posts() ) : ?>
			<table class="widefat striped ani-gpa-list">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'anishop' ); ?></th>
						<th><?php esc_html_e( 'Attributes', 'anishop' ); ?></th>
						<th><?php esc_html_e( 'Status', 'anishop' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'anishop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						$post_id    = get_the_ID();
						$attributes = ani_gpa_get_group_attributes( $post_id );
						$edit_url   = get_edit_post_link( $post_id );
						$trash_url  = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'trash',
									'post'   => $post_id,
								),
								admin_url( 'post.php' )
							),
							'trash-post_' . $post_id
						);
						$status     = get_post_status( $post_id );
						$status_obj = get_post_status_object( $status );
						?>
						<tr>
							<td>
								<?php if ( $edit_url ) : ?>
									<a href="<?php echo esc_url( $edit_url ); ?>"><strong><?php the_title(); ?></strong></a>
								<?php else : ?>
									<strong><?php the_title(); ?></strong>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( count( $attributes ) ) ); ?></td>
							<td><?php echo esc_html( $status_obj ? $status_obj->label : $status ); ?></td>
							<td>
								<?php if ( $edit_url ) : ?>
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'anishop' ); ?></a>
									<span class="ani-gpa-list__sep">|</span>
								<?php endif; ?>
								<a href="<?php echo esc_url( $trash_url ); ?>" class="ani-gpa-list__delete" onclick="return confirm('<?php echo esc_js( __( 'Delete this group? This cannot be undone.', 'anishop' ) ); ?>');"><?php esc_html_e( 'Delete', 'anishop' ); ?></a>
							</td>
						</tr>
						<?php
					endwhile;
					?>
				</tbody>
			</table>

			<?php
			$total_pages = (int) $query->max_num_pages;
			if ( $total_pages > 1 ) {
				$base_url = add_query_arg(
					array(
						'post_type' => 'product',
						'page'      => 'ani_gpa_group',
					),
					admin_url( 'edit.php' )
				);
				$prev_url = $paged > 1 ? add_query_arg( 'paged', $paged - 1, $base_url ) : '';
				$next_url = $paged < $total_pages ? add_query_arg( 'paged', $paged + 1, $base_url ) : '';
				?>
				<div class="ani-gpa-list__pagination">
					<?php if ( $prev_url ) : ?>
						<a href="<?php echo esc_url( $prev_url ); ?>" class="button">&laquo; <?php esc_html_e( 'Previous', 'anishop' ); ?></a>
					<?php endif; ?>
					<span class="ani-gpa-list__page-info"><?php echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'anishop' ), $paged, $total_pages ) ); ?></span>
					<?php if ( $next_url ) : ?>
						<a href="<?php echo esc_url( $next_url ); ?>" class="button"><?php esc_html_e( 'Next', 'anishop' ); ?> &raquo;</a>
					<?php endif; ?>
				</div>
				<?php
			}
			?>

			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'No groups yet. Create your first group to get started.', 'anishop' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Register the group editor meta box.
 *
 * @return void
 */
function ani_gpa_register_group_meta_box() {
	add_meta_box(
		'ani_gpa_group_attributes',
		__( 'Global Attributes', 'anishop' ),
		'ani_gpa_render_group_meta_box',
		ANI_GPA_CPT,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ani_gpa_register_group_meta_box' );

/**
 * Render the group editor meta box.
 *
 * Displays the Global Attribute picker (add), the ordered list of the group's
 * current attributes (with drag handles + remove buttons), and the empty state.
 *
 * @param WP_Post $post The group post.
 * @return void
 */
function ani_gpa_render_group_meta_box( $post ) {
	wp_nonce_field( 'ani_gpa_group_meta', 'ani_gpa_group_meta_nonce' );

	$available  = ani_gpa_get_available_attributes();
	$attributes = ani_gpa_get_group_attributes( $post->ID );

	// Rejected-entries notice (from a previous save).
	$notice_key = 'ani_gpa_group_notice_' . get_current_user_id() . '_' . $post->ID;
	$rejected   = get_transient( $notice_key );
	if ( ! empty( $rejected ) && is_array( $rejected ) ) {
		delete_transient( $notice_key );
	}
	?>
	<div class="ani-gpa-editor">
		<?php if ( ! empty( $rejected ) && is_array( $rejected ) ) : ?>
			<div class="notice notice-warning inline ani-gpa-editor__notice">
				<p>
					<strong><?php esc_html_e( 'Some attributes were not saved:', 'anishop' ); ?></strong>
					<?php echo esc_html( implode( ', ', $rejected ) ); ?>
					<?php esc_html_e( ' (invalid or not a Global Attribute).', 'anishop' ); ?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $available ) ) : ?>
			<p class="ani-gpa-picker">
				<select name="ani_gpa_picker" class="ani-gpa-picker__select">
					<option value=""><?php esc_html_e( '— Select a Global Attribute —', 'anishop' ); ?></option>
					<?php foreach ( $available as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" data-label="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $label ); ?> (<?php echo esc_html( $slug ); ?>)</option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button ani-gpa-picker__add"><?php esc_html_e( 'Add', 'anishop' ); ?></button>
			</p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'No Global Attributes are available. Create one in Products → Attributes first.', 'anishop' ); ?></p>
		<?php endif; ?>

		<ul class="ani-gpa-attributes" data-ani-gpa-attributes>
			<?php foreach ( $attributes as $slug ) : ?>
				<?php
				$is_stale = ! ani_gpa_is_valid_attribute_ref( $slug );
				$label    = isset( $available[ $slug ] ) ? $available[ $slug ] : $slug;
				?>
				<li class="ani-gpa-attribute<?php echo $is_stale ? ' ani-gpa-attribute--stale' : ''; ?>" draggable="true" data-value="<?php echo esc_attr( $slug ); ?>">
					<span class="ani-gpa-attribute__handle dashicons dashicons-menu" aria-hidden="true"></span>
					<span class="ani-gpa-attribute__label"><?php echo esc_html( $label ); ?></span>
					<code class="ani-gpa-attribute__slug"><?php echo esc_html( $slug ); ?></code>
					<?php if ( $is_stale ) : ?>
						<span class="ani-gpa-attribute__stale-warning"><?php esc_html_e( 'This Global Attribute no longer exists or is no longer registered. Remove it, or re-select a valid attribute.', 'anishop' ); ?></span>
					<?php endif; ?>
					<input type="hidden" name="ani_gpa_group_attributes[]" value="<?php echo esc_attr( $slug ); ?>">
					<button type="button" class="ani-gpa-attribute__remove" aria-label="<?php echo esc_attr( __( 'Remove', 'anishop' ) ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
				</li>
			<?php endforeach; ?>
		</ul>

		<p class="ani-gpa-empty" <?php echo ! empty( $attributes ) ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'No attributes in this group yet. Add one above.', 'anishop' ); ?></p>

		<p class="description"><?php esc_html_e( 'Drag to reorder. The order is the initial insertion sequence when the group is loaded into a product.', 'anishop' ); ?></p>
	</div>
	<?php
}

/**
 * Save the group's Global Attribute references.
 *
 * Hooked on `save_post_{ANI_GPA_CPT}`. Flow: nonce check → autosave/revision
 * guards → capability check → read the group's currently stored references →
 * read the submitted ordered `pa_{slug}` array → sanitize each entry → accept
 * valid references and stale references that exactly match a reference already
 * stored on this group (preservation exception) → reject everything else →
 * de-duplicate → persist the ordered array → set a transient notice for any
 * rejected entries.
 *
 * The stale-reference preservation exception is narrowly scoped: it applies only
 * to a reference that (a) fails current validation and (b) exactly matches a
 * reference already stored on this same group (determined server-side from the
 * group's stored meta — client-side flags are never trusted). It does not permit
 * fabricated or foreign `pa_*` references, does not allow a stale reference to be
 * added to another group, and does not weaken validation for new references.
 *
 * @param int $post_id The group post ID.
 * @return void
 */
function ani_gpa_save_group_attributes( $post_id ) {
	// Nonce check.
	if ( ! isset( $_POST['ani_gpa_group_meta_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ani_gpa_group_meta_nonce'] ) ), 'ani_gpa_group_meta' ) ) {
		return;
	}

	// Autosave / revision guards.
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	// Capability check.
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Only process for the GPA CPT.
	if ( ANI_GPA_CPT !== get_post_type( $post_id ) ) {
		return;
	}

	// Read the group's currently stored references (server-side, pre-save).
	// Used for the stale-reference preservation exception: a submitted reference
	// that fails validation but exactly matches a reference already stored on
	// this group is preserved (the admin has not explicitly removed it). This is
	// determined server-side — client-side flags are never trusted.
	$stored_refs = ani_gpa_get_group_attributes( $post_id );

	// Read the submitted ordered references.
	$raw_refs = isset( $_POST['ani_gpa_group_attributes'] ) && is_array( $_POST['ani_gpa_group_attributes'] )
		? wp_unslash( $_POST['ani_gpa_group_attributes'] )
		: array();

	$accepted = array();
	$rejected = array();
	$seen     = array();

	foreach ( $raw_refs as $ref ) {
		$ref = is_scalar( $ref ) ? sanitize_text_field( $ref ) : '';

		if ( '' === $ref ) {
			continue;
		}

		if ( ani_gpa_is_valid_attribute_ref( $ref ) ) {
			// Valid reference: accept.
		} elseif ( in_array( $ref, $stored_refs, true ) ) {
			// Stale-reference preservation exception: the reference no longer
			// passes validation, but it exactly matches a reference already
			// stored on this group. Preserve it (the admin has not explicitly
			// removed it). A fabricated or foreign `pa_*` reference that is not
			// stored on this group is rejected below.
		} else {
			// Invalid and not a stored reference: reject.
			if ( ! in_array( $ref, $rejected, true ) ) {
				$rejected[] = $ref;
			}
			continue;
		}

		// De-duplicate (preserve first-occurrence order).
		if ( isset( $seen[ $ref ] ) ) {
			continue;
		}
		$seen[ $ref ] = true;
		$accepted[]   = $ref;
	}

	// Persist the ordered array (auto-serialized by update_post_meta).
	update_post_meta( $post_id, ANI_GPA_GROUP_ATTRIBUTES_META, $accepted );

	// Set a transient notice for any rejected entries.
	$notice_key = 'ani_gpa_group_notice_' . get_current_user_id() . '_' . $post_id;
	if ( ! empty( $rejected ) ) {
		set_transient( $notice_key, $rejected, 5 * MINUTE_IN_SECONDS );
	} else {
		delete_transient( $notice_key );
	}
}
add_action( 'save_post_' . ANI_GPA_CPT, 'ani_gpa_save_group_attributes' );