#!/usr/bin/env bash
# =============================================================================
# Консольный установщик платформы Docpart (Symfony + legacy).
# В каталоге setup/ только bash; PHP вызывается позже как composer / bin/console.
# Запуск: chmod +x setup.sh && ./setup.sh
# =============================================================================

# Прерывать скрипт при ошибке, при обращении к несуществующей переменной и при ошибке в pipe.
set -euo pipefail
# В интерактивной оболочке «!» в паролях не должен раскрываться history expansion.
set +o histexpand 2>/dev/null || true

# Абсолютный путь к каталогу setup/ (независимо от текущей директории пользователя).
SETUP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Подключение модулей: функции не выполняются до вызова из этого файла.
# shellcheck source=lib/common.sh
source "${SETUP_DIR}/lib/common.sh"
# shellcheck source=lib/http.sh
source "${SETUP_DIR}/lib/http.sh"
# shellcheck source=lib/mysql_cli.sh
source "${SETUP_DIR}/lib/mysql_cli.sh"
# shellcheck source=lib/tools.sh
source "${SETUP_DIR}/lib/tools.sh"
# shellcheck source=lib/python_cli.sh
source "${SETUP_DIR}/lib/python_cli.sh"
# shellcheck source=lib/parse_conf.sh
source "${SETUP_DIR}/lib/parse_conf.sh"
# shellcheck source=lib/parameters.sh
source "${SETUP_DIR}/lib/parameters.sh"
# shellcheck source=lib/collect.sh
source "${SETUP_DIR}/lib/collect.sh"
# shellcheck source=lib/summary.sh
source "${SETUP_DIR}/lib/summary.sh"
# shellcheck source=lib/check_requirements.sh
source "${SETUP_DIR}/lib/check_requirements.sh"
# shellcheck source=lib/install.sh
source "${SETUP_DIR}/lib/install.sh"
# shellcheck source=lib/i18n.sh
source "${SETUP_DIR}/lib/i18n.sh"

# Вычислить ROOT_DIR=../ , app/, публичный каталог (по умолчанию public_html/), путь к .runtime/parameters.env
setup_source_root

# Спросить язык UI (ru/en) и подключить lib/messages_<lang>.sh
setup_select_language

# Ознакомление с public_html/LICENSE и согласие (y/Y/yes/YES)
setup_accept_license

# Упрощённый или полный опрос полей setup.conf
setup_select_wizard_mode

# Имя публичного каталога сайта (document root), по умолчанию public_html
setup_collect_public_dir

# Убедиться, что рядом с setup/ лежат app/ и выбранный публичный каталог
setup_verify_layout "$(setup_msg error.layout)"

# Диалог по setup.conf → сохранение в .runtime/parameters.env
setup_collect_parameters

# Показать все параметры (пароли скрыты) перед подтверждением
setup_print_summary

# Спросить «Начать установку?»; при отказе — выход без ошибки
if ! setup_confirm "$(setup_i18n_confirm_prompt)"; then
    setup_i18n_aborted
    exit 0
fi

# Проверки: инструменты, MySQL, HTTPS/SSL, PHP сайта, Composer
if ! setup_run_requirements_check; then
    exit 1
fi

# Запись .env, дамп БД, composer install и т.д.
if ! setup_run_install; then
    exit 1
fi
