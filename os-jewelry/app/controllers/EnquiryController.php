<?php
/**
 * Enquiry page (the selected pieces + contact form), sending, thank-you page,
 * and the quick "Ask a question" / "Book an appointment" forms on product pages.
 */
final class EnquiryController
{
    public function show(array $p, array $errors = [], array $old = [], ?string $notice = null): void
    {
        View::render('pages/enquiry', [
            'title' => 'Your enquiry',
            'meta_description' => 'Review the pieces you selected and send your enquiry to Orion Snow.',
            'body_class' => 'page-enquiry',
            'robots' => 'noindex',
            'items' => EnquiryList::detailed(),
            'errors' => $errors,
            'old' => $old + ['country' => 'Belgium', 'contact_method' => 'email'],
            'notice' => $notice,
            'token' => Spam::token('enquiry'),
        ]);
    }

    /** POST enquiry – the form also carries the item options, so it works without JavaScript. */
    public function submit(array $p): void
    {
        $in = $_POST;

        // item changes made in the form (metal / karat / quality / qty / note) are saved first
        foreach ((array)($in['items'] ?? []) as $key => $changes) {
            if (is_array($changes)) {
                EnquiryList::update((string)$key, array_intersect_key($changes, array_flip(['metal', 'karat', 'quality', 'qty', 'note'])));
            }
        }
        // "Remove" buttons without JavaScript
        if (isset($in['remove'])) {
            EnquiryList::remove((string)$in['remove']);
            $this->show($p, [], $this->old($in), 'The piece was removed from your list.');
            return;
        }
        if (isset($in['save'])) {
            $this->show($p, [], $this->old($in), 'Your changes are saved.');
            return;
        }

        if ($reason = Spam::check('enquiry', $in)) {
            log_message('spam', "enquiry blocked ($reason) from " . Spam::ip());
            $this->show($p, ['form' => Spam::message($reason)], $this->old($in));
            return;
        }
        $v = EnquiryService::validate($in, 'list');
        $items = EnquiryList::items();
        if (!$items && trim((string)($in['message'] ?? '')) === '') {
            $v['errors']['form'] = 'Your enquiry list is empty. Add pieces or write us a message.';
        }
        if ($v['errors']) {
            $this->show($p, $v['errors'], $this->old($in));
            return;
        }

        $enquiry = EnquiryService::create($v['data'], array_values($items), 'list');
        Spam::record('enquiry', $in);
        EnquiryList::clear();
        $_SESSION['last_enquiry'] = ['reference' => $enquiry['reference'], 'name' => $enquiry['name'], 'email' => $enquiry['email'],
                                     'count' => count($enquiry['items']), 'type' => 'list'];
        redirect('enquiry/thank-you', 303);
    }

    public function thankYou(array $p): void
    {
        $last = $_SESSION['last_enquiry'] ?? null;
        View::render('pages/thank-you', [
            'title' => 'Thank you',
            'robots' => 'noindex',
            'body_class' => 'page-thanks',
            'last' => $last,
            'featured' => Catalog::featured(4),
        ]);
    }

    /** POST api/question (JSON) – "Ask a question" and "Book your appointment" on a product page. */
    public function quick(array $p): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch'
            || ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
            $this->json(['error' => 'Bad request'], 400);
        }
        $in = json_decode(file_get_contents('php://input') ?: '[]', true);
        $in = is_array($in) ? $in : [];
        $type = ($in['type'] ?? '') === 'appointment' ? 'appointment' : 'question';

        if ($reason = Spam::check('quick', $in)) {
            log_message('spam', "$type blocked ($reason) from " . Spam::ip());
            $this->json(['error' => Spam::message($reason), 'token' => Spam::token('quick')], 422);
        }
        $v = EnquiryService::validate($in, $type);
        if ($v['errors']) {
            $this->json(['error' => reset($v['errors']), 'fields' => $v['errors']], 422);
        }
        $item = ['style_no' => (string)($in['style_no'] ?? ''), 'metal' => (string)($in['metal'] ?? ''), 'karat' => (string)($in['karat'] ?? ''), 'quality' => (string)($in['quality'] ?? ''), 'qty' => 1];
        $enquiry = EnquiryService::create($v['data'], [$item], $type);
        Spam::record('quick', $in);
        $this->json(['ok' => true, 'reference' => $enquiry['reference'], 'token' => Spam::token('quick')]);
    }

    private function old(array $in): array
    {
        return array_map(fn($v) => is_string($v) ? $v : '', array_intersect_key($in,
            array_flip(['name', 'email', 'phone', 'country', 'contact_method', 'message', 'consent'])));
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
