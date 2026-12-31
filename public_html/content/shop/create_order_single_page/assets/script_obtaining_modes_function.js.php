<?php 
	defined('_ASTEXE_') or die('No access');
?>
<script>
	function boxberry_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_boxberry';
	}
	
	function dpd_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_dpd';
	}
	
	
	function get_in_office_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_get_in_office';
	}
	
	function sdek_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_sdek';
	}
	
	
	function simple_delivery_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_simple_delivery';
	}
	
	function yandex_delivery_PrepareObj(id) {
		current_obtaining_mode = id;
		callback_nextStep = 'nextStep_yandex_delivery';
	}
	
	function setCurrentObtainingMode(id, handler) {
		let callback = handler + '_PrepareObj';
		window[callback](id);
		
		let date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "how_get_mode="+id+"; path=/; expires=" + date.toUTCString();

		let current_mode = document.querySelector('.visible');
		current_mode.classList.remove('visible');
		current_mode.classList.add('hidden');
		document.querySelector('#delivery_method_wrapper_one_' + id).classList.add('visible');
		document.querySelector('#delivery_method_wrapper_one_' + id).classList.remove('hidden');
		
		document.querySelector('.current_delivery_nav').classList.remove('current_delivery_nav');
		document.querySelector('#obtaining_mode_nav_' + id).classList.add('current_delivery_nav');

		//updatePriceBlock();
	}

	function updatePriceBlock() {

		let request_object = {};
		request_object.action = 'updatePriceBlock';

		jQuery.ajax({
			type: "POST",
			async: true, //Запрос асинхронный
			url: "<?= $DP_Config->domain_path ;?>shop/create_order",
			dataType: "html", //Тип возвращаемого значения
			data: "request_object="+encodeURIComponent(JSON.stringify(request_object)),
			success: function(data) {
				let newHtml = jQuery(data);
				let cart_order_html = newHtml.find("#cart-order")[0];

				document.getElementById('cart-order').replaceWith(cart_order_html);

				jQuery('html, body').animate({scrollTop: jQuery("#cart-order").offset().top}, 500);
			}
		});
	}
</script>