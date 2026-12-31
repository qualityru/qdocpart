Используем стили Sass/Scss и сборщик для них Gulp

Установка Gulp:
npm init
npm install gulp gulp-sass sass gulp-postcss autoprefixer cssnano --save-dev

Основные настройки в gulpfile.js

Основные команды
gulp sass			# Компиляция SCSS
gulp watch		# Автокомпиляция

---

Структура scss
- common (общие стили для всего проекта)
	- _reset.scss (стили сброса для браузеров)
	- _colors.scss (общий набор цветовой схемы, переменные)
	- _root.scss (общие переменные для всего проекта)

- components (стили отдельных элементов)

- plugins (стили для сторонних библиотек)

- pages (стили для отдельных страниц)

- app.scss (основной файл, в который подключаются остальные стили)