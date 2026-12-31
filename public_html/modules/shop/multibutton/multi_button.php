<?php

require_once($_SERVER["DOCUMENT_ROOT"] . "/config.php");
$DP_Config = new DP_Config;

//Подключение к БД
try {
	$db_link = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
	exit("No DB connect");
}
$db_link->query("SET NAMES utf8;");


$SQL_select = "SELECT *  FROM `multibutton`";
$query = $db_link->prepare($SQL_select);
$query->execute();
$result_mb = $query->fetchAll();
$result = $result_mb[0];

if ($result["public"] == '1') {

	$placement = (isset($result["placement"]) && !empty($result["placement"])) ? $result["placement"] : 'bottomRight';

?>
	<link href="/modules/shop/multibutton/multibutton.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet">
	<div class="multi-button <?= $placement; ?>">
		<div role="button" class="multi-button__toggle is-animating" style="background: <?= $result["color"]; ?>;"></div>
		<ul class="multi-button__submenu">
			<?php if (!empty($result["vk"])) : ?>
				<li>
					<span>Напишите нам в группу ВК</span>
					<a href="https://vk.me/<?= $result["vk"]; ?>" class="vk" target="_blank" rel="nofollow noopener"><i class="fa fa-vk" aria-hidden="true"></i></a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["max"])) : ?>
				<li>
					<span>Напишите нам в Max</span>
					<a href="https://max.ru/<?= $result["max"]; ?>" class="max" rel="nofollow noopener">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 720" width="24" height="24">
							<path fill="#fff" d="M350.4,9.6C141.8,20.5,4.1,184.1,12.8,390.4c3.8,90.3,40.1,168,48.7,253.7,2.2,22.2-4.2,49.6,21.4,59.3,31.5,11.9,79.8-8.1,106.2-26.4,9-6.1,17.6-13.2,24.2-22,27.3,18.1,53.2,35.6,85.7,43.4,143.1,34.3,299.9-44.2,369.6-170.3C799.6,291.2,622.5-4.6,350.4,9.6h0ZM269.4,504c-11.3,8.8-22.2,20.8-34.7,27.7-18.1,9.7-23.7-.4-30.5-16.4-21.4-50.9-24-137.6-11.5-190.9,16.8-72.5,72.9-136.3,150-143.1,78-6.9,150.4,32.7,183.1,104.2,72.4,159.1-112.9,316.2-256.4,218.6h0Z" />
						</svg>
					</a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["tme"])) : ?>
				<li>
					<span>Напишите нам в Telegram</span>
					<a href="https://t.me/<?= $result["tme"]; ?>" class="tme" target="_blank" rel="nofollow noopener">
					<svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M20.65 4.1052L2.93388 10.6219C1.72482 11.0851 1.73182 11.7285 2.71205 12.0154L7.2605 13.3689L17.7843 7.03519C18.2819 6.74638 18.7365 6.90175 18.3628 7.21819L9.83648 14.5584H9.83448L9.83648 14.5594L9.52273 19.0315C9.98237 19.0315 10.1852 18.8304 10.443 18.5931L12.6523 16.5438L17.2477 19.7817C18.095 20.2268 18.7036 19.998 18.9144 19.0334L21.931 5.47202C22.2398 4.29107 21.4584 3.75635 20.65 4.1052Z" fill="#fff"/>
					</svg>
					</a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["whatsapp"])) : ?>
				<li>
					<span>Напишите нам в чат Whatsapp</span>
					<a href="https://wa.me/<?= $result["whatsapp"]; ?>" class="whatsapp" rel="nofollow noopener"><i class="fa fa-whatsapp" aria-hidden="true"></i></a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["viber"])) : ?>
				<li>
					<span>Позвоните нам через Viber</span>
					<a href="viber://chat?number=%2B<?= $result["viber"]; ?>" class="viber" rel="nofollow noopener">
						<svg width="30px" height="30px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="none">
							<path d="M12.743 13.455s.356.03.547-.206l.374-.47c.18-.232.614-.38 1.04-.144a11.005 11.005 0 0 1 .928.593c.282.207.86.69.862.69.276.233.34.574.152.934l-.002.008a3.896 3.896 0 0 1-.777.957l-.007.005q-.401.335-.789.381a.522.522 0 0 1-.115.008 1.05 1.05 0 0 1-.335-.052l-.009-.012c-.398-.113-1.062-.394-2.169-1.004a12.917 12.917 0 0 1-1.822-1.204 9.553 9.553 0 0 1-.82-.727l-.027-.027-.028-.028-.028-.027-.027-.028a9.553 9.553 0 0 1-.727-.82A12.93 12.93 0 0 1 7.76 10.46c-.61-1.107-.891-1.77-1.004-2.17l-.012-.008a1.05 1.05 0 0 1-.051-.335.506.506 0 0 1 .007-.115q.048-.387.382-.79l.005-.007a3.888 3.888 0 0 1 .957-.777l.007-.001c.36-.188.702-.124.934.15.002.001.484.58.69.862a11.005 11.005 0 0 1 .593.929c.237.425.089.86-.144 1.04l-.47.373c-.237.192-.206.548-.206.548s.696 2.633 3.295 3.296zm-.878-7.875a.253.253 0 0 0-.256.252.253.253 0 0 0 .252.254c1.353.01 2.454.447 3.356 1.326.894.872 1.351 2.057 1.363 3.611a.253.253 0 0 0 .254.252.253.253 0 0 0 .252-.255c-.013-1.654-.517-2.996-1.516-3.97-.99-.965-2.242-1.46-3.705-1.47Zm.463 1.313a.253.253 0 0 0-.271.234.253.253 0 0 0 .234.271c.966.071 1.682.387 2.205.957.524.573.773 1.27.754 2.141a.253.253 0 0 0 .248.258.253.253 0 0 0 .258-.246c.021-.978-.276-1.827-.887-2.494-.617-.674-1.48-1.044-2.54-1.121Zm.379 1.357a.253.253 0 0 0-.266.24.253.253 0 0 0 .239.266c.436.023.73.146.93.351.198.206.32.516.343.971a.253.253 0 0 0 .264.24.253.253 0 0 0 .24-.263c-.027-.537-.18-.984-.484-1.3-.305-.314-.743-.478-1.266-.505Zm6.636-4.3c-.497-.458-2.506-1.916-6.98-1.936 0 0-5.275-.318-7.847 2.041-1.431 1.432-1.935 3.527-1.988 6.125-.053 2.597-.122 7.465 4.57 8.785h.005L7.1 20.98s-.03.815.507.981c.65.202 1.03-.418 1.65-1.086.341-.367.811-.905 1.165-1.317 3.21.27 5.678-.347 5.958-.439.648-.21 4.315-.68 4.91-5.547.616-5.017-.297-8.19-1.947-9.621Zm.544 9.262c-.504 4.064-3.478 4.32-4.026 4.496-.233.075-2.401.614-5.127.436 0 0-2.031 2.45-2.666 3.088-.099.1-.215.14-.293.12-.11-.027-.14-.156-.138-.345l.017-3.347s-.002 0 0 0c-3.97-1.102-3.738-5.246-3.693-7.415.045-2.17.453-3.947 1.664-5.143C7.8 3.132 12.28 3.426 12.28 3.426c3.784.017 5.598 1.157 6.018 1.538 1.396 1.196 2.108 4.056 1.588 8.247z" class="cls-1" fill="#fff" style="stroke-width:.0300125"/>
						</svg>
					</a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["phone"])) : ?>
				<li>
					<span>Позвоните нам по мобильной связи</span>
					<a href="tel:+<?= $result["phone"]; ?>" class="phone" rel="nofollow noopener"><i class="fa fa-phone" aria-hidden="true"></i></a>
				</li>
			<?php endif; ?>
			<?php if (!empty($result["insta"])) : ?>
				<li>
					<span>Свяжитесь с нами в Instagram</span>
					<a href="https://www.instagram.com/<?= $result["insta"]; ?>" class="instagram" rel="nofollow noopener"><i class="fa fa-instagram"></i></a>
				</li>
			<?php endif; ?>
		</ul>
	</div>


	<script>
		jQuery(document).ready(function() {
			jQuery(document).on('click', '.multi-button__toggle', function() {
				jQuery(this).toggleClass('active');
			});
			jQuery(document).mouseup(function(e) {
				let container_toggle = $(".multi-button");
				if (container_toggle.has(e.target).length === 0) {
					if (jQuery('.multi-button__toggle').hasClass('active')) {
						jQuery('.multi-button__toggle').removeClass('active');
					}
				}
			});
		});
	</script>

<?php
}
?>