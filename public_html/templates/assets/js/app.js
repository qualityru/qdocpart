//Функция изменяет форму поиска
function change_header_search_form(id) {
	if (id == 1) {
		if ($('.header_search_form_1').hasClass('hidden')) {
			$('.header_search_form_1').removeClass('hidden');
			if (!$('.header_search_form_2').hasClass('hidden')) {
				$('.header_search_form_2').addClass('hidden');
			}
		}
		jQuery('#search-logo-dropdown__text').text('По артикулу');
		jQuery('.header_search_form_1 input[name="article"]').focus();
	} else if (id == 2) {
		if ($('.header_search_form_2').hasClass('hidden')) {
			$('.header_search_form_2').removeClass('hidden');
			if (!$('.header_search_form_1').hasClass('hidden')) {
				$('.header_search_form_1').addClass('hidden');
			}
		}
		jQuery('#search-logo-dropdown__text').text('По наименованию');
		jQuery('.header_search_form_2 input[name="search_string"]').focus();
	}
	return false;
}

function log_my_log_error(e) {
	//console.log(e);
}

/* ============================================================
 * Smooth scrolling para anclas (делегированный, не зависит от ready)
 * ============================================================ */
jQuery(document).on('click', 'a.smooth', function (e) {
	e.preventDefault();
	var $link = jQuery(this);
	var anchor = $link.attr('href');
	jQuery('html, body').stop().animate({
		scrollTop: jQuery(anchor).offset().top
	}, 1000);
});


/* ============================================================
 * Cookie helpers
 * ============================================================ */
function setCookie(name, value, days) {
	let expires = "";
	if (days) {
		let date = new Date();
		date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
		expires = "; expires=" + date.toUTCString();
	}
	document.cookie = name + "=" + (value || "") + expires + "; path=/";
}

function getCookie(name) {
	let matches = document.cookie.match(new RegExp("(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"));
	return matches ? decodeURIComponent(matches[1]) : undefined;
}

function checkCookies() {
	let cookieNote = document.getElementById('cookie-message');
	if (cookieNote) {
		let cookieBtnAccept = cookieNote.querySelector('.cookie-btn');

		// Если куки cookies_policy нет или она просрочена, то показываем уведомление
		if (!getCookie('cookies_policy')) {
			cookieNote.classList.add('show');
		}

		// При клике на кнопку устанавливаем куку cookies_policy на один год
		cookieBtnAccept.addEventListener('click', function () {
			setCookie('cookies_policy', 'true', 365);
			cookieNote.classList.remove('show');
		});
	}
}


/* ============================================================
 * Clipboard helpers
 * ============================================================ */
function fallbackCopyTextToClipboard(text, el) {
	var textArea = document.createElement("textarea");
	textArea.value = text;

	// Avoid scrolling to bottom
	textArea.style.top = "0";
	textArea.style.left = "0";
	textArea.style.position = "fixed";

	document.body.appendChild(textArea);
	textArea.focus();
	textArea.select();

	try {
		var successful = document.execCommand('copy');
		el.addClass('copy-show');
		setTimeout(function () {
			el.removeClass('copy-show');
		}, 600);
	} catch (err) {
		//console.log('');
	}
	document.body.removeChild(textArea);
}

function copyToClipboard(text, el) {
	if (!navigator.clipboard) {
		fallbackCopyTextToClipboard(text, el);
		return;
	}
	navigator.clipboard.writeText(text).then(function () {
		el.addClass('copy-show');
		setTimeout(function () {
			el.removeClass('copy-show');
		}, 600);
	}, function (err) {
		//console.log('');
	});
}

function showApiStoragesLogs() {
	let el = document.getElementById("ApiStoragesLogsContainer");

	if (el.classList.contains('active')) {
		el.classList.remove('active');
	} else {
		el.classList.add('active');
	}
}

jQuery(document).on('click', '.fa-copy', function () {
	let text = jQuery(this).closest('li.item-logsList-row').find('.json-item-logsList__content').text();
	let el = jQuery(this);
	copyToClipboard(text, el);
});

jQuery(document).on('click', '.json-item-logsList', function () {
	jQuery(this).toggleClass('active');
});


