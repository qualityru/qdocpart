# =============================================================================
# Интерактивный опрос пользователя по полям из setup.conf
# =============================================================================

# Имя публичного каталога сайта (document root). Каталог уже должен быть переименован пользователем
# под настройки веб-сервера; в обоих режимах мастера. Результат — SETUP_PUBLIC_DIR_NAME / PUBLIC_DIR.
setup_collect_public_dir() {
    local default="${SETUP_PUBLIC_DIR_NAME:-$SETUP_PUBLIC_DIR_DEFAULT}"
    local input

    echo ""
    setup_msg public_dir.title
    setup_msg public_dir.hint
    echo ""
    while true; do
        echo "$(setup_msg public_dir.label)"
        echo "$(setup_msg prompt.enter) [${default}]: "
        input="$(setup_params_read_line 0)"
        input="${input#"${input%%[![:space:]]*}"}"
        input="${input%"${input##*[![:space:]]}"}"
        input="${input%/}"
        [[ -z "$input" ]] && input="$default"

        if ! setup_public_dir_name_valid "$input"; then
            setup_msg public_dir.invalid
            continue
        fi
        if [[ ! -d "${ROOT_DIR}/${input}" ]]; then
            printf "$(setup_msg public_dir.missing)\n" "$input" "$ROOT_DIR"
            continue
        fi
        setup_public_dir_set "$input"
        break
    done
}

setup_collect_parameters() {
    local conf="${SETUP_DIR}/setup.conf"
    local i count idx
    local input value default secret
    local wizard_mode="${SETUP_WIZARD_MODE:-simple}"

    setup_conf_load "$conf"
    count="$(setup_conf_count)"
    setup_params_clear

    echo ""
    setup_msg app.title
    if [[ "$wizard_mode" == "simple" ]]; then
        setup_msg wizard.mode.simple_active
    else
        setup_msg wizard.mode.full_active
    fi
    echo ""

    local current_section=""
    for ((i = 0; i < count; i++)); do
        setup_conf_get "$i"

        # Упрощённый режим: значения без [simple] — сразу из setup.conf
        if [[ "$wizard_mode" == "simple" && "$SETUP_CF_SIMPLE" != "1" ]]; then
            setup_params_set "$SETUP_CF_KEY" "$SETUP_CF_DEFAULT"
            continue
        fi

        # Заголовок блока env или db при смене секции
        if [[ "$SETUP_CF_SECTION" != "$current_section" ]]; then
            current_section="$SETUP_CF_SECTION"
            if [[ "$current_section" == "env_values" ]]; then
                echo "=== $(setup_msg section.env) ==="
            else
                echo "=== $(setup_msg section.db) ==="
            fi
            echo ""
        fi

        default="$SETUP_CF_DEFAULT"
        secret=0
        setup_is_secret_key "$SETUP_CF_KEY" && secret=1

        # Повторять вопрос, пока обязательное поле не заполнено
        while true; do
            local hint="$default"
            [[ -z "$hint" ]] && hint="''"
            echo "$(setup_conf_field_label "$SETUP_CF_KEY" "$SETUP_CF_LABEL")"
            echo "$(setup_msg prompt.enter) [${hint}]: "
            input="$(setup_params_read_line "$secret")"
            input="$(setup_params_resolve_input "$input" "$default")"

            # Домен в .env всегда https://host/
            if [[ "$SETUP_CF_KEY" == "DOCPART_DOMAIN_PATH" ]]; then
                input="$(echo "$input" | sed -e 's|^https\?://||' -e 's|/$||')"
                value="$(setup_normalize_domain_url "$input")"
            else
                value="$input"
            fi

            if [[ "$SETUP_CF_REQUIRED" == "1" ]] && [[ -z "$value" ]]; then
                setup_msg prompt.required
                continue
            fi
            if ! setup_params_validate "$SETUP_CF_KEY" "$value"; then
                setup_msg "$SETUP_PARAMS_INVALID_MSG"
                continue
            fi
            setup_params_set "$SETUP_CF_KEY" "$value"
            break
        done
        echo ""
    done

    setup_runtime_init
    setup_params_save_file "$PARAMS_FILE"
}
