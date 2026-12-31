# =============================================================================
# MySQL: импорт db.sql, начальные данные (как ajax_setup.php). CREATE DATABASE не выполняется.
# =============================================================================

# Перед импортом: схема должна существовать (создаётся в панели хостинга).
setup_install_assert_database_exists() {
    local db_host db_port db_user db_pass db_name exists esc_name

    db_host="$(setup_params_get DOCPART_DB_HOST)"
    db_port="$(setup_params_get DOCPART_DB_PORT)"
    db_user="$(setup_params_get DOCPART_DB_USER)"
    db_pass="$(setup_params_get DOCPART_DB_PASSWORD)"
    db_name="$(setup_params_get DOCPART_DB_NAME)"

    if ! setup_mysql_client; then
        setup_install_fail "$(setup_msg check.tools_fail)"
        return 1
    fi

    setup_mysql_build_args "$db_host" "$db_port" "$db_user"
    setup_runtime_init

    esc_name="$(setup_mysql_sql_escape "$db_name")"
    exists="$(setup_mysql_query "$db_pass" \
        "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='${esc_name}'" 2>/dev/null || true)"

    if [[ -n "$exists" ]]; then
        return 0
    fi

    setup_install_fail "$(printf "$(setup_msg check.db.missing)" "$db_name")"
    return 1
}

setup_install_import_db() {
    local db_pass db_name dump_path

    setup_msg install.step.db_import
    db_pass="$(setup_params_get DOCPART_DB_PASSWORD)"
    db_name="$(setup_params_get DOCPART_DB_NAME)"
    dump_path="${SETUP_DIR}/db_dump/db.sql"

    setup_install_assert_database_exists || return 1

    if ! setup_mysql_import_file "$db_pass" "$db_name" "$dump_path"; then
        setup_install_fail "$(setup_msg install.error.db_import)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            echo "    ${SETUP_MYSQL_LAST_ERR}" >&2
        fi
        return 1
    fi

    if ! setup_mysql_query_db "$db_pass" "$db_name" "SET NAMES utf8mb4"; then
        setup_install_fail "$(setup_msg install.error.db_import)"
        return 1
    fi

    return 0
}

