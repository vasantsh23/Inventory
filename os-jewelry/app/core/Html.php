<?php
/**
 * Tiny HTML sanitiser for admin-written rich text (product / category descriptions).
 * Keeps only basic formatting: paragraphs, line breaks, bold, italic, underline, lists, sub-headings and links
 * (http, https, mailto, tel or site-relative). Everything else – scripts, styles, attributes, event handlers – is removed.
 */
final class Html
{
    private const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h3', 'h4', 'a', 'blockquote'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'form', 'select', 'textarea'];

    public static function clean(?string $html): string
    {
        $html = trim((string)$html);
        if ($html === '') {
            return '';
        }
        if (strip_tags($html) === $html) {               // plain text → paragraphs
            return self::fromText($html);
        }
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (!$root) {
            return self::fromText(strip_tags($html));
        }
        self::walk($root);
        // loose text / inline tags at the top level → wrapped in paragraphs (line breaks kept)
        $out = '';
        $inline = '';
        $flush = function () use (&$inline, &$out) {
            if (trim(strip_tags($inline)) !== '') {
                foreach (preg_split('/\R{2,}/', trim($inline)) as $part) {
                    $out .= '<p>' . nl2br(trim($part), false) . '</p>';
                }
            }
            $inline = '';
        };
        foreach ($root->childNodes as $child) {
            $isBlock = $child instanceof DOMElement && in_array(strtolower($child->tagName), ['p', 'ul', 'ol', 'h3', 'h4', 'blockquote'], true);
            if ($isBlock) {
                $flush();
                $out .= $doc->saveHTML($child);
            } else {
                $inline .= $doc->saveHTML($child);
            }
        }
        $flush();
        // tidy: no empty paragraphs, no long runs of <br>
        $out = preg_replace(['#<p>(\s|&nbsp;|<br>)*</p>#i', '#(<br>\s*){3,}#i'], ['', '<br><br>'], $out);
        return trim($out);
    }

    /** Plain text → <p> paragraphs (blank lines) with <br> for single line breaks. */
    public static function fromText(string $text): string
    {
        $paras = preg_split('/\R{2,}/', trim($text));
        return implode('', array_map(fn($p) => '<p>' . nl2br(htmlspecialchars(trim($p), ENT_QUOTES, 'UTF-8'), false) . '</p>', array_filter($paras, 'strlen')));
    }

    public static function toText(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ["\n", "\n", "\n"], $html)), ENT_QUOTES, 'UTF-8')));
    }

    private static function walk(DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }
            self::walk($child);
            if ($tag === 'div') {                          // editors wrap lines in <div> → paragraph
                $tag = 'p';
                $child = self::rename($child, 'p');
            }
            if (!in_array($tag, self::ALLOWED, true)) {     // unknown tag: keep its text, drop the tag
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            // remove every attribute except a safe href on links
            $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
            while ($child->attributes->length) {
                $child->removeAttribute($child->attributes->item(0)->name);
            }
            if ($tag === 'a') {
                if (preg_match('#^(https?://|mailto:|tel:|/)#i', $href)) {
                    $child->setAttribute('href', $href);
                    if (preg_match('#^https?://#i', $href)) {
                        $child->setAttribute('rel', 'noopener nofollow');
                        $child->setAttribute('target', '_blank');
                    }
                }
            }
        }
    }

    private static function rename(DOMElement $el, string $name): DOMElement
    {
        $new = $el->ownerDocument->createElement($name);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);
        return $new;
    }
}
