<?php
/**
 * includes/consignment_order.php — the "Inquiry" button on Results
 * (selected stones) and Diamond Details (one stone).
 *
 * The inquiry form (templates/search/_parts/inquiry_modal.php) posts to
 * modules/user/inquiry_submit.php, which calls co_create(): it gives the
 * inquiry an order number CO/YY-SRNO, saves it with its stones
 * (tables consignment_orders / consignment_order_items, see
 * sql/migration_consignment_orders.sql) and e-mails the
 * "CONSIGNMENT ORDER – APPROVAL PENDING" mail to the e-mail address in
 * the form, with a copy to Site Setup → Admin emailid.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/registration.php'; // registration_admin_email()

/** Company name used in the mail ("Orion Snow"). */
function co_company(): string
{
    $c = trim((string)((get_setup() ?? [])['company'] ?? ''));
    return $c !== '' ? $c : 'Orion Snow';
}

/**
 * Values to pre-fill the form with, from the logged-in user's account:
 * name, e-mail, and company + address lines for Invoice to / Ship to.
 */
function co_user_defaults(): array
{
    $out = ['name' => '', 'email' => '', 'invoice' => ['', '', '', '']];
    $u = current_user();
    if (!$u) {
        return $out;
    }
    $out['email'] = (string)($u['emailid'] ?? '');
    try {
        $st = get_db()->prepare('SELECT * FROM `user` WHERE id = ?');
        $st->execute([(int)$u['id']]);
        $row = $st->fetch() ?: [];
    } catch (Throwable $e) {
        $row = [];
    }
    $out['name'] = trim(trim((string)($row['fname'] ?? '')) . ' ' . trim((string)($row['lname'] ?? ''))) ?: (string)($u['username'] ?? '');
    $lines = [];
    if (trim((string)($row['company'] ?? '')) !== '') {
        $lines[] = trim((string)$row['company']);
    }
    foreach (['address-1', 'address-2', 'address-3', 'address-4', 'address-5'] as $k) {
        if (array_key_exists($k, $row)) {
            $v = trim((string)(decrypt_value($row[$k]) ?? ''));
            if ($v !== '') {
                $lines[] = $v;
            }
        }
    }
    // keep 4 lines: join the overflow into the last one
    if (count($lines) > 4) {
        $lines = array_merge(array_slice($lines, 0, 3), [implode(', ', array_slice($lines, 3))]);
    }
    $out['invoice'] = array_pad($lines, 4, '');
    return $out;
}

/**
 * Next order number, inside the caller's transaction: SRNO = last + 1
 * (1 for the very first order), YY = current year. Locks the table's
 * last row so two inquiries at the same moment can't get the same number.
 * @return array{0:string,1:string,2:int} [order_no, yy, srno]
 */
function co_next_order_no(PDO $db): array
{
    $last = (int)$db->query('SELECT COALESCE(MAX(srno), 0) FROM consignment_orders FOR UPDATE')->fetchColumn();
    $srno = $last + 1;
    $yy = date('y');
    return [sprintf('CO/%s-%04d', $yy, $srno), $yy, $srno];
}

/**
 * Validate the form, save the order and send the mail.
 * @param string[] $ids  maindata ids (digit strings)
 * @return array{order_no:string, mail_ok:bool, mail_error:string, email:string}
 * @throws InvalidArgumentException with a message for the user
 */
