# =============================================================================
# Проверка системных требований перед установкой.
# Детали последней подпроверки — в SETUP_CHECK_DETAIL (для вывода в setup_check_line).
# =============================================================================

SETUP_CHECK_DETAIL=""

# Главная функция: последовательно все проверки, итог return 0/1.
setup_run_requirements_check() {
    local all_ok=1
    local ok=1
    local host

    setup_params_load_file "$PARAMS_FILE"

    echo ""
    setup_msg check.title
    echo "------------------------------------------------------------"

    # wget или curl + mysql/mariadb в PATH
    if setup_require_http_client && setup_mysql_client; then
        setup_check_line 1 "$(setup_msg check.tools)" "${SETUP_HTTP_CLIENT}, ${SETUP_MYSQL_BIN}"
    else
        setup_check_line 0 "$(setup_msg check.tools)" "$(setup_msg check.tools_fail)"
        all_ok=0
    fi

    if setup_check_python3; then
        setup_check_line 1 "$(setup_msg check.python3)" "$SETUP_CHECK_DETAIL"
    else
        setup_check_line 0 "$(setup_msg check.python3)" "$SETUP_CHECK_DETAIL"
        all_ok=0
    fi

    # Подключение к серверу MySQL и пустота выбранной БД (или её отсутствие)
    if setup_check_database; then
        ok=1
    else
        ok=0
        all_ok=0
    fi
    setup_check_line "$ok" "$(setup_msg check.db.connect)" "$SETUP_CHECK_DETAIL"

    host="$(setup_domain_host_from_param "$(setup_params_get DOCPART_DOMAIN_PATH)")"
    if [[ -z "$host" ]]; then
        setup_check_line 0 "$(setup_msg check.domain.file)" "$(setup_msg prompt.required)"
        all_ok=0
    else
        # Валидный SSL на https://host/
        if setup_check_ssl "$host"; then
            setup_check_line 1 "$(setup_msg check.ssl)" ""
        else
            setup_check_line 0 "$(setup_msg check.ssl)" "$(printf "$(setup_msg check.ssl_fail)" "$host")"
            all_ok=0
        fi

        # Файл в public_html читается по HTTPS с тем же содержимым
        if setup_check_public_txt_probe "$host"; then
            setup_check_line 1 "$(setup_msg check.domain.file)" ""
        else
            setup_check_line 0 "$(setup_msg check.domain.file)" "$(setup_msg check.domain.file_fail)"
            all_ok=0
        fi

        # PHP 8.4+ и расширения — через временный .php в public_html (не скрипт в setup/)
        if setup_check_php_web_probe "$host"; then
            setup_check_line 1 "$(setup_msg check.php_web)" "$SETUP_CHECK_DETAIL"
        else
            setup_check_line 0 "$(setup_msg check.php_web)" "$SETUP_CHECK_DETAIL"
            all_ok=0
        fi
    fi

    if setup_check_php_cli; then
        setup_check_line 1 "$(setup_msg check.php_cli)" "$SETUP_CHECK_DETAIL"
    else
        setup_check_line 0 "$(setup_msg check.php_cli)" "$SETUP_CHECK_DETAIL"
        all_ok=0
    fi

    if setup_check_composer; then
        setup_check_line 1 "$(setup_msg check.composer)" "$SETUP_CHECK_DETAIL"
    else
        setup_check_line 0 "$(setup_msg check.composer)" "$SETUP_CHECK_DETAIL"
        all_ok=0
    fi

    echo ""
    if [[ "$all_ok" == "1" ]]; then
        setup_msg check.pass
        return 0
    fi
    setup_msg check.fail_footer
    return 1
}

