# =============================================================================
# Выбор языка сообщений установщика и обёртки над setup_msg
# После setup_select_language доступна функция setup_msg из messages_ru.sh / messages_en.sh
# =============================================================================

setup_select_language() {
    local default="${SETUP_LANG:-ru}"
    echo ""
    if [[ "${default}" == "en" ]]; then
        echo "Installer language / Язык установщика"
        echo "  1) English (default)"
        echo "  2) Русский"
    else
        echo "Язык установщика / Installer language"
        echo "  1) Русский (по умолчанию)"
        echo "  2) English"
    fi
    echo ""
    read -r -p "Выбор [1]: " choice
    choice="${choice:-1}"
    case "${choice}" in
        2)
            SETUP_LANG="en"
            ;;
        *)
            SETUP_LANG="ru"
            ;;
    esac
    export SETUP_LANG
    # shellcheck source=messages_ru.sh
    source "${SETUP_DIR}/lib/messages_${SETUP_LANG}.sh"
}

# Режим мастера: упрощённый (только поля с [simple] в setup.conf) или полный опрос.
setup_select_wizard_mode() {
    local choice=""
    echo ""
    setup_msg wizard.title
    setup_msg wizard.option.simple
    setup_msg wizard.option.full
    echo ""
    read -r -p "$(setup_msg wizard.prompt) " choice
    choice="${choice:-1}"
    case "${choice}" in
        2)
            SETUP_WIZARD_MODE="full"
            ;;
        *)
            SETUP_WIZARD_MODE="simple"
            ;;
    esac
    export SETUP_WIZARD_MODE
}

# Согласие с лицензионным договором сразу после выбора языка.
# Принимаются только y, Y, yes и YES. Иной ответ отменяет установку.
setup_accept_license() {
    local license_rel answer

    license_rel="${SETUP_PUBLIC_DIR_NAME:-public_html}/LICENSE"

    echo ""
    setup_msg license.bar
    setup_msg license.title
    setup_msg license.bar
    echo ""
    setup_msg license.need_read_1
    setup_msg license.need_read_2
    echo ""
    setup_msg license.file_intro
    echo ""
    echo "${license_rel}"
    echo ""
    setup_msg license.return_1
    setup_msg license.return_2
    echo ""

    if [[ ! -f "${PUBLIC_DIR}/LICENSE" ]]; then
        echo "$(setup_msg license.missing) ${license_rel}" >&2
        exit 1
    fi

    read -r -p "$(setup_msg license.press_enter)" _
    echo ""
    read -r -p "$(setup_msg license.accept_prompt) " answer
    answer="${answer//$'\r'/}"
    answer="${answer#"${answer%%[![:space:]]*}"}"
    answer="${answer%"${answer##*[![:space:]]}"}"
    case "${answer}" in
        y|Y|yes|YES)
            return 0
            ;;
    esac

    echo ""
    setup_i18n_aborted
    exit 0
}

# Текст вопроса «Начать установку?»
setup_i18n_confirm_prompt() {
    setup_msg summary.confirm
}

# Сообщение при отмене пользователем
setup_i18n_aborted() {
    setup_msg aborted
}

# Подпись поля setup.conf для текущего языка (ключ param.DOCPART_*); иначе fallback из комментария conf.
setup_conf_field_label() {
    local key="$1"
    local fallback="${2:-$key}"
    local msg_key="param.${key}"
    local text

    text="$(setup_msg "$msg_key")"
    if [[ "$text" == "$msg_key" ]]; then
        echo "$fallback"
    else
        echo "$text"
    fi
}
