<div class="slider-line">
	<div class="row">

		<?php if ($show_slider == 1) : ?>
			<div class="<?= $slider_container_class ;?>">
				<?php require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/slider_banner/slider_old/slider.php"); ?>
			</div>
		<?php endif; ?>

		<?php if ($show_banners == 1 && !empty($banner_images)) : ?>


		<div class="<?= $banner_container_class ;?>">
			<div class="row">

			<?php

				//Получаем данные для двух баннеров
				$slider_banners = [
					1 => array('link' => $default_banner_link, 'text' => $default_banner_text),
					2 => array('link' => $default_banner_link, 'text' => $default_banner_text)
				];

				$banner_limit = 2;
				$banner_cnt = 1;

				foreach($banner_images as $banner_image) {
					if($banner_cnt > $banner_limit) break;

					if(isset($banner_image['link']) && !empty($banner_image['link'])) $slider_banners[$banner_cnt]['link'] = $banner_image['link'];
					if(isset($banner_image['text']) && !empty($banner_image['text'])) $slider_banners[$banner_cnt]['text'] = trim(html_entity_decode($banner_image['text']));
				
					$banner_cnt++;
				}
			?>

				<div class="col-sm-6 col-md-12">
					<a href="<?= $slider_banners[1]['link']; ?>" class="cat-tile cat-tile-img-1">
						<?php if(!empty($slider_banners[1]['text'])) : ?>
							<span class="cat-tile-text">
								<?= $slider_banners[1]['text']; ?>
							</span>
						<?php endif; ?>
					</a>
				</div>
				<div class="col-sm-6 col-md-12">
					<a href="<?= $slider_banners[2]['link']; ?>" class="cat-tile cat-tile-img-2">
						<?php if(!empty($slider_banners[2]['text'])) : ?>
							<span class="cat-tile-text">
								<?= $slider_banners[2]['text']; ?>
							</span>
						<?php endif; ?>
					</a>
				</div>

			</div>
		</div>
		<?php endif; ?>

	</div>
</div>