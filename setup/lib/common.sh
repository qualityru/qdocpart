# =============================================================================
# Общие пути и вспомогательные функции установщика.
# Переменная SETUP_DIR должна быть задана в setup.sh до source этого файла.
# =============================================================================

# Имя публичного каталога (document root сайта) по умолчанию.
SETUP_PUBLIC_DIR_DEFAULT="public_html"

# Заполняет ROOT_DIR, APP_DIR, PUBLIC_DIR, RUNTIME_DIR, PARAMS_FILE и export.
# PUBLIC_DIR — по SETUP_PUBLIC_DIR_NAME (до опроса — значение по умолчанию).
setup_source_root() {
    if [[ -z "${SETUP_DIR:-}" ]]; then
        echo "SETUP_DIR is not set" >&2
        exit 1
    fi
    # Каталог сайта — родитель setup/
    ROOT_DIR="$(cd "${SETUP_DIR}/.." && pwd)"
    APP_DIR="${ROOT_DIR}/app"
    setup_public_dir_set "${SETUP_PUBLIC_DIR_NAME:-$SETUP_PUBLIC_DIR_DEFAULT}"
    # Служебные файлы установщика (parameters.env) — не попадают в дистрибутив сайта
    RUNTIME_DIR="${SETUP_DIR}/.runtime"
    PARAMS_FILE="${RUNTIME_DIR}/parameters.env"
    INSTALL_ENV_KEYS_FILE="${RUNTIME_DIR}/install_env_keys.txt"
    export SETUP_DIR ROOT_DIR APP_DIR PUBLIC_DIR RUNTIME_DIR PARAMS_FILE INSTALL_ENV_KEYS_FILE
}

# Имя публичного каталога: один сегмент пути рядом с setup/ (без «/», «..», пробелов), не app/ и не setup/.
setup_public_dir_name_valid() {
    local name="$1"
    [[ "$name" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*$ ]] || return 1
    [[ "$name" != "app" && "$name" != "$(basename "$SETUP_DIR")" ]] || return 1
    return 0
}

# Задаёт имя публичного каталога и пересчитывает PUBLIC_DIR (ROOT_DIR должен быть уже вычислен).
setup_public_dir_set() {
    SETUP_PUBLIC_DIR_NAME="$1"
    PUBLIC_DIR="${ROOT_DIR}/${SETUP_PUBLIC_DIR_NAME}"
    export SETUP_PUBLIC_DIR_NAME PUBLIC_DIR
}

# Проверка возможности создать файл в каталоге (без побочных эффектов установки).
setup_dir_writable() {
    local dir="$1"
    local probe="${dir}/.docpart-setup-write-test.$$"
    if [[ ! -d "$dir" ]]; then
        return 1
    fi
    if ( : >"$probe" ) 2>/dev/null; then
        rm -f "$probe"
        return 0
    fi
    return 1
}

# Создаёт .runtime/ с ограниченными правами (только владелец).
setup_runtime_init() {
    mkdir -p "${RUNTIME_DIR}"
    chmod 700 "${RUNTIME_DIR}" 2>/dev/null || true
}

# Проверяет наличие каталогов Symfony и document root; иначе exit 1.
setup_verify_layout() {
    local msg="${1:-$(setup_msg error.layout 2>/dev/null || echo "Missing app/ or ${SETUP_PUBLIC_DIR_NAME}/")}"
    if [[ ! -d "${APP_DIR}" || ! -d "${PUBLIC_DIR}" ]]; then
        echo "${msg}" >&2
        exit 1
    fi
}

# Читает ответ пользователя; y/yes/да — успех (return 0), иначе отказ.
setup_confirm() {
    local prompt="$1"
    local answer
    read -r -p "${prompt} " answer
    case "${answer}" in
        y|Y|yes|YES|да|Да|ДА)
            return 0
            ;;
        *)
            return 1
            ;;
    esac
}

# Убирает обрамляющие кавычки из значения строки setup.conf ('...' или "...").
# Специальный случай '' в conf — пустая строка.
setup_strip_conf_value() {
    local v="$1"
    if [[ "$v" == "''" ]]; then
        echo ""
        return
    fi
    if [[ "$v" =~ ^\'(.*)\'$ ]]; then
        echo "${BASH_REMATCH[1]}"
        return
    fi
    if [[ "$v" =~ ^\"(.*)\"$ ]]; then
        echo "${BASH_REMATCH[1]}"
        return
    fi
    echo "$v"
}

# Ключи с PASSWORD в имени — ввод без эха и маскировка в сводке.
setup_is_secret_key() {
    [[ "$1" == *PASSWORD* ]]
}

# Преобразует domain.com или https://domain.com → https://domain.com/ (prod, только HTTPS).
setup_normalize_domain_url() {
    local host
    host="$(echo "$1" | sed -e 's|^https\?://||' -e 's|/$||' -e 's/^[[:space:]]*//;s/[[:space:]]*$//')"
    echo "https://${host}/"
}

# Из DOCPART_DOMAIN_PATH=https://example.com/ получает example.com для URL проверок.
setup_domain_host_from_param() {
    local url="$1"
    url="${url#https://}"
    url="${url#http://}"
    url="${url%%/*}"
    echo "$url"
}

# Сравнение версий semver-подобных строк: ver >= min (true → return 0).
setup_version_ge() {
    local min="$1"
    local ver="$2"
    [[ "$(printf '%s\n' "$min" "$ver" | sort -V | head -n1)" == "$min" ]]
}

# Одна строка отчёта проверки: OK/Ошибка, заголовок, необязательная деталь с отступом.
setup_check_line() {
    local ok="$1"
    local caption="$2"
    local detail="${3:-}"
    if [[ "$ok" == "1" ]]; then
        echo "$(setup_msg check.ok) — ${caption}"
    else
        echo "$(setup_msg check.fail) — ${caption}"
    fi
    if [[ -n "$detail" ]]; then
        echo "    ${detail}"
    fi
}
