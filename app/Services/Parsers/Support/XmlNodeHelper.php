<?php

namespace App\Services\Parsers\Support;

use DOMDocument;
use DOMXPath;

class XmlNodeHelper
{
    public function makeXPath(string $xml): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }

    public function value(DOMXPath $xpath, string $path): ?string
    {
        $nodes = $xpath->query($path);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $value = trim($nodes->item(0)?->textContent ?? '');

        return $value === '' ? null : $value;
    }

    public function attr(DOMXPath $xpath, string $path, string $attribute): ?string
    {
        $nodes = $xpath->query($path);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);
        if ($node === null || ! $node->attributes?->getNamedItem($attribute)) {
            return null;
        }

        $value = trim($node->attributes->getNamedItem($attribute)?->nodeValue ?? '');

        return $value === '' ? null : $value;
    }
}
