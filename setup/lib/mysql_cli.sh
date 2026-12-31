# =============================================================================
# Вызов mysql/mariadb из установщика: пароль через временный --defaults-extra-file;
# при ошибке «Failed to open required defaults file» (setuid mysql не читает cnf владельца)
# — fallback на mysql -u… -p«пароль» (как при ручном подключении).
# =============================================================================

SETUP_MYSQL_LAST_ERR=""
SETUP_MYSQL_ARGS=()
SETUP_MYSQL_CONN_USER=""
SETUP_MYSQL_CONN_HOST=""
SETUP_MYSQL_CONN_PORT=""
SETUP_MYSQL_ACTIVE_CNF=""
SETUP_MYSQL_TRAP_REGISTERED=0
# cnf | password_arg — после сбоя cnf остаётся password_arg; по умолчанию password_arg (как mysql -u … -p …).
SETUP_MYSQL_AUTH_MODE=""

# Удаляет активный cnf при EXIT/INT/TERM (если скрипт прерван до release).
setup_mysql_cnf_trap_cleanup() {
    if [[ -n "${SETUP_MYSQL_ACTIVE_CNF:-}" && -f "$SETUP_MYSQL_ACTIVE_CNF" ]]; then
        rm -f "$SETUP_MYSQL_ACTIVE_CNF"
    fi
    SETUP_MYSQL_ACTIVE_CNF=""
}

# Регистрирует trap один раз на процесс установщика.
setup_mysql_cnf_trap_ensure() {
    if [[ "$SETUP_MYSQL_TRAP_REGISTERED" == "1" ]]; then
        return 0
    fi
    SETUP_MYSQL_TRAP_REGISTERED=1
    trap 'setup_mysql_cnf_trap_cleanup' EXIT INT TERM
}

# Учитывает cnf как активный (предыдущий активный удаляется).
setup_mysql_cnf_register() {
    local path="$1"
    setup_mysql_cnf_trap_ensure
    if [[ -n "${SETUP_MYSQL_ACTIVE_CNF:-}" && -f "$SETUP_MYSQL_ACTIVE_CNF" && "$SETUP_MYSQL_ACTIVE_CNF" != "$path" ]]; then
        rm -f "$SETUP_MYSQL_ACTIVE_CNF"
    fi
    SETUP_MYSQL_ACTIVE_CNF="$path"
}

# Удаляет cnf после успешного/неуспешного вызова mysql.
setup_mysql_cnf_release() {
    local path="${1:-$SETUP_MYSQL_ACTIVE_CNF}"
    if [[ -n "$path" && -f "$path" ]]; then
        rm -f "$path"
    fi
    if [[ "${SETUP_MYSQL_ACTIVE_CNF:-}" == "$path" ]]; then
        SETUP_MYSQL_ACTIVE_CNF=""
    fi
}

# Сохраняет user/host/port для option file; в argv mysql только -N --batch.
setup_mysql_build_args() {
    local db_host="$1"
    local db_port="$2"
    local db_user="$3"
    SETUP_MYSQL_CONN_USER="$db_user"
    SETUP_MYSQL_CONN_HOST="$db_host"
    SETUP_MYSQL_CONN_PORT="$db_port"
    SETUP_MYSQL_ARGS=(-N --batch)
    # cnf на части хостингов даёт ложный 1045; ручной вход — через -p. cnf: SETUP_MYSQL_USE_CNF=1.
    if [[ -z "${SETUP_MYSQL_AUTH_MODE:-}" && "${SETUP_MYSQL_USE_CNF:-}" != "1" ]]; then
        SETUP_MYSQL_AUTH_MODE="password_arg"
    fi
}

# Экранирование значения в секции [client] option file.
setup_mysql_cnf_quote() {
    local v="$1"
    v="${v//\\/\\\\}"
    v="${v//\"/\\\"}"
    printf '"%s"' "$v"
}

# Каталог для временного cnf: /tmp (клиент mysql на shared-хостинге часто не читает файл из setup/.runtime).
setup_mysql_cnf_temp_dir() {
    local tmp="${TMPDIR:-/tmp}"
    if [[ -d "$tmp" && -w "$tmp" ]]; then
        printf '%s' "$tmp"
        return 0
    fi
    setup_runtime_init
    printf '%s' "$RUNTIME_DIR"
}

