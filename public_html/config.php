<?php
require_once __DIR__.'/bootstrap_env.php';

class DP_Config
{
	//Общие настройки сайта:
	public $site_name = 'ENV'; //Название сайта
	public $domain_path = 'ENV'; //Домен сайта (DOCPART_DOMAIN_PATH, только ENV — без UI)
	public $backend_dir = 'ENV'; //Каталог бэкэнда (DOCPART_ADMIN_DIR)
	public $list_page_limit = 'ENV'; //Количество элементов на странице списка
	public $min_password_len = 'ENV'; //Минимальная длина пароля
	public $description_tag = 'ENV'; //Тег description
	public $keywords_tag = 'ENV'; //Тег keywords
	public $allow_edit_system_content = 'ENV'; //Разрешить редактирование системных материалов
	public $show_phone_mask = 'ENV';/*Показывать маску ввода телефона*/
	public $country_phone_mask = 'ENV';/*Страна маски ввода телефона*/
	public $is_async_search = 'ENV';/*Включить асинхронную проценку*/
	public $show_agreement_in_login = 'ENV'; /*Отображать чекбоксы согласия в форме авторизации*/


	//Настройки вывода title
	public $show_page_title = 'ENV'; //Показывать заголовок страницы
	public $show_site_name = 'ENV'; //Показывать название сайта
	public $page_title_first = 'ENV'; //Заголовок страницы перед названием сайта

	//Настройка обновлений
	public $update_server = 'ENV'; //Сервер обновлений (DOCPART_UPDATE_SERVER)
	public $product = 'ENV'; //Продукт

	//Настройки БД (DOCPART_DB_*)
	public $host = 'ENV';/*Сервер БД*/
	public $user = 'ENV';/*Пользователь БД*/
	public $password = 'ENV';/*Пароль БД*/
	public $db = 'ENV';/*Основная БД*/

	//Для акцивации пользователей
	public $secret_succession = 'ENV';/*Код, добавляемый в md5 (DOCPART_SECRET_SUCCESSION)*/

	// Настройки почты (DOCPART_MAIL_*)
	public $from_name = 'ENV'; //Имя отправителя
	public $from_email = 'ENV'; //Адрес отправителя
	public $smtp_mode = 'ENV'; //Режим отправки через SMTP-авторизацию. enabled or disabled (включен или выключен)
	public $smtp_encryption = 'ENV'; //Шифрование
	public $smtp_host = 'ENV'; //Хост почтового сервера
	public $smtp_port = 'ENV'; //Порт почтового сервера
	public $smtp_username = 'ENV'; //Имя пользователя почтового сервера
	public $smtp_password = 'ENV'; //Пароль почтового сервера


