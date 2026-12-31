# =============================================================================
# Этап установки: .env.local, public_html, БД, Symfony, удаление setup/.
# =============================================================================

# shellcheck source=install_preflight.sh
source "${SETUP_DIR}/lib/install_preflight.sh"
# shellcheck source=install_env.sh
source "${SETUP_DIR}/lib/install_env.sh"
# shellcheck source=install_db.sh
source "${SETUP_DIR}/lib/install_db.sh"
# shellcheck source=install_public.sh
source "${SETUP_DIR}/lib/install_public.sh"
# shellcheck source=install_symfony.sh
source "${SETUP_DIR}/lib/install_symfony.sh"
# shellcheck source=install_pyprices.sh
source "${SETUP_DIR}/lib/install_pyprices.sh"

# Сообщение об ошибке установки (stderr) и код 1.
setup_install_fail() {
    local msg="${1:-$(setup_msg install.failed)}"
    local detail="${2:-}"
    echo "$msg" >&2
    if [[ -n "$detail" ]]; then
        echo "    ${detail}" >&2
    fi
    setup_msg install.fail_footer >&2
    return 0
}

# Удаляет каталог setup/ после успешной установки.
setup_install_remove_setup_dir() {
    setup_msg install.step.cleanup
    if [[ ! -d "$SETUP_DIR" ]]; then
        return 0
    fi
    (cd "$ROOT_DIR" && rm -rf "$(basename "$SETUP_DIR")")
}

setup_run_install() {
    local host admin_dir admin_url pyprices_ok=0

    setup_params_load_file "$PARAMS_FILE" || {
        setup_install_fail "$(setup_msg install.error.params_missing)"
        return 1
    }

    setup_runtime_init

    echo ""
    setup_msg install.title
    echo "============================================================"

    setup_install_preflight || return 1
    setup_install_generate_secrets || return 1
    setup_install_public_html || return 1
    setup_install_import_db || return 1
    setup_install_seed_data || return 1

    setup_msg install.step.composer
    setup_install_composer_deps || return 1

    setup_msg install.step.env_local
    setup_install_write_env_initial || {
        setup_install_fail "$(setup_msg install.error.env_write)"
        return 1
    }
    setup_install_env_from_config_items || {
        setup_install_fail "$(setup_msg install.error.env_config_items)"
        return 1
    }
    setup_install_verify_env_local || {
        setup_install_fail "$(setup_msg install.error.env_verify)"
        return 1
    }
    setup_install_symfony || return 1

    if setup_install_pyprices; then
        pyprices_ok=1
    else
        setup_install_pyprices_warn
    fi

    setup_install_remove_setup_dir || {
        setup_install_fail "$(setup_msg install.error.cleanup)"
        return 1
    }

    echo ""
    setup_msg install.success
    host="$(setup_domain_host_from_param "$(setup_params_get DOCPART_DOMAIN_PATH)")"
    admin_dir="$(setup_params_get DOCPART_ADMIN_DIR)"
    admin_url="https://${host}/${admin_dir}/"
    printf '%s %s\n' "$(setup_msg install.admin_url)" "$admin_url"
    if [[ "$pyprices_ok" == "1" ]]; then
        printf '%s\n' "$(setup_msg install.pyprices.ok)"
    else
        printf '%s\n' "$(setup_msg install.pyprices.warn_short)"
    fi
    echo ""
    return 0
}
