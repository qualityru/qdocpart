# =============================================================================
# Развёртывание CGI-модуля pyprices (venv + pip). Сбой не прерывает установку CMS.
# =============================================================================

SETUP_INSTALL_PYPRICES_OK=0
SETUP_PYPRICES_LAST_ERR=""

# Список pip-пакетов по ручной инструкции (не requirements.txt из public_html/pyprices).
setup_pyprices_pip_packages() {
    printf '%s\n' \
        'mysql-connector-python==8.0.28' \
        'imap-tools==1.7.4' \
        'patool' \
        'rarfile' \
        'py7zr' \
        'price_parser' \
        'openpyxl' \
        'xlrd==1.2.0'
}

# Создаёт venv pyprices/, ставит зависимости, chmod 755 api.py. return 0/1; SETUP_INSTALL_PYPRICES_OK.
setup_install_pyprices() {
    local pyprices_dir="${PUBLIC_DIR}/pyprices"
    local venv_dir="${pyprices_dir}/pyprices"
    local venv_py="${venv_dir}/bin/python"
    local venv_pip="${venv_dir}/bin/pip"
    local pkg err_line

    SETUP_INSTALL_PYPRICES_OK=0
    SETUP_PYPRICES_LAST_ERR=""

    setup_runtime_init
    setup_msg install.step.pyprices

    if ! ( cd "$pyprices_dir" && python3 -m venv pyprices ); then
        SETUP_PYPRICES_LAST_ERR="$(setup_msg install.error.pyprices_venv)"
        return 1
    fi

    if [[ ! -x "$venv_py" ]]; then
        SETUP_PYPRICES_LAST_ERR="$(setup_msg install.error.pyprices_venv)"
        return 1
    fi

    if ! "$venv_py" -m pip install --upgrade pip setuptools wheel 2>"${RUNTIME_DIR}/pyprices_pip.err"; then
        SETUP_PYPRICES_LAST_ERR="$(tail -n5 "${RUNTIME_DIR}/pyprices_pip.err" 2>/dev/null | tr '\n' ' ')"
        [[ -z "$SETUP_PYPRICES_LAST_ERR" ]] && SETUP_PYPRICES_LAST_ERR="$(setup_msg install.error.pyprices_pip)"
        return 1
    fi

    while IFS= read -r pkg || [[ -n "$pkg" ]]; do
        [[ -z "$pkg" ]] && continue
        if ! "$venv_pip" install "$pkg" 2>"${RUNTIME_DIR}/pyprices_pip.err"; then
            SETUP_PYPRICES_LAST_ERR="$(printf '%s: %s' "$pkg" "$(tail -n5 "${RUNTIME_DIR}/pyprices_pip.err" 2>/dev/null | tr '\n' ' ')")"
            [[ -z "$SETUP_PYPRICES_LAST_ERR" ]] && SETUP_PYPRICES_LAST_ERR="$(setup_msg install.error.pyprices_pip)"
            return 1
        fi
    done < <(setup_pyprices_pip_packages)

    if ! chmod 755 "${pyprices_dir}/api.py"; then
        SETUP_PYPRICES_LAST_ERR="$(setup_msg install.error.pyprices_chmod)"
        return 1
    fi

    SETUP_INSTALL_PYPRICES_OK=1
    return 0
}

# Предупреждение после установки CMS, если pyprices не развёрнут.
setup_install_pyprices_warn() {
    echo "" >&2
    setup_msg install.pyprices.warn >&2
    if [[ -n "$SETUP_PYPRICES_LAST_ERR" ]]; then
        echo "    ${SETUP_PYPRICES_LAST_ERR}" >&2
    fi
    setup_msg install.pyprices.manual_hint >&2
    echo "" >&2
}
