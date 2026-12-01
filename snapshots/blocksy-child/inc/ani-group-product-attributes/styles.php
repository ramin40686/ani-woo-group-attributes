<?php
/**
 * Anishop Group Product Attributes — frontend table styles (Phase 3.4).
 *
 * Applies the selected `table_style` (D34, D42) to the native WooCommerce
 * product attributes table (`.woocommerce-product-attributes.shop_attributes`)
 * using CSS only:
 *
 *  - `default` (the fallback): no GPA body class and no GPA CSS are added —
 *    the native WooCommerce/Blocksy appearance is preserved exactly
 *    (the feature-off guarantee).
 *  - `minimal`: adds the `ani-gpa-style-minimal` body class and enqueues the
 *    registered GPA stylesheet.
 *  - `boxed`: adds the `ani-gpa-style-boxed` body class and enqueues the
 *    registered GPA stylesheet.
 *
 * The stylesheet handle `ani-group-product-attributes-styles` is registered by
 * `ani_gpa_register_frontend_assets()` in bootstrap.php; this file only
 * enqueues it when a non-default style is active. No markup is modified and no
 * JavaScript is introduced (D42).
 *
 * @package Anishop
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the active, validated `table_style`.
 *
 * Reads the GPA settings through the single validation authority
 * (`ani_gpa_get_settings()`). The returned value is always one of
 * `default` / `minimal` / `boxed`; a missing or invalid stored value falls
 * back to `default` (handled by the sanitizer in config.php).
 *
 * @return string The active table style.
 */
function ani_gpa_get_table_style() {
	$settings = ani_gpa_get_settings();
	return isset( $settings['table_style'] ) ? $settings['table_style'] : 'default';
}

/**
 * Whether the active table style requires the GPA frontend stylesheet.
 *
 * Only the non-default styles (`minimal` and `boxed`) need the GPA CSS. The
 * `default` style (and any unexpected value) renders natively with no GPA CSS.
 *
 * @return bool True when a non-default style is active.
 */
function ani_gpa_table_style_is_custom() {
	return in_array( ani_gpa_get_table_style(), array( 'minimal', 'boxed' ), true );
}

/**
 * Add the GPA table-style body class for non-default styles.
 *
 * Adds `ani-gpa-style-minimal` or `ani-gpa-style-boxed` to the `<body>` class
 * list so the GPA stylesheet can scope its rules to the active style. For
 * `default` (or any unexpected value) no class is added, preserving the native
 * appearance.
 *
 * The class is only added on single product pages, where the native attributes
 * table (Additional Information tab) can appear. This keeps non-product pages
 * free of an unused class.
 *
 * @param string[] $classes The existing body classes.
 * @return string[] The filtered body classes.
 */
function ani_gpa_add_body_class( $classes ) {
	// Only relevant on single product pages (where the attributes table appears).
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return $classes;
	}

	if ( ! ani_gpa_table_style_is_custom() ) {
		return $classes;
	}

	$classes[] = 'ani-gpa-style-' . ani_gpa_get_table_style();
	return $classes;
}
add_filter( 'body_class', 'ani_gpa_add_body_class' );

/**
 * Enqueue the GPA frontend stylesheet for non-default styles.
 *
 * The handle `ani-group-product-attributes-styles` is registered by
 * `ani_gpa_register_frontend_assets()` (bootstrap.php) on `wp_enqueue_scripts`
 * at the default priority (10). This callback runs at priority 20 so the handle
 * is guaranteed to exist before `wp_enqueue_style()` is called.
 *
 * The stylesheet is enqueued only on single product pages and only when a
 * non-default style (`minimal` or `boxed`) is active. For `default` no GPA CSS
 * is enqueued (the feature-off guarantee).
 *
 * @return void
 */
function ani_gpa_enqueue_frontend_styles() {
	// Only relevant on single product pages (where the attributes table appears).
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	if ( ! ani_gpa_table_style_is_custom() ) {
		return;
	}

	wp_enqueue_style( 'ani-group-product-attributes-styles' );
}
add_action( 'wp_enqueue_scripts', 'ani_gpa_enqueue_frontend_styles', 20 );
