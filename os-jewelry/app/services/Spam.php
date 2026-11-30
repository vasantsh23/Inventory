<?php
/**
 * Spam protection for the public forms, without CAPTCHAs:
 *  - session token (also acts as CSRF protection) that records when the form was shown
 *  - minimum fill-in time (bots submit instantly)
 *  - honeypot field "website" that people never see
 *  - rate limit per IP address
 *  - simple content checks (too many links)
 */
final class Spam
{
    private const MIN_SECONDS = 3;
    private const MAX_PER_HOUR = 6;

    /** Token for a form; stored in the session together with the time it was issued. */
    public static function token(string $form): string
    {
        $tokens = $_SESSION['form_tokens'][$form] ?? [];
        // keep a few (several tabs), drop old ones
        $tokens = array_filter($tokens, fn($t) => $t > time() - 86400);
        $token = bin2hex(random_bytes(16));
        $tokens[$token] = time();
        $_SESSION['form_tokens'][$form] = array_slice($tokens, -10, null, true);
        return $token;
    }

    /**
     * Returns null when the submission looks fine, otherwise a reason (for the log).
     * The visitor sees a generic message for every reason except "too_fast" / "rate".
     */
    public static function check(string $form, array $in): ?string
    {
        $token = (string)($in['_token'] ?? '');
        $issued = $_SESSION['form_tokens'][$form][$token] ?? null;
        if ($token === '' || $issued === null) {
            return 'token';
        }
        if (trim((string)($in['website'] ?? '')) !== '') {
            return 'honeypot';
        }
        if (time() - $issued < self::MIN_SECONDS) {
            return 'too_fast';
        }
        $text = implode(' ', array_map('strval', array_filter([$in['name'] ?? '', $in['message'] ?? ''])));
        if (preg_match_all('#https?://|www\.#i', $text) > 2 || preg_match('#https?://#i', (string)($in['name'] ?? ''))) {
            return 'links';
        }
        $ip = self::ip();
        $recent = (int)Database::value("SELECT COUNT(*) FROM form_hits WHERE ip = ? AND created_at > ?",
            [$ip, date('Y-m-d H:i:s', time() - 3600)]);
        if ($recent >= self::MAX_PER_HOUR) {
            return 'rate';
        }
        return null;
    }

    /** Call after a successful submission: counts for the rate limit and invalidates the token. */
    public static function record(string $form, array $in): void
    {
        unset($_SESSION['form_tokens'][$form][(string)($in['_token'] ?? '')]);
        Database::insert('form_hits', ['ip' => self::ip(), 'form' => $form, 'created_at' => now()]);
        Database::run('DELETE FROM form_hits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }

    public static function message(string $reason): string
    {
        switch ($reason) {
            case 'too_fast': return 'That was quick! Please check your details and send the form again.';
            case 'rate':     return 'You have sent several requests in a short time. Please try again later or e-mail us directly.';
            case 'token':    return 'Your session has expired. Please send the form again.';
            default:         return 'Your message could not be sent. Please e-mail us directly.';
        }
    }

    public static function ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }
}
