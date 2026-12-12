<?php
/*
	Словари для JS темы.

	Тексты, которые скрипты пишут на страницу сами (уведомления, кнопки,
	пересчитанная корзина), лежат в assets/dictionaries/scripts/<модуль>/<язык>.php.
	Здесь они собираются на языке страницы в один объект window.MOVEAT_I18N:

		{ cart: { added: '…' }, 'order-pay': { … }, … }

	Читают его через assets/scripts/js/modules/i18n.js: t( 'cart', 'added' ).
	Объект привязан к woo.bundle.js (moveat-main) — он есть на каждой странице,
	поэтому им пользуется и отдельный product-page.js.
*/

defined( 'ABSPATH' ) || exit;

/** Модули с JS-словарями — папки в assets/dictionaries/scripts. */
function moveat_script_dictionary_sections() {
	return array( 'cart', 'checkout', 'order-pay', 'donations', 'product-page' );
}

/** Строки всех JS-словарей на языке страницы. */
function moveat_script_dictionaries() {
	$result = array();

	foreach ( moveat_script_dictionary_sections() as $section ) {
		$dictionary         = moveat_dictionary( 'scripts/' . $section );
		$result[ $section ] = isset( $dictionary['strings'] ) ? (array) $dictionary['strings'] : array();
	}

	return $result;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_localize_script( 'moveat-main', 'MOVEAT_I18N', moveat_script_dictionaries() );
	},
	30
);