	//Интернет-магазин:
	public $products_count_for_page = 'ENV';/*Количество товаров на одну страницу по умолчанию*/
	public $product_url = 'ENV';/*Как вывоить url страниц товаров*/
	public $tech_key = 'ENV';/*Ключ для вызовов скриптов протокола управления заказами*/
	public $products_table_mode = 'ENV';/*Формат таблицы найденных товаров*/
	public $shop_currency = 'ENV';/*Валюта магазина*/
	public $currency_show_mode = 'ENV';/*Вариант обозначения валюты*/
	public $price_rounding = 'ENV';/*Округление цен*/
	public $ucats_login = 'ENV';/*Логин каталога Ucats*/
	public $ucats_password = 'ENV';/*Пароль каталога Ucats*/
	public $ucats_shiny = 'ENV';/*Показывать каталог Ucats-Шины на главной*/
	public $ucats_disks = 'ENV';/*Показывать каталог Ucats-Диски на главной*/
	public $ucats_accessories = 'ENV';/*Показывать каталог Ucats-Аксессуры на главной*/
	public $ucats_to = 'ENV';/*Показывать каталог Ucats-ТО на главной*/
	public $ucats_oil = 'ENV';/*Показывать каталог Ucats-Масла на главной*/
	public $ucats_akb = 'ENV';/*Показывать каталог Ucats-АКБ на главной*/
	public $ucats_caps = 'ENV';/*Показывать каталог Ucats-Колпаки на главной*/
	public $ucats_bolty = 'ENV';/*Показывать каталог Ucats-Болты на главной*/
	public $ucats_part_info = 'ENV';/*Включить сервис Ucats-part_info (характеристики и картинки по товару)*/
	public $suppliers_api_debug = 'ENV';/*Включить отладку API поставщиков*/
	public $catalogue_html_way = 'ENV';/*Способ отображения каталога для покупателя (пагинация/асинхронно)*/
	public $levam_code = 'ENV';/*Код для подключения виджета каталога Levam OEM*/
	public $ucats_url = 'ENV';/*URL каталога Ucats*/
	public $api_ucats_url = 'ENV';/*URL каталога Ucats (API каталога Ucats)*/
	public $partial_payment = 'ENV';/*Вкл-выкл функции частичной оплаты заказов*/
	public $partial_payment_min_percent = 'ENV';/*Минимальный процент при частичной оплате заказа клиентом*/
	public $client_overdraft = 'ENV';/*Вкл-выкл овердравт клиента*/
	public $client_overdraft_value = 'ENV';/*Допустимый овердравт клиента*/
	public $order_without_auth = 'ENV';/*Вкл-выкл функции покупки без регистрации*/
	public $ucats_filter_brends = 'ENV';/*Фильтр брендов Ucats*/
	public $order_pay_on_place = 'ENV';/*Вкл-выкл кнопки Оплата при получении*/
	public $orders_statuses_notifications_settings = 'ENV';/*Настройка отправки уведомлений по конкретным статусам*/
	public $ucats_crosses = 'ENV';/*Вкл-выкл запроса кроссов от ucats*/
	public $max_time_answer_storage = 'ENV';/*Максимальное время ожидания ответа склада, сек.*/
	public $simple_register_available = 'ENV'; /*Вкл-выкл простую регистрацию/авторизацию по телефону*/
	public $section_send_request = 'ENV'; /*Отображение секции VIN запроса на главной*/


	//Настройки почты для загрузки прайс-листов
	public $prices_email_server = 'ENV';/*Почтовый сервер*/
	public $prices_email_encryption = 'ENV';/*Шифрование*/
	public $prices_email_port = 'ENV';/*Порт*/
	public $prices_email_username = 'ENV';/*Пользователь*/
	public $prices_email_password = 'ENV';/*Пароль*/



	//Технические настройки
	public $tmp_dir_prices_upload = 'ENV';/*Путь к временному каталогу для загрузки прайс-листов*/
	public $php_cli = 'ENV';/*Команда запуска PHP CLI в заданиях cron, например php или php8.4 (DOCPART_PHP_CLI, только ENV — без UI)*/

	public $show_cookie = 'ENV';/*Показывать предупреждение о сборе куки на сайте*/


