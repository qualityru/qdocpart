# =============================================================================
# HTTP(S) и клиент MySQL для проверок установщика.
# Политика: если в системе есть wget — используем только его; иначе curl; иначе ошибка.
# =============================================================================

# User-Agent для wget (на .php часть WAF режет «Wget/…»; с сервера на свой домен — иной ответ, чем в браузере).
SETUP_HTTP_WGET_UA='Mozilla/5.0 (compatible; DocpartSetup/1.0)'

# Достаёт HTTP-код из stderr wget -S.
setup_http_wget_parse_status() {
    local hdr_file="$1"
    local http_code=""

    http_code="$(grep -E '^[[:space:]]*HTTP/' "$hdr_file" 2>/dev/null | tail -n1 | sed -n 's/^[[:space:]]*HTTP\/[0-9.]* \([0-9][0-9][0-9]\).*/\1/p')"
    [[ -z "$http_code" ]] && http_code="$(grep -E '^HTTP/' "$hdr_file" 2>/dev/null | tail -n1 | sed -n 's/^HTTP\/[0-9.]* \([0-9][0-9][0-9]\).*/\1/p')"
    [[ -z "$http_code" ]] && http_code="?"
    echo "$http_code"
}

# Если stdout пустой, тело probe иногда оказывается в stderr рядом с заголовками (-q/-S).
setup_http_wget_body_from_stderr() {
    local hdr_file="$1"
    local line
    if [[ ! -f "$hdr_file" ]]; then
        return 1
    fi
    while IFS= read -r line || [[ -n "$line" ]]; do
        case "$line" in
            PHP_VERSION=*|MISSING=*)
                printf '%s\n' "$line"
                ;;
        esac
    done < "$hdr_file"
}

# Гарантирует каталог .runtime/ (абсолютный путь) для временных файлов wget.
setup_http_ensure_runtime_dir() {
    if [[ -z "${SETUP_DIR:-}" ]]; then
        return 1
    fi
    RUNTIME_DIR="$(cd "${SETUP_DIR}/.runtime" 2>/dev/null && pwd || true)"
    if [[ -z "$RUNTIME_DIR" ]]; then
        RUNTIME_DIR="${SETUP_DIR}/.runtime"
    fi
    mkdir -p "$RUNTIME_DIR" 2>/dev/null || return 1
    chmod 700 "$RUNTIME_DIR" 2>/dev/null || true
    return 0
}

# Загрузка URL для PHP-probe: wget -S -O файл (как при ручной проверке).
# out_body_name / out_code_name — строки с именами переменных вызывающего (например 'probe_body').
setup_http_fetch_probe_url() {
    local url="$1"
    local out_body_name="$2"
    local out_code_name="$3"
    local body_file hdr_file response_body http_code="?"

    if ! setup_http_ensure_runtime_dir; then
        printf -v "$out_body_name" '%s' ""
        printf -v "$out_code_name" '%s' "?"
        return 1
    fi

    body_file="$(mktemp "${RUNTIME_DIR}/probe_body.XXXXXX")"
    hdr_file="$(mktemp "${RUNTIME_DIR}/probe_hdr.XXXXXX")"
    response_body=""

    if command -v wget >/dev/null 2>&1; then
        wget -S -O "$body_file" --timeout=30 --content-on-error \
            -U "$SETUP_HTTP_WGET_UA" \
            "$url" 2>"$hdr_file" || true
        if [[ -s "$body_file" ]]; then
            response_body="$(<"$body_file")"
        fi
        if [[ -z "$response_body" ]] && [[ -s "$hdr_file" ]]; then
            response_body="$(setup_http_wget_body_from_stderr "$hdr_file")"
        fi
        if [[ -s "$hdr_file" ]]; then
            http_code="$(setup_http_wget_parse_status "$hdr_file")"
        fi
    elif command -v curl >/dev/null 2>&1; then
        response_body="$(curl -sSL --max-time 30 -w $'\n__HTTP_CODE__%{http_code}' "$url" 2>/dev/null)" || true
        if [[ "$response_body" == *$'\n__HTTP_CODE__'* ]]; then
            http_code="${response_body##*$'\n__HTTP_CODE__'}"
            response_body="${response_body%$'\n__HTTP_CODE__'*}"
        fi
    fi

    rm -f "$body_file" "$hdr_file"
    printf -v "$out_body_name" '%s' "$response_body"
    printf -v "$out_code_name" '%s' "$http_code"
    [[ -n "$response_body" ]]
}

