# =============================================================================
# Разбор setup.conf в параллельные массивы CONF_*.
# После setup_conf_load используйте setup_conf_get <index> → переменные SETUP_CF_*.
# =============================================================================

CONF_SECTIONS=()
CONF_KEYS=()
CONF_LABELS=()
CONF_REQUIRED=()
CONF_SIMPLE=()
CONF_DEFAULTS=()

# Читает файл построчно: секции [env_values]/[db_values], комментарий=# подпись, * = обязательно, [simple] = опрос в упрощённом режиме.
setup_conf_load() {
    local file="$1"
    local section=""
    local pending_label=""
    local pending_required=0
    local pending_simple=0
    local line trimmed key value

    CONF_SECTIONS=()
    CONF_KEYS=()
    CONF_LABELS=()
    CONF_REQUIRED=()
    CONF_SIMPLE=()
    CONF_DEFAULTS=()

    while IFS= read -r line || [[ -n "$line" ]]; do
        # trim пробелов
        trimmed="${line#"${line%%[![:space:]]*}"}"
        trimmed="${trimmed%"${trimmed##*[![:space:]]}"}"

        if [[ -z "$trimmed" ]]; then
            continue
        fi

        # Заголовок секции
        if [[ "$trimmed" =~ ^\[(env_values|db_values)\][[:space:]]*$ ]]; then
            section="${BASH_REMATCH[1]}"
            pending_label=""
            pending_required=0
            pending_simple=0
            continue
        fi

        # Строка-комментарий: подпись для следующего KEY=; * — required, [simple] — упрощённый мастер
        if [[ "$trimmed" == \#* ]]; then
            local caption="${trimmed#\#}"
            caption="${caption#"${caption%%[![:space:]]*}"}"
            pending_required=0
            pending_simple=0
            if [[ "$caption" == *'[simple]'* ]]; then
                pending_simple=1
                caption="${caption//\[simple\]/}"
                caption="${caption#"${caption%%[![:space:]]*}"}"
                caption="${caption%"${caption##*[![:space:]]}"}"
            fi
            if [[ "$caption" == *'*' ]]; then
                pending_required=1
                caption="${caption%'*'}"
                caption="${caption%"${caption##*[![:space:]]}"}"
            fi
            pending_label="$caption"
            continue
        fi

        # Пропуск строк вне секции или без знака =
        if [[ -z "$section" ]] || [[ "$trimmed" != *"="* ]]; then
            continue
        fi

        key="${trimmed%%=*}"
        key="${key%"${key##*[![:space:]]}"}"
        value="${trimmed#*=}"
        value="$(setup_strip_conf_value "$(echo "$value" | sed 's/^[[:space:]]*//')")"

        CONF_SECTIONS+=("$section")
        CONF_KEYS+=("$key")
        CONF_LABELS+=("${pending_label:-$key}")
        CONF_REQUIRED+=("$pending_required")
        CONF_SIMPLE+=("$pending_simple")
        CONF_DEFAULTS+=("$value")

        pending_label=""
        pending_required=0
        pending_simple=0
    done < "$file"
}

# Количество полей (env + db) после setup_conf_load.
setup_conf_count() {
    echo "${#CONF_KEYS[@]}"
}

# По индексу 0..n-1 заполняет SETUP_CF_SECTION, KEY, LABEL, REQUIRED, SIMPLE, DEFAULT.
setup_conf_get() {
    local idx="$1"
    SETUP_CF_SECTION="${CONF_SECTIONS[$idx]}"
    SETUP_CF_KEY="${CONF_KEYS[$idx]}"
    SETUP_CF_LABEL="${CONF_LABELS[$idx]}"
    SETUP_CF_REQUIRED="${CONF_REQUIRED[$idx]}"
    SETUP_CF_SIMPLE="${CONF_SIMPLE[$idx]:-0}"
    SETUP_CF_DEFAULT="${CONF_DEFAULTS[$idx]}"
}
