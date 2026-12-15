<?php
/**
 * EcoMate order-status flow for WooCommerce (v1.19.0).
 *
 * EcoMate has 16 order statuses. WooCommerce defaults already cover
 * six of them, so the theme registers only the missing ten and maps
 * the rest onto the Woo status with the same meaning (Boss decision
 * 2026-12-15):
 *
 *   EcoMate Pending            -> Woo processing (new order, COD)
 *   EcoMate Payment Pending    -> Woo pending    ("Payment pending")
 *   EcoMate Payment Verifying  -> Woo processing
 *   EcoMate Hold               -> Woo on-hold
 *   EcoMate Delivered          -> Woo completed  (shown "Delivered"
 *                                                 to customers)
 *   EcoMate Cancelled          -> Woo cancelled
 *   Recall, No Response, Confirmed, Packed, Packing Hold, Shipping,
 *   Partial, Return Pending, Returned, Damaged -> custom statuses
 *   registered here with the EcoMate slug, so EcoMate sync needs no
 *   translation for them.
 *
 * Conflict rule: if WooMate is active it owns the flow (its own
 * wmlt-* statuses), and if the EcoMate Companion plugin (or anything
 * else) has already registered these slugs, the theme registers
 * nothing. The companion can also claim the flow explicitly with
 * add_filter( 'eco_fashion_order_statuses_managed_externally',
 * '__return_true' ). If the companion is active but registers no
 * statuses yet, the theme registers them so the flow works today;
 * a future companion registering the same slugs will then be
 * detected and the theme steps aside automatically.
 *
 * Stock rule: WooCommerce only adjusts line-item stock on edit for
 * processing/completed/on-hold, and only reduces stock on entering
 * those statuses. Instead of bouncing an order through processing
 * on every edit (which would fire the processing customer email,
 * webhooks and order notes each time), the theme applies Woo's own
 * stock functions directly:
 *   - entering a stock-held custom status reduces stock
 *     (wc_maybe_reduce_stock_levels, idempotent);
 *   - adding/editing/deleting a line item while in a stock-held
 *     custom status adjusts stock by the quantity difference
 *     (wc_maybe_adjust_line_item_product_stock, the exact function
 *     Woo uses for processing orders; diff-based, so it can never
 *     double-adjust);
 *   - Returned first triggers Woo cancelled (which restores stock
 *     through Woo's own path) and only then lands on Returned, so
 *     stock, notes and hooks all behave exactly as a cancellation;
 *   - Damaged does not restore stock (damaged goods are not
 *     sellable again); Partial / Return Pending change nothing yet.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/** Custom statuses the theme registers: slug => label. */
function eco_fashion_custom_order_statuses() {
	return array(
		'recall'         => __( 'Recall', 'eco-fashion' ),
		'no-response'    => __( 'No Response', 'eco-fashion' ),
		'confirmed'      => __( 'Confirmed', 'eco-fashion' ),
		'packed'         => __( 'Packed', 'eco-fashion' ),
		'packing-hold'   => __( 'Packing Hold', 'eco-fashion' ),
		'shipping'       => __( 'Shipping', 'eco-fashion' ),
		'partial'        => __( 'Partial', 'eco-fashion' ),
		'return-pending' => __( 'Return Pending', 'eco-fashion' ),
		'returned'       => __( 'Returned', 'eco-fashion' ),
		'damaged'        => __( 'Damaged', 'eco-fashion' ),
	);
}

/**
 * Custom statuses where the order's stock stays deducted and line
 * items may still be edited with stock following the edit.
 * Returned/Damaged are terminal and excluded on purpose.
 */
function eco_fashion_stock_held_statuses() {
	return array( 'recall', 'no-response', 'confirmed', 'packed', 'packing-hold', 'shipping', 'partial', 'return-pending' );
}

/** Active plugin basenames, single site + network. */
function eco_fashion_active_plugins() {
	$plugins = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	return array_map( 'strtolower', $plugins );
}

/**
 * True when a plugin owns the order-status flow and the theme must
 * not register its own statuses.
 */
