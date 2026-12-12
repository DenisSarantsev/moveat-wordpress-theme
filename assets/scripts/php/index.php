<?php
// Регистрирует ACF-поля и их настройки для темы.
require_once __DIR__ . '/acf/global-fields.php';
// Группа «Рубрики — текст кнопок» на странице глобальных настроек + хелперы подписи кнопок.
require_once __DIR__ . '/acf/category-buttons.php';
// Исключения из поисковой выдачи (блок на странице настроек + фильтр pre_get_posts).
require_once __DIR__ . '/search/search-exclusions.php';
// Хелперы тем отзывов и динамические чекбоксы ACF (словарь → отзывы).
require_once __DIR__ . '/reviews/reviews-topic-helpers.php';
require_once __DIR__ . '/reviews/acf-review-topics-choices.php';
// Подключает регистрацию и настройки типа записей "articles".
require_once __DIR__ . '/articles/post-type.php';
// Тип записей «Баннеры».
require_once __DIR__ . '/banners/post-type.php';
// Шорткоды баннеров (шаблоны в templates/banners).
require_once __DIR__ . '/banners/shortcodes.php';
// Словари переводов (assets/dictionaries) и определение текущего языка.
require_once __DIR__ . '/main/dictionaries.php';
// Словари для JS темы: window.MOVEAT_I18N на языке страницы.
require_once __DIR__ . '/main/script-dictionaries.php';
// SVG-иконки: moveat_icon( 'instagram' ) вместо шрифтов иконок с CDN.
require_once __DIR__ . '/main/icons.php';
// Меньше блокирующих запросов в <head>: без стилей WooCommerce и jquery-migrate, стили плагинов — асинхронно.
require_once __DIR__ . '/main/render-blocking.php';
// Регистрирует меню и настройки навигации темы.
require_once __DIR__ . '/main/menu.php';
// Подключает поддержку и вывод логотипа сайта.
require_once __DIR__ . '/main/logo.php';
// Включает режим технического обслуживания и исключения.
require_once __DIR__ . '/main/maintenance-mode.php';
// Редиректы со старых (удалённых) URL на актуальные страницы.
// Хук с приоритетом 1 — срабатывает раньше правил 410 ниже.
require_once __DIR__ . '/main/redirects.php';
// Правила для показа 410 ошибки
require_once __DIR__ . '/main/410-rules.php';
// Google AdSense и Google Analytics 4.
require_once __DIR__ . '/google-scripts/setup.php';
// Мета-теги подтверждения прав на сайт (Impact / iHerb).
require_once __DIR__ . '/main/site-verification.php';
// Виджет чат-бота Pulse.
require_once __DIR__ . '/chat/pulse-livechat.php';
// Письмо с результатами опросника (к WooCommerce не привязано — подключаем безусловно).
require_once __DIR__ . '/questionnaire/results-email.php';

// -------------- Tallanto CRM
// Общий клиент Tallanto (подпись/отправка/лог) — переиспользуется любыми синхронизациями.
require_once __DIR__ . '/tallanto/client.php';
// Передача результатов опросника в CRM (к WooCommerce не привязана).
require_once __DIR__ . '/tallanto/questionnaire-sync.php';

// -------------- WooCommerce modules
// Передает конфиг Woo Store API на фронтенд (baseUrl и nonce).
require_once __DIR__ . '/woocommerce/woo-api-config.php';
if ( class_exists( 'WooCommerce' ) ) {
	// Подключает кастомизацию карточек и шаблонов WooCommerce.
	require_once __DIR__ . '/woocommerce/product-card/setup.php';
	// Свои картинки у каждой языковой версии товара (отключает синхронизацию фото в Polylang for WooCommerce).
	require_once __DIR__ . '/woocommerce/product-images-per-language.php';
	// Способ оплаты: читаемая подпись с иконкой в админке, колонка, фильтр, письма.
	require_once __DIR__ . '/woocommerce/payment-method-display.php';
	// Оплата частями monobank (плагин CatCode): курс, сроки, лимиты, подтверждение выдачи, таймаут.
	require_once __DIR__ . '/woocommerce/parts-payment/index.php';
	// Подключает серверный API-слой WooCommerce и маршруты.
	require_once __DIR__ . '/woocommerce/api/setup.php';
	// Хуки для управления статусами заказов и редиректами после оплаты.
	require_once __DIR__ . '/woocommerce/order-hooks.php';
	// Очистка корзины покупателя после успешной оплаты (в т. ч. из вебхука, без покупателя).
	require_once __DIR__ . '/woocommerce/clear-cart-after-payment.php';
	// Заказы с нулевой суммой — проводятся без оплаты.
	require_once __DIR__ . '/woocommerce/free-order.php';
	// Cron-сверка статусов mono (страховка на случай недоставленного вебхука).
	require_once __DIR__ . '/woocommerce/mono-status-reconcile.php';
	// Обновление публичного ключа mono, если подпись вебхука не сошлась (плагин кэширует ключ навсегда).
	require_once __DIR__ . '/woocommerce/mono-webhook-pubkey.php';
	// Журнал попыток оплаты и кодов отказов mono/PayPal (assets/logs/payments.log).
	require_once __DIR__ . '/payment-logs/index.php';
	// Создание заказа
	require_once __DIR__ . '/woocommerce/api/create-order.php';
	// Минимальная сумма доната (единый источник для API и шаблона)
	require_once __DIR__ . '/woocommerce/donations-config.php';
	// Создание заказа доната
	require_once __DIR__ . '/woocommerce/api/create-donation-order.php';
	// Оплата заказа
	require_once __DIR__ . '/woocommerce/api/pay-order.php';
	// Язык писем клиенту по заказу + темы стандартных писем WooCommerce из словарей.
	require_once __DIR__ . '/woocommerce/emails/email-language.php';
	// Напоминание об оплате (пользователю и менеджерам)
	require_once __DIR__ . '/woocommerce/emails/reminders.php';
	// Описание товара для письма об оплате: копия в позиции заказа на момент покупки.
	require_once __DIR__ . '/woocommerce/product-email-description.php';
	// Сообщение о выполненном заказе админу
	require_once __DIR__ . '/woocommerce/emails/completed-order.php';
	// Подтверждение доната донатору
	require_once __DIR__ . '/woocommerce/emails/donation-completed-order.php';
	// Синхронизация заказов/клиентов с Tallanto CRM.
	require_once __DIR__ . '/tallanto/woocommerce-sync.php';
}