# =============================================================================
# Тексты установщика на русском языке.
# setup_msg <ключ> — выводит одну строку на stdout (для echo $(setup_msg ...)).
# Ключи совпадают с вызовами в lib/*.sh; неизвестный ключ печатается как есть.
# =============================================================================

setup_msg() {
    case "$1" in
        # --- Общие ---
        app.title) echo "Установка платформы Docpart" ;;
        wizard.title) echo "Режим мастера установки" ;;
        wizard.option.simple) echo "  1) Упрощённый (только необходимые поля) — по умолчанию" ;;
        wizard.option.full) echo "  2) Полный (запрос всех полей из setup.conf)" ;;
        wizard.prompt) echo "Выбор [1]:" ;;
        wizard.mode.simple_active) echo "Режим: упрощённый — запрашиваются только поля, отмеченные [simple] в setup.conf." ;;
        wizard.mode.full_active) echo "Режим: полный — запрашиваются все поля setup.conf." ;;
        wizard.summary_defaults) echo "В упрощённом режиме не запрошенные поля используют значения по умолчанию из setup.conf." ;;
        section.env) echo "Параметры окружения (.env.local)" ;;
        section.db) echo "Начальные данные в базе" ;;
        prompt.enter) echo "Введите значение" ;;
        prompt.required) echo "Значение обязательно." ;;
        prompt.invalid_admin_dir) echo "Допустимы только латинские буквы, цифры, «_» и «-»." ;;
        prompt.invalid_port) echo "Порт — число от 1 до 65535." ;;
        public_dir.title) echo "Публичный каталог сайта (document root)" ;;
        public_dir.hint) echo "Каталог рядом с setup/, к которому привязан сайт в настройках веб-сервера. Если он не public_html — заранее переименуйте каталог и укажите то же имя в app/composer.json (extra.public-dir: \"../<имя>\")." ;;
        public_dir.label) echo "Имя публичного каталога" ;;
        public_dir.invalid) echo "Одно имя каталога: латинские буквы, цифры, «.», «_», «-» (без «/»); не app и не setup." ;;
        public_dir.missing) echo "Каталог %s не найден в %s. Переименуйте публичный каталог дистрибутива или введите другое имя." ;;

        # --- Подписи полей setup.conf (param.DOCPART_*) ---
        param.DOCPART_SITE_NAME) echo "Название сайта" ;;
        param.DOCPART_DOMAIN_PATH) echo "Домен сайта (в формате domain.com)" ;;
        param.DOCPART_ADMIN_DIR) echo "Имя папки панели управления" ;;
        param.DOCPART_DB_HOST) echo "Хост БД" ;;
        param.DOCPART_DB_PORT) echo "Порт БД" ;;
        param.DOCPART_DB_USER) echo "Имя пользователя БД" ;;
        param.DOCPART_DB_PASSWORD) echo "Пароль пользователя БД" ;;
        param.DOCPART_DB_NAME) echo "Имя БД" ;;
        param.DOCPART_MAIL_FROM_NAME) echo "Почта для уведомлений — имя отправителя" ;;
        param.DOCPART_MAIL_FROM_EMAIL) echo "Почта для уведомлений — адрес отправителя" ;;
        param.DOCPART_MAIL_SMTP_MODE) echo "Почта для уведомлений — режим отправки через SMTP-авторизацию" ;;
        param.DOCPART_MAIL_SMTP_ENCRYPTION) echo "Почта для уведомлений — шифрование" ;;
        param.DOCPART_MAIL_SMTP_HOST) echo "Почта для уведомлений — хост почтового сервера" ;;
        param.DOCPART_MAIL_SMTP_PORT) echo "Почта для уведомлений — порт почтового сервера" ;;
        param.DOCPART_MAIL_SMTP_USERNAME) echo "Почта для уведомлений — имя пользователя почтового сервера" ;;
        param.DOCPART_MAIL_SMTP_PASSWORD) echo "Почта для уведомлений — пароль почтового сервера" ;;
        param.DOCPART_ADMIN_EMAIL) echo "E-mail администратора (будет использоваться в качестве логина)" ;;
        param.DOCPART_ADMIN_PASSWORD) echo "Пароль администратора" ;;
        param.DOCPART_ADMIN_SURNAME) echo "Фамилия администратора" ;;
        param.DOCPART_ADMIN_NAME) echo "Имя администратора" ;;
        param.DOCPART_ADMIN_PATRONYMIC) echo "Отчество администратора" ;;
        param.DOCPART_COUNTRY) echo "Страна" ;;
        param.DOCPART_REGION) echo "Регион" ;;
        param.DOCPART_CITY) echo "Город" ;;
        param.DOCPART_SHOP_NAME) echo "Название магазина" ;;
        param.DOCPART_SHOP_COUNTRY) echo "Страна магазина" ;;
        param.DOCPART_SHOP_REGION) echo "Регион магазина" ;;
        param.DOCPART_SHOP_CITY) echo "Город магазина" ;;
        param.DOCPART_SHOP_ADDRESS) echo "Адрес магазина" ;;
        param.DOCPART_SHOP_PHONE) echo "Телефон магазина" ;;
        param.DOCPART_SHOP_EMAIL) echo "E-mail магазина" ;;
        param.DOCPART_SHOP_COORDINATES) echo "Гео-координаты магазина для карт" ;;
        param.DOCPART_SHOP_DESCRIPTION) echo "Описание магазина" ;;
        param.DOCPART_SHOP_TIMETABLE) echo "Режим работы магазина" ;;

        summary.title) echo "Проверьте параметры установки" ;;
        summary.masked) echo "(скрыто)" ;;
        license.bar) echo "============================================================" ;;
        license.title) echo "                 ЛИЦЕНЗИОННЫЙ ДОГОВОР DOCPART" ;;
        license.need_read_1) echo "Для продолжения установки необходимо ознакомиться" ;;
        license.need_read_2) echo "с условиями лицензионного договора и принять их." ;;
        license.file_intro) echo "Текст лицензионного договора находится в файле:" ;;
        license.return_1) echo "После ознакомления с договором вернитесь к установке" ;;
        license.return_2) echo "и подтвердите своё согласие." ;;
        license.press_enter) echo "Нажмите Enter, чтобы продолжить..." ;;
        license.accept_prompt) echo "Принимаете условия лицензионного договора? Введите y, Y, yes или YES:" ;;
        license.missing) echo "Файл лицензионного договора не найден:" ;;
        summary.confirm) echo "Начать установку? [y/N]" ;;
        error.layout) echo "Рядом с setup/ должны быть каталоги app/ и ${SETUP_PUBLIC_DIR_NAME:-public_html}/." ;;
        aborted) echo "Установка отменена." ;;

        # --- Блок проверок ---
        check.title) echo "Проверка системных требований" ;;
        check.ok) echo "OK" ;;
        check.fail) echo "Ошибка" ;;
        check.pass) echo "Сервер соответствует требованиям." ;;
        check.fail_footer) echo "Устраните ошибки и запустите установщик снова." ;;
        check.tools) echo "Инструменты (wget/curl, mysql)" ;;
        check.tools_fail) echo "Нужны wget (предпочтительно) или curl и клиент mysql/mariadb в PATH." ;;
        check.db.connect) echo "Подключение к MySQL" ;;
        check.db.empty) echo "База данных пуста" ;;
        check.db.missing) echo "База данных %s не найдена. Создайте её в панели хостинга (utf8mb4) и запустите установщик снова." ;;
        check.db.not_empty) echo "В базе уже есть таблицы. Установка возможна только в пустую БД." ;;
        check.db.connect_fail) echo "Не удалось подключиться к MySQL." ;;
        check.db.missing_user) echo "Не указан пользователь БД (DOCPART_DB_USER). Удалите setup/.runtime/parameters.env и пройдите опрос заново." ;;
        check.db.access_denied_hint) echo "Проверьте DOCPART_DB_USER и пароль в parameters.env (значения — b64:…). Ручная проверка: mysql -u USER -h HOST -P PORT -p." ;;
        check.domain.file) echo "Доступность ${SETUP_PUBLIC_DIR_NAME:-public_html} по HTTPS (тестовый файл)" ;;
        check.domain.file_fail) echo "Не удалось прочитать тестовый файл по HTTPS — проверьте vhost, document root и DNS." ;;
        check.ssl) echo "SSL-сертификат (HTTPS)" ;;
        check.ssl_fail) echo "Ошибка SSL при обращении к https://%s/" ;;
        check.php_web) echo "PHP для сайта (${SETUP_PUBLIC_DIR_NAME:-public_html}), версия >= 8.4" ;;
        check.php_web_fail) echo "Проверка PHP через сайт не удалась." ;;
        check.php_web_fail_https) echo "%s — HTTP %s, ответ: «%s». %s" ;;
        check.php_web_source_leak) echo "PHP не выполняется: по HTTPS отдаётся исходник .php." ;;
        check.php_web_hint_http) echo "Проверьте права и обработчик PHP для .php в document root." ;;
        check.php_web_hint_empty) echo "Пустой ответ: часто мешает auto_prepend или PHP только через index.php — см. .htaccess / настройки FPM." ;;
        check.php_web_probe_left) echo "Probe оставлен для ручной проверки: %s (удалите файл вручную после проверки)." ;;
        check.php_version_fail) echo "Версия PHP сайта: %s. Требуется >= 8.4." ;;
        check.ext_fail) echo "Не установлено расширение PHP: %s" ;;
        check.php_cli) echo "PHP CLI для установки (>= 8.4, phar)" ;;
        check.php_cli_missing) echo "Не найден PHP 8.4+ с модулем phar (php8.4, php84…)." ;;
        check.php_cli_legacy_fail) echo "В PATH только устаревший php (%s). Нужен PHP 8.4+ с phar для composer." ;;
        check.php_cli_no_phar) echo "Найден php %s (%s), но в нём не загружен модуль phar (нужен для composer)." ;;
        check.composer) echo "Composer" ;;
        check.composer_fail) echo "Composer не найден в PATH или не запускается." ;;
        check.composer_need_php_cli) echo "Сначала нужен PHP CLI 8.4+ с phar (см. строку выше)." ;;
        check.composer_run_via) echo "запуск:" ;;        check.python3) echo "Python 3 для pyprices (>= 3.6, venv)" ;;
        check.python3_missing) echo "Команда python3 не найдена в PATH." ;;
        check.python3_version_fail) echo "Не удалось определить версию python3." ;;
        check.python3_version_low) echo "Версия python3: %s. Требуется >= 3.6." ;;
        check.python3_venv_fail) echo "Модуль venv недоступен (на Ubuntu установите пакет python3-venv)." ;;

        # --- Установка ---
        install.title) echo "Установка" ;;
        install.success) echo "Установка завершена успешно." ;;
        install.failed) echo "Ошибка установки." ;;
        install.fail_footer) echo "Исправьте проблему, при необходимости распакуйте дистрибутив заново и используйте пустую базу данных, затем запустите установщик снова." ;;
        install.admin_url) echo "Панель управления:" ;;
        install.step.preflight) echo "Проверка прав на запись…" ;;
        install.step.public_html) echo "Настройка ${SETUP_PUBLIC_DIR_NAME:-public_html} (Apache, PHP)…" ;;
        install.step.db_import) echo "Импорт схемы базы данных…" ;;
        install.step.db_seed) echo "Начальные данные в базе…" ;;
        install.step.env_local) echo "Запись app/.env.local…" ;;
        install.step.symfony) echo "Composer и миграции Symfony…" ;;
        install.step.composer) echo "Composer install…" ;;
        install.step.pyprices) echo "Модуль pyprices (Python, CGI)…" ;;
        install.step.cleanup) echo "Удаление каталога setup/…" ;;
        install.error.not_writable) echo "Нет прав на запись в каталог:" ;;
        install.error.params_missing) echo "Не найден файл параметров установки (.runtime/parameters.env)." ;;
        install.error.env_write) echo "Не удалось записать app/.env.local." ;;
        install.error.env_secrets) echo "Не сгенерированы секреты установки." ;;
        install.error.env_config_items) echo "Не удалось дописать параметры из config_items в app/.env.local." ;;
        install.error.env_verify) echo "app/.env.local неполный или DOCPART_ADMIN_DIR не совпадает с параметрами установки." ;;
        install.error.cache_clear) echo "Ошибка cache:clear перед сборкой prod-кеша." ;;
        install.error.cache_route) echo "После cache:warmup маршрут входа в ПУ не совпадает с каталогом панели (ожидался /%s/login). Проверьте app/.env.local и повторите установку." ;;
        install.error.htaccess_template) echo "Не найден ${SETUP_PUBLIC_DIR_NAME:-public_html}/htaccess_for_distr.txt." ;;
        install.error.htaccess_write) echo "Не удалось создать ${SETUP_PUBLIC_DIR_NAME:-public_html}/.htaccess." ;;
        install.error.htaccess_template_remove) echo "Не удалось удалить htaccess_for_distr.txt." ;;
        install.error.backend_dir) echo "Не найден каталог ${SETUP_PUBLIC_DIR_NAME:-public_html}/backend." ;;
        install.error.backend_rename) echo "Не удалось переименовать ${SETUP_PUBLIC_DIR_NAME:-public_html}/backend." ;;
        install.error.admin_dir_exists) echo "Каталог панели управления уже существует:" ;;
        install.error.db_import) echo "Ошибка импорта setup/db_dump/db.sql." ;;
        install.error.admin_user) echo "Ошибка создания учётной записи администратора." ;;
        install.error.geo) echo "Ошибка создания гео-узлов." ;;
        install.error.shop) echo "Ошибка создания магазина." ;;
        install.error.storage) echo "Ошибка создания склада." ;;
        install.error.shop_geo_map) echo "Ошибка связи магазина с гео-узлами." ;;
        install.error.storage_map) echo "Ошибка связи магазина со складом." ;;
        install.error.version_control) echo "Ошибка записи version_control." ;;
        install.error.modules) echo "Ошибка активации модуля geo_point." ;;
        install.error.composer) echo "Ошибка composer install." ;;
        install.error.assets_install) echo "Ошибка assets:install (Symfony)." ;;
        install.error.importmap_install) echo "Ошибка importmap:install (Symfony)." ;;
        install.error.migrations) echo "Ошибка doctrine:migrations:migrate." ;;
        install.error.cache_warmup) echo "Ошибка cache:warmup." ;;
        install.error.cleanup) echo "Не удалось удалить каталог setup/." ;;
        install.error.pyprices_venv) echo "Не удалось создать виртуальное окружение (python3 -m venv pyprices)." ;;
        install.error.pyprices_pip) echo "Ошибка установки pip-пакетов." ;;
        install.error.pyprices_chmod) echo "Не удалось назначить права 755 для api.py." ;;
        install.pyprices.ok) echo "Модуль pyprices: OK." ;;
        install.pyprices.warn) echo "Модуль pyprices не развёрнут." ;;
        install.pyprices.warn_short) echo "Модуль pyprices: не развёрнут — см. сообщение выше или разверните вручную (${SETUP_PUBLIC_DIR_NAME:-public_html}/pyprices)." ;;
        install.pyprices.manual_hint) echo "Вручную: cd ${SETUP_PUBLIC_DIR_NAME:-public_html}/pyprices, python3 -m venv pyprices, pyprices/bin/pip install зависимости, chmod 755 api.py. Проверка: https://<домен>/pyprices/api.py" ;;

        *) echo "$1" ;;
    esac
}