function eco_fashion_order_statuses_managed_externally() {
	if ( ! empty( $GLOBALS['eco_fashion_statuses_registered_by_theme'] ) ) {
		return false;
	}
	if ( isset( $GLOBALS['eco_fashion_statuses_external'] ) ) {
		return (bool) $GLOBALS['eco_fashion_statuses_external'];
	}
	$external = (bool) apply_filters( 'eco_fashion_order_statuses_managed_externally', false );
	if ( ! $external ) {
		foreach ( eco_fashion_active_plugins() as $plugin ) {
			// WooMate ships its own status flow (wmlt-* slugs);
			// registering ours beside it would duplicate labels.
			if ( false !== strpos( $plugin, 'woomate' ) || false !== strpos( $plugin, 'woo-mate' ) ) {
				$external = true;
				break;
			}
		}
	}
	if ( ! $external ) {
		// Companion (or any plugin) already registered our slugs:
		// it owns the flow, register nothing and avoid a split set.
		foreach ( array_keys( eco_fashion_custom_order_statuses() ) as $slug ) {
			if ( get_post_status_object( 'wc-' . $slug ) ) {
				$external = true;
				break;
			}
		}
	}
	// Cache only once init has run, so an early call cannot freeze a
	// "not registered yet" answer before plugins register theirs.
	if ( did_action( 'init' ) ) {
		$GLOBALS['eco_fashion_statuses_external'] = $external;
	}
	return $external;
}

/** Register the custom statuses (init, after plugins at priority 10). */
function eco_fashion_register_order_statuses() {
	if ( ! class_exists( 'WooCommerce' ) || eco_fashion_order_statuses_managed_externally() ) {
		return;
	}
	foreach ( eco_fashion_custom_order_statuses() as $slug => $label ) {
		register_post_status(
			'wc-' . $slug,
			array(
				'label'                     => $label,
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: order count. */
				'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'eco-fashion' ),
			)
		);
	}
	$GLOBALS['eco_fashion_statuses_registered_by_theme'] = true;
}
add_action( 'init', 'eco_fashion_register_order_statuses', 20 );

/**
 * Put every status in EcoMate flow order in the status list (admin
 * dropdown, filters, My Account, REST), rename Woo pending to its
 * EcoMate meaning, and keep any plugin statuses appended untouched.
 */
function eco_fashion_order_statuses_list( $statuses ) {
	if ( eco_fashion_order_statuses_managed_externally() ) {
		return $statuses;
	}
	$labels = array(
		'wc-pending'        => __( 'Payment pending', 'eco-fashion' ),
		'wc-processing'     => __( 'Processing', 'eco-fashion' ),
		'wc-on-hold'        => __( 'On hold', 'eco-fashion' ),
		'wc-recall'         => __( 'Recall', 'eco-fashion' ),
		'wc-no-response'    => __( 'No Response', 'eco-fashion' ),
		'wc-confirmed'      => __( 'Confirmed', 'eco-fashion' ),
		'wc-packed'         => __( 'Packed', 'eco-fashion' ),
		'wc-packing-hold'   => __( 'Packing Hold', 'eco-fashion' ),
		'wc-shipping'       => __( 'Shipping', 'eco-fashion' ),
		'wc-partial'        => __( 'Partial', 'eco-fashion' ),
		'wc-return-pending' => __( 'Return Pending', 'eco-fashion' ),
		'wc-returned'       => __( 'Returned', 'eco-fashion' ),
		'wc-damaged'        => __( 'Damaged', 'eco-fashion' ),
		'wc-completed'      => __( 'Completed', 'eco-fashion' ),
		'wc-cancelled'      => __( 'Cancelled', 'eco-fashion' ),
		'wc-refunded'       => __( 'Refunded', 'eco-fashion' ),
		'wc-failed'         => __( 'Failed', 'eco-fashion' ),
	);
	$ordered = array();
	foreach ( $labels as $key => $label ) {
		// Never overwrite a label a plugin already supplied.
		$ordered[ $key ] = $statuses[ $key ] ?? $label;
		if ( 'wc-pending' === $key && isset( $statuses[ $key ] ) && 'Pending payment' === $statuses[ $key ] ) {
			$ordered[ $key ] = $label;
		}
	}
	foreach ( $statuses as $key => $label ) {
		if ( ! isset( $ordered[ $key ] ) ) {
			$ordered[ $key ] = $label;
		}
	}
	return $ordered;
}
add_filter( 'wc_order_statuses', 'eco_fashion_order_statuses_list', 20 );

/** Bulk actions on the orders list (classic + HPOS screens). */
function eco_fashion_order_bulk_actions( $actions ) {
	if ( eco_fashion_order_statuses_managed_externally() ) {
		return $actions;
	}
	foreach ( eco_fashion_custom_order_statuses() as $slug => $label ) {
		/* translators: %s: order status label. */
		$actions[ 'mark_' . $slug ] = sprintf( __( 'Change status to %s', 'eco-fashion' ), $label );
	}
	return $actions;
}
add_filter( 'bulk_actions-edit-shop_order', 'eco_fashion_order_bulk_actions', 20 );
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'eco_fashion_order_bulk_actions', 20 );

