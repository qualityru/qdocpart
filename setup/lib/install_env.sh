# =============================================================================
# Запись app/.env.local при установке (без Symfony): quoting как EnvFileWriter.
# =============================================================================

declare -A SETUP_ENV_PATCH=()
SETUP_INSTALL_APP_SECRET=""
SETUP_INSTALL_TECH_KEY=""
SETUP_ENV_APPLY_RESULT=""

# Случайная строка из алфавита (длина, только [A-Za-z0-9] если second arg = 1).
# Без tr-диапазонов вроде _-: (ломают GNU tr и зацикливают старый код через while).
setup_install_random_string() {
    local length="$1"
    local alnum_only="${2:-0}"
    local alphabet byte idx raw="" n i

    if [[ "$alnum_only" == "1" ]]; then
        alphabet='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'
    else
        alphabet='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ.!(){}[]_-:^*+'
    fi
    n=${#alphabet}

    for ((i = 0; i < length; i++)); do
        byte="$(od -An -N1 -tu1 /dev/urandom 2>/dev/null | tr -d ' \n')"
        if [[ -z "$byte" ]]; then
            byte=$((RANDOM % 256))
        fi
        idx=$((byte % n))
        raw+="${alphabet:idx:1}"
    done
    printf '%s' "$raw"
}

# Одинарные кавычки для .env (литерал, как в EnvFileWriter).
setup_env_quote() {
    local value="$1"
    value="${value//\'/\'\"\'\"\'}"
    printf "'%s'" "$value"
}

# Дописывает/заменяет переменные в содержимом .env (использует глобальный SETUP_ENV_PATCH).
setup_env_apply_values() {
    local contents="$1"
    local name value line pattern index lines i

    if [[ -z "$contents" ]]; then
        lines=()
    else
        contents="${contents//$'\r'/}"
        mapfile -t lines <<< "$contents"
        while ((${#lines[@]} > 0)); do
            i=$((${#lines[@]} - 1))
            [[ -n "${lines[$i]//[[:space:]]/}" ]] && break
            unset "lines[$i]"
        done
    fi

    for name in "${!SETUP_ENV_PATCH[@]}"; do
        value="${SETUP_ENV_PATCH[$name]}"
        if [[ ! "$name" =~ ^[A-Z_][A-Z0-9_]*$ ]]; then
            continue
        fi
        if [[ "$value" == *$'\n'* || "$value" == *$'\r'* ]]; then
            continue
        fi
        line="${name}=$(setup_env_quote "$value")"
        pattern="^[[:space:]]*(export[[:space:]]+)?${name}[[:space:]]*="
        index=""
        for i in "${!lines[@]}"; do
            if [[ "${lines[$i]}" =~ $pattern ]]; then
                index="$i"
            fi
        done
        if [[ -z "$index" ]]; then
            lines+=("$line")
        else
            lines[$index]="$line"
        fi
    done

    if ((${#lines[@]} == 0)); then
        SETUP_ENV_APPLY_RESULT=""
        return 1
    fi
    SETUP_ENV_APPLY_RESULT="$(printf '%s\n' "${lines[@]}")"
    return 0
}

# Атомарная запись патча в app/.env.local; ключи дописываются в INSTALL_ENV_KEYS_FILE.
setup_env_write_local_patch() {
    local env_path="${APP_DIR}/.env.local"
    local tmp contents name

    if ((${#SETUP_ENV_PATCH[@]} == 0)); then
        return 0
    fi

    setup_runtime_init
    contents=""
    if [[ -f "$env_path" ]]; then
        contents="$(<"$env_path")"
    fi

    if ! setup_env_apply_values "$contents"; then
        return 1
    fi
    contents="$SETUP_ENV_APPLY_RESULT"
    tmp="$(mktemp "${RUNTIME_DIR}/env.local.XXXXXX")"
    printf '%s\n' "$contents" >"$tmp"
    chmod 644 "$tmp" 2>/dev/null || true
    if ! mv "$tmp" "$env_path"; then
        rm -f "$tmp"
        return 1
    fi

    if [[ ! -s "$env_path" ]] || ! grep -q '^APP_SECRET=' "$env_path" 2>/dev/null; then
        return 1
    fi
    if ! grep -q '^DOCPART_ADMIN_DIR=' "$env_path" 2>/dev/null; then
        return 1
    fi

    : >>"$INSTALL_ENV_KEYS_FILE"
    chmod 600 "$INSTALL_ENV_KEYS_FILE" 2>/dev/null || true
    for name in "${!SETUP_ENV_PATCH[@]}"; do
        if ! grep -qxF "$name" "$INSTALL_ENV_KEYS_FILE" 2>/dev/null; then
            printf '%s\n' "$name" >>"$INSTALL_ENV_KEYS_FILE"
        fi
    done

    SETUP_ENV_PATCH=()
    return 0
}

# Генерирует секреты установки (до seed); в .env.local пишутся после composer install.
setup_install_generate_secrets() {
    SETUP_INSTALL_APP_SECRET="$(setup_install_random_string 32 1)"
    SETUP_INSTALL_TECH_KEY="$(setup_install_random_string "$((40 + RANDOM % 41))" 1)"
    SETUP_INSTALL_SECRET_SUCCESSION="$(setup_install_random_string "$((20 + RANDOM % 6))" 0)"
    export SETUP_INSTALL_SECRET_SUCCESSION
    return 0
}

# Секреты и ENV из parameters.env → app/.env.local (после composer, чтобы Flex не затёр файл).
setup_install_write_env_initial() {
    local domain_path default_uri
    local secret_succession tech_key app_secret

    SETUP_ENV_PATCH=()
    : >"$INSTALL_ENV_KEYS_FILE"
    chmod 600 "$INSTALL_ENV_KEYS_FILE" 2>/dev/null || true

    if [[ -z "${SETUP_INSTALL_SECRET_SUCCESSION:-}" ]]; then
        setup_install_generate_secrets
    fi
    secret_succession="$SETUP_INSTALL_SECRET_SUCCESSION"
    tech_key="${SETUP_INSTALL_TECH_KEY:-$(setup_install_random_string "$((40 + RANDOM % 41))" 1)}"
    app_secret="${SETUP_INSTALL_APP_SECRET:-$(setup_install_random_string 32 1)}"
    SETUP_INSTALL_TECH_KEY="$tech_key"
    SETUP_INSTALL_APP_SECRET="$app_secret"

    domain_path="$(setup_params_get DOCPART_DOMAIN_PATH)"
    default_uri="${domain_path%/}"

    SETUP_ENV_PATCH[APP_ENV]="prod"
    SETUP_ENV_PATCH[APP_DEBUG]="0"
    SETUP_ENV_PATCH[APP_SECRET]="$app_secret"
    SETUP_ENV_PATCH[DEFAULT_URI]="$default_uri"
    SETUP_ENV_PATCH[DOCPART_DOMAIN_PATH]="$domain_path"
    SETUP_ENV_PATCH[DOCPART_SITE_NAME]="$(setup_params_get DOCPART_SITE_NAME)"
    SETUP_ENV_PATCH[DOCPART_ADMIN_DIR]="$(setup_params_get DOCPART_ADMIN_DIR)"
    SETUP_ENV_PATCH[DOCPART_DB_HOST]="$(setup_params_get DOCPART_DB_HOST)"
    SETUP_ENV_PATCH[DOCPART_DB_PORT]="$(setup_params_get DOCPART_DB_PORT)"
    SETUP_ENV_PATCH[DOCPART_DB_USER]="$(setup_params_get DOCPART_DB_USER)"
    SETUP_ENV_PATCH[DOCPART_DB_PASSWORD]="$(setup_params_get DOCPART_DB_PASSWORD)"
    SETUP_ENV_PATCH[DOCPART_DB_NAME]="$(setup_params_get DOCPART_DB_NAME)"
    SETUP_ENV_PATCH[DOCPART_SECRET_SUCCESSION]="$secret_succession"
    SETUP_ENV_PATCH[DOCPART_TECH_KEY]="$tech_key"
    SETUP_ENV_PATCH[DOCPART_MAIL_FROM_NAME]="$(setup_params_get DOCPART_MAIL_FROM_NAME)"
    SETUP_ENV_PATCH[DOCPART_MAIL_FROM_EMAIL]="$(setup_params_get DOCPART_MAIL_FROM_EMAIL)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_MODE]="$(setup_params_get DOCPART_MAIL_SMTP_MODE)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_ENCRYPTION]="$(setup_params_get DOCPART_MAIL_SMTP_ENCRYPTION)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_HOST]="$(setup_params_get DOCPART_MAIL_SMTP_HOST)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_PORT]="$(setup_params_get DOCPART_MAIL_SMTP_PORT)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_USERNAME]="$(setup_params_get DOCPART_MAIL_SMTP_USERNAME)"
    SETUP_ENV_PATCH[DOCPART_MAIL_SMTP_PASSWORD]="$(setup_params_get DOCPART_MAIL_SMTP_PASSWORD)"

    # Абсолютный путь к PHP CLI для заданий cron (у cron свой короткий PATH)
    if [[ -n "${SETUP_PHP_CLI_BIN:-}" ]] || setup_find_php_cli; then
        SETUP_ENV_PATCH[DOCPART_PHP_CLI]="$SETUP_PHP_CLI_BIN"
    fi

    setup_env_write_local_patch || return 1
}

# Дописывает default_value из config_items (storage=env), не перекрывая ключи из INSTALL_ENV_KEYS_FILE.
setup_install_env_from_config_items() {
    local db_pass db_name sql has_storage row env_name default_value name
    local -A skip=()

    db_pass="$(setup_params_get DOCPART_DB_PASSWORD)"
    db_name="$(setup_params_get DOCPART_DB_NAME)"

    while IFS= read -r name || [[ -n "$name" ]]; do
        [[ -z "$name" ]] && continue
        skip["$name"]=1
    done <"$INSTALL_ENV_KEYS_FILE"

    SETUP_ENV_PATCH=()

    has_storage=0
    if setup_mysql_query_db "$db_pass" "$db_name" "SHOW COLUMNS FROM \`config_items\` LIKE 'storage'" | grep -q storage; then
        has_storage=1
    fi

    if [[ "$has_storage" == "1" ]]; then
        sql="SELECT IFNULL(\`env_name\`,''), IFNULL(\`default_value\`,''), IFNULL(\`name\`,'') FROM \`config_items\` WHERE \`storage\` = 'env'"
    else
        sql="SELECT IFNULL(\`env_name\`,''), IFNULL(\`default_value\`,''), IFNULL(\`name\`,'') FROM \`config_items\`"
    fi

    while IFS=$'\t' read -r env_name default_value name || [[ -n "$env_name" ]]; do
        env_name="$(echo "$env_name" | tr -d '\r')"
        default_value="$(echo "$default_value" | tr -d '\r')"
        name="$(echo "$name" | tr -d '\r')"
        if [[ -z "$env_name" && -n "$name" ]]; then
            env_name="DOCPART_$(echo "$name" | tr '[:lower:]' '[:upper:]')"
        fi
        [[ -z "$env_name" ]] && continue
        [[ -n "${skip[$env_name]:-}" ]] && continue
        [[ -z "$default_value" ]] && continue
        SETUP_ENV_PATCH["$env_name"]="$default_value"
    done < <(setup_mysql_query_db "$db_pass" "$db_name" "$sql" 2>/dev/null || true)

    if ((${#SETUP_ENV_PATCH[@]} == 0)); then
        return 0
    fi
    setup_env_write_local_patch || return 1
}

# Читает одну переменную из app/.env.local (значение в одинарных кавычках).
setup_install_read_env_local_var() {
    local name="$1"
    local line val
    if [[ ! -f "${APP_DIR}/.env.local" ]]; then
        return 1
    fi
    line="$(grep -E "^${name}=" "${APP_DIR}/.env.local" 2>/dev/null | tail -n1)" || return 1
    val="${line#*=}"
    if [[ "$val" =~ ^\'(.*)\'$ ]]; then
        val="${BASH_REMATCH[1]}"
        val="${val//\'\"\'\"\'/\'}"
    fi
    printf '%s' "$val"
}

# Экспорт ENV для bin/console (реальные переменные окружения имеют приоритет над .env).
setup_install_export_console_env() {
    local app_secret default_uri domain

    setup_params_load_file "$PARAMS_FILE"
    export APP_ENV=prod
    export APP_DEBUG=0

    domain="$(setup_params_get DOCPART_DOMAIN_PATH)"
    default_uri="${domain%/}"
    export DOCPART_DOMAIN_PATH="$domain"
    export DEFAULT_URI="$default_uri"

    export DOCPART_DB_HOST="$(setup_params_get DOCPART_DB_HOST)"
    export DOCPART_DB_PORT="$(setup_params_get DOCPART_DB_PORT)"
    export DOCPART_DB_USER="$(setup_params_get DOCPART_DB_USER)"
    export DOCPART_DB_PASSWORD="$(setup_params_get DOCPART_DB_PASSWORD)"
    export DOCPART_DB_NAME="$(setup_params_get DOCPART_DB_NAME)"

    app_secret="$(setup_install_read_env_local_var APP_SECRET)" || app_secret=""
    [[ -n "$app_secret" ]] && export APP_SECRET="$app_secret"

    export DOCPART_ADMIN_DIR="$(setup_params_get DOCPART_ADMIN_DIR)"
    export DOCPART_SITE_NAME="$(setup_params_get DOCPART_SITE_NAME)"

    local secret_succession tech_key
    secret_succession="$(setup_install_read_env_local_var DOCPART_SECRET_SUCCESSION)" || secret_succession="${SETUP_INSTALL_SECRET_SUCCESSION:-}"
    tech_key="$(setup_install_read_env_local_var DOCPART_TECH_KEY)" || tech_key="${SETUP_INSTALL_TECH_KEY:-}"
    [[ -n "$secret_succession" ]] && export DOCPART_SECRET_SUCCESSION="$secret_succession"
    [[ -n "$tech_key" ]] && export DOCPART_TECH_KEY="$tech_key"

    set +o histexpand 2>/dev/null || true
}

# Проверяет app/.env.local перед Symfony (файл не пустой, секреты и DOCPART_ADMIN_DIR совпадают с установкой).
setup_install_verify_env_local() {
    local admin_expected admin_in_file app_secret

    admin_expected="$(setup_params_get DOCPART_ADMIN_DIR)"
    if [[ -z "$admin_expected" ]]; then
        return 1
    fi

    if [[ ! -f "${APP_DIR}/.env.local" ]] || [[ ! -s "${APP_DIR}/.env.local" ]]; then
        return 1
    fi

    app_secret="$(setup_install_read_env_local_var APP_SECRET)" || return 1
    [[ -n "$app_secret" ]] || return 1

    admin_in_file="$(setup_install_read_env_local_var DOCPART_ADMIN_DIR)" || return 1
    [[ "$admin_in_file" == "$admin_expected" ]] || return 1

    return 0
}

# После cache:warmup: маршрут входа в ПУ должен совпадать с DOCPART_ADMIN_DIR (не дефолт backend).
setup_install_verify_admin_login_route() {
    local admin_dir expected_path route_path

    admin_dir="$(setup_params_get DOCPART_ADMIN_DIR)"
    [[ -n "$admin_dir" ]] || return 1
    expected_path="/${admin_dir}/login"

    route_path="$(
        cd "$APP_DIR" || exit 1
        "$SETUP_PHP_CLI_BIN" bin/console debug:router page_admin_login --env=prod --no-debug 2>/dev/null \
            | awk -F'|' '/^\| Path / { gsub(/^ +| +$/, "", $3); print $3; exit }'
    )" || return 1
    [[ -n "$route_path" ]] || return 1
    [[ "$route_path" == "$expected_path" ]] || return 1

    return 0
}
