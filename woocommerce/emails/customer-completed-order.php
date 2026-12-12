<?php
/*
	Письмо клиенту о выполненном заказе
*/
?>

<?php
// Рендерим HTML-письмо по предоставленной структуре и подставляем динамические данные заказа.
if ( ! isset( $order ) || ! is_a( $order, 'WC_Order' ) ) {
	// Резервный вариант: выводим стандартный шаблон деталей заказа, если объект $order отсутствует.
	wc_get_template(
		'emails/email-order-details.php',
		array(
			'order'         => $order,
			'sent_to_admin' => $sent_to_admin,
			'plain_text'    => $plain_text,
			'email'         => $email,
			'show_downloads' => false,
			'show_image'     => false,
		)
	);
} else {
	// Тексты и ссылки на мессенджеры — на языке заказа (assets/dictionaries/emails/customer-completed-order).
	$t = moveat_order_email_dictionary( 'customer-completed-order', $order );

	$order_number    = $order->get_order_number();
	$order_date      = $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '';
	$needs_payment   = method_exists( $order, 'needs_payment' ) ? $order->needs_payment() : false;
	$payment_url     = $needs_payment && method_exists( $order, 'get_checkout_payment_url' ) ? $order->get_checkout_payment_url() : '';
	$subtotal_amount = $order->get_subtotal();
	$discount_total  = $order->get_discount_total();
	$total_amount    = $order->get_total();

	// Собираем скачиваемые файлы заказа (имя + ссылка).
	$download_items = array();
	if ( method_exists( $order, 'get_downloadable_items' ) ) {
		foreach ( $order->get_downloadable_items() as $download ) {
			$dl_url  = ! empty( $download['download_url'] ) ? $download['download_url'] : '';
			$dl_name = ! empty( $download['download_name'] ) ? $download['download_name'] : $dl_url;
			if ( $dl_url ) {
				$download_items[] = array( 'name' => $dl_name, 'url' => $dl_url );
			}
		}
	}
	// Фолбэк: если WooCommerce не выдал права на скачивание, берём ссылки напрямую из товаров.
	if ( empty( $download_items ) ) {
		foreach ( $order->get_items() as $fallback_item ) {
			$product = is_callable( array( $fallback_item, 'get_product' ) ) ? $fallback_item->get_product() : null;
			if ( $product && $product->is_downloadable() ) {
				foreach ( $product->get_downloads() as $download ) {
					$dl_url  = $download->get_file();
					$dl_name = $download->get_name() ? $download->get_name() : $dl_url;
					if ( $dl_url ) {
						$download_items[] = array( 'name' => $dl_name, 'url' => $dl_url );
					}
				}
			}
		}
	}
	?>

	<!-- Пользовательское HTML-письмо (основано на New Message.html) -->
	<div style="
		background-color:#FAFAFA;
		font-family:Arial,Helvetica,sans-serif;
		padding:20px;
	">
		<table width="470" align="center" 
			style="
				background:#ffffff;
				margin:0 auto;
				border-collapse:collapse;
				border-radius:20px;
				box-shadow: rgba(100, 100, 111, 0.2) 0px 7px 29px 0px;
				position:relative;
			">
			<tr>
				<td style="
					padding:50px 20px 0px 20px;
					text-align:center;
				">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icons/3d/green-check-mark.png' ); ?>" width="70" alt="Logo" 
						style="
							display:block;
							margin:0 auto;
							border:0;
						" />
				</td>
			</tr>
			<tr>
				<td style="
					text-align:center;
					padding:10px 20px;
				">
					<h1 style="
						margin:0;
						font-size:46px;
						line-height:46px;
						color:#000;
						font-weight:bold;
						text-align:center;
					">
					<?php echo esc_html( moveat_email_text( $t, 'heading' ) ); ?>
				</h1>
				</td>
			</tr>
			<tr>
				<td style="
					text-align:center;
					padding:0 20px 20px;
				">
					<h2 style="margin:0;font-size:24px;font-weight:bold;text-align:center;"><?php echo esc_html( moveat_email_text( $t, 'order_number' ) ); ?> <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" style="color:#ff7f13;text-decoration:underline;font-size:20px;font-weight:600;">#<?php echo esc_html( $order_number ); ?></a></h2>
					<p style="margin:5px 0;color:#666;font-size:14px;text-align:center;padding:4px 0px;"><?php echo esc_html( $order_date ); ?></p>
					<p style="margin:10px 0;color:#333;font-size:14px;text-align:center;line-height:140%;">
						<?php echo esc_html( moveat_email_text( $t, 'intro' ) ); ?>
					</p>
					<p style="margin:10px 0;color:#333;font-size:14px;text-align:center;line-height:140%;">
						<?php echo esc_html( moveat_email_text( $t, 'messengers_intro' ) ); ?>
					</p>
					<!-- Иконки мессенджеров: выводятся только те, для которых в словаре есть ссылка -->
					<table role="presentation" align="center" style="margin:12px auto 0;border-collapse:collapse;">
						<tr>
							<?php if ( moveat_email_messenger_url( $t, 'whatsapp' ) ) : ?>
							<td style="padding:0 8px;text-align:center;">
								<a href="<?php echo esc_url( moveat_email_messenger_url( $t, 'whatsapp' ) ); ?>" target="_blank" rel="noopener" style="display:inline-block;width:54px;height:54px;background:#25d366;border-radius:50%;text-decoration:none;">
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icons/white/whatsapp.png' ); ?>" width="32" height="32" alt="WhatsApp" style="display:block;margin:11px auto;border:0;" />
								</a>
							</td>
							<?php endif; ?>
							<?php if ( moveat_email_messenger_url( $t, 'viber' ) ) : ?>
							<td style="padding:0 8px;text-align:center;">
								<a href="<?php echo esc_url( moveat_email_messenger_url( $t, 'viber' ) ); ?>" target="_blank" rel="noopener" style="display:inline-block;width:54px;height:54px;background:#7360f2;border-radius:50%;text-decoration:none;">
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icons/white/viber.png' ); ?>" width="26" height="26" alt="Viber" style="display:block;margin:14px auto;border:0;" />
								</a>
							</td>
							<?php endif; ?>
							<?php if ( moveat_email_messenger_url( $t, 'telegram' ) ) : ?>
							<td style="padding:0 8px;text-align:center;">
								<a href="<?php echo esc_url( moveat_email_messenger_url( $t, 'telegram' ) ); ?>" target="_blank" rel="noopener" style="display:inline-block;width:54px;height:54px;background:#24A1DE;border-radius:50%;text-decoration:none;">
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icons/white/telegram.png' ); ?>" width="28" height="28" alt="Telegram" style="display:block;margin:13px auto;border:0;" />
								</a>
							</td>
							<?php endif; ?>
						</tr>
					</table>
					<p style="margin:10px 0;color:#333;font-size:14px;text-align:center;line-height:140%;">
						<?php echo esc_html( moveat_email_text( $t, 'messengers_note' ) ); ?>
					</p>
				</td>
			</tr>
			<?php if ( ! empty( $download_items ) ) : ?>
			<tr>
				<td style="padding:0 20px 10px;">
					<!-- Скачиваемые файлы заказа -->
					<table width="100%" style="border-collapse:separate;background:#fff7f0;border:2px solid #ffd9bd;border-radius:14px;">
						<tr>
							<td style="padding:16px 20px;">
								<p style="margin:0 0 12px;color:#000;font-size:15px;font-weight:bold;text-align:center;line-height:140%;">
									<?php echo esc_html( moveat_email_text( $t, 'downloads_title' ) ); ?>
								</p>
								<?php foreach ( $download_items as $dl ) : ?>
									<p style="margin:0 0 8px;text-align:center;line-height:140%;">
										<a href="<?php echo esc_url( $dl['url'] ); ?>" target="_blank" rel="noopener" style="color:#ff7f13;text-decoration:underline;font-size:14px;font-weight:600;word-break:break-word;">
											<?php echo esc_html( $dl['name'] ); ?>
										</a>
									</p>
								<?php endforeach; ?>
							</td>
						</tr>
					</table>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<td style="padding:10px 20px;">
					<!-- Товары в заказе -->
					<?php foreach ( $order->get_items() as $item_id => $item ) :
						$product_name = $item->get_name();
						$qty = $item->get_quantity();
						$line_subtotal = $order->get_formatted_line_subtotal( $item );
						// Состав покупки — копия, сохранённая в заказе (woocommerce/product-email-description.php).
						$item_description = function_exists( 'moveat_order_item_email_description' ) ? moveat_order_item_email_description( $item ) : '';
						// Кнопка со ссылкой — тоже копия из заказа. Свой текст не задан — из словаря.
						$item_link = function_exists( 'moveat_order_item_email_link' ) ? moveat_order_item_email_link( $item ) : array( 'url' => '', 'label' => '' );
						$item_link_label = '' !== $item_link['label'] ? $item_link['label'] : moveat_email_text( $t, 'item_link' );
						?>
						<table width="100%" style="border-collapse:collapse;margin-bottom:8px;">
							<tr>
								<td style="width:60%;padding:6px 0;text-align:left;"><strong><?php echo wp_kses_post( $product_name ); ?></strong></td>
								<td style="width:15%;padding:6px 6px;text-align:left;"><?php echo esc_html( $qty ); ?> <?php echo esc_html( moveat_email_text( $t, 'qty_unit' ) ); ?></td>
								<td style="width:25%;padding:6px 0;text-align:right;"><?php echo wp_kses_post( $line_subtotal ); ?></td>
							</tr>
							<?php if ( '' !== $item_description ) : ?>
							<tr>
								<td colspan="3" style="padding:0 0 8px;text-align:left;color:#666;font-size:13px;line-height:140%;"><?php echo nl2br( esc_html( $item_description ) ); ?></td>
							</tr>
							<?php endif; ?>
							<?php if ( '' !== $item_link['url'] ) : ?>
							<tr>
								<td colspan="3" style="padding:4px 0 12px;text-align:left;">
									<a href="<?php echo esc_url( $item_link['url'] ); ?>" target="_blank" rel="noopener" style="display:inline-block;padding:10px 20px;background:#ff7f13;border-radius:10px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;line-height:120%;"><?php echo esc_html( $item_link_label ); ?></a>
								</td>
							</tr>
							<?php endif; ?>
						</table>
					<?php endforeach; ?>
				</td>
			</tr>
			<tr>
				<td style="padding:0 20px;border-top:2px solid #efefef;border-bottom:2px solid #efefef;">
					<p style="text-align:right;padding-top:14px;margin:0;font-size:14px;"><?php echo esc_html( moveat_email_text( $t, 'subtotal' ) ); ?> <strong><?php echo wp_kses_post( wc_price( $subtotal_amount ) ); ?></strong></p>
					<?php if ( (float) $discount_total > 0 ) : ?>
						<p style="text-align:right;margin:0 0 0;font-size:14px;margin-top:4px;"><?php echo esc_html( moveat_email_text( $t, 'discount' ) ); ?> <strong><?php echo wp_kses_post( wc_price( $discount_total ) ); ?></strong></p>
					<?php endif; ?>
					<p style="text-align:right;margin-top:20px;font-size:16px;"><?php echo esc_html( moveat_email_text( $t, 'total' ) ); ?> <strong><?php echo wp_kses_post( wc_price( $total_amount ) ); ?></strong></p>
				</td>
			</tr>

			<tr>
				<td style="padding:10px 20px;border-top:2px solid #efefef;border-bottom:2px solid #efefef;">
					<?php
					// Контактные данные покупателя
					$billing_first = $order->get_billing_first_name();
					$billing_last  = $order->get_billing_last_name();
					$billing_phone = $order->get_billing_phone();
					$billing_email = $order->get_billing_email();
					?>
					<?php if ( $billing_first || $billing_last || $billing_phone || $billing_email ) : ?>
						<p style="margin:8px 0;color:#333;font-size:14px;text-align:center;line-height:1.4;">
							<?php if ( $billing_first || $billing_last ) : ?>
								<strong><?php echo esc_html( trim( $billing_first . ' ' . $billing_last ) ); ?></strong><br />
							<?php endif; ?>
							<?php if ( $billing_phone ) : ?>
								<?php echo esc_html( moveat_email_text( $t, 'phone' ) ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', $billing_phone ) ); ?>" style="color:#000;text-decoration:underline;"><?php echo esc_html( $billing_phone ); ?></a><br />
							<?php endif; ?>
							<?php if ( $billing_email ) : ?>
								<?php echo esc_html( moveat_email_text( $t, 'email' ) ); ?> <a href="mailto:<?php echo esc_attr( $billing_email ); ?>" style="color:#000;text-decoration:underline;"><?php echo esc_html( $billing_email ); ?></a>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</td>
			</tr>

			<tr>
				<td style="padding:15px 20px;text-align:center;">
					<p style="
							margin:0;
							font-size:14px;
							color:#333;
						">
							<?php echo esc_html( moveat_email_text( $t, 'contact_before' ) ); ?>
						<a href="mailto:moveat.expert@gmail.com" 
							style="color:#ff7f13;text-decoration:underline;font-weight:600;">moveat.expert@gmail.com
						</a> <?php echo esc_html( moveat_email_text( $t, 'contact_after' ) ); ?>
					</p>
				</td>
			</tr>
			<?php
			// Ссылки на оферту и юридическую информацию — из словаря на языке заказа.
			$offer_url = moveat_email_text( $t, 'offer_url' );
			$legal_url = moveat_email_text( $t, 'legal_url' );
			?>
			<?php if ( $offer_url ) : ?>
			<tr>
				<td style="padding:0 20px 5px;text-align:center;">
					<a href="<?php echo esc_url( $offer_url ); ?>" target="_blank" rel="noopener" style="color:#ff7f13;text-decoration:underline;font-size:14px;"><?php echo esc_html( moveat_email_text( $t, 'offer_link' ) ); ?></a>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<td style="padding:20px;text-align:center;font-size:12px;color:#999;">
					<?php if ( $legal_url ) : ?>
						<a href="<?php echo esc_url( $legal_url ); ?>" target="_blank" rel="noopener" style="color:#999;text-decoration:underline;font-size:12px;"><?php echo esc_html( moveat_email_text( $t, 'footer' ) ); ?></a>
					<?php else : ?>
						<?php echo esc_html( moveat_email_text( $t, 'footer' ) ); ?>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>

	<?php
	// Дополнительный контент, если он передан
	// if ( $additional_content ) {
	// 	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	// }
}

// do_action( 'woocommerce_email_footer', $email );
