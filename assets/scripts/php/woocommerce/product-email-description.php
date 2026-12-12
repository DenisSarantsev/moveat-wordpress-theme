<?php
/*
	Описание товара для письма об оплате.

	Менеджер заполняет в карточке товара ACF-поле «Описание для письма об оплате»
	(acf/global-fields.php, группа «Поля товара»). Краткое описание товара
	занято витриной, поэтому поле отдельное.

	В письмо (woocommerce/emails/customer-completed-order.php) текст попадает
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

/*
	Описание из карточки товара.

	Читаем мету напрямую, а не через get_field(): если ACF отключат, письма
	продолжат работать. У вариаций берём родительский товар — поле висит на нём.
*/
function moveat_product_email_description( $product_id ) {
	$product_id = (int) $product_id;
	if ( ! $product_id ) {
		return '';
	}

	return trim( (string) get_post_meta( $product_id, MOVEAT_EMAIL_DESC_PRODUCT_META, true ) );
}

/*
	Снимает описание товара в позицию заказа, если его там ещё нет.

	Пустое описание тоже сохраняем (пустой строкой): так позиция помечена как
	«снято», и описание, добавленное в товар позже, в неё уже не попадёт.
	Сохранение — на вызывающем. Возвращает true, если мета изменилась.
*/
function moveat_snapshot_item_email_description( $item ) {
	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return false;
	}

	if ( $item->meta_exists( MOVEAT_EMAIL_DESC_ITEM_META ) ) {
		return false;
	}

	$item->update_meta_data( MOVEAT_EMAIL_DESC_ITEM_META, moveat_product_email_description( $item->get_product_id() ) );

	return true;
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
	Polylang: описание не копируется в перевод товара и не синхронизируется
	между языками — иначе в украинское письмо попадёт русский текст.
	В '_product_email_description' ACF хранит ключ поля.
*/
function moveat_exclude_email_description_from_pll( $metas ) {
	return array_diff( (array) $metas, array( MOVEAT_EMAIL_DESC_PRODUCT_META, '_' . MOVEAT_EMAIL_DESC_PRODUCT_META ) );
}
add_filter( 'pllwc_copy_post_metas', 'moveat_exclude_email_description_from_pll', 20 );
add_filter( 'pll_copy_post_metas', 'moveat_exclude_email_description_from_pll', 20 );
