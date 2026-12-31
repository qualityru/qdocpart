
//API EAcatalog





// Функция формирования запроса к API
function EAcatalog_loading(action, type, marka, marka_name, model, model_name, category, category_name, category2, category2_name, offer_id)
{
	let request_object = new Object;
		request_object.action = action;
		request_object.type = type;
		request_object.marka = marka;
		request_object.marka_name = marka_name;
		request_object.model = model;
		request_object.model_name = model_name;
		request_object.category = category;
		request_object.category_name = category_name;
		request_object.category2 = category2;
		request_object.category2_name = category2_name;
		request_object.offer_id = offer_id;
		
	if(action == 'get_product_all_info')
	{
		if($("#EAcatalog_product_img_big_"+offer_id)[0].hasChildNodes())
		{
			// Если картинки уже есть - показываем
			
			$("#EAcatalog_product_img_big_"+offer_id+"_1").click();
			
			return;
		}
		
	}
		
	// Отправляем данные сформированного запроса в функцию отправки запроса
	EAcatalog_ajax(request_object);
}





// Функция ajax запроса к API
function EAcatalog_ajax(request_object)
{
	
	if(request_object.action == 'get_products')
	{
		if(document.getElementById("EA_products_div")){
			if(document.getElementById("EA_products_div").innerHTML != ''){
				document.getElementById("EA_products_div").innerHTML = '<div style="text-align: center;"><img src="/content/files/images/ajax-loader-transparent.gif" /></div>';
			}
		}
	}
	
	jQuery.ajax({
		type: "POST",
		async: true,
		url: "/api/EAcatalog/api.php",
		dataType: "text",
		data: "request_object="+encodeURIComponent(JSON.stringify(request_object)),
		success: function(answer)
		{
			
			if(request_object.action != 'get_product_all_info')
			{
				$(".EA_content_box").addClass('hidden');
			}
			
			if(request_object.action == 'get_marks'){
				document.getElementById("EAcatalog_container").innerHTML = answer;
			}
			
			if(request_object.action == 'get_models')
			{
				$(".EAcatalog_header_btn").removeClass('active');
				$("#EAcatalog_header_btn_models").addClass('active');
				
				document.getElementById("EAcatalog_content_models").innerHTML = answer;
				$("#EAcatalog_content_models").removeClass('hidden');
				
				document.getElementById("EAcatalog_header_btn_marks_span").innerHTML = request_object.marka_name;
				document.getElementById("EAcatalog_header_btn_models_span").innerHTML = 'Модель';
				document.getElementById("EAcatalog_header_btn_categories_span").innerHTML = 'Категории';
				document.getElementById("EAcatalog_header_btn_products_span").innerHTML = 'Товары';
				
				document.getElementById("EAcatalog_content_categories").innerHTML = '';
				document.getElementById("EAcatalog_content_products").innerHTML = '';
			}
			
			if(request_object.action == 'get_categories')
			{
				$(".EAcatalog_header_btn").removeClass('active');
				$("#EAcatalog_header_btn_categories").addClass('active');
				
				document.getElementById("EAcatalog_content_categories").innerHTML = answer;
				$("#EAcatalog_content_categories").removeClass('hidden');
				
				document.getElementById("EAcatalog_header_btn_models_span").innerHTML = request_object.model_name;
				document.getElementById("EAcatalog_header_btn_categories_span").innerHTML = 'Категории';
				document.getElementById("EAcatalog_header_btn_products_span").innerHTML = 'Товары';
				
				document.getElementById("EAcatalog_content_products").innerHTML = '';
			}
			
			if(request_object.action == 'get_products')
			{
				$(".EAcatalog_header_btn").removeClass('active');
				$("#EAcatalog_header_btn_products").addClass('active');
				
				document.getElementById("EAcatalog_content_products").innerHTML = answer;
				$("#EAcatalog_content_products").removeClass('hidden');
				
				// **********************************************************************************
				// **********************************************************************************
				
				if(document.getElementById("EA_searchInput")){
					// Считываем элементы input и list
					const EA_searchInput = document.querySelector("#EA_searchInput");
					const EA_list = document.querySelector("#EA_list");

					// Добавляем прослушиватель событий при вводе в input
					EA_searchInput.addEventListener("input", function () {
					  // Получаем поисковый запрос
					  const EA_searchTerm = this.value.toLowerCase();

					  // Перебираем элементы списка
					  for (let i = 0; i < EA_list.children.length; i++) {
						const item = EA_list.children[i];

						// Если поисковый запрос найден в тексте элемента, показываем его
						if (item.textContent.toLowerCase().indexOf(EA_searchTerm) !== -1) {
						  item.style.display = "block";
						} else {
						  item.style.display = "none";
						}
					  }
					});
				}

				// **********************************************************************************
				// **********************************************************************************
				
				document.getElementById("EAcatalog_header_btn_categories_span").innerHTML = request_object.category_name;
				document.getElementById("EAcatalog_header_btn_products_span").innerHTML = 'Товары';
				if(request_object.category2_name){
					document.getElementById("EAcatalog_header_btn_products_span").innerHTML = request_object.category2_name;
				}
			}
			
			if(request_object.action == 'get_product_all_info')
			{
				
				if(document.getElementById("EAcatalog_product_img_big_"+request_object.offer_id))
				{
					document.getElementById("EAcatalog_product_img_big_"+request_object.offer_id).innerHTML = answer;
					
					if($("#EAcatalog_product_img_big_"+request_object.offer_id+"_1")){
						$("#EAcatalog_product_img_big_"+request_object.offer_id+"_1").click();
					}
				}
				
				return;
			}
			
			//window.scrollTo(0, 0);
			
		},
		error: function(){
			document.getElementById("EAcatalog_container").innerHTML = 'EAcatalog NO loading...';
		}
	});
}




