<?php
defined('_ASTEXE_') or die('No access');

if(!empty($slider_images))
{
?>
	<div class="slider_box">
		<div class="row">
			<script defer type="text/javascript" src="/modules/templates/slider_banner/slider_old/js/jquery.flexisel.js"></script>
			<link href="/modules/templates/slider_banner/slider_old/css/style.css?v=<?= $DP_Config->cache_version ;?>" rel="stylesheet" type="text/css"/>
			<div class="col-lg-12">
				<ul id="flexiselDemo3">
					<?php
						foreach($slider_images as $img)
						{
							if(!empty($img['link']))
							{
								echo '<li><a href="'. $img['link'] .'"><img class="navbar-inverse" src="'. $img['image'] .'" /></a></li>';
							}
							else
							{
								echo '<li><img class="navbar-inverse" src="'. $img['image'] .'" /></li>';
							}
						}
					?>
				</ul>
			</div>
		</div>
	</div>
	<script type="text/javascript">
		$(window).load(function() {
			$("#flexiselDemo3").flexisel({
				visibleItems: <?= $slider_count_images ;?>,// Количество отображаемых картинок на странице
				itemsToScroll: <?= $slider_count_images_swipe ;?>,// Количество картинок которые нужно пролистать при клике
				autoPlay: {
					enable: true,
					interval: <?= $slider_speed ;?>,// Время через которое листать картинки
					pauseOnHover: true
				}
			});
			<?php
			// Если в настройках шаблона включено отображение меню категорий товаров раскрытым и открыта главная страница
			if($DP_Content->main_flag && !empty($DP_Template->data_value->menu_category_show)){
			?>
				if ($(window).width() >= 1200){
					if ($('.keep_open').length > 0){
						if(!$('.keep_open').hasClass('open_t')){
							$('.nav .panel-collapse').collapse('hide');
							$('.nav .dropdown-menu').removeClass('open_t');
							$('.keep_open').addClass('open_t');
							$(".slider_box ").css('margin','0px 0px 0px 200px');
						}
						<?php
						if($DP_Template->data_value->header_style == 'no_header'){
						?>
						if($(".nav_cat").length > 0){
							$(".nav_cat").css('position','static');
							$(".nav_cat > li").css('position','static');
							$(".keep_open ").css('left','0');
						}
						<?php
						}
						?>
					}
				}
				
			<?php
			}
			?>
		});
	</script>
<?php
}


?>