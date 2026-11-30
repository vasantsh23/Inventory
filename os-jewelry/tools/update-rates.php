<?php
/**
 * Fetch today's exchange rates for the display currencies (EUR is the base of all prices)
 * and the gold price (Admin → Pricing → gold price source).
 *
 *   php tools/update-rates.php
 *
 * Run once a day after 16:30 CET (when the ECB publishes), e.g.
 *   Linux cron:        30 17 * * *  php /path/to/site/tools/update-rates.php
 *   Windows (XAMPP):   Task Scheduler → daily 17:30 → C:\xampp\php\php.exe C:\xampp\htdocs\…\tools\update-rates.php
 *
 * Without the scheduled task the site still refreshes the rates itself on the first visit after 24 hours.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require __DIR__ . '/../app/bootstrap.php';

$g = GoldPrice::refresh(20);
echo $g['ok'] ? "Gold price updated: " . number_format($g['price'], 3, '.', '') . " EUR per gram 24K ({$g['source']})" : "Gold price update failed, keeping the last price: {$g['error']}", PHP_EOL;

$r = ExchangeRate::refresh();
if ($r['ok']) {
    $rates = ExchangeRate::rates();
    echo "Rates updated: {$r['count']} currencies ({$r['ecb']} official ECB rates), rate date {$r['date']}", PHP_EOL;
    foreach (['USD', 'GBP', 'JPY', 'INR'] as $c) {
        if (isset($rates[$c])) {
            echo "  1 EUR = {$rates[$c]} $c", PHP_EOL;
        }
    }
    foreach ($r['warnings'] as $w) {
        echo "  note: $w", PHP_EOL;
    }
    exit(0);
}
echo "Update failed, keeping the last rates: {$r['error']}", PHP_EOL;
exit(1);