	public $chpu_search_config = array(
		"chpu_search_on" => true, //Поиск через ЧПУ включен

		"slash_code" => "&ms;", //Код для слеша в наименовании производителя

		//ДАЛЕЕ КОНФИГУРАЦИЯ УРОВНЕНИЙ ЧПУ:


		"level_1" => array("url" => "parts", "h1" => "Запчасти", "title_tag" => "Раздел поиска автозапчастей по артикулу", "description_tag" => "Раздел поиска автозапчастей по артикулу с ценами и наличием", "keywords_tag" => "поиск автозапчастей, поиск автозапчастей по артикулу", "content_type" => "text", "content" => "<div class=\"col-md-12\">Раздел поиска автозапчастей по артикулу - корневая страница. Здесь ничего нет. Введите артикул в текстовую строку и нажмите Enter.</div>"), //Конфигурация для первого раздела. URL строгий (задается здесь). Здесь только один вариант - корневой раздел ЧПУ-проценки. Аргументы для подстановки в содержимое и метаданные не доступны. Но, можно менять содержимое и метаданные. Если содержимое - php-скрипт, то, путь указывать от корня сайта, начиная со знака / (точно накже и для других уровней) 



		"level_2" => array(
			"mode_1" => array("url" => "brands", "h1" => "Бренды", "title_tag" => "Раздел получения брендов по артикулу", "description_tag" => "Раздел получения брендов при поиске по артикулу", "keywords_tag" => "производители автозапчастей, названия производителей автозапчастей", "content_type" => "text", "content" => "<div class=\"col-md-12\">Раздел получения брендов по артикулу. Здесь ничего нет. Введите артикул в текстовую строку и нажмите Enter.</div>"), //Первый режим второго уровня. URL строгий (задается здесь). Логический промежуточный раздел для подбора производителей по артикулу. Аргументы для подстановки в содержимое и метаданные не доступны. Но, можно менять содержимое и метаданные.


			"mode_2" => array("url" => "all", "h1" => "Без учета бренда", "title_tag" => "Поиск автозапчастей по артикулу без учета бренда", "description_tag" => "Поиск автозапчастей по артикулу без учета бренда - наличие и цены", "keywords_tag" => "любые запчасти, поиск запчастей без учета производителя, наличие цены автозапчастей по артикулу", "content_type" => "text", "content" => "<div class=\"col-md-12\">Это логический раздел ЧПУ-проценки, который используется в случае, если производитель по артикулу не был найден. Здесь ничего нет. Введите артикул в текстовую строку и нажмите Enter.</div>"), //Второй режим второго уровня. URL строгий (задается здесь). Случай, когда при поиске по артикулу не был найден ни один производитель. В этом случае пользователь был переброшен на поиск остатков по тем поставщикам, у которых нет уточнения по бренду. В этом случае на втором разделе выбирается этот режим. Аргументы для подстановки в содержимое и метаданные не доступны. Но, можно менять содержимое и метаданные.


			"mode_3" => array("h1" => "Бренд <manufacturer>", "title_tag" => "Автозапчасти с брендом <manufacturer>", "description_tag" => "Автозапчасти с брендом <manufacturer> с ценами и наличием в интернет-магазине", "keywords_tag" => "бренд <manufacturer>, автозапчасти с брендом <manufacturer>, описание бренда <manufacturer>", "content_type" => "text", "content" => "<div class=\"col-md-12\">Корневой раздел бренда <manufacturer>. Информация не заполнена. Введите артикул в текстовую строку и нажмите Enter.</div>") //Третий режим второго уровня. URL динамический (в адресную строку может вводиться произвольное значение). Случай, когда на втором уровне указан конкретный производитель. Можно менять содержимое и метаданные. Кроме этого, можно использовать код <manufacturer> в содержимом и метаданных, который заменится на название производителя

		), //Конфигурация для второго раздела


		//Третий уровень. На нем ВСЕГДА АРТИКУЛ
		"level_3" => array(
			"mode_1" => array("h1" => "Товары с артикулом <article>", "title_tag" => "Подбор товаров с артикулом <article>", "description_tag" => "Подбор автотоваров с артикулом <article>", "keywords_tag" => "бренды с артикулом <article>, <article>, автозапчасти <article>"), //Первый режим третьего уровня. Случай, когда на втором уровне тоже mode_1. Т.е. пользователь перешел на поиск по артикулу из поисковой строки - идет подбор брендов по артикулу. Содержимое менять НЕЛЬЗЯ, т.к. страница выводится скриптом проценки. Метаданные менять МОЖНО. Можно использовать код <article> в метаданных, который заменится на строку артикула


			"mode_2" => array("h1" => "Цены и наличие ВСЕХ товаров с артикулом <article>", "title_tag" => "Цены и наличие ВСЕХ товаров с артикулом <article> без учета производителя", "description_tag" => "Цены и наличие ВСЕХ товаров с артикулом <article> без учета производителя, поскольку он не был найден", "keywords_tag" => "цены на товары с артикулом <article>, цены <article>, автозапчасти <article>"), //Второй режим третьего уровня. Случай, когда на втором уровне тоже mode_2. Т.е. когда при поиске по артикулу не был найден ни один производитель - идет переброс сюда на поиск остатков по тем поставщикам, у которых нет уточнения по бренду. Т.е. здесь уже идет показ цен. Содержимое менять НЕЛЬЗЯ, т.к. страница выводится скриптом проценки. Метаданные менять МОЖНО. Кроме этого, можно использовать код <article> в метаданных, который заменится на строку артикула



			"mode_3" => array("h1" => "Цены и наличие <manufacturer> <article>", "title_tag" => "Цены и наличие на товар <manufacturer> <article>", "description_tag" => "Цены и наличие на товар <manufacturer> <article> в интернет-магазине", "keywords_tag" => "<manufacturer> <article>, товар <manufacturer> <article>, <manufacturer> <article> купить в интернет-магазине") //Третий режим третьего уровня. Когда на втором уровне тоже mode_3. Т.е. когда был наден и явно указан конкретный производитель. Т.е. эта страница, на которой покупатель видит цены и наличие товара с конкретным производителем и артикулом. URL и второго и третьего уровня - динамический. Содержимое менять НЕЛЬЗЯ, т.к. страница выводится скриптом проценки. Метаданные менять МОЖНО. Кроме этого, можно использовать коды <article> и <manufacturer> в метаданных, которые заменятся на строку артикула и название производителя
		)

	);/*Конфигурация для ЧПУ-проценки*/

