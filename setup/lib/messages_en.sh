# =============================================================================
# Installer UI strings (English).
# setup_msg <key> prints one line to stdout; keys match lib/*.sh call sites.
# =============================================================================

setup_msg() {
    case "$1" in
        # --- General ---
        app.title) echo "Docpart platform setup" ;;
        wizard.title) echo "Installation wizard mode" ;;
        wizard.option.simple) echo "  1) Simplified (essential fields only) — default" ;;
        wizard.option.full) echo "  2) Full (all fields from setup.conf)" ;;
        wizard.prompt) echo "Choice [1]:" ;;
        wizard.mode.simple_active) echo "Mode: simplified — only fields marked [simple] in setup.conf are prompted." ;;
        wizard.mode.full_active) echo "Mode: full — all setup.conf fields are prompted." ;;
        wizard.summary_defaults) echo "In simplified mode, fields not prompted use defaults from setup.conf." ;;
        section.env) echo "Environment (.env.local)" ;;
        section.db) echo "Initial database data" ;;
        prompt.enter) echo "Enter value" ;;
        prompt.required) echo "This value is required." ;;
        prompt.invalid_admin_dir) echo "Only Latin letters, digits, \"_\" and \"-\" are allowed." ;;
        prompt.invalid_port) echo "Port must be a number from 1 to 65535." ;;
        public_dir.title) echo "Site public directory (document root)" ;;
        public_dir.hint) echo "Directory next to setup/ that the web server serves the site from. If it is not public_html, rename the directory beforehand and set the same name in app/composer.json (extra.public-dir: \"../<name>\")." ;;
        public_dir.label) echo "Public directory name" ;;
        public_dir.invalid) echo "Single directory name: Latin letters, digits, \".\", \"_\", \"-\" (no \"/\"); not app or setup." ;;
        public_dir.missing) echo "Directory %s not found in %s. Rename the distribution public directory or enter another name." ;;

        # --- setup.conf field labels (param.DOCPART_*) ---
        param.DOCPART_SITE_NAME) echo "Site name" ;;
        param.DOCPART_DOMAIN_PATH) echo "Site domain (domain.com format)" ;;
        param.DOCPART_ADMIN_DIR) echo "Control panel directory name" ;;
        param.DOCPART_DB_HOST) echo "Database host" ;;
        param.DOCPART_DB_PORT) echo "Database port" ;;
        param.DOCPART_DB_USER) echo "Database username" ;;
        param.DOCPART_DB_PASSWORD) echo "Database user password" ;;
        param.DOCPART_DB_NAME) echo "Database name" ;;
        param.DOCPART_MAIL_FROM_NAME) echo "Notification mail — sender name" ;;
        param.DOCPART_MAIL_FROM_EMAIL) echo "Notification mail — sender address" ;;
        param.DOCPART_MAIL_SMTP_MODE) echo "Notification mail — send via SMTP authentication" ;;
        param.DOCPART_MAIL_SMTP_ENCRYPTION) echo "Notification mail — encryption" ;;
        param.DOCPART_MAIL_SMTP_HOST) echo "Notification mail — mail server host" ;;
        param.DOCPART_MAIL_SMTP_PORT) echo "Notification mail — mail server port" ;;
        param.DOCPART_MAIL_SMTP_USERNAME) echo "Notification mail — mail server username" ;;
        param.DOCPART_MAIL_SMTP_PASSWORD) echo "Notification mail — mail server password" ;;
        param.DOCPART_ADMIN_EMAIL) echo "Administrator e-mail (used as login)" ;;
        param.DOCPART_ADMIN_PASSWORD) echo "Administrator password" ;;
        param.DOCPART_ADMIN_SURNAME) echo "Administrator surname" ;;
        param.DOCPART_ADMIN_NAME) echo "Administrator given name" ;;
        param.DOCPART_ADMIN_PATRONYMIC) echo "Administrator patronymic" ;;
        param.DOCPART_COUNTRY) echo "Country" ;;
        param.DOCPART_REGION) echo "Region" ;;
        param.DOCPART_CITY) echo "City" ;;
        param.DOCPART_SHOP_NAME) echo "Shop name" ;;
        param.DOCPART_SHOP_COUNTRY) echo "Shop country" ;;
        param.DOCPART_SHOP_REGION) echo "Shop region" ;;
        param.DOCPART_SHOP_CITY) echo "Shop city" ;;
        param.DOCPART_SHOP_ADDRESS) echo "Shop address" ;;
        param.DOCPART_SHOP_PHONE) echo "Shop phone" ;;
        param.DOCPART_SHOP_EMAIL) echo "Shop e-mail" ;;
        param.DOCPART_SHOP_COORDINATES) echo "Shop geo coordinates for maps" ;;
        param.DOCPART_SHOP_DESCRIPTION) echo "Shop description" ;;
        param.DOCPART_SHOP_TIMETABLE) echo "Shop opening hours" ;;

        summary.title) echo "Review installation parameters" ;;
        summary.masked) echo "(hidden)" ;;
        license.bar) echo "============================================================" ;;
        license.title) echo "                  DOCPART LICENSE AGREEMENT" ;;
        license.need_read_1) echo "To continue the installation you must read" ;;
        license.need_read_2) echo "the license agreement and accept it." ;;
        license.file_intro) echo "The license agreement is in the file:" ;;
        license.return_1) echo "After reading the agreement, return to the installer" ;;
        license.return_2) echo "and confirm your acceptance." ;;
        license.press_enter) echo "Press Enter to continue..." ;;
        license.accept_prompt) echo "Do you accept the license agreement? Type y, Y, yes or YES:" ;;
        license.missing) echo "License agreement file not found:" ;;
        summary.confirm) echo "Start installation? [y/N]" ;;
        error.layout) echo "Directories app/ and ${SETUP_PUBLIC_DIR_NAME:-public_html}/ must exist next to setup/." ;;
        aborted) echo "Installation cancelled." ;;

        # --- Requirements check ---
        check.title) echo "System requirements check" ;;
        check.ok) echo "OK" ;;
        check.fail) echo "Failed" ;;
        check.pass) echo "Server meets requirements." ;;
        check.fail_footer) echo "Fix the issues above and run the installer again." ;;
        check.tools) echo "Tools (wget/curl, mysql)" ;;
        check.tools_fail) echo "wget (preferred) or curl and mysql/mariadb client are required in PATH." ;;
        check.db.connect) echo "MySQL connection" ;;
        check.db.empty) echo "Database is empty" ;;
        check.db.missing) echo "Database %s was not found. Create it in your hosting panel (utf8mb4) and run the installer again." ;;
        check.db.not_empty) echo "Database already contains tables. Install requires an empty database." ;;
        check.db.connect_fail) echo "Cannot connect to MySQL." ;;
        check.db.missing_user) echo "Database user (DOCPART_DB_USER) is empty. Delete setup/.runtime/parameters.env and run the wizard again." ;;
        check.db.access_denied_hint) echo "Check DOCPART_DB_USER and password in parameters.env (values are b64:…). Manual test: mysql -u USER -h HOST -P PORT -p." ;;
        check.domain.file) echo "${SETUP_PUBLIC_DIR_NAME:-public_html} reachable via HTTPS (probe file)" ;;
        check.domain.file_fail) echo "Could not fetch probe file via HTTPS — check vhost, document root, and DNS." ;;
        check.ssl) echo "SSL certificate (HTTPS)" ;;
        check.ssl_fail) echo "SSL error for https://%s/" ;;
        check.php_web) echo "Site PHP (${SETUP_PUBLIC_DIR_NAME:-public_html}), version >= 8.4" ;;
        check.php_web_fail) echo "Web PHP probe failed." ;;
        check.php_web_fail_https) echo "%s — HTTP %s, body: «%s». %s" ;;
        check.php_web_source_leak) echo "PHP is not executed: HTTPS returned raw .php source." ;;
        check.php_web_hint_http) echo "Check permissions and the PHP handler for .php in document root." ;;
        check.php_web_hint_empty) echo "Empty response: often auto_prepend or PHP only via index.php — check .htaccess / FPM." ;;
        check.php_web_probe_left) echo "Probe left for manual check: %s (delete the file manually when done)." ;;
        check.php_version_fail) echo "Site PHP version: %s. Required: >= 8.4." ;;
        check.ext_fail) echo "Missing PHP extension: %s" ;;
        check.php_cli) echo "PHP CLI for setup (>= 8.4, phar)" ;;
        check.php_cli_missing) echo "PHP 8.4+ with phar not found (php8.4, php84…)." ;;
        check.php_cli_legacy_fail) echo "Only legacy php in PATH (%s). PHP 8.4+ with phar required for Composer." ;;
        check.php_cli_no_phar) echo "Found php %s (%s), but the phar extension is not loaded (required for Composer)." ;;
        check.composer) echo "Composer" ;;
        check.composer_fail) echo "Composer not found in PATH or failed to run." ;;
        check.composer_need_php_cli) echo "PHP CLI 8.4+ with phar is required first (see line above)." ;;
        check.composer_run_via) echo "run:" ;;        check.python3) echo "Python 3 for pyprices (>= 3.6, venv)" ;;
        check.python3_missing) echo "python3 command not found in PATH." ;;
        check.python3_version_fail) echo "Could not detect python3 version." ;;
        check.python3_version_low) echo "python3 version: %s. Required: >= 3.6." ;;
        check.python3_venv_fail) echo "venv module is not available (on Ubuntu install the python3-venv package)." ;;

        # --- Install ---
        install.title) echo "Installation" ;;
        install.success) echo "Installation completed successfully." ;;
        install.failed) echo "Installation failed." ;;
        install.fail_footer) echo "Fix the issue, re-extract the distribution and use an empty database if needed, then run the installer again." ;;
        install.admin_url) echo "Control panel:" ;;
        install.step.preflight) echo "Checking write permissions…" ;;
        install.step.public_html) echo "Configuring ${SETUP_PUBLIC_DIR_NAME:-public_html} (Apache, PHP)…" ;;
        install.step.db_import) echo "Importing database schema…" ;;
        install.step.db_seed) echo "Seeding initial database data…" ;;
        install.step.env_local) echo "Writing app/.env.local…" ;;
        install.step.symfony) echo "Composer and Symfony migrations…" ;;
        install.step.composer) echo "Composer install…" ;;
        install.step.pyprices) echo "pyprices module (Python, CGI)…" ;;
        install.step.cleanup) echo "Removing setup/ directory…" ;;
        install.error.not_writable) echo "Directory is not writable:" ;;
        install.error.params_missing) echo "Installation parameters file not found (.runtime/parameters.env)." ;;
        install.error.env_write) echo "Could not write app/.env.local." ;;
        install.error.env_secrets) echo "Installation secrets were not generated." ;;
        install.error.env_config_items) echo "Could not merge config_items into app/.env.local." ;;
        install.error.env_verify) echo "app/.env.local is incomplete or DOCPART_ADMIN_DIR does not match installation parameters." ;;
        install.error.cache_clear) echo "cache:clear failed before building the prod cache." ;;
        install.error.cache_route) echo "After cache:warmup the control panel login route does not match the panel directory (expected /%s/login). Check app/.env.local and run the installer again." ;;
        install.error.htaccess_template) echo "${SETUP_PUBLIC_DIR_NAME:-public_html}/htaccess_for_distr.txt not found." ;;
        install.error.htaccess_write) echo "Could not create ${SETUP_PUBLIC_DIR_NAME:-public_html}/.htaccess." ;;
        install.error.htaccess_template_remove) echo "Could not remove htaccess_for_distr.txt." ;;
        install.error.backend_dir) echo "${SETUP_PUBLIC_DIR_NAME:-public_html}/backend directory not found." ;;
        install.error.backend_rename) echo "Could not rename ${SETUP_PUBLIC_DIR_NAME:-public_html}/backend." ;;
        install.error.admin_dir_exists) echo "Control panel directory already exists:" ;;
        install.error.db_import) echo "Failed to import setup/db_dump/db.sql." ;;
        install.error.admin_user) echo "Failed to create administrator account." ;;
        install.error.geo) echo "Failed to create geo nodes." ;;
        install.error.shop) echo "Failed to create shop." ;;
        install.error.storage) echo "Failed to create storage." ;;
        install.error.shop_geo_map) echo "Failed to link shop and geo nodes." ;;
        install.error.storage_map) echo "Failed to link shop and storage." ;;
        install.error.version_control) echo "Failed to update version_control." ;;
        install.error.modules) echo "Failed to activate geo_point module." ;;
        install.error.composer) echo "composer install failed." ;;
        install.error.assets_install) echo "assets:install failed (Symfony)." ;;
        install.error.importmap_install) echo "importmap:install failed (Symfony)." ;;
        install.error.migrations) echo "doctrine:migrations:migrate failed." ;;
        install.error.cache_warmup) echo "cache:warmup failed." ;;
        install.error.cleanup) echo "Could not remove setup/ directory." ;;
        install.error.pyprices_venv) echo "Could not create virtual environment (python3 -m venv pyprices)." ;;
        install.error.pyprices_pip) echo "Failed to install pip packages." ;;
        install.error.pyprices_chmod) echo "Could not chmod 755 api.py." ;;
        install.pyprices.ok) echo "pyprices module: OK." ;;
        install.pyprices.warn) echo "pyprices module was not deployed." ;;
        install.pyprices.warn_short) echo "pyprices module: not deployed — see message above or deploy manually (${SETUP_PUBLIC_DIR_NAME:-public_html}/pyprices)." ;;
        install.pyprices.manual_hint) echo "Manual steps: cd ${SETUP_PUBLIC_DIR_NAME:-public_html}/pyprices, python3 -m venv pyprices, install dependencies with pyprices/bin/pip, chmod 755 api.py. Test: https://<domain>/pyprices/api.py" ;;

        *) echo "$1" ;;
    esac
}
