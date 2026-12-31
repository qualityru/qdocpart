# =============================================================================
# Хранение параметров установки в памяти (ассоц. массив) и в .runtime/parameters.env
# Формат файла: KEY=b64:<base64 значения>. Файл только разбирается, не исполняется (без eval/source).
# Для старых файлов (KEY=<printf %q>) есть разбор без выполнения кода.
# =============================================================================

declare -A SETUP_PARAMS=()

# Очищает массив SETUP_PARAMS перед новым сбором.
setup_params_clear() {
    SETUP_PARAMS=()
}

# Записывает одно значение по ключу DOCPART_*. Все параметры однострочные: \r и \n убираются
# (перевод строки в значении позволил бы дописать директивы в cnf mysql, .htaccess и т.п.).
setup_params_set() {
    local key="$1"
    local val="$2"
    val="${val//$'\n'/}"
    val="${val//$'\r'/}"
    SETUP_PARAMS["$key"]="$val"
}

# Проверяет формат значений, которые попадают в пути, .htaccess и аргументы mysql.
# return 0 — ок; иначе 1 и ключ сообщения в SETUP_PARAMS_INVALID_MSG.
SETUP_PARAMS_INVALID_MSG=""
setup_params_validate() {
    local key="$1"
    local val="$2"

    SETUP_PARAMS_INVALID_MSG=""
    case "$key" in
        DOCPART_ADMIN_DIR)
            if [[ ! "$val" =~ ^[A-Za-z0-9_-]+$ ]]; then
                SETUP_PARAMS_INVALID_MSG="prompt.invalid_admin_dir"
                return 1
            fi
            ;;
        DOCPART_DB_PORT | DOCPART_MAIL_SMTP_PORT)
            [[ -z "$val" ]] && return 0
            # Сначала regex: в $((…)) попадают только цифры.
            if [[ ! "$val" =~ ^[0-9]{1,5}$ ]] || ((10#$val < 1 || 10#$val > 65535)); then
                SETUP_PARAMS_INVALID_MSG="prompt.invalid_port"
                return 1
            fi
            ;;
    esac
    return 0
}

# Возвращает значение ключа или пустую строку (printf — без history expansion на «!»).
setup_params_get() {
    printf '%s' "${SETUP_PARAMS[$1]:-}"
}

# Кодирует значение в base64 одной строкой (без переносов, которые добавляет base64 без -w0).
setup_params_b64_encode() {
    printf '%s' "$1" | base64 | tr -d '\n'
}

# Декодирует base64; return 1, если строка не base64.
setup_params_b64_decode() {
    local b64="$1"
    [[ "$b64" =~ ^[A-Za-z0-9+/]*=*$ ]] || return 1
    printf '%s' "$b64" | base64 -d 2>/dev/null
}

# Разбор старого формата printf %q без выполнения: '' | $'…' | слово с \-экранированием.
setup_params_legacy_unquote() {
    local raw="$1"
    local out="" ch i inner

    if [[ "$raw" == "''" ]]; then
        return 0
    fi

    if [[ "$raw" == "\$'"*"'" ]]; then
        inner="${raw:2:${#raw}-3}"
        # %b понимает \n, \t, \\, \xHH, \NNN; \' в $'…' — апостроф
        inner="${inner//\\\'/\'}"
        printf '%b' "$inner"
        return 0
    fi

    for ((i = 0; i < ${#raw}; i++)); do
        ch="${raw:i:1}"
        if [[ "$ch" == "\\" && $((i + 1)) -lt ${#raw} ]]; then
            i=$((i + 1))
            ch="${raw:i:1}"
        fi
        out+="$ch"
    done
    printf '%s' "$out"
}

# Декодирует значение из parameters.env: b64:… или старый %q.
setup_params_decode_value() {
    local key="$1"
    local raw="$2"
    local val=""

    if [[ "$raw" == b64:* ]]; then
        val="$(setup_params_b64_decode "${raw#b64:}")" || return 1
    else
        val="$(setup_params_legacy_unquote "$raw")"
    fi
    val="${val//$'\n'/}"
    val="${val//$'\r'/}"
    printf '%s' "$val"
}

# Читает parameters.env построчно (KEY=value), значения декодирует без eval.
setup_params_load_file() {
    local file="$1"
    setup_params_clear
    if [[ ! -f "$file" ]]; then
        return 1
    fi
    local line key raw val
    while IFS= read -r line || [[ -n "$line" ]]; do
        [[ "$line" =~ ^# ]] && continue
        [[ -z "$line" ]] && continue
        if [[ "$line" =~ ^([A-Za-z0-9_]+)=(.*)$ ]]; then
            key="${BASH_REMATCH[1]}"
            raw="${BASH_REMATCH[2]}"
            val="$(setup_params_decode_value "$key" "$raw")" || continue
            SETUP_PARAMS["$key"]="$val"
        fi
    done < "$file"
}

# Сохраняет все ключи как KEY=b64:…; права 600 с момента создания; ключи отсортированы.
setup_params_save_file() {
    local file="$1"
    local key

    (umask 077 && : > "$file")
    chmod 600 "$file" 2>/dev/null || true
    while IFS= read -r key; do
        [[ -z "$key" ]] && continue
        printf '%s=b64:%s\n' "$key" "$(setup_params_b64_encode "${SETUP_PARAMS[$key]}")" >> "$file"
    done < <(printf '%s\n' "${!SETUP_PARAMS[@]}" | LC_ALL=C sort)
}

# Читает одну строку с stdin; secret=1 — без отображения символов (пароли).
# Важно: перевод строки после ввода — только в stderr, иначе $(…) захватит \n в значении.
setup_params_read_line() {
    local secret="${1:-0}"
    local line=""
    set +o histexpand 2>/dev/null || true
    if [[ "$secret" == "1" ]] && [[ -t 0 ]]; then
        stty -echo 2>/dev/null || true
        IFS= read -r line || line=""
        stty echo 2>/dev/null || true
        printf '\n' >&2
    else
        IFS= read -r line || line=""
    fi
    echo "$line"
}

# Пустой ввод → default из setup.conf; буквальные два апострофа '' → пустая строка.
setup_params_resolve_input() {
    local input="$1"
    local default="$2"
    if [[ -z "$input" ]]; then
        echo "$default"
        return
    fi
    if [[ "$input" == "''" ]]; then
        echo ""
        return
    fi
    echo "$input"
}
