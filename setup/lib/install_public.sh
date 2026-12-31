# =============================================================================
# public_html: .htaccess из шаблона, rename backend.
# =============================================================================

setup_install_public_html() {
    local admin_dir template_path ht_path backend_path

    setup_msg install.step.public_html

    admin_dir="$(setup_params_get DOCPART_ADMIN_DIR)"
    # Имя попадает в путь mv и в .htaccess: без «/», «..», пробелов и переводов строк.
    if ! setup_params_validate DOCPART_ADMIN_DIR "$admin_dir"; then
        setup_install_fail "$(setup_msg "$SETUP_PARAMS_INVALID_MSG")" "DOCPART_ADMIN_DIR"
        return 1
    fi
    template_path="${PUBLIC_DIR}/htaccess_for_distr.txt"
    ht_path="${PUBLIC_DIR}/.htaccess"
    backend_path="${PUBLIC_DIR}/backend"

    if [[ ! -f "$template_path" ]]; then
        setup_install_fail "$(setup_msg install.error.htaccess_template)"
        return 1
    fi

    if [[ ! -d "$backend_path" ]]; then
        setup_install_fail "$(setup_msg install.error.backend_dir)"
        return 1
    fi

    if ! setup_install_write_htaccess "$template_path" "$ht_path" "$admin_dir"; then
        setup_install_fail "$(setup_msg install.error.htaccess_write)"
        return 1
    fi

    if ! rm -f "$template_path"; then
        setup_install_fail "$(setup_msg install.error.htaccess_template_remove)"
        return 1
    fi

    if [[ -e "${PUBLIC_DIR}/${admin_dir}" ]]; then
        setup_install_fail "$(setup_msg install.error.admin_dir_exists)" "$admin_dir"
        return 1
    fi

    if ! mv "$backend_path" "${PUBLIC_DIR}/${admin_dir}"; then
        setup_install_fail "$(setup_msg install.error.backend_rename)"
        return 1
    fi

    return 0
}

# Генерирует .htaccess: подстановки и удаление строк-комментариев (#…).
setup_install_write_htaccess() {
    local template="$1"
    local dest="$2"
    local admin_dir="$3"
    local line trimmed out=""

    while IFS= read -r line || [[ -n "$line" ]]; do
        # Замена в кавычках: иначе в bash 5.2+ (patsub_replacement) «&» в значении подставит найденный текст.
        line="${line//backend_dir/"$admin_dir"}"
        line="${line//DOCUMENT_ROOT/"$PUBLIC_DIR"}"
        trimmed="${line#"${line%%[![:space:]]*}"}"
        if [[ -n "$trimmed" && "$trimmed" == \#* ]]; then
            continue
        fi
        out+="${line}"$'\n'
    done <"$template"

    printf '%s' "$out" >"$dest"
}
