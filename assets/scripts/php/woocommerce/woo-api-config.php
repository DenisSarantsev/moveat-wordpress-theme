<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {

	// Страницы «Спасибо» и «Ошибка оплаты» — на текущем языке, плюс slug'и всех
	// языковых версий, чтобы JS узнавал эти страницы (order-hooks.php).
	$has_page_helpers = function_exists( 'moveat_localized_page_url' );
	$page_slugs       = static function ( $slug ) use ( $has_page_helpers ) {
		if ( ! $has_page_helpers ) {
			return array( $slug );
		}
		$slugs = array_map(
			static function ( $id ) {
				return (string) get_post_field( 'post_name', $id );
			},
			moveat_page_translation_ids( $slug )
		);
		return array_values( array_unique( array_filter( array_merge( array( $slug ), $slugs ) ) ) );
	};
	$lang = $has_page_helpers ? moveat_payment_pages_lang() : '';

	wp_localize_script(
		'moveat-main',
		'MOVEAT_WOO_API_CONFIG',
		[
			// Адрес сайта без языкового префикса: REST API живёт только на /wp-json/,
			// а home_url() на украинских страницах Polylang превращает в /uk →
			// запросы уходили на /uk/wp-json/... и получали 404.
			'baseUrl'       => untrailingslashit( (string) get_option( 'home' ) ),
			// Страница оплаты /order-pay/ на языке текущей страницы (нет перевода — русская).
			'orderPayUrl'   => $has_page_helpers ? moveat_localized_page_url( 'order-pay', $lang ) : home_url( '/order-pay/' ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'storeApiNonce' => wp_create_nonce( 'wc_store_api' ),
			'cartUrl'       => get_permalink( 700 ) ?: ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ) ),
			'thankYouUrl'     => $has_page_helpers ? moveat_localized_page_url( MOVEAT_THANKYOU_PAGE_SLUG, $lang ) : home_url( '/stranicza-spasibo/' ),
			'payProblemUrl'   => $has_page_helpers ? moveat_localized_page_url( MOVEAT_PAY_PROBLEM_PAGE_SLUG, $lang ) : home_url( '/pay-problem/' ),
			'thankYouSlugs'   => $page_slugs( 'stranicza-spasibo' ),
			'payProblemSlugs' => $page_slugs( 'pay-problem' ),
		]
	);

	// Передаём данные заказа на страницу /order-pay/ для использования в JS
	$order_id  = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
	$order_key = isset( $_GET['order_key'] ) ? sanitize_text_field( $_GET['order_key'] ) : '';

	if ( $order_id && $order_key ) {
		$order = wc_get_order( $order_id );
		if ( $order && $order->key_is_valid( $order_key ) ) {
			wp_localize_script(
				'moveat-main',
				'MOVEAT_ORDER_DATA',
				[
					'billing' => [
						'first_name' => $order->get_billing_first_name(),
						'last_name'  => $order->get_billing_last_name(),
						'email'      => $order->get_billing_email(),
						'phone'      => $order->get_billing_phone(),
						'address_1'  => $order->get_billing_address_1() ?: '—',
						'city'       => $order->get_billing_city() ?: '—',
						'postcode'   => $order->get_billing_postcode() ?: '00000',
						'country'    => $order->get_billing_country() ?: 'UA',
					],
				]
			);
		}
	}
}, 30 );