setup_install_seed_data() {
    local db_pass db_name secret admin_email admin_pass pass_hash admin_id
    local country_id region_id city_id office_id treelax_id docpart_treelax_id next_geo
    local e s users_json now_ts n p sc sr sci sa sp se sco sd st gid

    setup_msg install.step.db_seed
    db_pass="$(setup_params_get DOCPART_DB_PASSWORD)"
    db_name="$(setup_params_get DOCPART_DB_NAME)"
    secret="${SETUP_INSTALL_SECRET_SUCCESSION:-}"

    if [[ -z "$secret" ]]; then
        setup_install_fail "$(setup_msg install.error.env_secrets)"
        return 1
    fi

    admin_email="$(setup_params_get DOCPART_ADMIN_EMAIL)"
    admin_pass="$(setup_params_get DOCPART_ADMIN_PASSWORD)"
    pass_hash="$(printf '%s' "${admin_pass}${secret}" | md5sum | awk '{print $1}')"
    now_ts="$(date +%s)"

    e="$(setup_mysql_sql_escape "$admin_email")"
    admin_id="$(setup_mysql_query_db_last_insert_id "$db_pass" "$db_name" \
        "INSERT INTO \`users\` (\`reg_variant\`, \`email\`, \`email_confirmed\`, \`password\`, \`unlocked\`, \`time_registered\`) VALUES (1, '${e}', 1, '${pass_hash}', 1, ${now_ts})")" || {
        setup_install_fail "$(setup_msg install.error.admin_user)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            echo "    ${SETUP_MYSQL_LAST_ERR}" >&2
        fi
        return 1
    }

    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`users_groups_bind\` (\`user_id\`, \`group_id\`) VALUES (${admin_id}, 3)"; then
        setup_install_fail "$(setup_msg install.error.admin_user)"
        return 1
    fi

    s="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_ADMIN_SURNAME)")"
    n="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_ADMIN_NAME)")"
    p="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_ADMIN_PATRONYMIC)")"
    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`users_profiles\` (\`user_id\`, \`data_key\`, \`data_value\`) VALUES (${admin_id}, 'surname', '${s}'), (${admin_id}, 'name', '${n}'), (${admin_id}, 'patronymic', '${p}')"; then
        setup_install_fail "$(setup_msg install.error.admin_user)"
        return 1
    fi

    next_geo="$(setup_mysql_query_db "$db_pass" "$db_name" "SHOW TABLE STATUS LIKE 'shop_geo'" | awk -F'\t' 'NR==1 {print $11}')"
    next_geo="${next_geo//$'\r'/}"
    [[ -z "$next_geo" || "$next_geo" == "NULL" ]] && next_geo=1
    # Только цифры: значение идёт в $((…)) (bash вычисляет его как выражение) и в SQL без кавычек.
    if [[ ! "$next_geo" =~ ^[0-9]+$ ]]; then
        setup_install_fail "$(setup_msg install.error.geo)" "AUTO_INCREMENT shop_geo: ${next_geo}"
        return 1
    fi
    country_id="$next_geo"
    region_id=$((country_id + 1))
    city_id=$((region_id + 1))

    s="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_COUNTRY)")"
    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`shop_geo\` (\`id\`, \`count\`, \`level\`, \`value\`, \`parent\`) VALUES (${country_id}, 1, 1, '${s}', 0)"; then
        setup_install_fail "$(setup_msg install.error.geo)"
        return 1
    fi
    s="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_REGION)")"
    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`shop_geo\` (\`id\`, \`count\`, \`level\`, \`value\`, \`parent\`) VALUES (${region_id}, 1, 2, '${s}', ${country_id})"; then
        setup_install_fail "$(setup_msg install.error.geo)"
        return 1
    fi
    s="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_CITY)")"
    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`shop_geo\` (\`id\`, \`count\`, \`level\`, \`value\`, \`parent\`) VALUES (${city_id}, 0, 3, '${s}', ${region_id})"; then
        setup_install_fail "$(setup_msg install.error.geo)"
        return 1
    fi

    users_json="$(setup_mysql_sql_escape "[\"${admin_id}\"]")"
    s="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_NAME)")"
    sc="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_COUNTRY)")"
    sr="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_REGION)")"
    sci="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_CITY)")"
    sa="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_ADDRESS)")"
    sp="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_PHONE)")"
    se="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_EMAIL)")"
    sco="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_COORDINATES)")"
    sd="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_DESCRIPTION)")"
    st="$(setup_mysql_sql_escape "$(setup_params_get DOCPART_SHOP_TIMETABLE)")"

    office_id="$(setup_mysql_query_db_last_insert_id "$db_pass" "$db_name" \
        "INSERT INTO \`shop_offices\` (\`caption\`, \`country\`, \`region\`, \`city\`, \`address\`, \`phone\`, \`email\`, \`coordinates\`, \`description\`, \`users\`, \`timetable\`) VALUES ('${s}', '${sc}', '${sr}', '${sci}', '${sa}', '${sp}', '${se}', '${sco}', '${sd}', '${users_json}', '${st}')")" || {
        setup_install_fail "$(setup_msg install.error.shop)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            echo "    ${SETUP_MYSQL_LAST_ERR}" >&2
        fi
        return 1
    }

    treelax_id="$(setup_mysql_query_db_last_insert_id "$db_pass" "$db_name" \
        "INSERT INTO \`shop_storages\` (\`name\`, \`interface_type\`, \`users\`, \`connection_options\`, \`currency\`) VALUES ('Свой склад', 1, '${users_json}', '{}', 643)")" || {
        setup_install_fail "$(setup_msg install.error.storage)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            echo "    ${SETUP_MYSQL_LAST_ERR}" >&2
        fi
        return 1
    }

    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "INSERT INTO \`shop_offices_geo_map\` (\`office_id\`, \`geo_id\`) VALUES (${office_id}, ${country_id}), (${office_id}, ${region_id}), (${office_id}, ${city_id})"; then
        setup_install_fail "$(setup_msg install.error.shop_geo_map)"
        return 1
    fi

    for gid in 1 2 3; do
        if ! setup_mysql_query_db "$db_pass" "$db_name" \
            "INSERT INTO \`shop_offices_storages_map\` (\`office_id\`, \`storage_id\`, \`group_id\`, \`min_point\`, \`max_point\`, \`additional_time\`, \`markup\`) VALUES (${office_id}, ${treelax_id}, ${gid}, 0, 2147483647, 0, 0)"; then
            setup_install_fail "$(setup_msg install.error.storage_map)"
            return 1
        fi
    done

    treelax_opts="$(setup_mysql_sql_escape '{"color":"#cefec7","probability":"100"}')"
    docpart_treelax_id="$(setup_mysql_query_db_last_insert_id "$db_pass" "$db_name" \
        "INSERT INTO \`shop_storages\` (\`name\`, \`interface_type\`, \`users\`, \`connection_options\`, \`currency\`) VALUES ('Docpart-Treelax', 6, '${users_json}', '${treelax_opts}', 643)")" || {
        setup_install_fail "$(setup_msg install.error.storage)"
        if [[ -n "$SETUP_MYSQL_LAST_ERR" ]]; then
            echo "    ${SETUP_MYSQL_LAST_ERR}" >&2
        fi
        return 1
    }

    for gid in 1 2 3; do
        if ! setup_mysql_query_db "$db_pass" "$db_name" \
            "INSERT INTO \`shop_offices_storages_map\` (\`office_id\`, \`storage_id\`, \`group_id\`, \`min_point\`, \`max_point\`, \`additional_time\`, \`markup\`) VALUES (${office_id}, ${docpart_treelax_id}, ${gid}, 0, 2147483647, 0, 0)"; then
            setup_install_fail "$(setup_msg install.error.storage_map)"
            return 1
        fi
    done

    setup_mysql_query_db "$db_pass" "$db_name" \
        "ALTER TABLE \`shop_docpart_prices_data\` PARTITION BY KEY(id) PARTITIONS 100" 2>/dev/null || true

    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "UPDATE \`version_control\` SET \`time\` = ${now_ts}, \`is_basic\` = 1"; then
        setup_install_fail "$(setup_msg install.error.version_control)"
        return 1
    fi

    if ! setup_mysql_query_db "$db_pass" "$db_name" \
        "UPDATE \`modules\` SET \`activated\` = 1 WHERE \`position\` = 'geo_point'"; then
        setup_install_fail "$(setup_msg install.error.modules)"
        return 1
    fi

    return 0
}
