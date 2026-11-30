<?php
/**
 * Default configuration. Do not put secrets here: copy the keys you need to
 * storage/config.local.php (web-blocked) and override them there, e.g.
 *
 *   <?php return ['postmark' => ['token' => 'xxxx-xxxx', 'from' => 'website@orionsnow.com']];
 */
return [
    'app' => [
        'name'      => 'Orion Snow',
        'env'       => 'local',        // 'local' shows errors, 'production' logs them
        'base_url'  => '',             // e.g. 'https://www.orionsnow.com' – empty = detect
        'timezone'  => 'Europe/Brussels',
        'indexable' => true,           // false = noindex (test / staging domains)
    ],
    'db' => [
        'path' => __DIR__ . '/../storage/orionsnow.sqlite',
    ],
    'paths' => [
        'uploads'         => __DIR__ . '/../uploads',
        // source material for the first import (outside the website folder)
        'catalogue_xlsx'  => __DIR__ . '/../../database/colorq-database.xlsx',
        'catalogue_images'=> __DIR__ . '/../../products',
    ],
    'images' => [
        'sizes'   => ['large' => 1000, 'medium' => 500, 'thumb' => 160],
        'quality' => 82,
    ],
    'mail' => [
        'enquiry_to' => 'info@orionsnow.com',
    ],
    'postmark' => [
        'token'  => '',                // Server API token (set in storage/config.local.php)
        'from'   => '',                // verified sender, e.g. website@orionsnow.com
        'stream' => 'outbound',
    ],
    'session' => [
        'name' => 'orionsnow_session',
    ],
    // Menu of the main inventory site (Home, Diamond Jewellery, Inventory,
    // Contact Us, About Us … from its Header Buttons) shown in the shop's
    // header, plus "Signed in as". Fetched from the main site's
    // /site/nav.php (see MainSiteNav). enabled = false, or the main site
    // unreachable: the shop's own menu is shown.
    'main_site' => [
        'enabled'    => true,
        'nav_url'    => '',            // empty = https://<this host>/site/nav.php
        'cookie'     => 'IMS_SESSID',  // the main site's login cookie, forwarded for "Signed in as"
        'timeout'    => 3,             // seconds
        'verify_ssl' => true,
        // Shop pages only for users logged in on the main site (others go to its
        // login page and come back afterwards). false = open to everyone.
        'require_login' => true,
    ],
];
