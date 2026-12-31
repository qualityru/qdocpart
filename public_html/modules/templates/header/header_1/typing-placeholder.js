/**
 * Анимация placeholder с эффектом печати и мигающим курсором.
 *
 * TypingPlaceholder.init('.js-typing-placeholder', { tabs: '.header__searchTabs' });
 */
(function (window) {
	'use strict';

	function parsePhrases(input) {
		var raw = input.getAttribute('data-typing-phrases');
		if (raw) {
			try {
				var list = JSON.parse(raw);
				if (Array.isArray(list) && list.length) {
					return list.map(String);
				}
			} catch (e) {}
		}
		var fallback = input.getAttribute('placeholder') || '';
		return fallback ? [fallback] : [];
	}

	function isPaneActive(input) {
		var pane = input.closest('.tab-pane');
		return !pane || pane.classList.contains('active');
	}

	function TypingPlaceholder(input) {
		this.input = input;
		this.phrases = parsePhrases(input);
		this.phraseIndex = 0;
		this.charIndex = 0;
		this.deleting = false;
		this.timer = null;
		this.cursorTimer = null;
		this.paused = false;
		this.cursorVisible = true;
		this.cursorChar = '|';
		this.displayText = '';
		this.staticPlaceholder = this.phrases[0] || '';

		if (!this.phrases.length || input.value) {
			return;
		}

		var self = this;
		input._typingPlaceholder = this;

		input.addEventListener('focus', function () {
			self.stop();
			input.setAttribute('placeholder', self.staticPlaceholder);
		});

		input.addEventListener('blur', function () {
			if (!input.value && isPaneActive(input)) {
				self.restart();
			}
		});

		if (isPaneActive(input)) {
			this.input.setAttribute('placeholder', '');
			this.start();
		}
	}

	TypingPlaceholder.prototype.reset = function () {
		this.charIndex = 0;
		this.phraseIndex = 0;
		this.deleting = false;
		this.displayText = '';
		this.cursorVisible = true;
	};

	TypingPlaceholder.prototype.restart = function () {
		this.stop();
		this.reset();
		this.input.setAttribute('placeholder', '');
		this.start();
	};

	TypingPlaceholder.prototype.renderPlaceholder = function () {
		var cursor = this.cursorVisible ? this.cursorChar : '';
		this.input.setAttribute('placeholder', this.displayText + cursor);
	};

	TypingPlaceholder.prototype.startCursorBlink = function () {
		var self = this;
		this.stopCursorBlink();
		this.cursorVisible = true;
		this.cursorTimer = window.setInterval(function () {
			if (self.paused || self.input.value || !isPaneActive(self.input)) {
				return;
			}
			self.cursorVisible = !self.cursorVisible;
			self.renderPlaceholder();
		}, 530);
	};

	TypingPlaceholder.prototype.stopCursorBlink = function () {
		if (this.cursorTimer) {
			window.clearInterval(this.cursorTimer);
			this.cursorTimer = null;
		}
	};

	TypingPlaceholder.prototype.tick = function () {
		if (this.paused || this.input.value || !isPaneActive(this.input)) {
			return;
		}

		var phrase = this.phrases[this.phraseIndex];
		var speed = this.deleting ? 35 : 70;

		if (!this.deleting) {
			this.displayText = phrase.substring(0, this.charIndex + 1);
			this.charIndex++;
			if (this.charIndex === phrase.length) {
				this.deleting = true;
				speed = 1800;
			}
		} else {
			this.displayText = phrase.substring(0, this.charIndex - 1);
			this.charIndex--;
			if (this.charIndex === 0) {
				this.deleting = false;
				this.phraseIndex = (this.phraseIndex + 1) % this.phrases.length;
				speed = 400;
			}
		}

		this.renderPlaceholder();

		var self = this;
		this.timer = window.setTimeout(function () {
			self.tick();
		}, speed);
	};

	TypingPlaceholder.prototype.start = function () {
		if (!this.phrases.length || this.input.value || !isPaneActive(this.input)) {
			return;
		}
		if (this.timer) {
			window.clearTimeout(this.timer);
			this.timer = null;
		}
		this.paused = false;
		this.startCursorBlink();
		this.tick();
	};

	TypingPlaceholder.prototype.stop = function () {
		this.paused = true;
		this.stopCursorBlink();
		if (this.timer) {
			window.clearTimeout(this.timer);
			this.timer = null;
		}
	};

	function restartTypingOnTab(instances, href, inputSelector) {
		if (!href) {
			return;
		}

		var pane = document.querySelector(href);
		if (!pane) {
			return;
		}

		var input = pane.querySelector(inputSelector);
		var inst = input && input._typingPlaceholder;
		if (inst && !input.value && !input.matches(':focus')) {
			inst.restart();
		}
	}

	/**
	 * @param {string} selector — CSS-селектор input-полей
	 * @param {Object} [options]
	 * @param {string} [options.tabs] — селектор контейнера Bootstrap-табов
	 * @param {string} [options.inputSelector='.js-typing-placeholder'] — input внутри вкладки
	 * @returns {TypingPlaceholder[]}
	 */
	TypingPlaceholder.init = function (selector, options) {
		options = options || {};
		var inputSelector = options.inputSelector || '.js-typing-placeholder';
		var instances = [];

		document.querySelectorAll(selector).forEach(function (input) {
			instances.push(new TypingPlaceholder(input));
		});

		if (options.tabs) {
			var tabsEl = document.querySelector(options.tabs);
			if (tabsEl) {
				tabsEl.addEventListener('show.bs.tab', function (e) {
					instances.forEach(function (inst) {
						inst.stop();
					});
					restartTypingOnTab(instances, e.target.getAttribute('href'), inputSelector);
				});
			}
		}

		return instances;
	};

	window.TypingPlaceholder = TypingPlaceholder;
})(window);