function eco_fashion_handle_order_bulk_actions( $redirect, $action, $ids ) {
	if ( 0 !== strpos( (string) $action, 'mark_' ) || eco_fashion_order_statuses_managed_externally() ) {
		return $redirect;
	}
	$slug = substr( $action, 5 );
	if ( ! isset( eco_fashion_custom_order_statuses()[ $slug ] ) ) {
		return $redirect;
	}
	$changed = 0;
	foreach ( (array) $ids as $id ) {
		$order = wc_get_order( $id );
		if ( $order && ! $order->has_status( $slug ) ) {
			$order->update_status( $slug, __( 'Status changed by bulk action.', 'eco-fashion' ), true );
			$changed++;
		}
	}
	return add_query_arg( 'eco_status_changed', $changed, $redirect );
}
add_filter( 'handle_bulk_actions-edit-shop_order', 'eco_fashion_handle_order_bulk_actions', 20, 3 );
add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', 'eco_fashion_handle_order_bulk_actions', 20, 3 );

/**
 * Items stay editable while an order is being worked (processing +
 * stock-held custom statuses), like EcoMate. Stock follows the edit
 * through the adjust hooks below.
 */
function eco_fashion_order_is_editable( $editable, $order ) {
	if ( $order && $order->has_status( array_merge( array( 'processing' ), eco_fashion_stock_held_statuses() ) ) ) {
		return true;
	}
	return $editable;
}
add_filter( 'wc_order_is_editable', 'eco_fashion_order_is_editable', 20, 2 );

/** Stock-held custom statuses count in Woo reports. */
function eco_fashion_reports_order_statuses( $statuses ) {
	return array_values( array_unique( array_merge( (array) $statuses, eco_fashion_stock_held_statuses() ) ) );
}
add_filter( 'woocommerce_reports_order_statuses', 'eco_fashion_reports_order_statuses', 20 );

/** Recall / No Response are still awaiting the customer. */
function eco_fashion_pending_order_statuses( $statuses ) {
	return array_values( array_unique( array_merge( (array) $statuses, array( 'recall', 'no-response' ) ) ) );
}
add_filter( 'woocommerce_order_is_pending_statuses', 'eco_fashion_pending_order_statuses', 20 );
add_filter( 'woocommerce_valid_order_statuses_for_payment', 'eco_fashion_pending_order_statuses', 20 );

/**
 * Paid means money arrived, not a status name: a prepaid order stays
 * paid in Confirmed/Packed/Shipping, a COD order in the same
 * statuses is not paid until delivery. date_paid is the truth.
 */
function eco_fashion_order_is_paid( $is_paid, $order ) {
	if ( $order && $order->has_status( array_keys( eco_fashion_custom_order_statuses() ) ) ) {
		return (bool) $order->get_date_paid();
	}
	return $is_paid;
}
add_filter( 'woocommerce_order_is_paid', 'eco_fashion_order_is_paid', 20, 2 );

/**
 * Entering a stock-held custom status deducts stock exactly like
 * entering processing (idempotent: already-reduced orders no-op).
 */
function eco_fashion_reduce_stock_on_custom_status() {
	foreach ( eco_fashion_stock_held_statuses() as $slug ) {
		add_action( 'woocommerce_order_status_' . $slug, 'wc_maybe_reduce_stock_levels' );
	}
}
add_action( 'init', 'eco_fashion_reduce_stock_on_custom_status', 20 );

/**
 * Returned: trigger Woo cancelled first so stock is restored through
 * Woo's own cancellation path, then land on Returned. Skipped when
 * the order was already cancelled or stock was never deducted.
 */
function eco_fashion_returned_via_cancelled( $order_id, $from, $to, $order ) {
	static $running = false;
	if ( $running || 'returned' !== $to || in_array( $from, array( 'cancelled', 'returned' ), true ) || ! $order ) {
		return;
	}
	$stock_reduced = 'yes' === $order->get_meta( '_order_stock_reduced' );
	if ( ! $stock_reduced ) {
		foreach ( $order->get_items() as $item ) {
			if ( (float) $item->get_meta( '_reduced_stock' ) > 0 ) {
				$stock_reduced = true;
				break;
			}
		}
	}
	if ( ! $stock_reduced ) {
		return;
	}
	$running = true;
	$order->update_status( 'cancelled', __( 'Returned: cancelled first so stock is restored.', 'eco-fashion' ) );
	$order->update_status( 'returned', __( 'Returned: stock restored via cancellation.', 'eco-fashion' ) );
	$running = false;
}
add_action( 'woocommerce_order_status_changed', 'eco_fashion_returned_via_cancelled', 20, 4 );