# Probe через 127.0.0.1 и заголовок Host (запасной вариант).
setup_http_fetch_probe_loopback() {
    local host="$1"
    local url_path="$2"
    local out_body_name="$3"
    local out_code_name="$4"
    local body_file hdr_file response_body http_code="?" url

    url_path="${url_path#/}"
    url="https://127.0.0.1/${url_path}"

    if ! setup_http_ensure_runtime_dir; then
        printf -v "$out_body_name" '%s' ""
        printf -v "$out_code_name" '%s' "?"
        return 1
    fi

    body_file="$(mktemp "${RUNTIME_DIR}/probe_body.XXXXXX")"
    hdr_file="$(mktemp "${RUNTIME_DIR}/probe_hdr.XXXXXX")"
    response_body=""

    if command -v wget >/dev/null 2>&1; then
        wget -S -O "$body_file" --timeout=30 --content-on-error --no-check-certificate \
            --header="Host: ${host}" \
            -U "$SETUP_HTTP_WGET_UA" \
            "$url" 2>"$hdr_file" || true
        if [[ -s "$body_file" ]]; then
            response_body="$(<"$body_file")"
        fi
        if [[ -z "$response_body" ]] && [[ -s "$hdr_file" ]]; then
            response_body="$(setup_http_wget_body_from_stderr "$hdr_file")"
        fi
        if [[ -s "$hdr_file" ]]; then
            http_code="$(setup_http_wget_parse_status "$hdr_file")"
        fi
    elif command -v curl >/dev/null 2>&1; then
        response_body="$(curl -sSL --max-time 30 -k -w $'\n__HTTP_CODE__%{http_code}' \
            -H "Host: ${host}" \
            "$url" 2>/dev/null)" || true
        if [[ "$response_body" == *$'\n__HTTP_CODE__'* ]]; then
            http_code="${response_body##*$'\n__HTTP_CODE__'}"
            response_body="${response_body%$'\n__HTTP_CODE__'*}"
        fi
    fi

    rm -f "$body_file" "$hdr_file"
    printf -v "$out_body_name" '%s' "$response_body"
    printf -v "$out_code_name" '%s' "$http_code"
    [[ -n "$response_body" ]]
}

# Скачивает URL в переменную с именем out_var (имя передаётся строкой).
# Возврат 0 — тело получено; 1 — ошибка или нет wget/curl.
setup_http_fetch() {
    local url="$1"
    local out_var="$2"
    local body=""

    if command -v wget >/dev/null 2>&1; then
        if body="$(wget -q -O - --timeout=30 -U "$SETUP_HTTP_WGET_UA" "$url" 2>/dev/null)"; then
            printf -v "$out_var" '%s' "$body"
            return 0
        fi
        return 1
    fi

    if command -v curl >/dev/null 2>&1; then
        if body="$(curl -fsSL --max-time 30 "$url" 2>/dev/null)"; then
            printf -v "$out_var" '%s' "$body"
            return 0
        fi
        return 1
    fi

    return 1
}

# Проверка доступности HTTPS с валидацией сертификата (HEAD/spider, без тела).
setup_http_probe_ssl() {
    local url="$1"
    if command -v wget >/dev/null 2>&1; then
        wget -q --spider --timeout=30 "$url" 2>/dev/null
        return $?
    fi
    if command -v curl >/dev/null 2>&1; then
        curl -fsS --max-time 30 -o /dev/null "$url" 2>/dev/null
        return $?
    fi
    return 1
}

# Проверяет наличие wget или curl; выставляет SETUP_HTTP_CLIENT для отчёта.
setup_require_http_client() {
    if command -v wget >/dev/null 2>&1; then
        SETUP_HTTP_CLIENT=wget
        return 0
    fi
    if command -v curl >/dev/null 2>&1; then
        SETUP_HTTP_CLIENT=curl
        return 0
    fi
    return 1
}

# Ищет mysql или mariadb в PATH; имя бинарника — SETUP_MYSQL_BIN.
setup_mysql_client() {
    if command -v mysql >/dev/null 2>&1; then
        SETUP_MYSQL_BIN=mysql
        return 0
    fi
    if command -v mariadb >/dev/null 2>&1; then
        SETUP_MYSQL_BIN=mariadb
        return 0
    fi
    return 1
}

# Укорачивает строку для вывода в SETUP_CHECK_DETAIL (без переводов строк).
setup_http_preview() {
    local text="$1"
    local max="${2:-160}"
    text="${text//$'\n'/ }"
    text="${text//$'\r'/}"
    if [[ "${#text}" -gt "$max" ]]; then
        echo "${text:0:max}…"
    else
        echo "$text"
    fi
}
