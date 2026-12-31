<?php
// Получаем текущий URL страницы
$url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// Подготавливаем запрос к базе данных
$result = false;
try {
    if (isset($db_link) && $db_link instanceof PDO) {
        $prepared = $db_link->prepare('SELECT * FROM `content` WHERE `url` = ?;');
        $prepared->execute([$url]);
        $result = $prepared->fetch(PDO::FETCH_ASSOC) ?: false;
    }
} catch (Throwable $e) {
    // Schema markup is optional; database hiccups must not break page rendering.
    error_log('TABROS schema metadata lookup failed: ' . $e->getMessage());
}
$opengraph_description_tag = "Магазин автозапчастей в городе ".trim($customer_office_info['city']) ." по адресу: ".trim($customer_office_info['address']).". Телефон: ".trim($customer_office_info['phone']).". У нас вы можете найти широкий ассортимент запчастей для различных марок автомобилей. Посетите наш магазин и найдите все необходимые детали для вашего автомобиля!";
if(isset($DP_Config->seo_markup_site_description) && !empty($DP_Config->seo_markup_site_description)) {
	$opengraph_description_tag = $DP_Config->seo_markup_site_description;
}
$schema_country_tag = "RU";
if(isset($DP_Config->seo_markup_country_tag) && !empty($DP_Config->seo_markup_country_tag)) {
	$schema_country_tag = $DP_Config->seo_markup_country_tag;
}
$schema_locale_tag = "ru_RU";
if(isset($DP_Config->seo_markup_locale_tag) && !empty($DP_Config->seo_markup_locale_tag)) {
	$schema_locale_tag = $DP_Config->seo_markup_locale_tag;
}
$schema_currency_tag = "RUB";
if(isset($DP_Config->seo_markup_currency_tag) && !empty($DP_Config->seo_markup_currency_tag)) {
	$schema_currency_tag = $DP_Config->seo_markup_currency_tag;
}
$schema_postal_tag = "000000";
if(isset($DP_Config->seo_markup_postal_tag) && !empty($DP_Config->seo_markup_postal_tag)) {
	$schema_postal_tag = $DP_Config->seo_markup_postal_tag;
}
$schema_opens_hours = "09:00";
if(isset($DP_Config->seo_markup_opens_hours) && !empty($DP_Config->seo_markup_opens_hours)) {
	$schema_opens_hours = $DP_Config->seo_markup_opens_hours;
}
$schema_closes_hours = "20:00";
if(isset($DP_Config->seo_markup_closes_hours) && !empty($DP_Config->seo_markup_closes_hours)) {
	$schema_closes_hours = $DP_Config->seo_markup_closes_hours;
}
$schema_price_range_tag = "100-100000 руб";
if(isset($DP_Config->seo_markup_price_range_tag) && !empty($DP_Config->seo_markup_price_range_tag)) {
	$schema_price_range_tag = $DP_Config->seo_markup_price_range_tag;
}

