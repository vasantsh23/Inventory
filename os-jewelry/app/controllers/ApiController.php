<?php
/** JSON endpoints used by store.js (live filters, enquiry selection). */
final class ApiController
{
    /** POST api/products  {scope:{type,id}, filters:{…}, sort, page} → cards HTML + facet counts */
    public function products(array $p): void
    {
        $in = $this->input();
        $scope = $this->scope($in['scope'] ?? []);
        $sort = array_key_exists($in['sort'] ?? '', Catalog::SORTS) ? $in['sort'] : 'featured';
        $result = Catalog::search($scope, (array)($in['filters'] ?? []), $sort, (int)($in['page'] ?? 1));

        $html = '';
        foreach ($result['items'] as $c) {
            $html .= View::capture('partials/card', ['c' => $c]);
        }
        $facets = [];
        foreach ($result['facets'] as $name => $values) {
            foreach ($values as $value => $opt) {
                $facets[$name][(string)$value] = $opt['count'];
            }
        }
        $this->json([
            'html' => $html, 'total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages'],
            'shown' => min($result['total'], $result['page'] * Catalog::PAGE_SIZE), 'facets' => $facets,
        ]);
    }

    /** GET api/enquiry → current selection */
    public function enquiry(array $p): void
    {
        $this->json($this->enquiryState());
    }

    /** POST api/enquiry/toggle {design_id, checked} – the checkbox on product cards */
    public function enquiryToggle(array $p): void
    {
        $this->guard();
        $in = $this->input();
        $id = (int)($in['design_id'] ?? 0);
        if (!empty($in['checked'])) {
            if (!EnquiryList::hasDesign($id) && !EnquiryList::addDesign($id, (string)($in['metal'] ?? ''))) {
                $this->json(['error' => 'Product not available'], 422);
            }
        } else {
            EnquiryList::removeDesign($id);
        }
        $this->json($this->enquiryState());
    }

    /** POST api/enquiry/add {style_no, metal, karat, quality?, qty} – product page (Phase 3) */
    public function enquiryAdd(array $p): void
    {
        $this->guard();
        $in = $this->input();
        if (!EnquiryList::add((string)($in['style_no'] ?? ''), (string)($in['metal'] ?? 'Yellow Gold'),
                              (string)($in['karat'] ?? '18K'), (int)($in['qty'] ?? 1), $in['quality'] ?? null)) {
            $this->json(['error' => 'Product not available'], 422);
        }
        $this->json($this->enquiryState());
    }

    /** POST api/enquiry/update {key, metal?, karat?, quality?, qty?, note?} – enquiry page */
    public function enquiryUpdate(array $p): void
    {
        $this->guard();
        $in = $this->input();
        $newKey = EnquiryList::update((string)($in['key'] ?? ''), array_intersect_key($in, array_flip(['metal', 'karat', 'quality', 'qty', 'note'])));
        if ($newKey === null) {
            $this->json(['error' => 'Item not found'], 404);
        }
        $this->json($this->enquiryState() + ['key' => $newKey]);
    }

    /** POST api/enquiry/remove {key} */
    public function enquiryRemove(array $p): void
    {
        $this->guard();
        EnquiryList::remove((string)($this->input()['key'] ?? ''));
        $this->json($this->enquiryState());
    }

    // ------------------------------------------------------------------

    private function enquiryState(): array
    {
        $items = array_map(fn($i) => [
            'key' => $i['key'], 'design_id' => $i['design_id'], 'style_no' => $i['style_no'], 'title' => $i['title'],
            'options' => $i['metal'] . ' ' . $i['karat'] . (count($i['qualities']) > 1 ? ' · ' . $i['quality_name'] : '') . ($i['qty'] > 1 ? ' × ' . $i['qty'] : ''),
            'thumb' => $i['thumb'] ? url($i['thumb']) : null, 'url' => url($i['url']),
            'metal' => $i['metal'], 'karat' => $i['karat'], 'quality' => $i['quality'], 'quality_name' => $i['quality_name'], 'qty' => $i['qty'],
            'price' => Pricing::display() === 'hidden' ? null : $i['price'],
            'price_label' => Pricing::display() === 'hidden' ? null : Pricing::money($i['price'] * $i['qty']),
        ], EnquiryList::detailed());
        $total = array_sum(array_map(fn($i) => ($i['price'] ?? 0) * $i['qty'], $items));
        return ['count' => count($items), 'items' => $items, 'design_ids' => EnquiryList::designIds(),
                'total_label' => Pricing::display() === 'hidden' ? null : Pricing::money($total)];
    }

    private function scope(array $s): array
    {
        $type = $s['type'] ?? 'all';
        if (in_array($type, ['top', 'sub'], true)) {
            $id = (int)($s['id'] ?? 0);
            $ok = Database::value('SELECT 1 FROM categories WHERE id = ? AND is_visible = 1 AND parent_id ' . ($type === 'top' ? 'IS NULL' : 'IS NOT NULL'), [$id]);
            if ($ok) {
                return ['type' => $type, 'id' => $id];
            }
        }
        return ['type' => 'all'];
    }

    /** State-changing calls must come from our own pages (same-origin fetch with the custom header). */
    private function guard(): void
    {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') {
            $this->json(['error' => 'Bad request'], 400);
        }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            $this->json(['error' => 'Bad origin'], 403);
        }
    }

    private function input(): array
    {
        $data = json_decode(file_get_contents('php://input') ?: '[]', true);
        return is_array($data) ? $data : [];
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
