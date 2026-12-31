# =============================================================================
# Поиск composer и PHP CLI (>= 8.4, phar) для проверок и будущей установки.
# На shared-хостинге «php» в PATH часто устаревший; composer — phar под нужным PHP.
# =============================================================================

SETUP_COMPOSER_BIN=""
SETUP_PHP_CLI_BIN=""

# Абсолютный путь к PHP: путь со «/» — как есть, имя (php, php8.4…) — через PATH.
# Пустой вывод и код 1, если исполняемый файл не найден.
setup_php_cli_resolve() {
    local bin="$1"
    local path=""

    [[ -n "$bin" ]] || return 1
    if [[ "$bin" == */* ]]; then
        [[ -f "$bin" && -x "$bin" ]] || return 1
        printf '%s' "$bin"
        return 0
    fi

    path="$(type -P "$bin" 2>/dev/null || true)"
    [[ -n "$path" ]] || return 1
    printf '%s' "$path"
}

# Проверяет, что бинарник PHP >= min_ver и загружен phar (для composer).
setup_php_cli_usable() {
    local bin="$1"
    local min_ver="${2:-8.4.0}"
    local ver=""

    bin="$(setup_php_cli_resolve "$bin")" || return 1
    ver="$("$bin" -r 'echo PHP_VERSION;' 2>/dev/null)" || return 1
    setup_version_ge "$min_ver" "$ver" || return 1
    "$bin" -r 'exit(extension_loaded("phar") ? 0 : 1);' 2>/dev/null || return 1
    return 0
}

# Проверяет кандидата; при успехе пишет его абсолютный путь в SETUP_PHP_CLI_BIN.
setup_php_cli_try() {
    local candidate="$1"
    local path=""

    path="$(setup_php_cli_resolve "$candidate")" || return 1
    setup_php_cli_usable "$path" || return 1
    SETUP_PHP_CLI_BIN="$path"
    return 0
}

# Ищет PHP CLI 8.4+ с phar; результат (абсолютный путь) в SETUP_PHP_CLI_BIN.
setup_find_php_cli() {
    local candidate pattern

    SETUP_PHP_CLI_BIN=""

    # Имена из PATH, затем типовые пути хостингов (Debian/Ubuntu, Remi, CloudLinux alt-php, cPanel EA, /opt/php/<ver>).
    for candidate in \
        php8.5 php85 php8.4 php84 php \
        /usr/local/bin/php84 /usr/local/bin/php8.4 \
        /usr/local/bin/php85 /usr/local/bin/php8.5 \
        /usr/bin/php84 /usr/bin/php8.4 /usr/bin/php85 /usr/bin/php8.5 \
        /usr/local/bin/php /usr/bin/php \
        /opt/php/8.5/bin/php /opt/php/8.4/bin/php \
        /opt/php85/bin/php /opt/php8.5/bin/php \
        /opt/php84/bin/php /opt/php8.4/bin/php \
        /opt/alt/php85/usr/bin/php /opt/alt/php84/usr/bin/php \
        /opt/remi/php85/root/usr/bin/php /opt/remi/php84/root/usr/bin/php \
        /opt/cpanel/ea-php85/root/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php \
        "${HOME}/bin/php85" "${HOME}/bin/php8.5" \
        "${HOME}/bin/php84" "${HOME}/bin/php8.4" \
        "${HOME}/bin/php" "${HOME}/.local/bin/php"
    do
        setup_php_cli_try "$candidate" && return 0
    done

    # Будущие версии в тех же каталогах: сначала более новые.
    for pattern in '/opt/php/*/bin/php' '/opt/php*/bin/php' '/opt/alt/php*/usr/bin/php' '/opt/remi/php*/root/usr/bin/php' '/opt/cpanel/ea-php*/root/usr/bin/php'; do
        while IFS= read -r candidate; do
            [[ -z "$candidate" ]] && continue
            setup_php_cli_try "$candidate" && return 0
        done < <(compgen -G "$pattern" 2>/dev/null | sort -rV || true)
    done

    # PATH login-shell (~/.bash_profile может добавлять каталог PHP).
    while IFS= read -r candidate; do
        [[ -z "$candidate" ]] && continue
        setup_php_cli_try "$candidate" && return 0
    done < <(bash -lc 'for n in php8.5 php85 php8.4 php84 php; do type -P "$n"; done' 2>/dev/null || true)

    # Прочие php<версия> из PATH; php-fpm, phpize, php-config и т.п. не запускаем.
    while IFS= read -r candidate; do
        [[ "$candidate" =~ ^php[0-9]+(\.[0-9]+)*$ ]] || continue
        setup_php_cli_try "$candidate" && return 0
    done < <(compgen -c php 2>/dev/null | sort -u | sort -rV || true)

    return 1
}

# Версия PHP из бинарника (PHP_VERSION) или пустая строка.
setup_php_cli_version_line() {
    local bin="$1"
    "$bin" -r 'echo PHP_VERSION;' 2>/dev/null || true
}

# Проверяет, что composer (phar, обёртка или shell-скрипт) отвечает на --version.
setup_composer_candidate_works() {
    local candidate="$1"
    [[ -n "$candidate" && -f "$candidate" && -x "$candidate" ]] || return 1

    if COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1 \
        "$candidate" --version >/dev/null 2>&1; then
        return 0
    fi

    [[ -n "${SETUP_PHP_CLI_BIN:-}" ]] || return 1
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1 \
        "$SETUP_PHP_CLI_BIN" "$candidate" --version >/dev/null 2>&1
}

# Список путей к composer (приоритет: COMPOSER_BIN, ~/bin, PATH, системные).
setup_composer_candidate_paths() {
    local path saved_path

    if [[ -n "${COMPOSER_BIN:-}" ]]; then
        printf '%s\n' "$COMPOSER_BIN"
    fi

    [[ -n "${ROOT_DIR:-}" ]] && printf '%s\n' "${ROOT_DIR}/composer.phar"
    [[ -n "${APP_DIR:-}" ]] && printf '%s\n' "${APP_DIR}/composer.phar"

    [[ -n "${HOME:-}" ]] && printf '%s\n' "${HOME}/bin/composer" "${HOME}/.local/bin/composer"

    saved_path="${PATH:-}"
    export PATH="${HOME:-}/bin:${HOME:-}/.local/bin:${saved_path}"
    path="$(type -P composer 2>/dev/null || true)"
    [[ -n "$path" ]] && printf '%s\n' "$path"
    path="$(bash -lc 'type -P composer 2>/dev/null' 2>/dev/null || true)"
    [[ -n "$path" ]] && printf '%s\n' "$path"
    printf '%s\n' /usr/local/bin/composer /usr/bin/composer
}

# Первый кандидат, у которого успешен composer --version (не битый /usr/bin/composer).
setup_find_composer() {
    local candidate seen="" dedup=""

    SETUP_COMPOSER_BIN=""
    if ! setup_find_php_cli; then
        return 1
    fi

    while IFS= read -r candidate || [[ -n "$candidate" ]]; do
        [[ -z "$candidate" ]] && continue
        [[ " $dedup " == *" $candidate "* ]] && continue
        dedup="${dedup} ${candidate}"
        if setup_composer_candidate_works "$candidate"; then
            SETUP_COMPOSER_BIN="$candidate"
            return 0
        fi
    done < <(setup_composer_candidate_paths)

    return 1
}

# Запуск composer через найденный PHP CLI (не shebang «php» из PATH).
# COMPOSER_* — без интерактива (в т.ч. «Continue as root?» при установке от root).
setup_composer_run() {
    local -a args=("$@")

    if [[ -z "${SETUP_PHP_CLI_BIN:-}" ]] && ! setup_find_php_cli; then
        return 127
    fi
    if [[ -z "${SETUP_COMPOSER_BIN:-}" ]] && ! setup_find_composer; then
        return 127
    fi

    set +o histexpand 2>/dev/null || true
    if COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1 \
        "$SETUP_COMPOSER_BIN" "${args[@]}"; then
        return 0
    fi
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1 \
        "$SETUP_PHP_CLI_BIN" "$SETUP_COMPOSER_BIN" "${args[@]}"
}