# MySQL: ping, схема должна существовать, таблиц в ней — 0.
setup_check_database() {
    SETUP_CHECK_DETAIL=""
    local db_host db_port db_user db_pass db_name exists tables esc_name

    db_host="$(setup_params_get DOCPART_DB_HOST)"
    db_port="$(setup_params_get DOCPART_DB_PORT)"
    db_user="$(setup_params_get DOCPART_DB_USER)"
    db_pass="$(setup_params_get DOCPART_DB_PASSWORD)"
    db_name="$(setup_params_get DOCPART_DB_NAME)"

    if [[ -z "$db_user" ]]; then
        SETUP_CHECK_DETAIL="$(setup_msg check.db.missing_user)"
        return 1
    fi
    if ! setup_params_validate DOCPART_DB_PORT "$db_port"; then
        SETUP_CHECK_DETAIL="DOCPART_DB_PORT: $(setup_msg "$SETUP_PARAMS_INVALID_MSG")"
        return 1
    fi

    if ! setup_mysql_client; then
        SETUP_CHECK_DETAIL="$(setup_msg check.db.connect_fail)"
        return 1
    fi

    setup_mysql_build_args "$db_host" "$db_port" "$db_user"
    setup_runtime_init

    if ! setup_mysql_ping "$db_pass"; then
        SETUP_CHECK_DETAIL="$(setup_msg check.db.connect_fail)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            SETUP_CHECK_DETAIL="${SETUP_CHECK_DETAIL} ${SETUP_MYSQL_LAST_ERR}"
        fi
        if [[ "$SETUP_MYSQL_LAST_ERR" == *"1045"* ]] || [[ "$SETUP_MYSQL_LAST_ERR" == *"Access denied"* ]]; then
            SETUP_CHECK_DETAIL="${SETUP_CHECK_DETAIL} $(setup_msg check.db.access_denied_hint)"
        fi
        return 1
    fi

    esc_name="$(setup_mysql_sql_escape "$db_name")"
    exists="$(setup_mysql_query "$db_pass" \
        "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='${esc_name}'" 2>/dev/null || true)"

    if [[ -z "$exists" ]]; then
        SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.db.missing)" "$db_name")"
        return 1
    fi

    tables="$(setup_mysql_query "$db_pass" \
        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${esc_name}'" 2>/dev/null || echo "1")"

    if [[ "$tables" != "0" ]]; then
        SETUP_CHECK_DETAIL="$(setup_msg check.db.not_empty)"
        return 1
    fi

    SETUP_CHECK_DETAIL="$(setup_msg check.db.empty)"
    return 0
}

# Обёртка над setup_http_probe_ssl для домена.
setup_check_ssl() {
    local host="$1"
    setup_http_probe_ssl "https://${host}/"
}

# Случайный .txt в public_html → GET https://host/file → сравнение → удаление файла.
setup_check_public_txt_probe() {
    local host="$1"
    local token content file_name local_path fetched url

    token="$(openssl rand -hex 16 2>/dev/null || echo "test$(date +%s)")"
    file_name=".docpart-setup-probe-${token}.txt"
    local_path="${PUBLIC_DIR}/${file_name}"
    content="$(openssl rand -hex 24 2>/dev/null || echo "content${RANDOM}")"

    if ! printf '%s' "$content" > "$local_path" 2>/dev/null; then
        return 1
    fi

    url="https://${host}/${file_name}"
    fetched=""
    if ! setup_http_fetch "$url" fetched; then
        rm -f "$local_path"
        return 1
    fi
    rm -f "$local_path"

    [[ "$fetched" == "$content" ]]
}

# Записывает временный PHP-probe (plain text PHP_VERSION= / MISSING=).
setup_php_probe_write_file() {
    local dest="$1"
    cat > "$dest" <<'DOCPART_PHP_PROBE'
<?php
header('Content-Type: text/plain; charset=UTF-8');
$required = array('curl', 'soap', 'pdo_mysql', 'gd', 'mbstring', 'simplexml', 'ctype', 'iconv', 'tokenizer', 'json', 'xml');
$missing = array();
foreach ($required as $ext) {
    if (!extension_loaded($ext)) {
        $missing[] = $ext;
    }
}
echo 'PHP_VERSION=' . PHP_VERSION . "\n";
echo 'MISSING=' . (empty($missing) ? '' : implode(',', $missing)) . "\n";
DOCPART_PHP_PROBE
    chmod 644 "$dest" 2>/dev/null || true
}

# Разбирает тело probe; при успехе SETUP_CHECK_DETAIL = версия.
setup_php_probe_evaluate_body() {
    local body="$1"
    local php_ver="" missing="" line

    if [[ "$body" == *'<?php'* ]]; then
        SETUP_CHECK_DETAIL="$(setup_msg check.php_web_source_leak)"
        return 1
    fi
    php_ver=""
    missing=""
    while IFS= read -r line || [[ -n "$line" ]]; do
        case "$line" in
            PHP_VERSION=*)
                php_ver="${line#PHP_VERSION=}"
                ;;
            MISSING=*)
                missing="${line#MISSING=}"
                ;;
        esac
    done <<< "$body"

    # Версия из HTTP-ответа: только цифры и точки (и необязательный суффикс сборки).
    if [[ ! "$php_ver" =~ ^[0-9]+\.[0-9]+(\.[0-9]+)?([-+~][A-Za-z0-9.]*)?$ ]]; then
        SETUP_CHECK_DETAIL="$(setup_msg check.php_web_fail) ($(setup_http_preview "$body"))"
        return 1
    fi

    if ! setup_version_ge "8.4.0" "$php_ver"; then
        SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.php_version_fail)" "$php_ver")"
        return 1
    fi

    if [[ -n "$missing" ]]; then
        SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.ext_fail)" "$missing")"
        return 1
    fi

    SETUP_CHECK_DETAIL="$php_ver"
    return 0
}

