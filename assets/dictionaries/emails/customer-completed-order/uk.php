<?php
/**
 * Український словник листа клієнту «Замовлення виконано».
 *
 * Модуль: assets/scripts/php/woocommerce/emails/email-language.php
 * Вёрстка: woocommerce/emails/customer-completed-order.php
 */

return [
	'strings' => [
		// Тема письма. {order_number} — номер заказа
		'subject'          => 'Ваше замовлення #{order_number} виконано',

		'heading'          => 'Замовлення виконано',
		'order_number'     => 'Номер замовлення:',
		'intro'            => 'Ваше замовлення у Школі здорового харчування Максима Погорілого позначене у нас як «виконане».',

		'messengers_intro' => 'Для зручності перейдімо в чат одного з месенджерів:',
		'messengers_note'  => 'Обирайте зручний для вас месенджер для спілкування. Напишіть у першому повідомленні ваші прізвище та ім’я, а також email.',

		'downloads_title'  => 'Ваші файли для завантаження',

		'qty_unit'         => 'шт',
		'subtotal'         => 'Сума:',
		'discount'         => 'Знижка:',
		'total'            => 'До сплати:',

		// Кнопка под товаром — текст по умолчанию, если в товаре не задан свой
		// («Текст кнопки в письме об оплате»; см. product-email-description.php)
		'item_link'        => 'Перейти до матеріалів',

		'phone'            => 'Телефон:',
		'email'            => 'Email:',

		'contact_before'   => 'Маєте запитання або виникли проблеми з оплатою замовлення? Пишіть нам на пошту',
		'contact_after'    => 'або в месенджери.',

		// Ссылка на публичную оферту (над подписью)
		'offer_link'       => 'Публічний договір (оферта)↗️',
		'offer_url'        => 'https://moveat.expert/uk/publichnij-dogovir-oferta-na-zamovlennya-kupivlyu-prodazh-i-dostavku-tovariv/',

		// Подпись — ссылка на юридическую информацию (украинская версия страницы)
		'footer'           => 'Moveat Expert↗️',
		'legal_url'        => 'https://moveat.expert/uk/yuridichna-adresa/',
	],

	// Ссылки на мессенджеры в письме
	'messengers' => [
		'telegram' => 'https://t.me/MoveatExpertUaBot',
	],
];
