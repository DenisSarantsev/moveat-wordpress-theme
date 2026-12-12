<?php
/**
 * Mono: обновление публичного ключа для проверки подписи вебхука.
 *
 * Плагин monopay один раз скачивает публичный ключ mono (GET /api/merchant/pubkey),
 * кладёт его в файл plata_settings.json (путь относительный — корень WordPress)
 * и больше никогда не обновляет. Mono периодически меняет ключ — после этого
 * каждая подпись X-Sign считается неверной, плагин молча выбрасывает вебхук,
 * а заказ остаётся pending и уходит в failed (см. payments.log: signature=invalid
 * с 27.11.2026).
 *
 * Документация mono прямо говорит: ключ можно кэшировать, но если подпись не
 * сошлась — запросить ключ заново. Плагин этого не делает, поэтому делаем мы:
 * до обработчика плагина (приоритет 5 против 10) проверяем подпись, и если она
 * не сошлась — скачиваем актуальный ключ и перезаписываем кэш плагина. Дальше
 * плагин в том же запросе проверяет подпись уже новым ключом.
 *
 * Плагин не правим — его обновление стёрло бы правку.
 */

namespace Moveat\Woo\Mono;

defined( 'ABSPATH' ) || exit;

const PUBKEY_URL             = 'https://api.monobank.ua/api/merchant/pubkey';
// Файл кэша ключа у плагина (private $settings_file_path в WC_Gateway_Mono).
const PUBKEY_CACHE_FILE      = 'plata_settings.json';
// Не чаще одного запроса ключа за этот интервал — чтобы поддельные запросы
// с мусорной подписью не превращались в поток обращений к API mono.
const PUBKEY_REFRESH_LOCK    = 'moveat_mono_pubkey_refresh_lock';
const PUBKEY_REFRESH_TIMEOUT = 60;

add_action( 'woocommerce_api_mono_gateway', __NAMESPACE__ . '\\refresh_pubkey_if_signature_fails', 5 );

function refresh_pubkey_if_signature_fails() {
	$raw    = (string) file_get_contents( 'php://input' );
	$x_sign = isset( $_SERVER['HTTP_X_SIGN'] ) ? (string) wp_unslash( $_SERVER['HTTP_X_SIGN'] ) : '';
	if ( '' === $raw || '' === $x_sign ) {
		return;
	}

	$gateway = get_mono_gateway();
	if ( ! $gateway ) {
		return;
	}

	$cached_key = get_cached_pubkey( $gateway );
	if ( '' !== $cached_key && verify_signature( $raw, $x_sign, $cached_key ) ) {
		return; // ключ актуален — дальше работает плагин
	}

	if ( get_transient( PUBKEY_REFRESH_LOCK ) ) {
		return;
	}
	set_transient( PUBKEY_REFRESH_LOCK, 1, PUBKEY_REFRESH_TIMEOUT );

	$fresh_key = fetch_pubkey();
	if ( '' === $fresh_key || $fresh_key === $cached_key ) {
		// Ключ не изменился — подпись неверна по другой причине (чужой запрос и т. п.).
		return;
	}

	// Ключ пришёл из API mono по нашему токену — ему доверяем, даже если этот
	// конкретный запрос окажется поддельным.
	$gateway->write_settings_to_file( PUBKEY_CACHE_FILE, array( 'key' => $fresh_key ) );

	log_pubkey_event( array(
		'pubkey'    => 'refreshed',
		'signature' => verify_signature( $raw, $x_sign, $fresh_key ) ? 'valid' : 'invalid',
	) );
}

function get_mono_gateway() {
	if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
		return null;
	}

	$gateways = WC()->payment_gateways()->payment_gateways();
	$gateway  = $gateways[ CONFIG['gateway_id'] ] ?? null;

	if ( ! $gateway || ! is_callable( array( $gateway, 'read_settings_from_file' ) ) || ! is_callable( array( $gateway, 'write_settings_to_file' ) ) ) {
		return null;
	}

	return $gateway;
}

function get_cached_pubkey( $gateway ) {
	$data = $gateway->read_settings_from_file( PUBKEY_CACHE_FILE );

	return is_array( $data ) && ! empty( $data['key'] ) ? (string) $data['key'] : '';
}

/**
 * Проверка X-Sign: ECDSA SHA-256, ключ — base64 от PEM (как в плагине).
 */
function verify_signature( $data, $x_sign_b64, $pubkey_b64 ) {
	$signature = base64_decode( $x_sign_b64, true );
	$pem       = base64_decode( $pubkey_b64, true );
	if ( false === $signature || false === $pem ) {
		return false;
	}

	$public_key = openssl_pkey_get_public( $pem );
	if ( false === $public_key ) {
		return false;
	}

	return 1 === openssl_verify( $data, $signature, $public_key, OPENSSL_ALGO_SHA256 );
}

function fetch_pubkey() {
	$token = get_merchant_token();
	if ( '' === (string) $token ) {
		log_pubkey_event( array( 'pubkey' => 'no_token' ) );
		return '';
	}

	$response = wp_remote_get( PUBKEY_URL, array(
		'headers' => array( 'X-Token' => $token ),
		'timeout' => 10,
	) );

	if ( is_wp_error( $response ) ) {
		log_pubkey_event( array( 'pubkey' => 'fetch_error', 'error' => $response->get_error_message() ) );
		return '';
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || ! is_array( $body ) || empty( $body['key'] ) ) {
		log_pubkey_event( array( 'pubkey' => 'fetch_error', 'http' => $code ) );
		return '';
	}

	return (string) $body['key'];
}

function log_pubkey_event( array $data ) {
	if ( function_exists( '\\Moveat\\PaymentLogs\\log_event' ) ) {
		\Moveat\PaymentLogs\log_event( 0, 'mono', 'webhook', $data );
	}
}