function co_create(array $ids, array $in): array
{
    $ids = array_values(array_unique(array_filter($ids, fn($v) => ctype_digit((string)$v))));
    if ($ids === []) {
        throw new InvalidArgumentException('Please select at least one stone.');
    }
    if (count($ids) > 500) {
        throw new InvalidArgumentException('Please select at most 500 stones per inquiry.');
    }
    $one = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\r\n\t]+/', ' ', (string)($in[$k] ?? ''))), 0, $max);
    $name = $one('name', 150);
    $email = $one('email', 190);
    if ($name === '') {
        throw new InvalidArgumentException('Please enter your name.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Please enter a valid e-mail address.');
    }
    $lines = function (string $prefix) use ($one): array {
        $out = [];
        for ($i = 1; $i <= 4; $i++) {
            $out[] = $one($prefix . $i, 150);
        }
        return $out;
    };
    $invoice = $lines('invoice_to_');
    $ship = $lines('ship_to_');
    if (implode('', $invoice) === '') {
        throw new InvalidArgumentException('Please fill in the Invoice to address.');
    }
    if (implode('', $ship) === '') {
        $ship = $invoice; // same as invoice when left empty
    }
    $delivery = $one('delivery_date', 10);
    if ($delivery !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $delivery);
        if (!$d || $d->format('Y-m-d') !== $delivery) {
            throw new InvalidArgumentException('Please enter a valid requested delivery date.');
        }
        if ($delivery < date('Y-m-d')) {
            throw new InvalidArgumentException('The requested delivery date cannot be in the past.');
        }
    }
    $terms = $one('payment_terms', 100);
    $notes = mb_substr(trim((string)($in['notes'] ?? '')), 0, 2000);

    // ---- the stones, as they are now ----
    $db = get_db();
    $cols = get_maindata_columns();
    $want = ['id', 'StockNo', 'Shape', 'Weight', 'Color', 'Clarity', 'CutGrade', 'Polish', 'Symmetry',
        'FluorescenceIntensity', 'Lab', 'CertificateNo', 'Price', 'totamt'];
    $sel = implode(', ', array_map(fn($c) => in_array($c, $cols, true) ? "`$c`" : "NULL AS `$c`", $want));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $db->prepare("SELECT $sel FROM maindata WHERE id IN ($ph) ORDER BY Weight DESC, id");
    $st->execute($ids);
    $stones = $st->fetchAll();
    if ($stones === []) {
        throw new InvalidArgumentException('The selected stones are no longer available.');
    }
    $totalW = 0.0;
    $totalA = 0.0;
    foreach ($stones as &$s) {
        $w = (float)($s['Weight'] ?? 0);
        $p = (float)($s['Price'] ?? 0);
        $s['Amount'] = ($s['totamt'] !== null && $s['totamt'] !== '') ? (float)$s['totamt'] : round($p * $w, 2);
        $totalW += $w;
        $totalA += (float)$s['Amount'];
    }
    unset($s);

    // ---- save with the next order number ----
    $user = current_user();
    for ($attempt = 1; ; $attempt++) {
        $db->beginTransaction();
        try {
            [$orderNo, $yy, $srno] = co_next_order_no($db);
            $db->prepare('INSERT INTO consignment_orders (order_no, yy, srno, order_date, user_id, name, email, invoice_to, ship_to,
                              delivery_date, payment_terms, notes, stone_count, total_weight, total_amount)
                          VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
               ->execute([$orderNo, $yy, $srno, $user ? (int)$user['id'] : null, $name, $email,
                          implode("\n", $invoice), implode("\n", $ship), $delivery !== '' ? $delivery : null,
                          $terms !== '' ? $terms : null, $notes !== '' ? $notes : null,
                          count($stones), round($totalW, 2), round($totalA, 2)]);
            $orderId = (int)$db->lastInsertId();
            $ins = $db->prepare('INSERT INTO consignment_order_items (order_id, maindata_id, StockNo, Shape, Weight, Color, Clarity, CutGrade,
                                     Polish, Symmetry, Fluorescence, Lab, CertificateNo, Price, Amount)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($stones as $s) {
                $ins->execute([$orderId, (int)$s['id'], $s['StockNo'], $s['Shape'], $s['Weight'], $s['Color'], $s['Clarity'],
                               $s['CutGrade'], $s['Polish'], $s['Symmetry'], $s['FluorescenceIntensity'], $s['Lab'],
                               $s['CertificateNo'], $s['Price'], $s['Amount']]);
            }
            $db->commit();
            break;
        } catch (PDOException $e) {
            $db->rollBack();
            // two inquiries took the same number at the same moment: take the next one
            if ($e->getCode() === '23000' && $attempt < 3) {
                continue;
            }
            throw $e;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ---- the mail ----
    $order = [
        'order_no' => $orderNo, 'order_date' => date('d/m/Y'), 'name' => $name, 'email' => $email,
        'invoice' => $invoice, 'ship' => $ship,
        'delivery' => $delivery !== '' ? DateTime::createFromFormat('!Y-m-d', $delivery)->format('d/m/Y') : '',
        'terms' => $terms, 'notes' => $notes, 'total_weight' => $totalW, 'total_amount' => $totalA,
    ];
    [$html, $text] = co_mail($order, $stones);
    $company = co_company();
    $subject = 'Consignment order ' . $orderNo . ' – approval pending';
    $admin = registration_admin_email();

    $ok = send_html_mail($email, $subject, $html, $text, $company, $admin !== '' ? $admin : null);
    $err = $ok ? '' : mail_last_error();
    if ($admin !== '' && strcasecmp($admin, $email) !== 0) {
        if (!send_html_mail($admin, 'New consignment order ' . $orderNo . ' from ' . $name, $html, $text, $company, $email)) {
            error_log('consignment order ' . $orderNo . ': admin copy failed: ' . mail_last_error());
        }
    }
    $db->prepare('UPDATE consignment_orders SET mail_status = ?, mail_error = ? WHERE id = ?')
       ->execute([$ok ? 'sent' : 'failed', $err !== '' ? mb_substr($err, 0, 500) : null, $orderId]);
    if (!$ok) {
        error_log('consignment order ' . $orderNo . ': mail to ' . $email . ' failed: ' . $err);
    }
    return ['order_no' => $orderNo, 'mail_ok' => $ok, 'mail_error' => $err, 'email' => $email];
}

/**
 * The "CONSIGNMENT ORDER – APPROVAL PENDING" e-mail (HTML + plain text),
 * laid out like the reference template, with the company logo on top.
 * @return array{0:string,1:string}
 */
function co_mail(array $o, array $stones): array
{
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $company = co_company();
    $logo = full_url(get_logo_path());
    $num = fn($v, int $d = 2) => number_format((float)$v, $d);
    $addr = fn(array $l) => implode('<br>', array_map($h, array_filter($l, fn($x) => $x !== '')));

    $td = 'style="border:1px solid #1a1a1a;padding:8px 10px;font-size:13px;"';
    $tdg = 'style="border:1px solid #1a1a1a;padding:8px 10px;font-size:13px;background:#f2f2f2;"';
    $th = 'style="border:1px solid #c9c9c9;padding:6px 6px;font-size:12px;background:#f3ede8;color:#5a4a3f;text-align:center;"';
    $tc = 'style="border:1px solid #e0e0e0;padding:6px 6px;font-size:12px;text-align:center;"';
    $tr = 'style="border:1px solid #e0e0e0;padding:6px 6px;font-size:12px;text-align:right;"';

    $rows = '';
    foreach ($stones as $s) {
        $rows .= '<tr>'
            . "<td $tc><strong>" . $h($s['StockNo']) . '</strong></td>'
            . "<td $tc>" . $h($s['Shape']) . "</td><td $tc>" . $num($s['Weight']) . "</td><td $tc>" . $h($s['Color'])
            . "</td><td $tc>" . $h($s['Clarity']) . "</td><td $tc>" . $h($s['CutGrade']) . "</td><td $tc>" . $h($s['Polish'])
            . "</td><td $tc>" . $h($s['Symmetry']) . "</td><td $tc>" . $h($s['FluorescenceIntensity']) . "</td><td $tc>" . $h($s['Lab'])
            . "</td><td $tc>" . $h($s['CertificateNo']) . "</td><td $tr>" . $num($s['Price']) . "</td><td $tr>" . $num($s['Amount']) . '</td>'
            . '</tr>';
    }
    $n = count($stones);

    $html = '<!doctype html><html><body style="margin:0;padding:0;background:#f4f4f4;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;"><tr><td align="center" style="padding:20px 8px;">'
        . '<table role="presentation" width="720" cellpadding="0" cellspacing="0" style="max-width:720px;width:100%;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#1a1a1a;">'
        // logo
        . '<tr><td align="center" style="padding:26px 20px 18px;"><img src="' . $h($logo) . '" alt="' . $h($company) . '" style="max-width:260px;max-height:90px;height:auto;border:0;"></td></tr>'
        // title band
        . '<tr><td align="center" style="background:#efe9e5;padding:16px 10px;font-family:Georgia,\'Times New Roman\',serif;font-size:22px;font-weight:bold;color:#b39a85;letter-spacing:.5px;">CONSIGNMENT ORDER &ndash; APPROVAL PENDING</td></tr>'
        // letter
        . '<tr><td align="center" style="padding:26px 40px 20px;font-size:14px;line-height:1.6;">'
        . 'Dear ' . $h($o['name']) . ',<br><br>'
        . 'Thank you for placing your order with ' . $h($company) . ', please allow 48 hours for your order to be reviewed and approved. '
        . 'Please note that your order will not be processed until a ' . $h($company) . ' representative has approved it and you have received a confirmation email.'
        . '<br><br>Many thanks,<br>Team ' . $h($company)
        . '</td></tr>'
        // order type / date / no
        . '<tr><td style="padding:0 6px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
        . "<tr><td $td><strong>Order Type:</strong> Consignment Order</td><td $td><strong>Order Date:</strong> " . $h($o['order_date'])
        . "</td><td $td><strong>Order No.:</strong> " . $h($o['order_no']) . '</td></tr></table></td></tr>'
        // invoice / ship
        . '<tr><td style="padding:14px 6px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">'
        . '<tr><td valign="top" width="14%" style="padding:2px 6px;font-weight:bold;">Invoice To</td>'
        . '<td valign="top" width="36%" style="padding:2px 10px;border-left:1px solid #1a1a1a;color:#2f5ea8;">' . $addr($o['invoice']) . '</td>'
        . '<td valign="top" width="14%" style="padding:2px 6px;font-weight:bold;">Ship To</td>'
        . '<td valign="top" width="36%" style="padding:2px 10px;border-left:1px solid #1a1a1a;color:#2f5ea8;">' . $addr($o['ship']) . '</td></tr>'
        . '</table></td></tr>'
        // ordered by / delivery / terms / notes
        . '<tr><td style="padding:0 6px 18px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
        . "<tr><td $tdg><strong>Ordered By:</strong> " . $h($o['name']) . "</td><td $tdg><strong>Requested Delivery Date:</strong> " . $h($o['delivery']) . '</td></tr>'
        . "<tr><td $tdg><strong>E-mail:</strong> " . $h($o['email']) . "</td><td $tdg><strong>Payment Terms:</strong> " . $h($o['terms']) . '</td></tr>'
        . "<tr><td colspan=\"2\" $tdg><strong>Order Notes:</strong> " . nl2br($h($o['notes'])) . '</td></tr>'
        . '</table></td></tr>'
        // stones
        . '<tr><td style="padding:0 6px 24px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
        . "<tr><th $th>Stock No</th><th $th>Shape</th><th $th>Carat</th><th $th>Color</th><th $th>Clarity</th><th $th>Cut</th><th $th>Pol</th><th $th>Sym</th><th $th>Fluor</th><th $th>Lab</th><th $th>Cert No</th><th $th>Price/Ct</th><th $th>Amount</th></tr>"
        . $rows
        . "<tr><td $tc colspan=\"2\"><strong>$n stone" . ($n === 1 ? '' : 's') . "</strong></td><td $tc><strong>" . $num($o['total_weight']) . "</strong></td><td $tc colspan=\"9\"></td><td $tr><strong>" . $num($o['total_amount']) . '</strong></td></tr>'
        . '</table></td></tr>'
        . '<tr><td align="center" style="padding:14px;border-top:1px solid #eeeeee;font-size:11px;color:#888888;">&copy; ' . date('Y') . ' ' . $h($company) . '</td></tr>'
        . '</table></td></tr></table></body></html>';

    $t = "CONSIGNMENT ORDER - APPROVAL PENDING\n\nDear {$o['name']},\n\n"
        . "Thank you for placing your order with $company, please allow 48 hours for your order to be reviewed and approved. "
        . "Please note that your order will not be processed until a $company representative has approved it and you have received a confirmation email.\n\n"
        . "Many thanks,\nTeam $company\n\n"
        . "Order Type: Consignment Order\nOrder Date: {$o['order_date']}\nOrder No.: {$o['order_no']}\n\n"
        . "Invoice To:\n" . implode("\n", array_filter($o['invoice'])) . "\n\nShip To:\n" . implode("\n", array_filter($o['ship'])) . "\n\n"
        . "Ordered By: {$o['name']}\nRequested Delivery Date: {$o['delivery']}\nPayment Terms: {$o['terms']}\nOrder Notes: {$o['notes']}\n\n";
    foreach ($stones as $s) {
        $t .= sprintf("%s  %s  %sct  %s  %s  %s/%s/%s  %s  %s  %s  Price/Ct %s  Amount %s\n",
            $s['StockNo'], $s['Shape'], $num($s['Weight']), $s['Color'], $s['Clarity'], $s['CutGrade'], $s['Polish'], $s['Symmetry'],
            $s['FluorescenceIntensity'], $s['Lab'], $s['CertificateNo'], $num($s['Price']), $num($s['Amount']));
    }
    $t .= "\nTotal: $n stone(s), " . $num($o['total_weight']) . ' ct, ' . $num($o['total_amount']) . "\n";
    return [$html, $t];
}