# HTTPS GET probe в корне public_html (wget -S -O файл, как при ручной проверке).
setup_php_probe_fetch_https_root() {
    local host="$1"
    local file_name="$2"
    local out_body_name="$3"
    local out_code_name="$4"
    local url probe_body probe_code attempt

    url="https://${host}/${file_name}"
    probe_body=""
    probe_code="?"
    for attempt in 1 2 3; do
        if setup_http_fetch_probe_url "$url" 'probe_body' 'probe_code'; then
            printf -v "$out_body_name" '%s' "$probe_body"
            printf -v "$out_code_name" '%s' "$probe_code"
            return 0
        fi
        if [[ "$attempt" -lt 3 ]]; then
            sleep 1
        fi
    done

    if setup_http_fetch_probe_loopback "$host" "$file_name" 'probe_body' 'probe_code'; then
        printf -v "$out_body_name" '%s' "$probe_body"
        printf -v "$out_code_name" '%s' "$probe_code"
        return 0
    fi

    printf -v "$out_body_name" '%s' "$probe_body"
    printf -v "$out_code_name" '%s' "$probe_code"
    return 1
}

# PHP сайта: только HTTPS, временный .php в корне public_html (без license/, без CLI-fallback).
setup_check_php_web_probe() {
    local host="$1"
    local token file_name root_path url body http_code preview hint

    token="$(openssl rand -hex 8 2>/dev/null || echo "p${RANDOM}")"
    file_name="docpart-setup-php-${token}.php"
    root_path="${PUBLIC_DIR}/${file_name}"
    url="https://${host}/${file_name}"

    setup_runtime_init
    setup_php_probe_write_file "$root_path"
    sync "$root_path" 2>/dev/null || true
    sleep 1

    body=""
    http_code="?"
    if setup_php_probe_fetch_https_root "$host" "$file_name" 'body' 'http_code'; then
        if setup_php_probe_evaluate_body "$body"; then
            rm -f "$root_path"
            return 0
        fi
        SETUP_CHECK_DETAIL="${SETUP_CHECK_DETAIL} $(printf "$(setup_msg check.php_web_probe_left)" "$root_path")"
        return 1
    fi

    preview="$(setup_http_preview "$body")"
    hint=""
    case "$http_code" in
        404|403|500|502|503)
            hint="$(setup_msg check.php_web_hint_http)"
            ;;
        ""|"?")
            hint="$(setup_msg check.php_web_hint_empty)"
            ;;
    esac
    SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.php_web_fail_https)" "$url" "$http_code" "$preview" "$hint")"
    SETUP_CHECK_DETAIL="${SETUP_CHECK_DETAIL} $(printf "$(setup_msg check.php_web_probe_left)" "$root_path")"
    return 1
}

# PHP CLI 8.4+ с phar (для composer install / bin/console), не путать с PHP сайта.
setup_check_php_cli() {
    SETUP_CHECK_DETAIL=""
    local php_ver=""

    if ! setup_find_php_cli; then
        if command -v php >/dev/null 2>&1; then
            php_ver="$(setup_php_cli_version_line php)"
            if [[ -n "$php_ver" ]] && setup_version_ge "8.4.0" "$php_ver"; then
                SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.php_cli_no_phar)" "$php_ver" "$(type -P php 2>/dev/null || echo php)")"
            else
                SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.php_cli_legacy_fail)" "$php_ver")"
            fi
        else
            SETUP_CHECK_DETAIL="$(setup_msg check.php_cli_missing)"
        fi
        return 1
    fi

    SETUP_CHECK_DETAIL="${SETUP_PHP_CLI_BIN} ($(setup_php_cli_version_line "$SETUP_PHP_CLI_BIN"), phar)"
    return 0
}

# composer: phar запускается через SETUP_PHP_CLI_BIN, не через устаревший php в shebang.
setup_check_composer() {
    SETUP_CHECK_DETAIL=""
    local ver="" err=""

    if ! setup_find_composer; then
        SETUP_CHECK_DETAIL="$(setup_msg check.composer_fail)"
        return 1
    fi

    if ! setup_find_php_cli; then
        SETUP_CHECK_DETAIL="$(setup_msg check.composer_need_php_cli)"
        return 1
    fi

    set +o histexpand 2>/dev/null || true
    if setup_composer_run --version >/dev/null 2>&1; then
        ver="$(setup_composer_run --version 2>/dev/null | head -n1)"
        SETUP_CHECK_DETAIL="${ver} (${SETUP_PHP_CLI_BIN} ${SETUP_COMPOSER_BIN})"
        return 0
    fi

    err="$(setup_composer_run --version 2>&1 | head -n2 | tr '\n' ' ')"
    SETUP_CHECK_DETAIL="${err} ($(setup_msg check.composer_run_via) ${SETUP_PHP_CLI_BIN} ${SETUP_COMPOSER_BIN})"
    return 1
}