# Временный cnf с user/password/host/port (mktemp, chmod 600); путь в SETUP_MYSQL_ACTIVE_CNF, иначе return 1.
# Не вызывать через $(…): при EXIT trap в subshell файл удалится до запуска mysql.
setup_mysql_make_defaults_file() {
    local db_user="$1"
    local db_pass="$2"
    local db_host="$3"
    local db_port="$4"
    local path cnf_dir

    cnf_dir="$(setup_mysql_cnf_temp_dir)"
    path="$(mktemp "${cnf_dir}/mysql-client.XXXXXX.cnf")" || {
        SETUP_MYSQL_LAST_ERR="mktemp failed for mysql defaults file"
        return 1
    }

    if ! {
        printf '[client]\n'
        printf 'user=%s\n' "$(setup_mysql_cnf_quote "$db_user")"
        printf 'password=%s\n' "$(setup_mysql_cnf_quote "$db_pass")"
        if [[ -n "$db_host" ]]; then
            printf 'host=%s\n' "$(setup_mysql_cnf_quote "$db_host")"
        fi
        if [[ -n "$db_port" ]]; then
            printf 'port=%s\n' "$db_port"
        fi
    } >"$path"; then
        rm -f "$path"
        SETUP_MYSQL_LAST_ERR="Could not write mysql defaults file"
        return 1
    fi

    if ! chmod 600 "$path"; then
        rm -f "$path"
        SETUP_MYSQL_LAST_ERR="chmod 600 failed for mysql defaults file"
        return 1
    fi

    setup_mysql_cnf_register "$path"
    return 0
}

# Запуск mysql с -u/-h/-P/-p (без cnf).
setup_mysql_run_password_arg() {
    local db_pass="$1"
    shift
    local -a mysql_tail=("$@")
    local -a conn_args=(-u"$SETUP_MYSQL_CONN_USER")

    if [[ -n "$SETUP_MYSQL_CONN_HOST" ]]; then
        conn_args+=(-h"$SETUP_MYSQL_CONN_HOST")
    fi
    if [[ -n "$SETUP_MYSQL_CONN_PORT" ]]; then
        conn_args+=(-P"$SETUP_MYSQL_CONN_PORT")
    fi
    conn_args+=(-p"$db_pass")

    "$SETUP_MYSQL_BIN" "${conn_args[@]}" "${SETUP_MYSQL_ARGS[@]}" "${mysql_tail[@]}"
}

# Запуск mysql: хвост аргументов после опций подключения (-e, -D, …). Код возврата — код mysql.
setup_mysql_run() {
    local db_pass="$1"
    shift
    local -a mysql_tail=("$@")
    local err_file rc err_line

    set +o histexpand 2>/dev/null || true

    if [[ "${SETUP_MYSQL_AUTH_MODE:-}" == "password_arg" ]]; then
        setup_mysql_run_password_arg "$db_pass" "${mysql_tail[@]}"
        return $?
    fi

    if ! setup_mysql_make_defaults_file "$SETUP_MYSQL_CONN_USER" "$db_pass" "$SETUP_MYSQL_CONN_HOST" "$SETUP_MYSQL_CONN_PORT"; then
        return 1
    fi

    err_file="${RUNTIME_DIR}/.mysql_err.$$"
    "$SETUP_MYSQL_BIN" --defaults-extra-file="$SETUP_MYSQL_ACTIVE_CNF" "${SETUP_MYSQL_ARGS[@]}" "${mysql_tail[@]}" 2>"$err_file"
    rc=$?
    if [[ "$rc" -eq 0 ]]; then
        setup_mysql_cnf_release "$SETUP_MYSQL_ACTIVE_CNF"
        rm -f "$err_file"
        return 0
    fi

    err_line="$(head -n1 "$err_file" 2>/dev/null | tr -d '\r')"
    setup_mysql_cnf_release "$SETUP_MYSQL_ACTIVE_CNF"

    if [[ "$err_line" == *"Failed to open required defaults file"* ]] \
        || [[ "$err_line" == *"1045"* ]] \
        || [[ "$err_line" == *"Access denied"* ]]; then
        SETUP_MYSQL_AUTH_MODE="password_arg"
        rm -f "$err_file"
        setup_mysql_run_password_arg "$db_pass" "${mysql_tail[@]}"
        return $?
    fi

    SETUP_MYSQL_LAST_ERR="$err_line"
    rm -f "$err_file"
    return "$rc"
}

