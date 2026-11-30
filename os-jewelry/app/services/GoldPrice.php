<?php
/**
 * Live gold price (24K, EUR per gram) for the price formula – Admin → Pricing → Gold price.
 *
 * Sources (setting gold_source):
 *   free   – free daily market feed, no account (fawazahmed0 currency-api via jsDelivr, mirror as backup)
 *   api    – a provider with your API key (setting gold_api_provider):
 *              goldapi       https://www.goldapi.io            (header x-access-token)
 *              metalpriceapi https://metalpriceapi.com         (api_key parameter)
 *            updated every gold_api_interval minutes
 *   manual – the price typed in Admin → Pricing (gold_manual_price)
 *
 * The value used by Pricing is the setting gold_price_24k. When an update fails, the last good price stays in use,
 * the error is shown in the admin, and the next attempt is made after 30 minutes.
 */
final class GoldPrice
{
    public const GRAMS_PER_OZ = 31.1034768;
    private const FREE_MAX_AGE = 21600;     // free feed changes once a day → check every 6 h
    private const RETRY_AFTER = 1800;
    private const FREE = ['https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/xau.json',
                          'https://latest.currency-api.pages.dev/v1/currencies/xau.json'];

    public const PROVIDERS = ['goldapi' => 'GoldAPI.io', 'metalpriceapi' => 'MetalpriceAPI'];

    /** Called (once per request) by Pricing: refresh when the stored price is older than the interval. */
    public static function refreshIfDue(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        $source = (string)setting('gold_source', 'free');
        if ($source === 'manual') {
            return;
        }
        $maxAge = $source === 'api' ? max(5, (int)setting('gold_api_interval', 60)) * 60 : self::FREE_MAX_AGE;
        $updated = strtotime((string)setting('gold_price_updated', '')) ?: 0;
        $checked = strtotime((string)setting('gold_price_checked', '')) ?: 0;
        if (time() - $updated < $maxAge || time() - $checked < min(self::RETRY_AFTER, $maxAge)) {
            return;
        }
        try {
            self::refresh(4);
        } catch (Throwable $e) {
            // never break a page because of the gold feed
        }
    }

    /** Fetches the price now from the configured source. @return array{ok: bool, price?: float, source?: string, error?: string} */
    public static function refresh(int $timeout = 10): array
    {
        $source = (string)setting('gold_source', 'free');
        if ($source === 'manual') {
            $p = (float)setting('gold_manual_price', setting('gold_price_24k', 105));
            self::store($p, 'Manual price', date('Y-m-d'));
            return ['ok' => true, 'price' => $p, 'source' => 'Manual price'];
        }
        setting_save('gold_price_checked', now());
        try {
            if ($source === 'api') {
                [$perGram, $label, $date] = self::fromProvider((string)setting('gold_api_provider', 'goldapi'), (string)setting('gold_api_key', ''), $timeout);
            } else {
                [$perGram, $label, $date] = self::fromFree($timeout);
            }
            if ($perGram < 20 || $perGram > 1000) {
                throw new RuntimeException('Unrealistic gold price received: ' . round($perGram, 2) . ' €/g');
            }
            self::store($perGram, $label, $date);
            return ['ok' => true, 'price' => round($perGram, 4), 'source' => $label];
        } catch (Throwable $e) {
            setting_save('gold_price_error', mb_substr($e->getMessage(), 0, 300));
            log_message('gold', 'Gold price update failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public static function status(): array
    {
        return [
            'price' => (float)setting('gold_price_24k', 105),
            'per_oz' => (float)setting('gold_price_24k', 105) * self::GRAMS_PER_OZ,
            'source' => (string)setting('gold_source', 'free'),
            'label' => (string)setting('gold_price_label', ''),
            'date' => (string)setting('gold_price_date', ''),
            'updated' => (string)setting('gold_price_updated', ''),
            'error' => (string)setting('gold_price_error', ''),
        ];
    }

    // ------------------------------------------------------------------ sources

    private static function fromFree(int $timeout): array
    {
        $errors = [];
        foreach (self::FREE as $url) {
            try {
                $d = json_decode(self::get($url, [], $timeout), true);
                $perOz = (float)($d['xau']['eur'] ?? 0);
                if ($perOz <= 0) {
                    throw new RuntimeException('no EUR price in the response');
                }
                return [$perOz / self::GRAMS_PER_OZ, 'Free market feed (daily)', (string)($d['date'] ?? date('Y-m-d'))];
            } catch (Throwable $e) {
                $errors[] = parse_url($url, PHP_URL_HOST) . ': ' . $e->getMessage();
            }
        }
        throw new RuntimeException(implode(' | ', $errors));
    }

    private static function fromProvider(string $provider, string $key, int $timeout): array
    {
        if ($key === '') {
            throw new RuntimeException('No API key entered for ' . (self::PROVIDERS[$provider] ?? $provider));
        }
        if ($provider === 'metalpriceapi') {
            $d = json_decode(self::get('https://api.metalpriceapi.com/v1/latest?' . http_build_query(['api_key' => $key, 'base' => 'EUR', 'currencies' => 'XAU']), [], $timeout), true);
            if (empty($d['success'])) {
                throw new RuntimeException('MetalpriceAPI: ' . ($d['error']['info'] ?? $d['error']['message'] ?? 'request failed'));
            }
            // base EUR → rates.XAU = ounces per euro (some plans also return EURXAU = euros per ounce)
            $perOz = !empty($d['rates']['EURXAU']) ? (float)$d['rates']['EURXAU'] : (!empty($d['rates']['XAU']) ? 1 / (float)$d['rates']['XAU'] : 0);
            if ($perOz <= 0) {
                throw new RuntimeException('MetalpriceAPI: no XAU rate in the response');
            }
            return [$perOz / self::GRAMS_PER_OZ, 'MetalpriceAPI', !empty($d['timestamp']) ? date('Y-m-d H:i', (int)$d['timestamp']) : date('Y-m-d')];
        }
        // GoldAPI.io
        $d = json_decode(self::get('https://www.goldapi.io/api/XAU/EUR', ['x-access-token: ' . $key], $timeout), true);
        if (!is_array($d) || (!isset($d['price']) && !isset($d['price_gram_24k']))) {
            throw new RuntimeException('GoldAPI.io: ' . ($d['error'] ?? 'unexpected response'));
        }
        $perGram = !empty($d['price_gram_24k']) ? (float)$d['price_gram_24k'] : (float)$d['price'] / self::GRAMS_PER_OZ;
        return [$perGram, 'GoldAPI.io', !empty($d['timestamp']) ? date('Y-m-d H:i', (int)$d['timestamp']) : date('Y-m-d')];
    }

    private static function get(string $url, array $headers, int $timeout): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers), CURLOPT_USERAGENT => 'OrionSnowCatalogue/1.0 (gold price)',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if (!is_string($body) || $body === '' || ($code !== 200 && $code !== 0)) {
            $msg = is_string($body) ? (json_decode($body, true)['error'] ?? json_decode($body, true)['message'] ?? '') : '';
            throw new RuntimeException($err ?: "HTTP $code" . ($msg ? " – $msg" : ''));
        }
        return $body;
    }

    private static function store(float $perGram, string $label, string $date): void
    {
        setting_save('gold_price_24k', number_format($perGram, 4, '.', ''));
        setting_save('gold_price_label', $label);
        setting_save('gold_price_date', $date);
        setting_save('gold_price_updated', now());
        setting_save('gold_price_error', '');
        Pricing::reset();
    }
}
