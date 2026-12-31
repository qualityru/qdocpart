<div class="sectionBanner__grid">

	<?php if ($show_slider == 1) : ?>
		<div class="bannerMain <?= $is_width_slider_class; ?>">

			<?php if (!empty($slider_images)) : 

				require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/slider_banner/views/slider/slider.php");

			endif; ?>

		</div>
	<?php endif; ?>

	<?php if ($show_banners == 1 && !empty($banner_images)) : ?>

		<?php

		//Получаем данные для двух баннеров
		$slider_banners = [
			1 => array('link' => $default_banner_link, 'text' => $default_banner_text, 'image' => $default_banner_1),
			2 => array('link' => $default_banner_link, 'text' => $default_banner_text, 'image' => $default_banner_2)
		];

		$banner_limit = 2;
		$banner_cnt = 1;

		foreach ($banner_images as $banner_image) {
			if ($banner_cnt > $banner_limit) break;

			if (isset($banner_image['image']) && !empty($banner_image['image'])) $slider_banners[$banner_cnt]['image'] = $banner_image['image'];
			if (isset($banner_image['link']) && !empty($banner_image['link'])) $slider_banners[$banner_cnt]['link'] = $banner_image['link'];
			if (isset($banner_image['text']) && !empty($banner_image['text'])) $slider_banners[$banner_cnt]['text'] = trim(html_entity_decode($banner_image['text']));

			$banner_cnt++;
		}
		?>

		<div class="bannerRight">
			<div class="bannerRight-item">
				<a href="<?= $slider_banners[1]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
					<img alt="" src="<?= $slider_banners[1]['image']; ?>">
				</a>
			</div>
			<div class="bannerRight-item">
				<a href="<?= $slider_banners[2]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
					<img alt="" src="<?= $slider_banners[2]['image']; ?>">
				</a>
			</div>
		</div>
	<?php endif; ?>
</div>