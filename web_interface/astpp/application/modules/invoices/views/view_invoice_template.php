<style type="text/css">
	@media print {

		::before,
		::after {
			-webkit-box-sizing: border-box;
			-moz-box-sizing: border-box;
			box-sizing: border-box;
		}

		hr {
			margin-top: 12px;
			margin-bottom: 12px;
			border: 0;
			border-top: solid 0.3mm #eee;
		}

		address {
			margin-bottom: 20px;
			font-style: normal;
			line-height: 1.428571429;
		}

		table {
			max-width: 100%;
			background-color: transparent;
			border-collapse: collapse;
			border-spacing: 0;
		}

		table tr td {
			padding: 5px;
			vertical-align: top;
		}

		.table {
			width: 100%;
			margin-bottom: 16px;
		}

		.page_header {
			width: 100%;
			margin-bottom: 12px;
			color: #173c56;
		}

		.table>tr>th,
		.table>tr>th,
		.table>tr>th,
		.table>tr>td,
		.table>tr>td,
		.table>tr>td {
			padding: 8px;
			line-height: 1.428571429;
			vertical-align: top;
			border-top: solid 0.3mm #ddd;
		}

		.col-xs-6 {
			width: 49%;
			float: left;
			position: relative;
			min-height: 1px;
		}

		.col-md-6 {
			width: 50%;
			float: left;
			position: relative;
			min-height: 1px;
		}

		.panel {
			margin-bottom: 20px;
			background-color: #fff;
			border: solid 0.2mm #d5dfe7;
			border-radius: 4px;
			-webkit-box-shadow: 0 1px 1px rgba(0, 0, 0, .05);
			box-shadow: 0 1px 1px rgba(0, 0, 0, .05);
		}

		.bg_gray {
			background: #f1f5f9;
			color: #173c56;
		}

		.box_border {
			border: solid 0.2mm !important;
			border-color: #d5dfe7;
			padding: 10px;
		}

		.float-right {
			float: right !important;
		}

		.text-right {
			text-align: right;
		}

		.py-2 {
			padding: 14px 0;
		}

		.mb-20 {
			margin-bottom: 20px;
		}
	}
</style>

