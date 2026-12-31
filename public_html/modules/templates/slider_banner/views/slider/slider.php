<div class="swiper mainSlider-Swiper <?= $slider_images_fit; ?> <?= $is_autoheight_slider_class; ?> mob-fixedHeight">
	<div class="swiper-wrapper">

		<?php foreach ($slider_images as $slider_img) : ?>

			<?php
			//Проверка на дополнительные изображения для адаптивности
			$info = pathinfo($slider_img['image']);
			$adaptive_image = $info['dirname'] . '/' . 'w738_' . $info['basename'];
			?>

			<?php if (!empty($slider_img['link'])) : ?>

				<div class="swiper-slide">
					<a href="<?= $slider_img['link']; ?>">
						<picture>
							<source media="(max-width: 991px)" srcset="<?= $slider_img['image']; ?>" />

							<?php if (isset($adaptive_image) && file_exists($_SERVER['DOCUMENT_ROOT'] . $adaptive_image)) : ?>
								<source media="(max-width: 1420px)" srcset="<?= $adaptive_image; ?>" />
							<?php endif; ?>

							<source media="(min-width: 1900px)" srcset="<?= $slider_img['image']; ?>" />
							<img src="<?= $slider_img['image']; ?>" alt="" />
						</picture>
					</a>
				</div>

			<?php else : ?>

				<div class="swiper-slide">
					<picture>
						<source media="(max-width: 991px)" srcset="<?= $slider_img['image']; ?>" />

						<?php if (isset($adaptive_image) && file_exists($_SERVER['DOCUMENT_ROOT'] . $adaptive_image)) : ?>
							<source media="(max-width: 1420px)" srcset="<?= $adaptive_image; ?>" />
						<?php endif; ?>

						<source media="(min-width: 1900px)" srcset="<?= $slider_img['image']; ?>" />
						<img src="<?= $slider_img['image']; ?>" alt="" />
					</picture>
				</div>

			<?php endif; ?>
		<?php endforeach; ?>

	</div>
	<div class="swiper-pagination"></div>
</div>
<div class="slider-container-arrows">
	<div class="slider-arrows-inner">
		<div role="button" class="mainSlider-button-arrow mainSlider-button-prev"></div>
		<div role="button" class="mainSlider-button-arrow mainSlider-button-next"></div>
	</div>
</div>
<div class="slider-container-pagination">
	<div class="mainSlider-pagination"></div>
</div>
<script>
	jQuery(document).ready(function() {
		const mainSliderSwiper = new Swiper(".mainSlider-Swiper", {
			spaceBetween: 30,
			slidesPerView: <?= $slider_count_images; ?>,
			slidesPerGroup: <?= $slider_count_images_swipe; ?>,
			navigation: {
				nextEl: ".mainSlider-button-next",
				prevEl: ".mainSlider-button-prev",
			},
			pagination: {
				el: ".mainSlider-pagination",
				clickable: true
			},
			autoplay: {
				delay: <?= $slider_speed; ?>,
			},
			mousewheel: true,
			keyboard: true,
			autoHeight: true,
			breakpoints: {
				991: {
					autoHeight: <?= $slider_images_autoheight ? 'true' : 'false'; ?>
				}
			}
		});
	});
</script>