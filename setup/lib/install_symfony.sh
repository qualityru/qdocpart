# =============================================================================
# composer install и doctrine:migrations:migrate в app/.
# =============================================================================

# Только зависимости (без post-install scripts и без записи .env.local).
setup_install_composer_deps() {
    if ! setup_find_php_cli; then
        setup_install_fail "$(setup_msg check.php_cli_missing)"
        return 1
    fi
    if ! setup_find_composer; then
        setup_install_fail "$(setup_msg check.composer_fail)"
        return 1
    fi

    if ! ( cd "$APP_DIR" && setup_composer_run install --no-dev --optimize-autoloader --no-interaction --no-scripts ); then
        setup_install_fail "$(setup_msg install.error.composer)"
        return 1
    fi
    return 0
}

setup_install_symfony() {
    local var_cache var_log var_share

    setup_msg install.step.symfony

    if ! setup_find_php_cli; then
        setup_install_fail "$(setup_msg check.php_cli_missing)"
        return 1
    fi

    var_cache="${APP_DIR}/var/cache"
    var_log="${APP_DIR}/var/log"
    var_share="${APP_DIR}/var/share"
    mkdir -p "$var_cache" "$var_log" "$var_share" 2>/dev/null || true

    setup_install_export_console_env

    if ! ( cd "$APP_DIR" && "$SETUP_PHP_CLI_BIN" bin/console doctrine:migrations:migrate --no-interaction --env=prod ); then
        setup_install_fail "$(setup_msg install.error.migrations)"
        return 1
    fi

    if ! ( cd "$APP_DIR" && "$SETUP_PHP_CLI_BIN" bin/console assets:install --env=prod --no-interaction ); then
        setup_install_fail "$(setup_msg install.error.assets_install)"
        return 1
    fi

    if ! ( cd "$APP_DIR" && "$SETUP_PHP_CLI_BIN" bin/console importmap:install --env=prod --no-interaction ); then
        setup_install_fail "$(setup_msg install.error.importmap_install)"
        return 1
    fi

    if ! ( cd "$APP_DIR" && "$SETUP_PHP_CLI_BIN" bin/console cache:clear --env=prod --no-warmup --no-interaction ); then
        setup_install_fail "$(setup_msg install.error.cache_clear)"
        return 1
    fi

    if ! ( cd "$APP_DIR" && "$SETUP_PHP_CLI_BIN" bin/console cache:warmup --env=prod --no-debug ); then
        setup_install_fail "$(setup_msg install.error.cache_warmup)"
        return 1
    fi

    if ! setup_install_verify_admin_login_route; then
        local fail_msg admin_dir
        admin_dir="$(setup_params_get DOCPART_ADMIN_DIR)"
        fail_msg="$(setup_msg install.error.cache_route)"
        fail_msg="${fail_msg//%s/$admin_dir}"
        setup_install_fail "$fail_msg"
        return 1
    fi

    return 0
}
