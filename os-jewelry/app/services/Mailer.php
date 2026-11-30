<?php
/**
 * Sends e-mail through the Postmark REST API (https://postmarkapp.com/developer/api/email-api).
 * Settings (storage/config.local.php):  postmark.token, postmark.from, postmark.stream
 *
 * Without a token (local development) the message is not sent but saved as an .html file in
 * storage/mail/, so the whole flow can be tested.
 */
final class Mailer
{
    /** @return array{ok: bool, status: string, detail: string} status = sent | failed | saved */
    public static function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null, ?int $enquiryId = null, string $tag = 'enquiry'): array
    {
        // storage/config.local.php wins; otherwise the values saved under Admin → Settings
        $token = (string)(config('postmark.token') ?: setting('postmark_token', ''));
        $from = (string)(config('postmark.from') ?: setting('postmark_from', ''));

        if ($token === '' || $from === '') {
            $dir = APP_ROOT . '/storage/mail';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $file = $dir . '/' . date('Ymd-His') . '-' . substr(slugify($to), 0, 40) . '-' . bin2hex(random_bytes(3)) . '.html';
            file_put_contents($file, "<!-- To: $to | Reply-To: " . ($replyTo ?? '') . " | Subject: " . htmlspecialchars($subject) . " -->\n" . $html);
            $result = ['ok' => true, 'status' => 'saved', 'detail' => 'Postmark not configured – saved to storage/mail/' . basename($file)];
            self::log($enquiryId, $to, $subject, $result);
            return $result;
        }

        $payload = [
            'From'          => $from,
            'To'            => $to,
            'Subject'       => $subject,
            'HtmlBody'      => $html,
            'TextBody'      => $text,
            'MessageStream' => (string)config('postmark.stream', 'outbound'),
            'Tag'           => $tag,
            'TrackOpens'    => false,
        ];
        if ($replyTo) {
            $payload['ReplyTo'] = $replyTo;
        }

        $ch = curl_init('https://api.postmarkapp.com/email');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'X-Postmark-Server-Token: ' . $token,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $data = is_string($body) ? json_decode($body, true) : null;
        if ($code === 200 && is_array($data) && (int)($data['ErrorCode'] ?? 1) === 0) {
            $result = ['ok' => true, 'status' => 'sent', 'detail' => 'MessageID ' . ($data['MessageID'] ?? '')];
        } else {
            $detail = $err ?: ('HTTP ' . $code . ': ' . (is_array($data) ? ($data['Message'] ?? '') : substr((string)$body, 0, 300)));
            $result = ['ok' => false, 'status' => 'failed', 'detail' => $detail];
            log_message('mail', "Postmark error for $to: $detail");
        }
        self::log($enquiryId, $to, $subject, $result);
        return $result;
    }

    private static function log(?int $enquiryId, string $to, string $subject, array $result): void
    {
        Database::insert('mail_log', [
            'enquiry_id' => $enquiryId, 'to_addr' => $to, 'subject' => $subject,
            'status' => $result['status'], 'response' => $result['detail'], 'created_at' => now(),
        ]);
    }
}
