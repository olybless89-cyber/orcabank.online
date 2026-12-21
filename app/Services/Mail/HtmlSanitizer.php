<?php

namespace App\Services\Mail;

class HtmlSanitizer
{
    public function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="mail-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        foreach (['//script', '//iframe', '//object', '//embed', '//form', '//input', '//button', '//textarea', '//select', '//meta', '//link', '//base'] as $query) {
            foreach (iterator_to_array($xpath->query($query)) as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        foreach ($xpath->query('//*[@*]') as $node) {
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->name);
                $value = trim($attr->value);

                if (strpos($name, 'on') === 0 || in_array($name, ['srcdoc', 'formaction', 'xlink:href'], true)) {
                    $node->removeAttribute($attr->name);
                    continue;
                }
                if (in_array($name, ['href', 'src'], true) && preg_match('/^\s*(javascript|data:text\/html|vbscript):/i', $value)) {
                    $node->removeAttribute($attr->name);
                }
            }

            if ($node->nodeName === 'a' && $node->getAttribute('href')) {
                $node->setAttribute('target', '_blank');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $root = null;
        foreach ($dom->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'mail-root') {
                $root = $div;
                break;
            }
        }

        if (!$root) {
            return $html;
        }

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $dom->saveHTML($child);
        }

        return $clean;
    }
}
