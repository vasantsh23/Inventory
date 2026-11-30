<?php
/**
 * Daily exchange rates for the display currencies (all prices are EUR; other currencies only convert).
 *
 * Sources (all free, no API key):
 *  1. European Central Bank reference rates – the ~30 official currencies (USD, GBP, JPY, INR, …)
 *     https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml
 *     with Frankfurter (a mirror of the same ECB rates) as backup
 *  2. ExchangeRate-API open access – all other currencies (~160), updated daily.
 *     Terms: attribution "Rates by Exchange Rate API" (shown in the currency menu).
 * ECB rates take priority where both have a currency. If a source fails, the last stored rates are kept.
 *
 * Settings: fx_rates (JSON code => units per 1 EUR), fx_rates_date, fx_rates_updated, fx_rates_checked, fx_ecb_codes
 * Runs from tools/update-rates.php (daily task, recommended) and as a fallback on a page view when the rates
 * are older than a day (one attempt per hour at most).
 */
final class ExchangeRate
{
    private const ECB = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';
    private const ECB_MIRROR = 'https://api.frankfurter.app/latest';
    private const ALL = 'https://open.er-api.com/v6/latest/EUR';
    private const MAX_AGE = 86400;
    private const RETRY_AFTER = 3600;

    /** Stored rates: code => units per 1 EUR (EUR = 1). */
    public static function rates(): array
    {
        static $cache = null;
        if ($cache === null) {
            $cache = json_decode((string)setting('fx_rates', ''), true) ?: [];
            if (!isset($cache['USD']) && setting('usd_rate')) {      // older installs
                $cache['USD'] = (float)setting('usd_rate');
            }
            $cache['EUR'] = 1.0;
        }
        return $cache;
    }

    public static function isEcb(string $code): bool
    {
        return in_array($code, explode(',', (string)setting('fx_ecb_codes', '')), true);
    }

    public static function refreshIfDue(): void
    {
        $updated = strtotime((string)setting('fx_rates_updated', '')) ?: 0;
        $checked = strtotime((string)setting('fx_rates_checked', '')) ?: 0;
        if (time() - $updated < self::MAX_AGE || time() - $checked < self::RETRY_AFTER) {
            return;
        }
        self::refresh(3);
    }

    /** @return array{ok: bool, count?: int, ecb?: int, date?: string, error?: string} */
    public static function refresh(int $timeout = 10): array
    {
        setting_save('fx_rates_checked', now());
        $errors = [];
        $rates = json_decode((string)setting('fx_rates', ''), true) ?: [];
        $date = null;
        $gotAny = false;

        // all currencies
        try {
            $d = json_decode(self::download(self::ALL, $timeout), true);
            if (($d['result'] ?? '') !== 'success' || ($d['base_code'] ?? '') !== 'EUR' || empty($d['rates'])) {
                throw new RuntimeException('Unexpected response');
            }
            foreach ($d['rates'] as $code => $r) {
                if (is_numeric($r) && $r > 0) {
                    $rates[$code] = (float)$r;
                }
            }
            $date = !empty($d['time_last_update_unix']) ? date('Y-m-d', (int)$d['time_last_update_unix']) : null;
            $gotAny = true;
        } catch (Throwable $e) {
            $errors[] = 'exchangerate-api: ' . $e->getMessage();
        }

        // official ECB rates (override)
        $ecb = null;
        foreach (['ecb' => self::ECB, 'frankfurter' => self::ECB_MIRROR] as $name => $url) {
            try {
                $body = self::download($url, $timeout);
                $ecb = $name === 'ecb' ? self::parseEcb($body) : self::parseMirror($body);
                break;
            } catch (Throwable $e) {
                $errors[] = "$name: " . $e->getMessage();
            }
        }
        if ($ecb) {
            $rates = array_merge($rates, $ecb['rates']);
            $date = $ecb['date'];
            setting_save('fx_ecb_codes', implode(',', array_keys($ecb['rates'])));
            $gotAny = true;
        }

        if (!$gotAny) {
            log_message('rates', 'Rate update failed – ' . implode(' | ', $errors));
            return ['ok' => false, 'error' => implode(' | ', $errors)];
        }
        // sanity check for the most used currency
        if (isset($rates['USD']) && ($rates['USD'] < 0.5 || $rates['USD'] > 2.5)) {
            log_message('rates', 'USD rate out of range, update ignored: ' . $rates['USD']);
            return ['ok' => false, 'error' => 'USD rate out of range'];
        }
        unset($rates['EUR']);
        ksort($rates);
        setting_save('fx_rates', json_encode($rates));
        setting_save('fx_rates_date', $date ?? date('Y-m-d'));
        setting_save('fx_rates_updated', now());
        if ($errors) {
            log_message('rates', 'Partial update – ' . implode(' | ', $errors));
        }
        return ['ok' => true, 'count' => count($rates), 'ecb' => $ecb ? count($ecb['rates']) : 0, 'date' => $date ?? date('Y-m-d'),
                'warnings' => $errors];
    }

    private static function download(string $url, int $timeout): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => 'OrionSnowCatalogue/1.0 (exchange rates)',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if (!is_string($body) || $code !== 200) {
            throw new RuntimeException($err ?: "HTTP $code");
        }
        return $body;
    }

    /** @return array{rates: array, date: string} */
    private static function parseEcb(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if (!$doc) {
            throw new RuntimeException('Invalid XML');
        }
        $doc->registerXPathNamespace('e', 'http://www.ecb.int/vocabulary/2002-08-01/eurofxref');
        $rates = [];
        foreach ($doc->xpath('//e:Cube[@currency]') ?: [] as $c) {
            $rates[(string)$c['currency']] = (float)$c['rate'];
        }
        $day = $doc->xpath('//e:Cube[@time]');
        if (empty($rates['USD'])) {
            throw new RuntimeException('USD missing');
        }
        return ['rates' => $rates, 'date' => $day ? (string)$day[0]['time'] : date('Y-m-d')];
    }

    /** @return array{rates: array, date: string} */
    private static function parseMirror(string $json): array
    {
        $d = json_decode($json, true);
        if (($d['base'] ?? '') !== 'EUR' || empty($d['rates']['USD'])) {
            throw new RuntimeException('Unexpected response');
        }
        return ['rates' => array_map('floatval', $d['rates']), 'date' => (string)($d['date'] ?? date('Y-m-d'))];
    }
}
