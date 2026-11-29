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
	if ( ! is_string( $ref ) ) {
		return false;
	}

	// Shape check: `pa_{slug}`.
	if ( ! preg_match( '/^pa_[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $ref ) ) {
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
 * Get a group's ordered Global Attribute references (safe unserialization).
 *
 * Reads `_ani_gpa_group_attributes` and filters the result to valid `pa_{slug}`
 * strings. `get_post_meta( ..., true )` auto-unserializes stored arrays, so the
 * value may already be an array; when it is a string it is unserialized safely
 * with `unserialize( $raw, array( 'allowed_classes' => false ) )` (never
 * `maybe_unserialize()`, which permits object instantiation). Returns an empty
 * array when the meta is absent, not an array, or contains no valid references.
 *
 * @param int $post_id The group post ID.
 * @return string[] Ordered list of valid `pa_{slug}` references.
 */
function ani_gpa_get_group_attributes( $post_id ) {
	$raw = get_post_meta( $post_id, ANI_GPA_GROUP_ATTRIBUTES_META, true );

	if ( '' === $raw || null === $raw ) {
		return array();
	}

	// get_post_meta( ..., true ) auto-unserializes stored arrays. If the value
	// is already an array, use it directly; otherwise unserialize the raw
	// string safely (no object instantiation).
	if ( is_array( $raw ) ) {
		$data = $raw;
	} else {
		$data = is_string( $raw ) ? unserialize( $raw, array( 'allowed_classes' => false ) ) : false;
	}

	if ( ! is_array( $data ) ) {
		return array();
	}

	$valid = array();
	foreach ( $data as $ref ) {
		if ( is_string( $ref ) && ani_gpa_is_valid_attribute_ref( $ref ) ) {
			$valid[] = $ref;
		}
	}

	return array_values( $valid );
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
				<?php $label = isset( $available[ $slug ] ) ? $available[ $slug ] : $slug; ?>
				<li class="ani-gpa-attribute" draggable="true" data-value="<?php echo esc_attr( $slug ); ?>">
					<span class="ani-gpa-attribute__handle dashicons dashicons-menu" aria-hidden="true"></span>
					<span class="ani-gpa-attribute__label"><?php echo esc_html( $label ); ?></span>
					<code class="ani-gpa-attribute__slug"><?php echo esc_html( $slug ); ?></code>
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
 * guards → capability check → read the ordered `pa_{slug}` array → sanitize +
 * validate each entry → de-duplicate → persist the ordered array → set a
 * transient notice for any rejected entries.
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

		if ( ! ani_gpa_is_valid_attribute_ref( $ref ) ) {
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