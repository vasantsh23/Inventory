<?php
/**
 * Validates, stores and e-mails enquiries.
 *  - type 'list'        : the enquiry list (enquiry page)
 *  - type 'question'    : "Ask a question" on a product page
 *  - type 'appointment' : "Book your appointment" on a product page
 */
final class EnquiryService
{
    public const COUNTRIES = ['Belgium', 'Netherlands', 'Luxembourg', 'France', 'Germany', 'United Kingdom', 'Ireland',
        'Spain', 'Italy', 'Portugal', 'Austria', 'Switzerland', 'Denmark', 'Sweden', 'Norway', 'Finland', 'Poland',
        'United States', 'Canada', 'United Arab Emirates', 'India', 'Other'];
    public const CONTACT_METHODS = ['email' => 'E-mail', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp',
                                    'virtual' => 'Virtual appointment', 'in-store' => 'In-store appointment'];

    /** @return array{data: array, errors: array} cleaned contact data + field errors */
    public static function validate(array $in, string $type): array
    {
        $clean = fn($k, $max) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)($in[$k] ?? ''))), 0, $max);
        $data = [
            'name'           => $clean('name', 100),
            'email'          => mb_strtolower($clean('email', 190)),
            'phone'          => $clean('phone', 40),
            'country'        => $clean('country', 60),
            'contact_method' => $clean('contact_method', 20),
            'message'        => $clean('message', 3000),
            'preferred_date' => $clean('preferred_date', 10),
        ];
        $errors = [];
        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = 'Please enter your name.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid e-mail address.';
        }
        if ($data['phone'] !== '' && !preg_match('/^[0-9 +().\/-]{6,40}$/', $data['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if ($data['country'] !== '' && !in_array($data['country'], self::COUNTRIES, true)) {
            $data['country'] = 'Other';
        }
        if (!array_key_exists($data['contact_method'], self::CONTACT_METHODS)) {
            $data['contact_method'] = 'email';
        }
        if (in_array($data['contact_method'], ['phone', 'whatsapp'], true) && $data['phone'] === '') {
            $errors['phone'] = 'Please enter your phone number so we can call or message you.';
        }
        if ($type === 'question' && mb_strlen($data['message']) < 5) {
            $errors['message'] = 'Please type your question.';
        }
        if ($type === 'appointment') {
            $ts = strtotime($data['preferred_date']);
            if (!$ts || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['preferred_date']) || $ts < strtotime('tomorrow')) {
                $errors['preferred_date'] = 'Please choose a date from tomorrow onwards.';
            }
        } else {
            $data['preferred_date'] = '';
        }
        if (empty($in['consent'])) {
            $errors['consent'] = 'Please agree so we can store your details to answer you.';
        }
        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * Stores the enquiry and sends the e-mails.
     * $items: [['style_no','metal','karat','quality' (id),'qty','note'], …] – unknown style numbers are skipped.
     * @return array the enquiry row (with 'reference', 'mail_status')
     */
    public static function create(array $data, array $items, string $type): array
    {
        $resolved = self::resolveItems($items);
        $reference = self::newReference();
        $now = now();

        $id = Database::transaction(function () use ($data, $resolved, $type, $reference, $now) {
            $id = Database::insert('enquiries', [
                'reference' => $reference, 'type' => $type,
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?: null,
                'country' => $data['country'] ?: null, 'contact_method' => $data['contact_method'],
                'message' => $data['message'] ?: null, 'preferred_date' => $data['preferred_date'] ?: null,
                'status' => 'new', 'ip' => Spam::ip(), 'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
                'mail_status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($resolved as $it) {
                Database::insert('enquiry_items', [
                    'enquiry_id' => $id, 'product_id' => $it['product_id'], 'style_no' => $it['style_no'],
                    'title' => $it['title'], 'metal_colour' => $it['metal'], 'karat' => $it['karat'], 'quality' => $it['quality'] ?: null,
                    'options_json' => json_encode(['carats' => $it['carats'], 'total_carat' => $it['total'], 'x_type' => $it['x_type'],
                                                   'setting' => $it['setting'], 'quality_id' => $it['quality_id'], 'price' => $it['price'], 'url' => $it['url']], JSON_UNESCAPED_SLASHES),
                    'quantity' => $it['qty'], 'note' => $it['note'] ?: null, 'image_path' => $it['image'],
                ]);
            }
            return $id;
        });

        $enquiry = ['id' => $id, 'reference' => $reference, 'type' => $type, 'created_at' => $now] + $data;
        $mail = self::sendMails($enquiry, $resolved);
        Database::run('UPDATE enquiries SET mail_status = ?, mail_error = ?, updated_at = ? WHERE id = ?',
            [$mail['ok'] ? ($mail['status'] === 'saved' ? 'saved' : 'sent') : 'failed', $mail['ok'] ? null : $mail['detail'], now(), $id]);

        return $enquiry + ['items' => $resolved, 'mail_status' => $mail['status']];
    }

    private static function resolveItems(array $items): array
    {
        $out = [];
        foreach ($items as $i) {
            $row = Database::one(
                'SELECT p.*, d.title, d.slug, d.metals, d.karats, d.qualities, s.slug AS sub_slug, t.slug AS top_slug,
                        (SELECT im.path_medium FROM product_images pi JOIN images im ON im.id = pi.image_id
                          WHERE pi.product_id = p.id ORDER BY pi.position LIMIT 1) AS image
                 FROM products p JOIN designs d ON d.id = p.design_id
                 JOIN categories s ON s.id = d.category_id JOIN categories t ON t.id = s.parent_id
                 WHERE p.style_no = ? AND p.deleted_at IS NULL', [(string)($i['style_no'] ?? '')]);
            if (!$row) {
                continue;
            }
            $karat = in_array($i['karat'] ?? '', Pricing::KARATS, true) ? $i['karat'] : '18K';
            $metal = in_array($i['metal'] ?? '', Pricing::METALS, true) ? $i['metal'] : 'Yellow Gold';
            $offer = ProductPage::offer($row);
            $qid = ProductPage::defaultQualityId($offer);
            foreach ($offer['qualities'] as $q) {
                if (isset($i['quality']) && $i['quality'] !== '' && $q['id'] === (int)$i['quality']) {
                    $qid = $q['id'];
                }
            }
            $quality = Pricing::quality($qid);
            $out[] = [
                'product_id' => (int)$row['id'], 'style_no' => $row['style_no'], 'title' => $row['title'],
                'metal' => $metal, 'karat' => $karat, 'quality' => $quality['name'], 'quality_id' => $quality['id'],
                'qty' => max(1, min(99, (int)($i['qty'] ?? 1))),
                'note' => mb_substr(trim((string)($i['note'] ?? '')), 0, 500),
                'carats' => (float)$row['carats'], 'total' => $row['total_carat'] !== null ? (float)$row['total_carat'] : null,
                'x_type' => title_case((string)$row['x_type']), 'setting' => title_case((string)$row['setting']),
                'price' => Pricing::forProduct($row, [$karat], $quality)[$karat] ?? 0.0,
                'image' => $row['image'],
                'url' => "jewellery/{$row['top_slug']}/{$row['sub_slug']}/{$row['slug']}/" . strtolower($row['style_no']),
            ];
        }
        return $out;
    }

    private static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $ref = 'OS-' . date('ymd') . '-' . $code;
        } while (Database::value('SELECT 1 FROM enquiries WHERE reference = ?', [$ref]));
        return $ref;
    }

    // ------------------------------------------------------------------ e-mails

    /** Re-sends the e-mail to the shop for a stored enquiry (Admin → Enquiries). The customer copy is not sent again. */
    public static function resend(int $id): array
    {
        $enq = Database::one('SELECT * FROM enquiries WHERE id = ?', [$id]);
        if (!$enq) {
            return ['ok' => false, 'status' => 'failed', 'detail' => 'Enquiry not found'];
        }
        $items = [];
        foreach (Database::all('SELECT * FROM enquiry_items WHERE enquiry_id = ? ORDER BY id', [$id]) as $i) {
            $o = json_decode((string)$i['options_json'], true) ?: [];
            $items[] = [
                'product_id' => $i['product_id'], 'style_no' => $i['style_no'], 'title' => $i['title'],
                'metal' => $i['metal_colour'], 'karat' => $i['karat'], 'quality' => (string)($i['quality'] ?? ''),
                'quality_id' => $o['quality_id'] ?? null, 'qty' => (int)$i['quantity'], 'note' => (string)$i['note'],
                'carats' => (float)($o['carats'] ?? 0), 'total' => $o['total_carat'] ?? null, 'x_type' => (string)($o['x_type'] ?? ''),
                'setting' => (string)($o['setting'] ?? ''), 'price' => (float)($o['price'] ?? 0), 'image' => $i['image_path'],
                'url' => (string)($o['url'] ?? ''),
            ];
        }
        foreach (['phone', 'country', 'message', 'preferred_date'] as $k) {
            $enq[$k] = (string)$enq[$k];
        }
        $r = self::sendMails($enq, $items, false);
        Database::run('UPDATE enquiries SET mail_status = ?, mail_error = ?, updated_at = ? WHERE id = ?',
            [$r['ok'] ? ($r['status'] === 'saved' ? 'saved' : 'sent') : 'failed', $r['ok'] ? null : $r['detail'], now(), $id]);
        return $r;
    }

    private static function sendMails(array $enq, array $items, bool $customerCopy = true): array
    {
        $to = (string)setting('enquiry_to', config('mail.enquiry_to'));
        $label = ['list' => 'Enquiry', 'question' => 'Question', 'appointment' => 'Appointment request'][$enq['type']] ?? 'Enquiry';
        $subject = "$label {$enq['reference']} from {$enq['name']}" . ($items ? ' – ' . count($items) . ' piece' . (count($items) > 1 ? 's' : '') : '');
        $result = Mailer::send($to, $subject,
            View::capture('emails/enquiry-admin', ['enq' => $enq, 'items' => $items, 'label' => $label]),
            self::textVersion($enq, $items, $label), $enq['email'], (int)$enq['id']);

        if ($customerCopy && setting('enquiry_customer_copy', '1') === '1') {
            Mailer::send($enq['email'], "We received your " . strtolower($label) . " ({$enq['reference']}) – " . setting('site_name', 'Orion Snow'),
                View::capture('emails/enquiry-customer', ['enq' => $enq, 'items' => $items, 'label' => $label]),
                self::textVersion($enq, $items, $label, true), $to, (int)$enq['id'], 'enquiry-copy');
        }
        return $result;
    }

    private static function textVersion(array $enq, array $items, string $label, bool $customer = false): string
    {
        $lines = [];
        if ($customer) {
            $lines[] = "Dear {$enq['name']},";
            $lines[] = '';
            $lines[] = "Thank you for your " . strtolower($label) . ". We reply within one working day.";
            $lines[] = "Your reference: {$enq['reference']}";
        } else {
            $lines[] = "$label {$enq['reference']}";
            $lines[] = "Name: {$enq['name']}";
            $lines[] = "E-mail: {$enq['email']}";
            if ($enq['phone']) { $lines[] = "Phone: {$enq['phone']}"; }
            if ($enq['country']) { $lines[] = "Country: {$enq['country']}"; }
            $lines[] = 'Preferred contact: ' . (self::CONTACT_METHODS[$enq['contact_method']] ?? $enq['contact_method']);
            if ($enq['preferred_date']) { $lines[] = "Preferred date: {$enq['preferred_date']}"; }
        }
        if ($enq['message']) {
            $lines[] = '';
            $lines[] = 'Message:';
            $lines[] = $enq['message'];
        }
        if ($items) {
            $lines[] = '';
            $lines[] = 'Pieces:';
            foreach ($items as $n => $it) {
                $lines[] = ($n + 1) . ". {$it['title']} – {$it['style_no']}, {$it['metal']} {$it['karat']}, " . ($it['quality'] ? "diamonds {$it['quality']}, " : '')
                    . ProductPage::ct($it['carats']) . " ct, qty {$it['qty']}"
                    . (Pricing::display() !== 'hidden' ? ', indicative ' . Pricing::money($it['price'], 'EUR') : '')
                    . ($it['note'] ? " – note: {$it['note']}" : '');
                $lines[] = '   ' . absolute_url($it['url']);
            }
        }
        return implode("\n", $lines) . "\n";
    }
}
