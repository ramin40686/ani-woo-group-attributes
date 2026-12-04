<?php
/**
 * GPA Product Data → Attributes integration (Phase 3.3).
 *
 * Renders the GPA section inside Product Data → Attributes (D38), registers the
 * Load REST endpoint (D45), and enqueues the GPA admin JS on the product edit
 * screen. Loading a group inserts the group's Global Attribute definitions into
 * the product's native attribute collection via the native
 * `woocommerce_add_attribute` AJAX flow (D29). No GPA-specific product metadata
 * is written; the product's native `_product_attributes` is the single source of
 * truth (D30).
 *
 * @package Anishop
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the GPA section inside Product Data → Attributes.
 *
 * The section is a UI-only toggle (D37) that reveals a published-group selector
 * (D41) and a Load button. It coexists with the native attribute interface
 * (D38) and is not persisted as product meta.
 *
 * @return void
 */
function ani_gpa_render_product_section() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$post_id = get_the_ID();
	if ( ! $post_id || 'product' !== get_post_type( $post_id ) ) {
		return;
	}

	// List only published groups (D41).
	$groups = get_posts(
		array(
			'post_type'      => ANI_GPA_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	?>
	<div class="ani-gpa-product-load" id="ani-gpa-product-load">
		<p class="ani-gpa-product-load__toggle">
			<label for="ani-gpa-product-load-toggle">
				<input type="checkbox" id="ani-gpa-product-load-toggle" class="ani-gpa-product-load__checkbox" />
				<?php esc_html_e( 'Use an attribute group', 'anishop' ); ?>
			</label>
		</p>
		<div class="ani-gpa-product-load__controls" id="ani-gpa-product-load-controls" style="display:none;">
			<p class="ani-gpa-product-load__row">
				<label for="ani-gpa-product-load-select" class="screen-reader-text"><?php esc_html_e( 'Select a group', 'anishop' ); ?></label>
				<select id="ani-gpa-product-load-select" class="ani-gpa-product-load__select">
					<option value=""><?php esc_html_e( '— Select a group —', 'anishop' ); ?></option>
					<?php foreach ( $groups as $group ) : ?>
						<option value="<?php echo esc_attr( $group->ID ); ?>"><?php echo esc_html( $group->post_title ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button ani-gpa-product-load__load" id="ani-gpa-product-load-btn"><?php esc_html_e( 'Load', 'anishop' ); ?></button>
			</p>
			<p class="description ani-gpa-product-load__notice">
				<?php esc_html_e( 'Loaded attributes are added to the native attribute list above. Select terms/values for each attribute, then use the native “Save attributes” button to persist them.', 'anishop' ); ?>
			</p>
			<div class="ani-gpa-product-load__status" id="ani-gpa-product-load-status" aria-live="polite"></div>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_product_options_attributes', 'ani_gpa_render_product_section' );

/**
 * Enqueue the GPA admin JS on the WooCommerce product edit screen.
 *
 * Handles both the existing-product edit screen (`post.php`) and the new-product
 * screen (`post-new.php`). On `post-new.php` the product has no persistent ID
 * yet, so the Load functionality is deferred: the script is enqueued with
 * `productId = 0` and `isNew = true`, and the JS disables the Load button with
 * a "save first" message. No REST request is ever sent with an empty or zero
 * product ID.
 *
 * @param string $hook The current admin page hook suffix.
 * @return void
 */
function ani_gpa_enqueue_product_assets( $hook ) {
	// Build the shared i18n strings.
	$i18n = array(
		'selectGroup'  => __( 'Please select a group.', 'anishop' ),
		'loading'      => __( 'Loading…', 'anishop' ),
		'added'        => __( 'Added: %s', 'anishop' ),
		'skipped'      => __( 'Skipped (already present): %s', 'anishop' ),
		'failed'       => __( 'Failed to add: %s', 'anishop' ),
		'stale'        => __( 'Stale references (not loaded): %s', 'anishop' ),
		'noneAdded'    => __( 'No new attributes were added (all were already present).', 'anishop' ),
		'error'        => __( 'Failed to load the group: %s', 'anishop' ),
		'selectValues' => __( 'Select terms/values for the loaded attributes, then use the native “Save attributes” button.', 'anishop' ),
		'saveFirst'    => __( 'Save the product first, then load a group.', 'anishop' ),
	);

	// New product screen (post-new.php): no persistent product ID yet.
	if ( 'post-new.php' === $hook ) {
		if ( ! isset( $_GET['post_type'] ) || 'product' !== $_GET['post_type'] ) {
			return;
		}
		wp_enqueue_script( 'ani-group-product-attributes-admin' );
		wp_enqueue_style( 'ani-group-product-attributes-admin' );
		wp_localize_script(
			'ani-group-product-attributes-admin',
			'aniGpa',
			array(
				'restUrl'   => esc_url_raw( rest_url( ANI_GPA_REST_NAMESPACE . '/' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'productId' => 0,
				'isNew'     => true,
				'i18n'      => $i18n,
			)
		);
		return;
	}

	// Existing product edit screen (post.php).
	if ( 'post.php' !== $hook ) {
		return;
	}
	if ( ! isset( $_GET['post'] ) ) {
		return;
	}
	$post_id = absint( $_GET['post'] );
	if ( 'product' !== get_post_type( $post_id ) ) {
		return;
	}
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	wp_enqueue_script( 'ani-group-product-attributes-admin' );
	wp_enqueue_style( 'ani-group-product-attributes-admin' );

	wp_localize_script(
		'ani-group-product-attributes-admin',
		'aniGpa',
		array(
			'restUrl'   => esc_url_raw( rest_url( ANI_GPA_REST_NAMESPACE . '/' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'productId' => $post_id,
			'isNew'     => false,
			'i18n'      => $i18n,
		)
	);
}
// Priority 20: must run AFTER `ani_gpa_register_admin_assets` (priority 10,
// registered in bootstrap.php) so the script/style handles exist before
// `wp_enqueue_script()` / `wp_localize_script()` are called. Localizing an
// unregistered handle is silently dropped by WP_Scripts::add_data(), which
// would leave `window.aniGpa` undefined at runtime.
add_action( 'admin_enqueue_scripts', 'ani_gpa_enqueue_product_assets', 20 );

/**
 * Register the Load REST route.
 *
 * The route carries the group ID in `{id}`; the product ID is supplied as a
 * required `product_id` query parameter (D45).
 *
 * @return void
 */
function ani_gpa_register_rest_routes() {
	register_rest_route(
		ANI_GPA_REST_NAMESPACE,
		'/gpa/groups/(?P<id>\d+)/attributes',
		array(
			'methods'             => 'GET',
			'callback'            => 'ani_gpa_rest_get_group_attributes',
			'permission_callback' => 'ani_gpa_rest_group_attributes_permission',
			'args'                => array(
				'id'         => array(
					// `type` is required in REST arg schemas since WP 5.5 (its
					// absence triggers _doing_it_wrong() on every request). The
					// route regex already constrains {id} to digits, so this is
					// defense in depth.
					'type'              => 'integer',
					'validate_callback' => 'rest_validate_request_arg',
				),
				'product_id' => array(
					'required' => true,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ani_gpa_register_rest_routes' );

/**
 * Permission callback for the Load REST route.
 *
 * Validates the `product_id` parameter in the D45 order: (1) required, (2)
 * strictly a positive integer (rejects decimals, scientific notation, zero,
 * negatives, arrays, objects, and non-numeric strings), (3) the referenced
 * product exists, (4) it is a valid WooCommerce product, (5)
 * `current_user_can( 'edit_product', $product_id )`.
 * The product is validated **before** the capability check.
 *
 * @param WP_REST_Request $request The request.
 * @return true|WP_Error
 */
function ani_gpa_rest_group_attributes_permission( $request ) {
	// 1. product_id required.
	$product_id = $request->get_param( 'product_id' );
	if ( null === $product_id || '' === $product_id ) {
		return new WP_Error( 'ani_gpa_missing_product_id', __( 'The product_id parameter is required.', 'anishop' ), array( 'status' => 400 ) );
	}

	// 2. strictly a positive integer.
	//    Reject: decimals (12.5), scientific notation (1e2), zero, negatives,
	//    arrays, objects, booleans, floats, and non-numeric strings.
	if ( is_int( $product_id ) ) {
		if ( $product_id <= 0 ) {
			return new WP_Error( 'ani_gpa_invalid_product_id', __( 'The product_id parameter must be a positive integer.', 'anishop' ), array( 'status' => 400 ) );
		}
	} elseif ( is_string( $product_id ) ) {
		// Must be a string of one or more ASCII digits only (no sign, no dot, no exponent).
		if ( ! preg_match( '/^[0-9]+$/', $product_id ) ) {
			return new WP_Error( 'ani_gpa_invalid_product_id', __( 'The product_id parameter must be a positive integer.', 'anishop' ), array( 'status' => 400 ) );
		}
		$product_id = (int) $product_id;
		if ( $product_id <= 0 ) {
			return new WP_Error( 'ani_gpa_invalid_product_id', __( 'The product_id parameter must be a positive integer.', 'anishop' ), array( 'status' => 400 ) );
		}
	} else {
		// Arrays, objects, floats, booleans, etc.
		return new WP_Error( 'ani_gpa_invalid_product_id', __( 'The product_id parameter must be a positive integer.', 'anishop' ), array( 'status' => 400 ) );
	}

	// 3. the referenced product exists.
	$post = get_post( $product_id );
	if ( ! $post ) {
		return new WP_Error( 'ani_gpa_product_not_found', __( 'The referenced product does not exist.', 'anishop' ), array( 'status' => 404 ) );
	}

	// 4. it is a valid WooCommerce product.
	$product = wc_get_product( $product_id );
	if ( ! $product || ! $product instanceof WC_Product ) {
		return new WP_Error( 'ani_gpa_not_a_product', __( 'The referenced post is not a valid WooCommerce product.', 'anishop' ), array( 'status' => 400 ) );
	}

	// 5. capability check (AFTER product validation).
	if ( ! current_user_can( 'edit_product', $product_id ) ) {
		return new WP_Error( 'ani_gpa_cannot_edit_product', __( 'You do not have permission to edit this product.', 'anishop' ), array( 'status' => 403 ) );
	}

	return true;
}

/**
 * Callback for the Load REST route.
 *
 * Returns the group's ordered, validated Global Attribute references. Stale
 * references (attributes that no longer exist) are reported to the client
 * without modifying the group metadata.
 *
 * @param WP_REST_Request $request The request.
 * @return WP_REST_Response|WP_Error
 */
function ani_gpa_rest_get_group_attributes( $request ) {
	$group_id = (int) $request['id'];

	// Validate the group.
	$group = get_post( $group_id );
	if ( ! $group || ANI_GPA_CPT !== get_post_type( $group_id ) ) {
		return new WP_Error( 'ani_gpa_group_not_found', __( 'The referenced group does not exist.', 'anishop' ), array( 'status' => 404 ) );
	}

	// Only published groups are loadable (D41).
	if ( 'publish' !== get_post_status( $group_id ) ) {
		return new WP_Error( 'ani_gpa_group_not_published', __( 'Only published groups can be loaded.', 'anishop' ), array( 'status' => 403 ) );
	}

	// Get the group's ordered references.
	$refs = ani_gpa_get_group_attributes( $group_id );

	// Validate each reference; separate valid from stale.
	$available = ani_gpa_get_available_attributes();
	$valid     = array();
	$stale     = array();
	foreach ( $refs as $ref ) {
		if ( ani_gpa_is_valid_attribute_ref( $ref ) ) {
			$valid[] = array(
				'taxonomy' => $ref,
				'name'     => isset( $available[ $ref ] ) ? $available[ $ref ] : $ref,
			);
		} else {
			$stale[] = $ref;
		}
	}

	return rest_ensure_response(
		array(
			'group_id'   => $group_id,
			'group_name' => $group->post_title,
			'attributes' => $valid,
			'stale'      => $stale,
		)
	);
}