jQuery(document).ready(function () {

	var $catalogueToggle = jQuery('#top-menu-catalogue-accordion .catalogue-collapse-link-box a');

	jQuery('.nav .dropdown-cat-btn').on('click', function (event) {
		if (jQuery(window).width() <= 767) return;

		var $keepOpen = jQuery('.keep_open');

		if ($keepOpen.hasClass('open_t')) {
			$keepOpen.removeClass('open_t');
			jQuery('.nav .dropdown').removeClass('open');

			if ($catalogueToggle.length && $catalogueToggle.text() == 'Свернуть') {
				$catalogueToggle.click();
			}

		} else {
			jQuery('.nav .panel-collapse').collapse('hide');
			jQuery('.nav .dropdown-menu').removeClass('open_t');
			$keepOpen.addClass('open_t');

			if ($catalogueToggle.length && $catalogueToggle.text() == 'Свернуть') {
				$catalogueToggle.text('Показать все');
			}
		}
		return false;
	});

	jQuery(document).on('click', '.dropdown-menu', function (e) {
		jQuery(this).hasClass('keep_open') && e.stopPropagation();
	});

	$catalogueToggle.on('click', function (e) {
		var $self = jQuery(this);
		if ($self.text() == 'Свернуть') {
			$self.text('Показать все');
		} else {
			$self.text('Свернуть');
		}
	});

	var cbpAnimatedHeader = (function () {

		var docElem = document.documentElement,
			header = jQuery('.header-box');
		didScroll = false,
			changeHeaderOn = 300;

		function init() {
			if (jQuery(window).width() > 991) {
				window.addEventListener('scroll', function (event) {
					if (!didScroll) {
						didScroll = true;
						setTimeout(scrollPage, 50);
					}
				}, false);
			}
		}

		function scrollPage() {
			var sy = scrollY();
			header = jQuery('#header-box');
			var $keepOpen = jQuery('.keep_open');

			if (sy >= changeHeaderOn) {


				// Если список категорий развернут полностью то запрещаем анимацию шапки
				// Сделано для того что бы была возможность прокрутки всего списка категорий так как после анимации шапки блок становится
				// абсолютно позицирнированным и его прокрутка не возможна

				if (!jQuery('#top-menu-catalogue-collapseTwo').hasClass('in')) {

					if (!header.hasClass('header-full-shrink')) {
						flag = false;
						var height = (header.css('height'));
						jQuery('#sb-site').css('margin-top', height);
						header.addClass('header-full-shrink');
						setTimeout(function () { header.addClass('header-full-shrink-stuck'); }, 200);

						if (jQuery(window).width() > 767) {
							if ($keepOpen.hasClass('open_t')) {
								$keepOpen.removeClass('open_t');
								jQuery('.nav .dropdown').removeClass('open');
								$keepOpen.addClass('open_s');
							}
						}
					}

				}
			}
			else {
				if (header.hasClass('header-full-shrink')) {

					header.removeClass('header-full-shrink');
					header.removeClass('header-full-shrink-stuck');
					jQuery('#sb-site').css('margin-top', 0);

					if (jQuery(window).width() > 767) {
						if ($keepOpen.hasClass('open_s')) {
							jQuery('.nav .panel-collapse').collapse('hide');
							jQuery('.nav .dropdown-menu').removeClass('open_t');
							$keepOpen.addClass('open_t');
							$keepOpen.removeClass('open_s');
						} else {
							if ($keepOpen.hasClass('open_t')) {
								$keepOpen.removeClass('open_t');
								jQuery('.nav .dropdown').removeClass('open');
							}
						}
					}
				}
			}
			didScroll = false;
		}

		function scrollY() {
			return window.pageYOffset || docElem.scrollTop;
		}

		init();
	})();

	try {
		$.slidebars();
	} catch (e) {
		log_my_log_error(e);
	}

	jQuery('.nav').on('click touchstart', 'a.has_children', function () {
		var $self = $(this);
		var $sub = $self.next('ul');

		if ($sub.hasClass('open_t')) {
			$sub.removeClass('open_t');
			if ($(window).width() < 768) {
				$sub.css('display', 'none');
			}
			return false;
		}
		jQuery('.open_t').not($self.parents('ul')).removeClass('open_t');
		$sub.addClass('open_t');

		if ($self.parents('ul').hasClass('keep_open')) {
			if ($(window).width() > 767) {
				return true;
			} else {
				return false;
			}
		} else {
			return false;
		}
	});

	jQuery("#back-top").hide();

	jQuery(window).scroll(function () {
		if ($(this).scrollTop() > 100) {
			jQuery('#back-top').fadeIn();
		} else {
			jQuery('#back-top').fadeOut();
		}
	});

	jQuery('#back-top a').click(function () {
		jQuery('body,html').animate({
			scrollTop: 0
		}, 500);
		return false;
	});

	jQuery('#status').fadeOut();
	jQuery('#preloader').delay(350).fadeOut('slow');
	//jQuery('body').delay(350).css({'overflow':'visible'});

	checkCookies();

	var STICKY_CONTENT_SELECTOR = '.sticky-content, .schearch-line';

	var StickyElement = function (content) {
		var anchor = content.prev('.sticky-anchor');
		if (!anchor.length) {
			return;
		}

		var doc = jQuery(document),
			fixed = false;
		var onScroll = function () {
			var docTop = doc.scrollTop(),
				anchorTop = anchor.offset().top;
			if (docTop > anchorTop) {
				if (!fixed) {
					anchor.height(content.outerHeight());
					content.addClass('fixed');
					fixed = true;
				}
			} else if (fixed) {
				anchor.height(0);
				content.removeClass('fixed');
				fixed = false;
			}
		};

		jQuery(window).on('scroll', onScroll);
	};

	if (jQuery(window).width() > 767) {
		jQuery(STICKY_CONTENT_SELECTOR).each(function () {
			var $content = jQuery(this);
			if ($content.prev('.sticky-anchor').length) {
				return;
			}
			$content.before(jQuery('<div>', { class: 'sticky-anchor' }));
			new StickyElement($content);
		});
	} else {
		jQuery(STICKY_CONTENT_SELECTOR).removeClass('fixed');
	}

	//Замена главной страницы на иконку в хлебных крошках и верхнем меню
	jQuery('.main-header .breadcrumb a:first > span').html('<i class="fa fa-home" aria-hidden="true"></i>');
	jQuery("header .nav a[href='/']").prepend('<i style="font-size:15px;" class="fa fa-home" aria-hidden="true"></i> ');

	//Если все категории скрыты то кнопки на главную добавляем дополнительный клас который увеличит отступ от строки поиска
	if (!jQuery('.header-cat-btn').length) {
		jQuery('.header-home-btn').addClass('header-home-margin');
	}

});