# Выполняет SQL; stdout — результат. Код 0/1; текст ошибки в SETUP_MYSQL_LAST_ERR.
setup_mysql_query() {
    local db_pass="$1"
    local sql="$2"
    local out_file err_file rc

    SETUP_MYSQL_LAST_ERR=""
    out_file="${RUNTIME_DIR}/.mysql_out.$$"
    err_file="${RUNTIME_DIR}/.mysql_err.$$"

    setup_mysql_run "$db_pass" -e "$sql" >"$out_file" 2>"$err_file"
    rc=$?

    if [[ "$rc" -eq 0 ]]; then
        cat "$out_file"
        rm -f "$out_file" "$err_file"
        return 0
    fi

    if [[ -z "${SETUP_MYSQL_LAST_ERR:-}" ]]; then
        SETUP_MYSQL_LAST_ERR="$(head -n1 "$err_file" 2>/dev/null | tr -d '\r')"
    fi
    rm -f "$out_file" "$err_file"
    return 1
}

# Пинг сервера БД (SELECT 1).
setup_mysql_ping() {
    local db_pass="$1"
    setup_mysql_query "$db_pass" "SELECT 1" >/dev/null
}

# Экранирование строкового литерала для SQL (одинарные кавычки).
setup_mysql_sql_escape() {
    local s="$1"
    s="${s//\\/\\\\}"
    s="${s//\'/\'\'}"
    printf '%s' "$s"
}

# Идентификатор БД для `name` (обратные кавычки удваиваются).
setup_mysql_quote_identifier() {
    local name="$1"
    name="${name//\`/\`\`}"
    printf '`%s`' "$name"
}

# SQL в контексте выбранной базы (-D).
setup_mysql_query_db() {
    local db_pass="$1"
    local db_name="$2"
    local sql="$3"
    local out_file err_file rc

    SETUP_MYSQL_LAST_ERR=""
    out_file="${RUNTIME_DIR}/.mysql_out.$$"
    err_file="${RUNTIME_DIR}/.mysql_err.$$"

    setup_mysql_run "$db_pass" -D"$db_name" -e "$sql" >"$out_file" 2>"$err_file"
    rc=$?

    if [[ "$rc" -eq 0 ]]; then
        cat "$out_file"
        rm -f "$out_file" "$err_file"
        return 0
    fi

    if [[ -z "${SETUP_MYSQL_LAST_ERR:-}" ]]; then
        SETUP_MYSQL_LAST_ERR="$(head -n1 "$err_file" 2>/dev/null | tr -d '\r')"
    fi
    rm -f "$out_file" "$err_file"
    return 1
}

# INSERT (или иной SQL с автоинкрементом) и LAST_INSERT_ID() в одной сессии mysql (отдельный -e даёт 0).
setup_mysql_query_db_last_insert_id() {
    local db_pass="$1"
    local db_name="$2"
    local sql="$3"
    local combined out last_line

    sql="${sql%;}"
    combined="${sql}; SELECT LAST_INSERT_ID();"
    out="$(setup_mysql_query_db "$db_pass" "$db_name" "$combined")" || return 1
    out="${out//$'\r'/}"
    last_line="${out##*$'\n'}"
    last_line="${last_line//[[:space:]]/}"
    if [[ -z "$last_line" || ! "$last_line" =~ ^[0-9]+$ || "$last_line" == "0" ]]; then
        SETUP_MYSQL_LAST_ERR="LAST_INSERT_ID() is empty or zero after SQL."
        return 1
    fi
    printf '%s' "$last_line"
}

# Импорт дампа из файла в указанную базу.
setup_mysql_import_file() {
    local db_pass="$1"
    local db_name="$2"
    local sql_file="$3"
    local err_file rc

    SETUP_MYSQL_LAST_ERR=""
    err_file="${RUNTIME_DIR}/.mysql_err.$$"

    setup_mysql_run "$db_pass" -D"$db_name" <"$sql_file" 2>"$err_file"
    rc=$?

    if [[ "$rc" -eq 0 ]]; then
        rm -f "$err_file"
        return 0
    fi

    if [[ -z "${SETUP_MYSQL_LAST_ERR:-}" ]]; then
        SETUP_MYSQL_LAST_ERR="$(head -n5 "$err_file" 2>/dev/null | tr '\n' ' ' | tr -d '\r')"
    fi
    rm -f "$err_file"
    return 1
}
