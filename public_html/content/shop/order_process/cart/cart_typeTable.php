<div class="table cart_table">
	<div class="cart_table__positions cart_table__positions--table">
		<div class="cart_record card_recordHeading">
			<div class="cart_record__withImage">
				<div class="cart_record__checkbox">
					<label class="label_check_uncheck_all" for="check_uncheck_all">
						<input type="checkbox" <?= ($all_checked_status) ? "checked" : "" ;?> class="check_uncheck_all" id="check_uncheck_all" />
						<span>Выбрать все</span>
					</label>
				</div>
			</div>
			<div class="cart_record__withInfo">
				<div class="cart_record__withActions">
					<div class="cart_record__withContent">
						<div class="cart_record__content">
							<div class="cart_record__mfArt">
								<div class="cart_record__mf">Производитель</div>
								<div class="cart_record__art">Артикул</div>
							</div>
							<div class="cart_record__name">Наименование</div>
						</div>
						<div class="cart_record__time">
							<div class="product_div_time">Срок</div>
						</div>
						<div class="cart_record__price">Цена</div>
					</div>
				</div>
				<div class="cart_record__withPrice">
					<div class="cart_record__countNeed">Количество</div>
					<div class="cart_record__priceTotal">Сумма</div>
				</div>
				<div class="cart_record__withActionsBtn">
					<div class="cart_record__actions"></div>
				</div>
			</div>
		</div>

		<?php foreach($cart_records as $group_cart_record) : ?>
		<?php
			//Класс строки в таблице
			$cart_tr_class = "";
			if($group_cart_record->access == 0) {
				$flag_no_access_exist = true;
				$cart_tr_class = "cart_record--warning";
			}
			//Верстка html с ценой для вывода в таблицу
			$price_html = $Cart->addCurrencyToPriceHtml($group_cart_record->price);

			//Считаем общую сумму по выбранным позициям
			$price_sum = $group_cart_record->getProductSumPrice();
			if((int)$group_cart_record->checked_for_order > 0)
			{
				$price_total += $price_sum;
			}
		?>
		<div id="cart_record_<?= $group_cart_record->id ;?>"
			class="cart_record <?= $cart_tr_class ;?>"
			data-id="<?= $group_cart_record->id ;?>"
			data-min-order="<?= $group_cart_record->min_order ;?>"
			data-count-need="<?= $group_cart_record->count_need ;?>"
			data-url-refresh="<?= $group_cart_record->url_refresh ;?>"
			data-access="<?= $group_cart_record->access ;?>"
			>
			<div class="cart_record__withImage">
				<div class="cart_record__checkbox">
					<input type="checkbox" <?= ($group_cart_record->checked_for_order) ? 'checked' : '' ;?> class="cart_record_checked" />
				</div>
			</div>
			<div class="cart_record__withInfo">
				<div class="cart_record__withActions">
					<div class="cart_record__withContent">
						<div class="cart_record__content">
							<div class="cart_record__mfArt">
								<div class="cart_record__mf" title="<?= $group_cart_record->manufacturer ;?>" data-item-manufacturer="<?= $group_cart_record->manufacturer ;?>">
									<?= $group_cart_record->manufacturer ;?>
								</div>
								<div class="cart_record__art" title="<?= $group_cart_record->article ;?>" data-item-article="<?= $group_cart_record->article ;?>">
									<a href="/parts/<?= $group_cart_record->manufacturer ;?>/<?= $group_cart_record->article ;?>" target="_blank"><?= $group_cart_record->article ;?></a>
								</div>
							</div>
							<div class="cart_record__name" data-item-name="<?= $group_cart_record->name ;?>">
								<?= $group_cart_record->name ;?>
							</div>
						</div>
						<div class="cart_record__time">
							<div class="product_div_time" title="Гарантированная дата выдачи: <?= $group_cart_record->time_to_exe_guaranteed ;?>">
								<?= $group_cart_record->time_to_exe ;?>
							</div>
						</div>
						<div class="cart_record__price" data-item-price="<?= $group_cart_record->price ;?>">
							<?= $price_html ;?>
						</div>
					</div>
				</div>
				<div class="cart_record__withPrice">
					<div class="cart_record__countNeed">
						<table>
							<tr>
                <td><a class="count-need-link minus-count-need-link" href="javascript:void(0);"><span>-</span></a></td>
                <td>
									<input class="input-count-need-link" type="text" value="<?= $group_cart_record->count_need ;?>" />
								</td>
                <td><a class="count-need-link plus-count-need-link" href="javascript:void(0);"><span>+</span></a></td>
              </tr>
						</table>
					</div>
					<div class="cart_record__priceTotal">
						<?= $Cart->addCurrencyToPriceHtml($price_sum) ;?>
					</div>
				</div>
				<div class="cart_record__withActionsBtn">
					<div class="cart_record__actions">
						<?php
						// Наличие сертификатов соответствия товара
						if(isset($group_cart_record->t2_json_params))
						{
							$t2_json_params = json_decode($group_cart_record->t2_json_params, true);
							if(isset($t2_json_params['certificates']))
							{
								foreach($t2_json_params['certificates'] as $certificat)
								{
									if(!empty($certificat['url']))
									{
										?>
										<a href="<?= $certificat['url'] ;?>" target="_blank" title="Cертификат соответствия" class="cart_record__action"><i class="fa fa-file" aria-hidden="true"></i></a>
										<?php
									}
									else if (!empty($certificat['num']))
									{
										?>
										<a href="javascript:void(0);" title="Показать номер сертификата соответствия" class="cart_record__action" onclick="alert('<?= $certificat['num'] ;?>');"><i class="fa fa-file" aria-hidden="true"></i></a>
										<?php
									}
								}
							}
						}
						?>
						<a href="javascript:void(0);" title="Перезаказать" class="cart_record__action" onclick="refresh_record(<?= $group_cart_record->id ;?>);"><i class="fa fa-refresh" aria-hidden="true"></i></a>
						<a href="javascript:void(0);" title="Добавить в блокнот" class="cart_record__action" onclick="show_add_bloknot(<?= $group_cart_record->id ;?>);"><i class="fa fa-car"></i></a>
						<a href="javascript:void(0);" title="Удалить" class="cart_record__action" onclick="deleteRecord(<?= $group_cart_record->id ;?>);"><i class="fa fa-times" aria-hidden="true"></i></a>
					</div>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>