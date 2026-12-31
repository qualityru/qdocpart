<?php
/*
Модуль нижней панели
*/
defined('_ASTEXE_') or die('No access');

//Маска ввода телефона
require_once($_SERVER["DOCUMENT_ROOT"] . "/lib/inputmask/phone_mask.php");

//Для работы с пользователем
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
$user_session = DP_User::getUserSession();
?>

<div class="bottom-border">
</div>
<nav class=" navbar navbar-fixed-bottom">
	<div class="container-fluid">

		<button class="btn btn-ar btn-sm btn-gray bottom-button hidden-sm hidden-xs" onclick="location = '/zapros-prodavczu';">
			<i class="fa fa-sm fa-rocket text-primary"></i>
			Запрос продавцу
		</button>

		<?php
		// ------------------------------------------------------------------------------------------------
		// START РЕДАКТИРОВАНИЕ ДОПОЛНИТЕЛЬНОГО ТЕКСТА ДЛЯ АДМИНИСТРАТОРА
		//Для администратора добавляем возможность перехода на редактирование текста
		require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/dp_user.php"); //Класс пользователя
		$user_id = DP_User::getUserId();

		if ($user_id > 0) {
			//Получаем список групп, допущенных к управлению бэкэндом
			$backend_groups_list = array(); //Список групп, допущенных до бэкэнда
			$backend_groups_list = getBackendGroups(NULL, $backend_groups_list); //ПОЛУЧАЕМ СПИСОК ГРУПП, ДОПУЩЕННЫХ К БЭКЭНДУ


			//Получаем список групп, к котором относится данный пользователь
			$user_groups_list = array();
			$stmt = $db_link->prepare('SELECT * FROM `users_groups_bind` WHERE `user_id` = :user_id;');
			$stmt->bindValue(':user_id', $user_id);
			$stmt->execute();
			while ($user_group_record = $stmt->fetch(PDO::FETCH_ASSOC)) {
				array_push($user_groups_list, $user_group_record["group_id"]);
			}

			//Теперь ищем первое совпадение элементов списка backend_groups_list и user_groups_list
			//Если есть совпадение - есть допуск, если совпадения нет $auth_result = false;
			$access_denied = true; //Доступ запрещен (в бэкенд)
			for ($i = 0; $i < count($backend_groups_list); $i++) {
				for ($j = 0; $j < count($user_groups_list); $j++) {
					if ($backend_groups_list[$i] == $user_groups_list[$j]) {
						//!!!Есть допуск!
						$access_denied = false;
						//...ЗДЕСЬ ВЫВОДИМ ВОЗМОЖНОСТЬ ПЕРЕХОДА НА РЕДАКТИРОВАНИЕ ДОПОЛНИТЕЛЬНОГО ТЕКСТА ДЛЯ ДАННОЙ СТРАНИЦЫ
						?>
						<button class="btn btn-ar btn-sm btn-gray bottom-button hidden-sm hidden-xs" onclick="document.getElementById('link_to_url_text_edit').click();">
							<i class="fa fa-sm fa-edit text-primary"></i>
							Текст URL
						</button>
						<a id="link_to_url_text_edit" class="hidden" href="/<?php echo $DP_Config->backend_dir; ?>/content/dopolnitelnye-teksty/dopolnitelnyj-tekst?url=<?php echo urlencode(getPageUrl()); ?>" target="_blank">Текст URL</a>
						<?php
						break;
					}
				}
				if (!$access_denied) break;
			} //~for($i)
		}

		// -----------------------------
		//Рекурсивная функция получения линейного списка групп для бэкэнда
		function getBackendGroups($parent_group_id, $backend_groups_list)
		{
			global $db_link;
			global $DP_Config;

			//Первый вызов метода - получаем верхнюю группу бэкэнда
			if ($parent_group_id == NULL) {
				$stmt = $db_link->prepare('SELECT * FROM `groups` WHERE `for_backend` = :for_backend;');
				$stmt->bindValue(':for_backend', 1);
				$stmt->execute();
				$group_for_backend_record = $stmt->fetch(PDO::FETCH_ASSOC);
				array_push($backend_groups_list, $group_for_backend_record["id"]); //Добавляем основную группу для бэкэнда

				if ($group_for_backend_record["count"] == 0) {
					return $backend_groups_list;
				} else {
					return getBackendGroups($group_for_backend_record["id"], $backend_groups_list); //Рекурсивный вызов для вложенных
				}
			} else //Был рекурсивный вызов - добавляем влоеженные группы
			{
				$stmt = $db_link->prepare('SELECT * FROM `groups` WHERE `parent` = :parent;');
				$stmt->bindValue(':parent', $parent_group_id);
				$stmt->execute();
				while ($group_record = $stmt->fetch(PDO::FETCH_ASSOC)) {
					array_push($backend_groups_list, $group_record["id"]); //Добавляем вложенную группу

					if ($group_record["count"] > 0) {
						$backend_groups_list = getBackendGroups($group_record["id"], $backend_groups_list); //Рекурсивный вызов для вложенных
					}
				}
			}

			return $backend_groups_list; //Возвращаем рекурсивно заполненный список групп
		}
		// -----------------------------


		// END РЕДАКТИРОВАНИЕ ДОПОЛНИТЕЛЬНОГО ТЕКСТА ДЛЯ АДМИНИСТРАТОРА
		// ------------------------------------------------------------------------------------------------
		?>






		<ul class="nav navbar-nav navbar-right bottom-ul">

			<li>
				<span id="mark_compare_popup_added" class="badge-primary badge-round panel-primary hidden ">
					Добавлено
				</span>

				<a href="/shop/sravneniya">
					<i class="fa fa-copy fa-flip-horizontal bottom-icon"></i>
					<span class="bottom-label hidden-xs">
						Сравнение
					</span>
					<span class="badge badge-primary badge-round " id="compare_count"></span>
				</a>
			</li>

			<?php
			//-------------------------------------------------------------------------------------------------
			?>


			<li>
				<span id="mark_bookmarks_popup_added" class="badge-primary badge-round panel-primary hidden ">
					Добавлено
				</span>

				<a href="/shop/zakladki">
					<i class="fa fa-bookmark-o bottom-icon"></i>
					<span class="bottom-label hidden-xs">
						Закладки
					</span>
					<span class="badge badge-primary badge-round " id="bookmarks_count"></span>
				</a>
			</li>

			<?php
			//-------------------------------------------------------------------------------------------------
			?>

			<li>
				<span id="mark_popup_added" class="badge-primary badge-round panel-primary hidden ">
					Добавлено
				</span>

				<a href="/shop/cart">
					<i class="fa fa-shopping-cart bottom-icon"></i>
					<span class="bottom-label hidden-xs">
						Корзина
					</span>
					<span class="badge badge-primary badge-round " id="cart_items_count"></span>
					<span id="cart_items_sum" class="hidden-xs"></span>
				</a>
			</li>
		</ul>

	</div>
</nav>