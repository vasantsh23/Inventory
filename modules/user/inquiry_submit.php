<?php
/**
 * modules/user/inquiry_submit.php — receives the Inquiry form (Results:
 * selected stones; Diamond Details: one stone), creates the consignment
 * order CO/YY-SRNO and e-mails it (includes/consignment_order.php).
 * Answers JSON: {"ok":true,"order_no":"CO/26-0001","message":"…"} or
 * {"ok":false,"message":"…"}.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/consignment_order.php';

require_module_access('user');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$reply = function (int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $reply(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    $reply(400, ['ok' => false, 'message' => 'Your session expired — please reload the page and try again.']);
}
$ids = array_map('trim', explode(',', (string)($_POST['ids'] ?? '')));

try {
    $r = co_create($ids, $_POST);
} catch (InvalidArgumentException $e) {
    $reply(422, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('inquiry_submit: ' . $e->getMessage());
    $msg = 'The inquiry could not be saved just now. Please try again later.';
    if (str_contains($e->getMessage(), 'consignment_order')) {
        $msg .= ' (Administrator: run sql/migration_consignment_orders.sql.)';
    }
    $reply(500, ['ok' => false, 'message' => $msg]);
}

$msg = $r['mail_ok']
    ? 'Thank you — your inquiry ' . $r['order_no'] . ' has been received. A confirmation has been e-mailed to ' . $r['email'] . '.'
    : 'Your inquiry ' . $r['order_no'] . ' has been received, but the confirmation e-mail could not be sent just now. We will contact you.';
$reply(200, ['ok' => true, 'order_no' => $r['order_no'], 'mail_ok' => $r['mail_ok'], 'message' => $msg]);
