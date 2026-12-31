# =============================================================================
# Вывод сводки параметров перед подтверждением установки
# =============================================================================

setup_print_summary() {
    local conf="${SETUP_DIR}/setup.conf"
    local i count
    local current_section=""
    local value display

    setup_params_load_file "$PARAMS_FILE"
    setup_conf_load "$conf"
    count="$(setup_conf_count)"

    echo ""
    setup_msg summary.title
    echo "============================================================"
    if [[ "${SETUP_WIZARD_MODE:-simple}" == "simple" ]]; then
        setup_msg wizard.summary_defaults
        echo ""
    fi

    echo "  $(setup_msg public_dir.label)"
    echo "    ${PUBLIC_DIR}"

    for ((i = 0; i < count; i++)); do
        setup_conf_get "$i"

        if [[ "$SETUP_CF_SECTION" != "$current_section" ]]; then
            current_section="$SETUP_CF_SECTION"
            echo ""
            if [[ "$current_section" == "env_values" ]]; then
                echo "$(setup_msg section.env):"
            else
                echo "$(setup_msg section.db):"
            fi
        fi

        value="$(setup_params_get "$SETUP_CF_KEY")"
        # Пароли не показываем; пустое значение — как ''
        if setup_is_secret_key "$SETUP_CF_KEY" && [[ -n "$value" ]]; then
            display="$(setup_msg summary.masked)"
        elif [[ -z "$value" ]]; then
            display="''"
        else
            display="$value"
        fi

        echo "  $(setup_conf_field_label "$SETUP_CF_KEY" "$SETUP_CF_LABEL")"
        echo "    ${SETUP_CF_KEY} = ${display}"
    done
    echo ""
}
