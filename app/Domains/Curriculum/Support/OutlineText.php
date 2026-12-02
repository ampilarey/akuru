<?php

namespace App\Domains\Curriculum\Support;

use ZipArchive;

/**
 * The text of an uploaded Word outline, for the assistant to read: each
 * paragraph on its own line, each table row as its cells joined by " | ",
 * in document order. Nothing is cut: a file too long to read whole is
 * refused, not silently shortened.
 */
final class OutlineText
{
    /** Characters the assistant is given at most (about 150,000 tokens). */
    public const LIMIT = 400000;

    public static function fromDocx(string $path): ?string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            return null;
        }
        $dom = new \DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET)) {
            return null;
        }
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $body = $xpath->query('/w:document/w:body')->item(0);
        if ($body === null) {
            return null;
        }
        $lines = [];
        foreach ($body->childNodes as $node) {
            if ($node->nodeName === 'w:p') {
                $lines[] = self::paragraph($xpath, $node);
            } elseif ($node->nodeName === 'w:tbl') {
                foreach ($xpath->query('./w:tr', $node) as $row) {
                    $cells = [];
                    foreach ($xpath->query('./w:tc', $row) as $cell) {
                        $cells[] = trim(implode(' ', array_map(fn ($p) => self::paragraph($xpath, $p), iterator_to_array($xpath->query('.//w:p', $cell)))));
                    }
                    $lines[] = implode(' | ', $cells);
                }
            }
        }

        return trim(implode("\n", array_filter(array_map('trim', $lines), fn ($l) => $l !== '')));
    }

    private static function paragraph(\DOMXPath $xpath, \DOMNode $p): string
    {
        $text = '';
        foreach ($xpath->query('.//w:t|.//w:tab|.//w:br', $p) as $node) {
            $text .= $node->nodeName === 'w:t' ? $node->textContent : ' ';
        }

        return $text;
    }
}
