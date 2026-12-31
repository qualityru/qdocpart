<div class="sectionBanner__grid">
	<?php if ($show_banners == 1 && !empty($banner_images)) : ?>
		<?php

		//Получаем данные для двух баннеров
		$slider_banners = [
			1 => array('link' => $default_banner_link, 'text' => $default_banner_text, 'image' => $default_banner_1),
			2 => array('link' => $default_banner_link, 'text' => $default_banner_text, 'image' => $default_banner_2),
			3 => array('link' => $default_banner_link, 'text' => $default_banner_text, 'image' => $default_banner_2)
		];

		$banner_limit = 3;
		$banner_cnt = 1;

		foreach ($banner_images as $banner_image) {
			if ($banner_cnt > $banner_limit) break;

			if (isset($banner_image['image']) && !empty($banner_image['image'])) $slider_banners[$banner_cnt]['image'] = $banner_image['image'];
			if (isset($banner_image['link']) && !empty($banner_image['link'])) $slider_banners[$banner_cnt]['link'] = $banner_image['link'];
			if (isset($banner_image['text']) && !empty($banner_image['text'])) $slider_banners[$banner_cnt]['text'] = trim(html_entity_decode($banner_image['text']));

			$banner_cnt++;
		}

		?>
		<div class="bannerLeftRight">
			<div class="bannerLeftRight-item left">
				<a href="<?= $slider_banners[1]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
				<?php
					if(strpos($slider_banners[1]['image'], ".mp4") !== false)
					{
					?>
						<video autoplay="autoplay" muted loop playsinline>
							<source src="<?= $slider_banners[1]['image']; ?>" type='video/mp4; codecs="avc1.42E01E, mp4a.40.2"'>
						</video>
					<?php
					}
					else
					{
					?>
						<img alt="" src="<?= $slider_banners[1]['image']; ?>">
					<?php
					}
				?>
				</a>
			</div>
			<div class="bannerLeftRight-item right">
				<div class="bannerLeftRight-item__inner top">
					<a href="<?= $slider_banners[2]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
						<img alt="" src="<?= $slider_banners[2]['image']; ?>">
					</a>
				</div>
				<div class="bannerLeftRight-item__inner">
					<a href="<?= $slider_banners[3]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
						<img alt="" src="<?= $slider_banners[3]['image']; ?>">
					</a>
				</div>
			</div>
			<?php /*
				<div class="bannerLeftRight-item">
					<a href="<?= $slider_banners[2]['link']; ?>" class="bannerRight-itemLink <?= $banner_images_fit; ?> img-mobile">
						<?php 
						if(strpos($slider_banners[2]['image'], ".mp4") != -1)
						{
						?>
						
							<video autoplay="autoplay" muted loop playsinline>
								<source src="<?= $slider_banners[2]['image']; ?>" type='video/mp4; codecs="avc1.42E01E, mp4a.40.2"'>
							</video>
						<?php
						}
						else
						{?>
							<img alt="" src="<?= $slider_banners[2]['image']; ?>">
						<?php
						}
						?>
					</a>
				</div>
			*/ ?>
		</div>
	<?php endif; ?>
</div>