<page backtop="10mm" backbottom="10mm" backleft="10mm" backright="10mm" style="font-size: 8pt; color: #334155;">
	<table class="page_header">
		<tr>
			<?php if ($logo == '' || getimagesize('upload/' . $logo) === False) { ?>
				<td style="width: 50%; text-align: left">
					<img height="50" width="181" style="background-color: #ffffff;" src="assets/images/logo.png" alt="LOGO">
				</td>
			<?php } else { ?>
				<td style="width: 50%; text-align: left">
					<img height="50" width="181" style="background-color: #ffffff;" src="upload/<?php echo $logo; ?>"
						alt="LOGO">
				</td>
			<?php } ?>
			<td style="width: 50%; text-align: right; font-size: 16pt; color: #173c56;">
				<b><?php echo gettext('INVOICE'); ?></b>
			</td>
		</tr>
	</table>

	<table class="table py-2">
		<tbody>
			<tr>
				<td style="width: 50%; text-align: left">
					<address>
						<br>
						<?php echo $cmp_name; ?>,<br>
						<?php echo $cmp_address; ?>,<br>
						<?php echo $cmp_city_zipcode; ?><br>
						<?php echo $cmp_province_country; ?><br>
						<?php echo gettext('Phone') . ":"; ?> <?php echo $cmp_telephone; ?><br>
						<?php if (!empty($cmp_email)): ?>
							<?php echo htmlspecialchars($cmp_email, ENT_QUOTES, 'UTF-8'); ?><br>
						<?php endif; ?>
						<?php echo $cmp_tax; ?><br>
					</address>
				</td>

				<td style="width: 50%; text-align: right">
					<address>
						<b><?php echo gettext('Bill To') . ":"; ?></b><br>
						<?php echo $fullname; ?><br>
						<?php
						if (isset($address_1) && trim($address_1) != '') {
							echo ucfirst($address_1);
						}
						?>
						<?php
						if (isset($address_2) && trim($address_2) != '') {
							if (isset($address_1) && trim($address_1) != '') {
								echo ",<br>";
							}
							echo ucfirst($address_2);
						}
						?>
						<?php
						if (isset($city_postalcode) && $city_postalcode != '') {
							if (isset($address_2) && trim($address_2) != '') {
								echo ",<br>";
							}
							echo ucfirst($city_postalcode);
						}
						?>
						<?php
						if (isset($province_country) && $province_country != '') {
							if (isset($city_postalcode) && $city_postalcode != '') {
								echo ",<br>";
							}
							echo ucfirst($province_country);
						}
						?>
						<?php
						if (isset($tax_number) && $tax_number != '') {
							if (isset($tax_number) && $tax_number != '') {
								echo ",<br>";
							}
							echo $tax_number;
						}
						?>
					</address>
				</td>
			</tr>
		</tbody>
	</table>

	<table class="table">
		<tr style="width: 100%;" class="mb-20">
			<!-- LEFT BOX: invoice meta -->
			<td class="box_border col-xs-6" style="padding: 0;">
				<table class="table">
					<tbody>
						<?php if (!empty($account_number)): ?>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Account No'); ?>:</b></td>
							<td class="col-md-6 text-right"><?php echo htmlspecialchars($account_number, ENT_QUOTES, 'UTF-8'); ?></td>
						</tr>
						<?php endif; ?>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Invoice Number'); ?> </b></td>
							<td class="col-md-6 text-right"><?php echo $invoicenumber; ?></td>
						</tr>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Invoice Date'); ?> </b></td>
							<td class="col-md-6 text-right"><?php echo htmlspecialchars($invoice_date); ?></td>
						</tr>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Invoice Due Date'); ?> </b></td>
							<td class="col-md-6 text-right"><?php echo htmlspecialchars($invoice_due_date); ?></td>

						</tr>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Billing Period'); ?> </b></td>
							<td class="col-md-6 text-right">
								<?php
								if (isset($from_date) && !empty($from_date)) {
									echo htmlspecialchars($from_date);
									if (!empty($to_date)) {
										echo ' - ' . htmlspecialchars($to_date);
									}
								} else {
									echo '&nbsp;';
								}
								?>
							</td>
						</tr>
						<tr>
							<td class="col-md-6"><b><?php echo gettext('Currency'); ?> </b></td>
							<td class="col-md-6 text-right"><?php echo $currency; ?></td>
						</tr>
					</tbody>
				</table>
			</td>

			<td class="box_border"
				style="width: 2%; padding: 0; border-top: none !important; border-bottom: none !important;">
			</td>

			<!-- RIGHT BOX: NEW ACCOUNT SUMMARY -->
			<td class="box_border col-xs-6" style="padding: 0;">
				<table class="table">
					<tr class="bg_gray">
						<td colspan="2"><b><?php echo gettext('Account Summary'); ?></b></td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Previous Balance'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($previous_balance), '', '', true, false); ?>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Payments Received'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($payments_received), '', '', true, false); ?>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Postcharges / Refunds'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($credits_refunds), '', '', true, false); ?>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Subscription Charges'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($subscription_charges), '', '', true, false); ?>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Call Charges'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($session_charges), '', '', true, false); ?>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><?php echo gettext('Funds Transferred'); ?></td>
						<td class="col-md-6 text-right">
							<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($transfer_debits), '', '', true, false); ?>
						</td>
					</tr>
					<tr class="bg_gray">
						<td class="col-md-6"><b><?php echo gettext('Total Charges (Current Period)'); ?></b></td>
						<td class="col-md-6 text-right">
							<b><?php echo $this->common_model->calculate_currency($this->common->currency_decimal($invoice_total), '', '', true, false); ?></b>
						</td>
					</tr>
					<tr>
						<td class="col-md-6"><b><?php echo gettext('Amount Due / New Balance'); ?></b></td>
						<td class="col-md-6 text-right">
							<b><?php echo $this->common_model->calculate_currency($this->common->currency_decimal($amount_due), '', '', true, false); ?></b>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>

	<?php if (trim($invoice_notes) != '') { ?>
		<table class="table py-2">
			<tr>
				<td style="width: 10%;"><b><?php echo gettext('Note:'); ?> </b></td>
				<td style="width: 90%;"><?php echo $invoice_notes; ?></td>
			</tr>
		</table>
	<?php } else { ?>
		<br>
	<?php } ?>

		<table class="table table-condensed" style="padding: 0;">
			<tr class="bg_gray" style="width: 100%;">
				<td style="width: 18%; border-bottom: 1px solid #f5f5f5;"><b><?php echo gettext('Date / Period'); ?></b>
				</td>
				<td style="width: 42%; border-bottom: 1px solid #f5f5f5;"><b><?php echo gettext('Description'); ?></b>
				</td>
				<td style="width: 15%; border-bottom: 1px solid #f5f5f5;"><b><?php echo gettext('Type'); ?></b></td>
				<td style="width: 12%; border-bottom: 1px solid #f5f5f5;" class="text-right">
					<b><?php echo gettext('Debit'); ?> (<?php echo $currency; ?>)</b>
				</td>
				<td style="width: 13%; border-bottom: 1px solid #f5f5f5;" class="text-right">
					<b><?php echo gettext('Credit'); ?> (<?php echo $currency; ?>)</b>
				</td>
			</tr>
			<?php
			$total_debit = 0;
			$total_credit = 0;
			foreach ($invoice_details_data as $invdatakey => $inv_data_value) {
				if ($inv_data_value['charge_type'] !== 'DID') {
				?>
				<tr style="width: 100%;">
					<td style="width: 18%; border-bottom: 1px solid #f5f5f5;">
						<?php
						if ($inv_data_value['order_item_id'] == 0 && in_array($inv_data_value['charge_type'], ['STANDARD', 'DID', 'LOCAL', 'CALLINGCARD', 'FREE'])) {
							echo date('j.n.Y', strtotime($from_date)) . ' - ' . date('j.n.Y', strtotime($to_date));
						} elseif (!empty($inv_data_value['created_date'])) {
							echo date("d-m-Y H:i:s", strtotime($this->common->convert_GMT_to('', '', $inv_data_value['created_date'])));
						} else {
							echo '&nbsp;';
						}
						?>
					</td>
					<td style="width: 42%; border-bottom: 1px solid #f5f5f5;"><?php echo $inv_data_value['description']; ?>
                        <?php if ($this->common->payment_note($inv_data_value) !== '') { ?><br><?php echo $this->common->payment_note_html($inv_data_value); ?><?php } ?>
					</td>
					<td style="width: 15%; border-bottom: 1px solid #f5f5f5;">
						<?php echo isset($inv_data_value['charge_type']) ? htmlspecialchars($inv_data_value['charge_type']) : ''; ?>
					</td>
					<td style="width: 12%; border-bottom: 1px solid #f5f5f5;" class="text-right">
						<?php
						if ($posttoexternal == 0 && $inv_data_value['credit'] > 0 && $inv_data_value['credit'] != '') {
							echo '&nbsp;';
						} else {
							// ASTPPCOM-1369_kinjal_start
							if ($inv_data_value['order_item_id'] == 0 && ($inv_data_value['charge_type'] == "INVPAY" || $inv_data_value['charge_type'] == "") && $inv_data_value['generate_type'] == 0) {
								echo '&nbsp;';
							} else {
								echo $this->common_model->calculate_currency($this->common->currency_decimal($inv_data_value['debit']), '', '', true, false);
							}
							// ASTPPCOM-1369_kinjal_end
						}
						?>
					</td>
					<td style="width: 13%; border-bottom: 1px solid #f5f5f5;" class="text-right">
						<?php
						if ($posttoexternal == 0 && $inv_data_value['credit'] > 0 && $inv_data_value['credit'] != '') {
							echo $this->common_model->calculate_currency($this->common->currency_decimal($inv_data_value['credit']), '', '', true, false);
						} else {
							// ASTPPCOM-1369_kinjal_start
							if ($inv_data_value['order_item_id'] == 0 && ($inv_data_value['charge_type'] == "INVPAY" || $inv_data_value['charge_type'] == "") && $inv_data_value['generate_type'] == 0) {
								echo $this->common_model->calculate_currency($this->common->currency_decimal($inv_data_value['credit']), '', '', true, false);
							} else {
								echo $this->common_model->calculate_currency($this->common->currency_decimal($inv_data_value['credit']), '', '', true, false);
							}
							// ASTPPCOM-1369_kinjal_end
						}
						?>
					</td>
				</tr>
				<?php
				}
				// Include hidden DID charges in the accounting totals.
				if (!($posttoexternal == 0 && $inv_data_value['credit'] > 0 && $inv_data_value['credit'] != '')) {
					$total_debit += $inv_data_value['debit'];
				}

				// Credit total: sum all positive credits shown in the table
				if ($inv_data_value['credit'] > 0) {
					$total_credit += $inv_data_value['credit'];
				}

			}
			// Payment line items (period-based: payments made in this billing period)
			if (isset($payment_details_data) && !empty($payment_details_data)) {
				foreach ($payment_details_data as $pay_data) {
					$pay_desc = isset($pay_data['description']) ? $pay_data['description'] : $pay_data['charge_type'];
					?>
				<tr style="width: 100%;">
					<td style="width: 18%; border-bottom: 1px solid #f5f5f5;">
						<?php
						if (!empty($pay_data['created_date'])) {
							echo date("d-m-Y H:i:s", strtotime($this->common->convert_GMT_to('', '', $pay_data['created_date'])));
						} else {
							echo '&nbsp;';
						}
						?>
					</td>
					<td style="width: 42%; border-bottom: 1px solid #f5f5f5;"><?php echo htmlspecialchars($pay_desc); ?><?php if ($this->common->payment_note($pay_data) !== '') { ?><br><?php echo $this->common->payment_note_html($pay_data); ?><?php } ?></td>
					<td style="width: 15%; border-bottom: 1px solid #f5f5f5;"><?php echo isset($pay_data['charge_type']) ? htmlspecialchars($pay_data['charge_type']) : ''; ?></td>
					<td style="width: 12%; border-bottom: 1px solid #f5f5f5;" class="text-right">&nbsp;</td>
					<td style="width: 13%; border-bottom: 1px solid #f5f5f5;" class="text-right">
						<?php echo $this->common_model->calculate_currency($this->common->currency_decimal($pay_data['credit']), '', '', true, false); ?>
					</td>
				</tr>
				<?php
				$total_credit += (float) $pay_data['credit'];
				}
			}
			?>
		</table>

		<hr style="height: 0.2mm; border: solid 0.1mm #d5dfe7; background: #d5dfe7;">

		<table class="table table-condensed" style="padding: 0;">
			<tr style="width: 100%;">
				<td style="width: 60%; border-bottom: 1px solid #f5f5f5;">&nbsp;</td>
				<td class="thick-line text-right" style="width: 20%; border-bottom: 1px solid #f5f5f5;">
					<b><?php echo gettext('Total Debit'); ?></b>
				</td>
				<td class="thick-line text-right" style="width: 20%; border-bottom: 1px solid #f5f5f5;">
					<b><?php echo $this->common_model->calculate_currency(
						$this->common->currency_decimal($total_debit),
						'',
						'',
						true,
						false
					); ?></b>
				</td>
			</tr>
			<tr style="width: 100%;">
				<td style="width: 60%; border-bottom: 1px solid #f5f5f5;">&nbsp;</td>
				<td class="thick-line text-right" style="width: 20%; border-bottom: 1px solid #f5f5f5;">
					<b><?php echo gettext('Total Credit'); ?></b>
				</td>
				<td class="thick-line text-right" style="width: 20%; border-bottom: 1px solid #f5f5f5;">
					<b><?php echo $this->common_model->calculate_currency(
						$this->common->currency_decimal($total_credit),
						'',
						'',
						true,
						false
					); ?></b>
				</td>
			</tr>

			<tr class="bg_gray" style="width: 100%; font-size: 10pt; background: #eaf2f8; color: #173c56;">
				<td style="width: 60%; border-top: solid 0.3mm #ddd;">&nbsp;</td>
				<td class="text-right" style="width: 20%; border-top: solid 0.3mm #ddd;">
					<b><?php echo gettext('Amount to Pay (incl. 8.1% VAT)'); ?>:</b>
				</td>
				<td class="text-right" style="width: 20%; border-top: solid 0.3mm #ddd;">
					<b><?php echo $this->common_model->calculate_currency($this->common->currency_decimal(max(0, $amount_due)), '', '', true, false); ?></b>
				</td>
			</tr>
		</table>

	<div>
		<p>
			<?php
			echo "<b>" . gettext("NOTE") . ": </b>";
			echo gettext($cmp_invoice_note);
			?>
		</p>
	</div>

	<table style="width:100%; margin-top:12px; border:0.2mm solid #d5dfe7; border-radius:4px;" cellspacing="0" cellpadding="0">
		<tr>
			<td class="bg_gray" style="padding:8px 12px; border-bottom:0.2mm solid #d5dfe7;">
				<b><?php echo gettext('How to pay?'); ?></b>
			</td>
		</tr>
		<tr>
			<td style="padding:8px 12px; line-height:1.6;">
				<b>1) <?php echo gettext('Online payment'); ?></b><br>
				<?php $recharge_amount = number_format($this->common_model->calculate_currency($this->common->currency_decimal(max(0, $amount_due)), '', '', false, false), 2, '.', ''); ?>
				<?php $recharge_url = 'https://www.switzernet.com/en?num=' . rawurlencode($account_number) . '&amt=' . rawurlencode($recharge_amount) . '#quick-recharge'; ?>
				<?php echo gettext('Pay online via PayPal or credit card at'); ?> <a href="<?php echo htmlspecialchars($recharge_url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($recharge_url, ENT_QUOTES, 'UTF-8'); ?></a><br><br>
				<b>2) <?php echo gettext('Bank transfer'); ?></b><br>
				<?php echo gettext('The possibility to pay via a bank transfer will be available soon. We will inform you separately by email and provide the necessary payment details. Our bank details will also be included on your next invoices.'); ?>
			</td>
		</tr>
		<tr>
			<td class="bg_gray" style="padding:8px 12px; border-top:0.2mm solid #d5dfe7; border-bottom:0.2mm solid #d5dfe7;">
				<b><?php echo gettext('Details?'); ?></b>
			</td>
		</tr>
		<tr>
			<td style="padding:8px 12px; line-height:1.6;">
				<?php echo gettext('You can consult the invoices and the communication details on your web interface:'); ?><br>
				<a href="https://www.switzernet.com/login">https://www.switzernet.com/login</a>
			</td>
		</tr>
	</table>