/**
 * Refund is a payment event, Returned is a physical one — never let
 * one overwrite the other. WooCommerce moves a fully refunded order
 * to its native Refunded status, which would erase the physical
 * truth (Returned goods, Delivered, Cancelled, Damaged...). When the
 * order already sits in a physical/terminal EcoMate status, keep
 * that status and let the refund record + note carry the money side.
 * Orders still being worked (processing/confirmed/shipping...) keep
 * Woo's native Refunded behaviour, as standalone stores expect.
 * Returning false from this filter keeps the current status.
 */
function eco_fashion_refund_keeps_physical_status( $parent_status, $order_id ) {
	if ( eco_fashion_order_statuses_managed_externally() ) {
		return $parent_status;
	}
	$order = wc_get_order( $order_id );
	if ( $order && $order->has_status( array( 'returned', 'return-pending', 'partial', 'damaged', 'cancelled', 'completed' ) ) ) {
		return false;
	}
	return $parent_status;
}
add_filter( 'woocommerce_order_fully_refunded_status', 'eco_fashion_refund_keeps_physical_status', 20, 2 );

/**
 * Adjust stock when a line item is added/edited/deleted while the
 * order sits in a stock-held custom status. Uses Woo's own
 * diff-based adjuster, so a quantity change moves stock by exactly
 * the difference and a repeat call moves nothing.
 */
function eco_fashion_adjust_item_stock( $item, $quantity = null ) {
	static $running = false;
	if ( $running || ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return;
	}
	$order = $item->get_order();
	if ( ! $order || ! $order->has_status( eco_fashion_stock_held_statuses() ) ) {
		return;
	}
	if ( ! function_exists( 'wc_maybe_adjust_line_item_product_stock' ) ) {
		if ( ! defined( 'WC_ABSPATH' ) ) {
			return;
		}
		require_once WC_ABSPATH . 'includes/admin/wc-admin-functions.php';
	}
	$running = true;
	$changed = null === $quantity
		? wc_maybe_adjust_line_item_product_stock( $item )
		: wc_maybe_adjust_line_item_product_stock( $item, $quantity );
	$running = false;
	if ( is_array( $changed ) && isset( $changed['from'], $changed['to'] ) ) {
		$order->add_order_note(
			sprintf(
				/* translators: 1: item name, 2: stock before, 3: stock after. */
				__( 'Adjusted stock: %1$s (%2$s → %3$s)', 'eco-fashion' ),
				$item->get_name(),
				$changed['from'],
				$changed['to']
			)
		);
	}
}

add_action(
	'woocommerce_new_order_item',
	function ( $item_id, $item ) {
		eco_fashion_adjust_item_stock( $item );
	},
	20,
	2
);
add_action(
	'woocommerce_update_order_item',
	function ( $item_id, $item = null ) {
		if ( ! $item && class_exists( 'WC_Order_Factory' ) ) {
			$item = WC_Order_Factory::get_order_item( $item_id );
		}
		eco_fashion_adjust_item_stock( $item );
	},
	20,
	2
);
add_action(
	'woocommerce_before_delete_order_item',
	function ( $item_id ) {
		$item = class_exists( 'WC_Order_Factory' ) ? WC_Order_Factory::get_order_item( $item_id ) : null;
		eco_fashion_adjust_item_stock( $item, 0 );
	},
	20
);

/** Status pill colours on the wp-admin orders list. */
function eco_fashion_order_status_admin_css() {
	if ( eco_fashion_order_statuses_managed_externally() || ! function_exists( 'get_current_screen' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders', 'shop_order' ), true ) ) {
		return;
	}
	$colours = array(
		'recall'         => array( '#fef3c7', '#92400e' ),
		'no-response'    => array( '#ffedd5', '#9a3412' ),
		'confirmed'      => array( '#dbeafe', '#1e40af' ),
		'packed'         => array( '#e0e7ff', '#3730a3' ),
		'packing-hold'   => array( '#fef3c7', '#92400e' ),
		'shipping'       => array( '#f3e8ff', '#6b21a8' ),
		'partial'        => array( '#ccfbf1', '#115e59' ),
		'return-pending' => array( '#ffedd5', '#9a3412' ),
		'returned'       => array( '#e5e7eb', '#374151' ),
		'damaged'        => array( '#fee2e2', '#991b1b' ),
	);
	$css = '';
	foreach ( $colours as $slug => $pair ) {
		$css .= '.order-status.status-' . $slug . '{background:' . $pair[0] . ';color:' . $pair[1] . '}';
	}
	wp_register_style( 'eco-fashion-order-statuses', false, array(), ECO_FASHION_VERSION );
	wp_enqueue_style( 'eco-fashion-order-statuses' );
	wp_add_inline_style( 'eco-fashion-order-statuses', $css );
}
add_action( 'admin_enqueue_scripts', 'eco_fashion_order_status_admin_css' );