	//Настройки UCatalog
	public $UCatalog_active = 'ENV';/*Показывать каталог*/
	public $type_show_cars = 'ENV';/*Показывать вкладку Легковые*/
	public $type_show_trucks = 'ENV';/*Показывать вкладку Грузовые*/
	public $type_show_moto = 'ENV';/*Показывать вкладку Мотоциклы*/

	public $popular_cars = 'ENV';/*Список популярных марок для вкладки Легковые*/
	public $popular_trucks = 'ENV';/*Список популярных марок для вкладки Грузовые*/
	public $popular_moto = 'ENV';/*Список популярных марок для вкладки Мотоциклы*/

	public $filter_cars = 'ENV';/*Список скрытых марок для вкладки Легковые*/
	public $filter_trucks = 'ENV';/*Список скрытых марок для вкладки Грузовые*/
	public $filter_moto = 'ENV';/*Список скрытых марок для вкладки Мотоциклы*/

	//Настройки страницы проценки
	public $outer_sort_field = 'ENV';/*Поле внешней сортировки*/
	public $sort_asc_desc = 'ENV';/*Направление сортировки*/
	public $inner_sort_field = 'ENV';/*Поле внутренней сортировки*/
	public $flag_time_head = 'ENV';/*Поднимать позиции с определенным сроком выше остальных*/
	public $max_time_to_exe = 'ENV';/*Максимальный срок позиций, которые необходимо поднимать выше остальных*/
	public $view_manufacturer_filter = 'ENV';/*Показывать фильтр производителей*/
	public $view_storage_filter = 'ENV';/*Показывать фильтр складов*/
	public $show_filter = 'ENV';/*Развернуть фильтр*/
	public $show_search_string = 'ENV';/*Показывать строку поиска*/
	public $show_range_blocks = 'ENV';/*Показывать блоки: Цена доставки, Сроки доставки, Наличие*/
	public $local_crosses = 'ENV';/*Использовать локальную таблицу кроссов*/
	public $list_brends_crosses = 'ENV';/*Использовать таблицу кроссов для формирования производителей*/

	public $return_available = 'ENV'; //Включить возвраты
	public $retention_percentage = 'ENV'; //Процент удержания
	public $retention_percentage_text = 'ENV'; //Уведомление при оформлении возврата

	public $cross_analogs_notify_ebable = 'ENV'; //Вкл Выкл уведомление об использовании кроссов и аналогов
	public $cross_analogs_notify_text = 'ENV'; //Текст уведомления об использовании кроссов и аналогов
	public $cache_version = 'ENV'; //timestamp версия кэша для сброса
	public $paid_required = 'ENV'; //Полная предоплата

	public $apikey_yandex = 'ENV'; //Yandex API ключ - JavaScript API и HTTP Геокодер
	public $api_storages_logs_enable = 'ENV'; //Включить модуль опроса поставщиков в проценке

	public $way_add_reserve = 'ENV'; /*Способ резервирования складского товара - в корзине или при оформлении заказа */
	public $cart_design_type = 'ENV'; /*Вариант отображения корзины*/
	public $cart_position_remove_time = 'ENV'; /*Срок хранения позиций для Брошенной корзины в минутах*/

	//Настройки микроразметки
	public $seo_markup_site_description = 'ENV'; //Описание сайта для микроразметки на всех страницах
	public $seo_markup_country_tag = 'ENV'; //Буквенный код страны для микроразметки на всех страницах
	public $seo_markup_locale_tag = 'ENV'; //Буквенный код локализации для микроразметки на всех страницах
	public $seo_markup_currency_tag = 'ENV'; //Буквенный код валюты для микроразметки на всех страницах
	public $seo_markup_postal_tag = 'ENV'; //Почтовый код для микроразметки на всех страницах Компания, Организация
	public $seo_markup_opens_hours = 'ENV'; //Режим работы начало открытие для микроразметки на всех страницах Компания, Организация
	public $seo_markup_closes_hours = 'ENV'; //Режим работы конец закрытие для микроразметки на всех страницах Компания, Организация
	public $seo_markup_price_range_tag = 'ENV'; //Диапазон цены в магазине для микроразметки на всех страницах Компания, Организация