// Функция переключения по элементам: марка, модель и т.д.
function EAcatalog_header_show_box(name)
{
	if($("#EAcatalog_content_"+name)[0].hasChildNodes())
	{
		$(".EAcatalog_header_btn").removeClass('active');
		$("#EAcatalog_header_btn_"+name).addClass('active');
		
		$(".EA_content_box").addClass('hidden');
		$("#EAcatalog_content_"+name).removeClass('hidden');
	}
	else
	{
		$(".EAcatalog_header_btn.active").addClass('bg_red_active');
		setTimeout(() => $(".EAcatalog_header_btn.active.bg_red_active").removeClass('bg_red_active'), 300);
	}
}














// Функция отображения элементов определенной буквы
function EAcatalog_letter(letter){
	$("#EAcatalog_tab_content_no_data").addClass('hidden');
	$(".EAcatalog_nav_letters .active").removeClass('active');
	$("#EAcatalog_nav_letter_"+letter).addClass('active');
	$("#EAcatalog_container .EAcatalog_tab_element:not(.hidden)").addClass('hidden');
	if(letter == 'popular'){
		$("#EAcatalog_container .popular").removeClass('hidden');
	}else if(letter == 'all'){
		$("#EAcatalog_container .EAcatalog_tab_element").removeClass('hidden');
	}else{
		$("#EAcatalog_container .letter_"+letter).removeClass('hidden');
	}
	
	$(".EAcatalog_nav_filters .active").removeClass('active');
	$("#EAcatalog_nav_filter_all").addClass('active');
}

















//Добавление в корзину
function EAcatalog_addToCart(aid)
{
    
    //1
    var Product = JSON.parse(document.getElementById('EAcatalog_product_object_'+aid).innerHTML);
    
	var product_objects = new Array;
	product_objects.push(Product);
    
	//console.log('Объект добавленного в корзину товара:');
	//console.log(Product);
	
	//return;
	
    //4. Добавляем его в корзину
    jQuery.ajax({
        type: "POST",
        async: false, //Запрос синхронный
        url: "/content/shop/order_process/ajax_add_to_basket.php",
        dataType: "json",//Тип возвращаемого значения
        data: "product_objects="+encodeURIComponent(JSON.stringify(product_objects)),
        success: function(answer)
        {
            if(answer.status == true)
            {
				updateCartInfo();//Обновление корзины снизу
				showAdded();//Показываем лэйбл снизу
            }
            else
            {
                if(answer.code == "already")
                {
                    alert("Товар уже был добавлен ранее");
                }
                else
                {
                    alert(answer.message);
                }
            }
        }
    });
}//~function addToCart(aid)

















// После загрузки страницы
$(document).ready(function()
{
	// Устанавливаем cookie - для проверки на робота в скриптах
    var date = new Date(new Date().getTime() + 15552000 * 1000);
    document.cookie = "EAcatalog=1; path=/; expires=" + date.toUTCString();
	
	// Загружаем вкладки
	EAcatalog_loading('get_marks');
});
