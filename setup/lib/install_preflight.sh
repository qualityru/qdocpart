# =============================================================================
# Pre-install: проверка записи в каталоги перед side effects установки.
# =============================================================================

setup_install_preflight() {
    local var_dir="${APP_DIR}/var"

    setup_msg install.step.preflight
    mkdir -p "$var_dir" 2>/dev/null || true

    if ! setup_dir_writable "$APP_DIR"; then
        setup_install_fail "$(setup_msg install.error.not_writable)" "$APP_DIR"
        return 1
    fi
    if ! setup_dir_writable "$PUBLIC_DIR"; then
        setup_install_fail "$(setup_msg install.error.not_writable)" "$PUBLIC_DIR"
        return 1
    fi
    if ! setup_dir_writable "$var_dir"; then
        setup_install_fail "$(setup_msg install.error.not_writable)" "$var_dir"
        return 1
    fi

    return 0
}
