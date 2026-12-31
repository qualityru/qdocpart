# =============================================================================
# Python 3 для модуля pyprices (CGI): проверки requirements и путь к python3.
# =============================================================================

SETUP_PYTHON3_BIN=""

# python3 в PATH, версия >= 3.6, доступен модуль venv (пакет python3-venv на Debian/Ubuntu).
setup_check_python3() {
    local ver=""

    SETUP_CHECK_DETAIL=""
    SETUP_PYTHON3_BIN=""

    if ! command -v python3 >/dev/null 2>&1; then
        SETUP_CHECK_DETAIL="$(setup_msg check.python3_missing)"
        return 1
    fi

    SETUP_PYTHON3_BIN="$(command -v python3)"

    ver="$(python3 -c 'import sys; print("%d.%d.%d" % sys.version_info[:3])' 2>/dev/null)" || ver=""
    if [[ -z "$ver" ]]; then
        SETUP_CHECK_DETAIL="$(setup_msg check.python3_version_fail)"
        return 1
    fi

    if ! setup_version_ge "3.6.0" "$ver"; then
        SETUP_CHECK_DETAIL="$(printf "$(setup_msg check.python3_version_low)" "$ver")"
        return 1
    fi

    if ! python3 -m venv --help >/dev/null 2>&1; then
        SETUP_CHECK_DETAIL="$(setup_msg check.python3_venv_fail)"
        return 1
    fi
    if ! python3 -c 'import venv' 2>/dev/null; then
        SETUP_CHECK_DETAIL="$(setup_msg check.python3_venv_fail)"
        return 1
    fi

    SETUP_CHECK_DETAIL="python3 ${ver} (${SETUP_PYTHON3_BIN})"
    return 0
}
