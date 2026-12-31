<?php
namespace guayaquil;

// Скопируйте этот файл в Config.php и заполните доступы Laximo на сервере.
// Данные, сохраненные в админке, находятся в laximo-private/credentials.json
// на один уровень выше DOCUMENT_ROOT и имеют приоритет.
class Config
{
    public static $defaultUserLogin = '';
    public static $defaultUserKey = '';
    public static $useLoginAuthorizationMethod = true;
    public static $oemServiceUrl = 'ws.laximo.net';
    public static $amServiceUrl = 'aws.laximo.net';
    public static $catalog_data = 'ru_RU';
    public static $ui_localization = 'ru';
    public static $useEnvParams = false;
    public static $SiteDomain = '';
    public static $backurlError = '';
    public static $linkTarget = '_self';
    public static $showWelcomePage = false;
    public static $showToGuest = true;
    public static $showGroupsToGuest = true;
    public static $showOemsToGuest = true;
    public static $showApplicability = true;
    public static $showRequest = false;
    public static $hideFooter = true;
    public static $theme = 'guayaquil';
    public static $dev = false;
    public static $toolbarPages = ['catalogs', 'catalog', 'vehicles'];
    public static $catalogColumns = 3;
    public static $showCatalogsLetters = true;
    public static $VehiclesColumns = [];
    public static $vehiclesMaxField = 4;
    public static $groupVehicles = true;
    public static $defaultVin = '';
    public static $defaultFrame = '';
    public static $oemExample = '';
    public static $imagePlaceholder = '/content/laximo/com_guayaquil/assets/images/no-image.gif';
    public const imageSize = 400;
}
