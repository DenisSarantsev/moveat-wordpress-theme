<?php
/*
	Описание товара и кнопка со ссылкой для письма об оплате.

	Менеджер заполняет в карточке товара ACF-поля «Описание для письма об оплате»,
	«Ссылка для письма об оплате» и «Текст кнопки в письме об оплате»
	(acf/global-fields.php, группа «Поля товара»). Краткое описание товара
	занято витриной, поэтому поля отдельные.

	В письмо (woocommerce/emails/customer-completed-order.php) текст и ссылка попадают
	не из товара, а из копии в позиции заказа. Копию снимаем при создании
	позиции, а у заказов, оформленных до выкладки, — перед письмом об оплате.
	Сохранённую копию не перезаписываем, поэтому правка карточки товара
	не меняет уже оформленные заказы и повторно отправленные письма.

	У каждой языковой версии товара (Polylang) своё описание: в заказ попадает
	товар на языке заказа, а значит, и описание на языке письма.
*/

defined( 'ABSPATH' ) || exit;

// Мета товара, которую пишет ACF-поле.
define( 'MOVEAT_EMAIL_DESC_PRODUCT_META', 'product_email_description' );
// Копия описания в позиции заказа. «_» в начале — WooCommerce не показывает её покупателю.
define( 'MOVEAT_EMAIL_DESC_ITEM_META', '_moveat_paid_email_desc' );

// Кнопка со ссылкой: мета товара (ACF) и её копии в позиции заказа.
define( 'MOVEAT_EMAIL_LINK_PRODUCT_META', 'product_email_link' );
define( 'MOVEAT_EMAIL_LINK_LABEL_PRODUCT_META', 'product_email_link_label' );
define( 'MOVEAT_EMAIL_LINK_ITEM_META', '_moveat_paid_email_link' );
define( 'MOVEAT_EMAIL_LINK_LABEL_ITEM_META', '_moveat_paid_email_link_label' );

/*
	Что снимаем из товара в позицию заказа: мета товара => мета позиции.
*/
function moveat_email_snapshot_metas() {
	return array(
		MOVEAT_EMAIL_DESC_PRODUCT_META       => MOVEAT_EMAIL_DESC_ITEM_META,
		MOVEAT_EMAIL_LINK_PRODUCT_META       => MOVEAT_EMAIL_LINK_ITEM_META,
		MOVEAT_EMAIL_LINK_LABEL_PRODUCT_META => MOVEAT_EMAIL_LINK_LABEL_ITEM_META,
	);
}

/*
	Описание из карточки товара.

	Читаем мету напрямую, а не через get_field(): если ACF отключат, письма
	продолжат работать. У вариаций берём родительский товар — поле висит на нём.
*/
function moveat_product_email_meta( $product_id, $meta_key ) {
	$product_id = (int) $product_id;
	if ( ! $product_id ) {
		return '';
	}

	return trim( (string) get_post_meta( $product_id, $meta_key, true ) );
}

function moveat_product_email_description( $product_id ) {
	return moveat_product_email_meta( $product_id, MOVEAT_EMAIL_DESC_PRODUCT_META );
}

/*
	Снимает описание и ссылку товара в позицию заказа — каждое поле, если его
	там ещё нет (у заказов, оформленных до появления ссылки, описание уже снято,
	а ссылка — нет).

	Пустые значения тоже сохраняем (пустой строкой): так позиция помечена как
	«снято», и то, что добавят в товар позже, в неё уже не попадёт.
	Сохранение — на вызывающем. Возвращает true, если мета изменилась.
*/
function moveat_snapshot_item_email_description( $item ) {
	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return false;
	}

	$changed = false;

	foreach ( moveat_email_snapshot_metas() as $product_meta => $item_meta ) {
		if ( $item->meta_exists( $item_meta ) ) {
			continue;
		}

		$item->update_meta_data( $item_meta, moveat_product_email_meta( $item->get_product_id(), $product_meta ) );
		$changed = true;
	}

	return $changed;
}

/*
	Описание позиции для письма. Только из заказа — к товару не обращаемся.
*/
function moveat_order_item_email_description( $item ) {
	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return '';
	}

	return trim( (string) $item->get_meta( MOVEAT_EMAIL_DESC_ITEM_META, true ) );
}

/*
	Кнопка позиции для письма: array( 'url' => …, 'label' => … ).
	Только из заказа. Нет ссылки (или она не http/https) — пустой url.
	Пустой label — шаблон подставит стандартный текст из словаря письма.
*/
function moveat_order_item_email_link( $item ) {
	$link = array(
		'url'   => '',
		'label' => '',
	);

	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return $link;
	}

	$url = esc_url_raw( trim( (string) $item->get_meta( MOVEAT_EMAIL_LINK_ITEM_META, true ) ), array( 'http', 'https' ) );
	if ( '' === $url ) {
		return $link;
	}

	$link['url']   = $url;
	$link['label'] = trim( (string) $item->get_meta( MOVEAT_EMAIL_LINK_LABEL_ITEM_META, true ) );

	return $link;
}

/*
	Снимок при создании позиции: заказы с сайта (REST, api/create-order.php)
	и созданные вручную в админке. Хук срабатывает после того, как WooCommerce
	уже сохранил мету позиции, поэтому сохраняем её сами.
*/
add_action(
	'woocommerce_new_order_item',
	function ( $item_id, $item ) {
		if ( moveat_snapshot_item_email_description( $item ) ) {
			$item->save_meta_data();
		}
	},
	10,
	2
);

/*
	Страховка перед письмом об оплате: заказ оформлен до выкладки, а оплачен
	после. Приоритет 5 — раньше, чем WooCommerce ставит письма в очередь (10).
*/
function moveat_snapshot_order_email_descriptions( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	foreach ( $order->get_items() as $item ) {
		if ( moveat_snapshot_item_email_description( $item ) ) {
			$item->save_meta_data();
		}
	}
}
add_action( 'woocommerce_order_status_processing', 'moveat_snapshot_order_email_descriptions', 5 );
add_action( 'woocommerce_order_status_completed', 'moveat_snapshot_order_email_descriptions', 5 );

/*
	Polylang: описание и ссылка не копируются в перевод товара и не
	синхронизируются между языками — иначе в украинское письмо попадёт русский
	текст или русская страница. В '_<имя поля>' ACF хранит ключ поля.
*/
function moveat_exclude_email_description_from_pll( $metas ) {
	$exclude = array();
	foreach ( array_keys( moveat_email_snapshot_metas() ) as $product_meta ) {
		$exclude[] = $product_meta;
		$exclude[] = '_' . $product_meta;
	}

	return array_values( array_diff( (array) $metas, $exclude ) );
}
add_filter( 'pllwc_copy_post_metas', 'moveat_exclude_email_description_from_pll', 20 );
add_filter( 'pll_copy_post_metas', 'moveat_exclude_email_description_from_pll', 20 );
