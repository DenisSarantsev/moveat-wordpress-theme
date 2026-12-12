<?php
/*
	Очистка корзины после успешной оплаты.

	Корзина живёт в сессии WooCommerce (таблица woocommerce_sessions, ключ — из
	cookie покупателя), а у авторизованных ещё и в user meta «постоянной корзины».
	Оплата подтверждается в разных запросах:
	- вебхук mono / PayPal / оплаты частями и cron-сверка — без cookie покупателя;
	- возврат покупателя на страницу «Спасибо» — с его cookie.

	Поэтому:
	1. При создании заказа (api/create-order.php) запоминаем ключ сессии покупателя.
	2. Когда заказ оплачен — очищаем корзину этой сессии, в каком бы запросе это ни
	   случилось (покупатель может и не вернуться на сайт).
	3. На странице «Спасибо» с оплаченным заказом очищаем корзину текущего
	   посетителя — для заказов, созданных до выкладки (без ключа сессии).

	Донаты в корзину не попадают (create-donation-order.php), их не трогаем.
	Бесплатные заказы корзину чистят сами (free-order.php).
*/

defined( 'ABSPATH' ) || exit;

// Ключ сессии WooCommerce покупателя, из которой оформлен заказ.
define( 'MOVEAT_CART_SESSION_META', '_moveat_cart_session' );
// Корзина по заказу уже очищена — второй раз не трогаем.
define( 'MOVEAT_CART_CLEARED_META', '_moveat_cart_cleared' );

/*
	Запоминает ключ сессии покупателя в заказе. Вызывается из create-order.php
	в REST-запросе покупателя (cookie приходят вместе с ним). Сохранение — на вызывающем.
*/
function moveat_remember_cart_session( $order ) {
	if ( ! $order || ! is_a( $order, 'WC_Order' ) || ! function_exists( 'WC' ) ) {
		return;
	}

	try {
		// В REST корзина и сессия сами не поднимаются.
		if ( ! WC()->session && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! WC()->session || ! WC()->session->has_session() ) {
			return;
		}

		$customer_id = (string) WC()->session->get_customer_id();
		if ( '' !== $customer_id ) {
			$order->update_meta_data( MOVEAT_CART_SESSION_META, $customer_id );
		}
	} catch ( \Throwable $e ) {
		error_log( '[moveat clear-cart] remember session error: ' . $e->getMessage() );
	}
}

/*
	Очищает корзину покупателя по оплаченному заказу. Срабатывает один раз на заказ.
*/
function moveat_clear_cart_for_paid_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || 'yes' === $order->get_meta( MOVEAT_CART_CLEARED_META ) ) {
		return;
	}

	$session_key = (string) $order->get_meta( MOVEAT_CART_SESSION_META );
	if ( '' === $session_key ) {
		return; // заказ не из корзины (донат, админка) или создан до выкладки
	}

	try {
		$current = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get_customer_id() : '';

		if ( $current === $session_key && WC()->cart ) {
			// Это запрос самого покупателя — чистим корзину штатно (сессия сохранится в конце запроса).
			WC()->cart->empty_cart();
		} else {
			// Запрос без покупателя (вебхук, cron): удаляем его сохранённую сессию.
			// При следующем заходе WooCommerce начнёт её с пустой корзиной.
			$handler = ( WC()->session instanceof WC_Session_Handler ) ? WC()->session : new WC_Session_Handler();
			$handler->delete_session( $session_key );
		}

		// Авторизованному покупателю WooCommerce восстанавливает корзину из user meta.
		$user_id = (int) $order->get_customer_id();
		if ( $user_id ) {
			delete_user_meta( $user_id, '_woocommerce_persistent_cart_' . get_current_blog_id() );
		}

		$order->update_meta_data( MOVEAT_CART_CLEARED_META, 'yes' );
		$order->save_meta_data();
	} catch ( \Throwable $e ) {
		error_log( '[moveat clear-cart] clear error for order #' . $order_id . ': ' . $e->getMessage() );
	}
}

// Все шлюзы (mono, PayPal, оплата частями, cron-сверка) проводят оплату через payment_complete().
add_action( 'woocommerce_payment_complete', 'moveat_clear_cart_for_paid_order', 20 );
// Страховка: статус «оплачен» выставлен иначе (вручную в админке и т. п.).
add_action( 'woocommerce_order_status_processing', 'moveat_clear_cart_for_paid_order', 20 );
add_action( 'woocommerce_order_status_completed', 'moveat_clear_cart_for_paid_order', 20 );

/*
	Страница «Спасибо» (обе языковые версии — по шаблону) с оплаченным заказом:
	очищаем корзину текущего посетителя.
*/
add_action( 'template_redirect', function () {
	if ( is_admin() || ! function_exists( 'is_page_template' ) || ! is_page_template( 'templates/thank-you.php' ) ) {
		return;
	}

	if ( ! function_exists( 'moveat_get_thankyou_order_from_request' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	$order = moveat_get_thankyou_order_from_request();
	if ( ! $order || ( function_exists( 'moveat_is_donation_order' ) && moveat_is_donation_order( $order ) ) ) {
		return;
	}

	if ( ! $order->is_paid() && ! $order->has_status( array( 'processing', 'completed' ) ) ) {
		return;
	}

	// Корзину по этому заказу уже чистили — повторное открытие ссылки (например,
	// из письма) не должно стирать новую корзину покупателя.
	if ( 'yes' === $order->get_meta( MOVEAT_CART_CLEARED_META ) ) {
		return;
	}

	if ( '' !== (string) $order->get_meta( MOVEAT_CART_SESSION_META ) ) {
		moveat_clear_cart_for_paid_order( $order->get_id() );
		return;
	}

	// Заказ создан до выкладки — ключа сессии нет, чистим корзину текущего посетителя.
	WC()->cart->empty_cart();
	$order->update_meta_data( MOVEAT_CART_CLEARED_META, 'yes' );
	$order->save_meta_data();
}, 20 );