</page>

<?php
if (isset($cdr_data)) {
	$cdr_data = array_filter($cdr_data, function ($cdr) { return $cdr['calltype'] !== 'DID'; });
}
if (!empty($cdr_data)) { ?>

	<page backtop="10mm" backbottom="10mm" backleft="10mm" backright="10mm" style="font-size: 8pt; color: #334155;">

		<!-- Same header as first page -->
		<table class="page_header">
			<tr>
				<?php if ($logo == '' || getimagesize('upload/' . $logo) === False) { ?>
					<td style="width: 50%; text-align: left">
						<img height="50" width="181" style="background-color: #ffffff;" src="assets/images/logo.png" alt="LOGO">
					</td>
				<?php } else { ?>
					<td style="width: 50%; text-align: left">
						<img height="50" width="181" style="background-color: #ffffff;" src="upload/<?php echo $logo; ?>"
							alt="LOGO">
					</td>
				<?php } ?>
				<td style="width: 50%; text-align: right; font-size: 14pt; color: #173c56;">
					<b><?php echo gettext('Call Detail Records'); ?></b>
				</td>
			</tr>
		</table>

		<div class="panel" style="margin-top: 20px;">
			<table class="table table-condensed" style="padding:0;">
				<tr class="bg_gray" style="width:100%;">
					<td style="width:18%; border-bottom:1px solid #f5f5f5;">
						<b><?php echo gettext('Caller ID'); ?></b>
					</td>
					<td style="width:22%; border-bottom:1px solid #f5f5f5;">
						<b><?php echo gettext('Called Number'); ?></b>
					</td>
					<td style="width:10%; border-bottom:1px solid #f5f5f5;">
						<b><?php echo gettext('Call Type'); ?></b>
					</td>
					<td style="width:25%; border-bottom:1px solid #f5f5f5;">
						<b><?php echo gettext('Date / Time'); ?></b>
					</td>
					<td style="width:10%; border-bottom:1px solid #f5f5f5;" class="text-right">
						<b><?php echo gettext('Duration'); ?></b>
					</td>
					<td style="width:15%; border-bottom:1px solid #f5f5f5;" class="text-right">
						<b><?php echo gettext('Charge'); ?></b>
					</td>
				</tr>

				<?php foreach ($cdr_data as $cdr) { ?>
					<?php
					$sec = (int) $cdr['billseconds'];
					$h = floor($sec / 3600);
					$m = floor(($sec % 3600) / 60);
					$s = $sec % 60;
					$duration_str = sprintf('%02d:%02d:%02d', $h, $m, $s);
					?>
					<tr style="width:100%;">
						<td style="width:18%; border-bottom:1px solid #f5f5f5;">
							<?php echo htmlspecialchars(in_array($cdr['calltype'], ['DID', 'CALLINGCARD']) ? $cdr['callerid'] : $cdr['sip_user']); ?>
						</td>
						<td style="width:22%; border-bottom:1px solid #f5f5f5;">
							<?php echo htmlspecialchars($cdr['callednum']); ?>
						</td>
						<td style="width:10%; border-bottom:1px solid #f5f5f5;">
							<?php echo htmlspecialchars($cdr['calltype']); ?>
						</td>
						<td style="width:25%; border-bottom:1px solid #f5f5f5;">
							<?php echo date('d-m-Y H:i:s', strtotime($this->common->convert_GMT_to('', '', $cdr['callstart']))); ?>
						</td>
						<td style="width:10%; border-bottom:1px solid #f5f5f5;" class="text-right">
							<?php echo $duration_str; ?>
						</td>
						<td style="width:15%; border-bottom:1px solid #f5f5f5;" class="text-right">
							<?php
							echo $this->common_model->calculate_currency(
								$this->common->currency_decimal($cdr['debit']),
								'',
								'',
								true,
								false
							);
							?>
						</td>
					</tr>
				<?php } ?>
			</table>
		</div>

	</page>

<?php } ?>