// Задаем значения для мета-тегов OpenGraph
$opengraph_title_tag            =  $DP_Config->site_name;
$opengraph_image_tag            =  $DP_Template->data_value->logo_file ?? '';
$opengraph_type_tag             =  "website";
$opengraph_url_tag              =  $url; // Используем текущий URL
$opengraph_street_address_tag   =  trim($customer_office_info['city'])." ".trim($customer_office_info['address']);
$opengraph_phone_number_tag     =  trim($customer_office_info['phone']);
?>
<?php 
    if (isset($product_id) && $product_id > 0) { 

        require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/catalogue/product_meta.php");
    
        $opengraph_title_tag =  $product_meta['caption'];
        // Проверка на пустоту $description_tag_product и присвоение значения переменной $opengraph_description_tag
        $opengraph_description_tag = $product_meta['description'];
        // Сначала заменяем HTML-теги на пробелы
        $opengraph_description_tag = preg_replace('/<[^>]+>/', ' ', $opengraph_description_tag);
        
        // Затем удаляем все оставшиеся HTML-теги (на всякий случай) и лишние пробелы
        $opengraph_description_tag = strip_tags($opengraph_description_tag);
        
        // Удаляем лишние пробелы
        $opengraph_description_tag = trim(preg_replace('/\s+/', ' ', $opengraph_description_tag));

        $opengraph_image_tag       =  $product_meta['image'];
?>

    <script type="application/ld+json">
    {
        "@context": "http://schema.org",
        "@type": "Product",
        "name": "<?= $product_meta['caption']; ?>",
        "image": "<?= $product_meta['image']; ?>",
        "description": "<?= $opengraph_description_tag; ?>",
        "brand": {
            "@type": "Brand",
            "name": "<?= $product_meta['manufacturer']; ?>"
        },
        "offers": {
            "@type": "Offer",
            "priceCurrency": "<?= $schema_currency_tag; ?>",
            "price": "<?= !empty($product_meta['price']) ? $product_meta['price'] : '1'; ?>",
						"priceValidUntil": "<?= date('Y-m-d', strtotime("+365 day")); ?>",
            "url": "<?= substr($DP_Config->domain_path, 0, -1) . $_SERVER['REQUEST_URI']; ?>",
            "availability": "<?= $product_meta['exist'] > 0 ? 'http://schema.org/InStock' : 'http://schema.org/OutOfStock'; ?>",
						"hasMerchantReturnPolicy": {
	            "@type": "MerchantReturnPolicy",
	            "name": "No Return Policy",
	            "url": "http://schema.org/NoReturnPolicy",
							"applicableCountry": "<?= $schema_country_tag; ?>",
							"returnPolicyCategory": "MerchantReturnUnspecified"
		        },
						"shippingDetails": {
	            "@type": "OfferShippingDetails",
	            "shippingRate": {
	                "@type": "MonetaryAmount",
	                "value": "0",
	                "currency": "<?= $schema_currency_tag; ?>"
	            },
	            "deliveryTime": {
	                "@type": "ShippingDeliveryTime",
									"handlingTime": {
		                "@type": "QuantitativeValue",
		                "minValue": 1,
		                "maxValue": 2,
		                "unitCode": "d"
			            },
			            "transitTime": {
		                "@type": "QuantitativeValue",
		                "minValue": 1,
		                "maxValue": 7,
		                "unitCode": "d"
			            },
	                "businessDays": {
	                    "@type": "OpeningHoursSpecification",
	                    "dayOfWeek": [
	                        "http://schema.org/Monday",
	                        "http://schema.org/Tuesday",
	                        "http://schema.org/Wednesday",
	                        "http://schema.org/Thursday",
	                        "http://schema.org/Friday",
	                        "http://schema.org/Saturday",
	                        "http://schema.org/Sunday"
	                    ],
	                    "opens": "<?= $schema_opens_hours; ?>",
	                    "closes": "<?= $schema_closes_hours; ?>"
	                }
	            },
	            "shippingDestination": {
	                "@type": "DefinedRegion",
	                "addressCountry": "<?= $schema_country_tag; ?>"
	            }
        		}
        },
        "aggregateRating": {
            "@type": "AggregateRating",
            "worstRating": "1",
            "bestRating": "5",
            "reviewCount": "<?= !empty($product_meta['reviews_count']) ? $product_meta['reviews_count'] : 1; ?>",
            "ratingValue": "<?= !empty($product_meta['reviews_total']) ? $product_meta['reviews_total'] : 5; ?>"
        },
        "review": [
            <?php foreach ($product_meta['reviews'] as $index => $review) { ?>
            {
                "@type": "Review",
                "author": {
                    "@type": "Person",
                    "name": "<?= $review['author']; ?>"
                },
                "datePublished": "<?= date('c', $review['time']); ?>",
                "reviewBody": "<?= ($review['text_plus'] == '') ? $review['text'] : $review['text_plus']; ?>",
                "reviewRating": {
                    "@type": "Rating",
                    "ratingValue": "<?= $review['mark']; ?>",
                    "bestRating": "5",
                    "worstRating": "1"
                }
							}<?= $index + 1 === count($product_meta['reviews']) ? '' : ','; ?>
						<?php } ?>
        ]
    }
    </script>

<?php } ?>
<!-- Разметка JSON-LD -->
<script type="application/ld+json">
{
  "@context": "http://schema.org",
  "@type": "LocalBusiness",
  "name": "<?=$opengraph_title_tag?>",
  "description": "<?=$opengraph_description_tag;?>",
  "image": [
    "<?=$opengraph_image_tag?>"
  ],
  "telephone": "<?=$opengraph_phone_number_tag?>",
	"priceRange": "<?= $schema_price_range_tag; ?>",
  "email": "<?= trim($customer_office_info['email']); ?>",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "г. <?=trim($customer_office_info['city']);?> ул. <?=trim($customer_office_info['address']);?>",
		"postalCode": "<?= $schema_postal_tag; ?>",
		"addressCountry": "<?= $schema_country_tag; ?>",
		"addressLocality": "<?= trim($customer_office_info['city']); ?>"
	},
  "openingHoursSpecification": [
    {
			"@type": "OpeningHoursSpecification",
      "dayOfWeek": [
          "http://schema.org/Monday",
          "http://schema.org/Tuesday",
          "http://schema.org/Wednesday",
          "http://schema.org/Thursday",
          "http://schema.org/Friday",
          "http://schema.org/Saturday",
          "http://schema.org/Sunday"
      ],
      "opens": "<?= $schema_opens_hours; ?>",
      "closes": "<?= $schema_closes_hours; ?>"
    }
  ],
  "url": "<?php echo $url;?>"
}
</script>


<script type="application/ld+json">
{
  "@context": "http://schema.org",
  "@type": "Organization",
  "name": "<?= $DP_Config->site_name; ?>",
  "url": "<?= $DP_Config->domain_path; ?>",
	"image": "<?= $opengraph_image_tag; ?>",
  "logo": "<?= $opengraph_image_tag; ?>",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "<?= trim($customer_office_info['address']); ?>",
		"postalCode": "<?= $schema_postal_tag; ?>",
		"addressCountry": "<?= $schema_country_tag; ?>",
		"addressLocality": "<?= trim($customer_office_info['city']); ?>"
  },
  "telephone": "<?= trim($customer_office_info['phone']); ?>",
  "email": "<?= trim($customer_office_info['email']); ?>"
}
</script>

<?php
// Выводим мета-теги OpenGraph
echo <<<TXT
<!--  OpenGraph   -->
<meta property="og:title" content="$opengraph_title_tag"/>
<meta property="og:description" content="$opengraph_description_tag"/>
<meta property="og:image" content="$opengraph_image_tag"/>
<meta property="og:type" content="$opengraph_type_tag"/>
<meta property="og:url" content="$opengraph_url_tag"/>
<meta property="og:address" content="$opengraph_street_address_tag"/>
<meta property="og:phone" content="$opengraph_phone_number_tag"/>
<meta property="og:locale" content="$schema_locale_tag"/>
<meta property="og:site_name" content="$opengraph_title_tag"/>
<meta name="twitter:card" content="summary_large_image" />
TXT;
?>