	//Другие настройки
	public $docpart_token = 'ENV';/*Токен для микросервисов Docpart*/

	public $order_single_page_enable = 'ENV';/*Одностраничный заказ*/
	public $order_single_page_paid_required = 'ENV';/*Одностраничный заказ. Полная предоплата*/

	public function __construct()
	{
		$this->applyEnvBackedParameters();
	}

	/**
	 * Скалярные свойства: значение из ENV (config_items.env_name / DOCPART_*).
	 * Имена совпадают с config_items.env_name; исключения — в $envNameOverrides.
	 */
	private function applyEnvBackedParameters(): void
	{
		static $envNameOverrides = [
			'domain_path' => 'DOCPART_DOMAIN_PATH',
			'backend_dir' => 'DOCPART_ADMIN_DIR',
			'update_server' => 'DOCPART_UPDATE_SERVER',
			'secret_succession' => 'DOCPART_SECRET_SUCCESSION',
			'host' => 'DOCPART_DB_HOST',
			'user' => 'DOCPART_DB_USER',
			'password' => 'DOCPART_DB_PASSWORD',
			'db' => 'DOCPART_DB_NAME',
			'from_name' => 'DOCPART_MAIL_FROM_NAME',
			'from_email' => 'DOCPART_MAIL_FROM_EMAIL',
			'smtp_mode' => 'DOCPART_MAIL_SMTP_MODE',
			'smtp_encryption' => 'DOCPART_MAIL_SMTP_ENCRYPTION',
			'smtp_host' => 'DOCPART_MAIL_SMTP_HOST',
			'smtp_port' => 'DOCPART_MAIL_SMTP_PORT',
			'smtp_username' => 'DOCPART_MAIL_SMTP_USERNAME',
			'smtp_password' => 'DOCPART_MAIL_SMTP_PASSWORD',
		];

		foreach (get_object_vars($this) as $property => $value) {
			if ($property === 'chpu_search_config') {
				continue;
			}

			$envName = $envNameOverrides[$property] ?? ('DOCPART_' . strtoupper($property));
			$this->applyEnvString($property, $envName);
		}
	}

	/**
	 * Подставляет значение свойства из ENV (если переменная задана).
	 */
	private function applyEnvString(string $property, string $envName): void
	{
		if (!property_exists($this, $property)) {
			return;
		}

		$value = $_ENV[$envName] ?? $_SERVER[$envName] ?? null;
		if ($value === null) {
			return;
		}

		$this->$property = (string) $value;
	}

	public function roundPrice($price)
	{
		// Базовое округление до двух знаков после запятой
		$work_price = number_format($price, 2, '.', '');

		// Округление цены в зависимости от настроек
		if ($this->price_rounding == '1') //Без копеечной части
		{
			if ($work_price > (int)$work_price) {
				$work_price = (int)$work_price + 1;
			} else {
				$work_price = (int)$work_price;
			}
		} else if ($this->price_rounding == '2') //До 5 руб
		{
			$work_price = (int)$work_price;
			$price_str = (string)$work_price;
			$price_str_last_char = (int)$price_str[strlen($price_str) - 1];
			if ($price_str_last_char > 0 && $price_str_last_char < 5) {
				$work_price = $work_price + (5 - $price_str_last_char);
			} else if ($price_str_last_char > 5 && $price_str_last_char <= 9) {
				$work_price = $work_price + (10 - $price_str_last_char);
			}
		} else if ($this->price_rounding == '3') //До 10 руб
		{
			$work_price = (int)$work_price;
			$price_str = (string)$work_price;
			$price_str_last_char = (int)$price_str[strlen($price_str) - 1];
			if ($price_str_last_char != 0) {
				$work_price = $work_price + (10 - $price_str_last_char);
			}
		} else if ($this->price_rounding == '4') //До 50 руб
		{
			$num = (int)$work_price;
			$result = (50 - $num % 100);
			if ($result == 50)
				$num =  $num;
			else if ($num > 0)
				$num =  $num + (50 - $num % 100);
			else
				$num = $num + (50 - $num % 100) + 50;

			$work_price = $num;
		}

		return $work_price;
	}
}