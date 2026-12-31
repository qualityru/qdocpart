<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * config_items: все скалярные параметры config.php → ENV (DOCPART_* = config_items.env_name).
 */
final class Version20260916120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate all scalar config_items to ENV (DOCPART_* env_name).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SITE_NAME' WHERE `name` = 'site_name'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DOMAIN_PATH' WHERE `name` = 'domain_path'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ADMIN_DIR' WHERE `name` = 'backend_dir'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_LIST_PAGE_LIMIT' WHERE `name` = 'list_page_limit'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MIN_PASSWORD_LEN' WHERE `name` = 'min_password_len'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DESCRIPTION_TAG' WHERE `name` = 'description_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_KEYWORDS_TAG' WHERE `name` = 'keywords_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ALLOW_EDIT_SYSTEM_CONTENT' WHERE `name` = 'allow_edit_system_content'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_PHONE_MASK' WHERE `name` = 'show_phone_mask'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_COUNTRY_PHONE_MASK' WHERE `name` = 'country_phone_mask'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_IS_ASYNC_SEARCH' WHERE `name` = 'is_async_search'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_PAGE_TITLE' WHERE `name` = 'show_page_title'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_SITE_NAME' WHERE `name` = 'show_site_name'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PAGE_TITLE_FIRST' WHERE `name` = 'page_title_first'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UPDATE_SERVER' WHERE `name` = 'update_server'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRODUCT' WHERE `name` = 'product'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DB_HOST' WHERE `name` = 'host'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DB_USER' WHERE `name` = 'user'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DB_PASSWORD' WHERE `name` = 'password'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DB_NAME' WHERE `name` = 'db'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SECRET_SUCCESSION' WHERE `name` = 'secret_succession'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_FROM_NAME' WHERE `name` = 'from_name'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_FROM_EMAIL' WHERE `name` = 'from_email'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_MODE' WHERE `name` = 'smtp_mode'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_ENCRYPTION' WHERE `name` = 'smtp_encryption'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_HOST' WHERE `name` = 'smtp_host'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_PORT' WHERE `name` = 'smtp_port'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_USERNAME' WHERE `name` = 'smtp_username'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_PASSWORD' WHERE `name` = 'smtp_password'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRODUCTS_COUNT_FOR_PAGE' WHERE `name` = 'products_count_for_page'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRODUCT_URL' WHERE `name` = 'product_url'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_TECH_KEY' WHERE `name` = 'tech_key'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRODUCTS_TABLE_MODE' WHERE `name` = 'products_table_mode'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOP_CURRENCY' WHERE `name` = 'shop_currency'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CURRENCY_SHOW_MODE' WHERE `name` = 'currency_show_mode'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICE_ROUNDING' WHERE `name` = 'price_rounding'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_LOGIN' WHERE `name` = 'ucats_login'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_PASSWORD' WHERE `name` = 'ucats_password'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_SHINY' WHERE `name` = 'ucats_shiny'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_DISKS' WHERE `name` = 'ucats_disks'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_ACCESSORIES' WHERE `name` = 'ucats_accessories'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_TO' WHERE `name` = 'ucats_to'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_OIL' WHERE `name` = 'ucats_oil'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_AKB' WHERE `name` = 'ucats_akb'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_CAPS' WHERE `name` = 'ucats_caps'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_BOLTY' WHERE `name` = 'ucats_bolty'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_PART_INFO' WHERE `name` = 'ucats_part_info'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SUPPLIERS_API_DEBUG' WHERE `name` = 'suppliers_api_debug'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CATALOGUE_HTML_WAY' WHERE `name` = 'catalogue_html_way'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_LEVAM_CODE' WHERE `name` = 'levam_code'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_URL' WHERE `name` = 'ucats_url'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_API_UCATS_URL' WHERE `name` = 'api_ucats_url'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PARTIAL_PAYMENT' WHERE `name` = 'partial_payment'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PARTIAL_PAYMENT_MIN_PERCENT' WHERE `name` = 'partial_payment_min_percent'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CLIENT_OVERDRAFT' WHERE `name` = 'client_overdraft'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CLIENT_OVERDRAFT_VALUE' WHERE `name` = 'client_overdraft_value'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ORDER_WITHOUT_AUTH' WHERE `name` = 'order_without_auth'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_FILTER_BRENDS' WHERE `name` = 'ucats_filter_brends'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ORDER_PAY_ON_PLACE' WHERE `name` = 'order_pay_on_place'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ORDERS_STATUSES_NOTIFICATIONS_SETTINGS' WHERE `name` = 'orders_statuses_notifications_settings'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATS_CROSSES' WHERE `name` = 'ucats_crosses'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAX_TIME_ANSWER_STORAGE' WHERE `name` = 'max_time_answer_storage'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SIMPLE_REGISTER_AVAILABLE' WHERE `name` = 'simple_register_available'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SECTION_SEND_REQUEST' WHERE `name` = 'section_send_request'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICES_EMAIL_SERVER' WHERE `name` = 'prices_email_server'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICES_EMAIL_ENCRYPTION' WHERE `name` = 'prices_email_encryption'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICES_EMAIL_PORT' WHERE `name` = 'prices_email_port'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICES_EMAIL_USERNAME' WHERE `name` = 'prices_email_username'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PRICES_EMAIL_PASSWORD' WHERE `name` = 'prices_email_password'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_TMP_DIR_PRICES_UPLOAD' WHERE `name` = 'tmp_dir_prices_upload'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_COOKIE' WHERE `name` = 'show_cookie'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_UCATALOG_ACTIVE' WHERE `name` = 'UCatalog_active'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_TYPE_SHOW_CARS' WHERE `name` = 'type_show_cars'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_TYPE_SHOW_TRUCKS' WHERE `name` = 'type_show_trucks'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_TYPE_SHOW_MOTO' WHERE `name` = 'type_show_moto'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_POPULAR_CARS' WHERE `name` = 'popular_cars'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_POPULAR_TRUCKS' WHERE `name` = 'popular_trucks'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_POPULAR_MOTO' WHERE `name` = 'popular_moto'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_FILTER_CARS' WHERE `name` = 'filter_cars'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_FILTER_TRUCKS' WHERE `name` = 'filter_trucks'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_FILTER_MOTO' WHERE `name` = 'filter_moto'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_OUTER_SORT_FIELD' WHERE `name` = 'outer_sort_field'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SORT_ASC_DESC' WHERE `name` = 'sort_asc_desc'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_INNER_SORT_FIELD' WHERE `name` = 'inner_sort_field'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_FLAG_TIME_HEAD' WHERE `name` = 'flag_time_head'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAX_TIME_TO_EXE' WHERE `name` = 'max_time_to_exe'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_VIEW_MANUFACTURER_FILTER' WHERE `name` = 'view_manufacturer_filter'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_VIEW_STORAGE_FILTER' WHERE `name` = 'view_storage_filter'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_FILTER' WHERE `name` = 'show_filter'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_SEARCH_STRING' WHERE `name` = 'show_search_string'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SHOW_RANGE_BLOCKS' WHERE `name` = 'show_range_blocks'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_LOCAL_CROSSES' WHERE `name` = 'local_crosses'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_LIST_BRENDS_CROSSES' WHERE `name` = 'list_brends_crosses'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_RETURN_AVAILABLE' WHERE `name` = 'return_available'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_RETENTION_PERCENTAGE' WHERE `name` = 'retention_percentage'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_RETENTION_PERCENTAGE_TEXT' WHERE `name` = 'retention_percentage_text'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CROSS_ANALOGS_NOTIFY_EBABLE' WHERE `name` = 'cross_analogs_notify_ebable'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CROSS_ANALOGS_NOTIFY_TEXT' WHERE `name` = 'cross_analogs_notify_text'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CACHE_VERSION' WHERE `name` = 'cache_version'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_PAID_REQUIRED' WHERE `name` = 'paid_required'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_APIKEY_YANDEX' WHERE `name` = 'apikey_yandex'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_API_STORAGES_LOGS_ENABLE' WHERE `name` = 'api_storages_logs_enable'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_WAY_ADD_RESERVE' WHERE `name` = 'way_add_reserve'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CART_DESIGN_TYPE' WHERE `name` = 'cart_design_type'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_CART_POSITION_REMOVE_TIME' WHERE `name` = 'cart_position_remove_time'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ENABLE_SERVICE_MODE' WHERE `name` = 'enable_service_mode'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_SITE_DESCRIPTION' WHERE `name` = 'seo_markup_site_description'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_COUNTRY_TAG' WHERE `name` = 'seo_markup_country_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_LOCALE_TAG' WHERE `name` = 'seo_markup_locale_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_CURRENCY_TAG' WHERE `name` = 'seo_markup_currency_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_POSTAL_TAG' WHERE `name` = 'seo_markup_postal_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_OPENS_HOURS' WHERE `name` = 'seo_markup_opens_hours'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_CLOSES_HOURS' WHERE `name` = 'seo_markup_closes_hours'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SEO_MARKUP_PRICE_RANGE_TAG' WHERE `name` = 'seo_markup_price_range_tag'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_DOCPART_TOKEN' WHERE `name` = 'docpart_token'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ORDER_SINGLE_PAGE_ENABLE' WHERE `name` = 'order_single_page_enable'");
        $this->addSql("UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_ORDER_SINGLE_PAGE_PAID_REQUIRED' WHERE `name` = 'order_single_page_paid_required'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items`
            SET `storage` = 'php', `env_name` = NULL
            WHERE `name` IN (
                'site_name', 'domain_path', 'backend_dir', 'list_page_limit', 'min_password_len', 'description_tag', 'keywords_tag', 'allow_edit_system_content', 'show_phone_mask', 'country_phone_mask', 'is_async_search', 'show_page_title', 'show_site_name', 'page_title_first', 'update_server', 'product', 'host', 'user', 'password', 'db', 'secret_succession', 'from_name', 'from_email', 'smtp_mode', 'smtp_encryption', 'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'products_count_for_page', 'product_url', 'tech_key', 'products_table_mode', 'shop_currency', 'currency_show_mode', 'price_rounding', 'ucats_login', 'ucats_password', 'ucats_shiny', 'ucats_disks', 'ucats_accessories', 'ucats_to', 'ucats_oil', 'ucats_akb', 'ucats_caps', 'ucats_bolty', 'ucats_part_info', 'suppliers_api_debug', 'catalogue_html_way', 'levam_code', 'ucats_url', 'api_ucats_url', 'partial_payment', 'partial_payment_min_percent', 'client_overdraft', 'client_overdraft_value', 'order_without_auth', 'ucats_filter_brends', 'order_pay_on_place', 'orders_statuses_notifications_settings', 'ucats_crosses', 'max_time_answer_storage', 'simple_register_available', 'section_send_request', 'prices_email_server', 'prices_email_encryption', 'prices_email_port', 'prices_email_username', 'prices_email_password', 'tmp_dir_prices_upload', 'show_cookie', 'UCatalog_active', 'type_show_cars', 'type_show_trucks', 'type_show_moto', 'popular_cars', 'popular_trucks', 'popular_moto', 'filter_cars', 'filter_trucks', 'filter_moto', 'outer_sort_field', 'sort_asc_desc', 'inner_sort_field', 'flag_time_head', 'max_time_to_exe', 'view_manufacturer_filter', 'view_storage_filter', 'show_filter', 'show_search_string', 'show_range_blocks', 'local_crosses', 'list_brends_crosses', 'return_available', 'retention_percentage', 'retention_percentage_text', 'cross_analogs_notify_ebable', 'cross_analogs_notify_text', 'cache_version', 'paid_required', 'apikey_yandex', 'api_storages_logs_enable', 'way_add_reserve', 'cart_design_type', 'cart_position_remove_time', 'enable_service_mode', 'seo_markup_site_description', 'seo_markup_country_tag', 'seo_markup_locale_tag', 'seo_markup_currency_tag', 'seo_markup_postal_tag', 'seo_markup_opens_hours', 'seo_markup_closes_hours', 'seo_markup_price_range_tag', 'docpart_token', 'order_single_page_enable', 'order_single_page_paid_required'
            )"
        );
    }
}
