<?php

namespace App\Domains\Curriculum\Documents;

use App\Domains\Curriculum\Contracts\WordWriter;
use RuntimeException;
use ZipArchive;

/**
 * Writes a Tree as a Word file (.docx) by hand: a .docx is a zip of a few
 * XML parts, and writing them directly gives exact control of what the
 * documents need most and libraries handle least — right-to-left Thaana
 * and Arabic beside Latin in one line, and table cells merged both ways
 * (ADR-048).
 *
 * Element order inside pPr, rPr, tblPr and tcPr follows the schema: Word
 * reports some out-of-order files as unreadable.
 */
final class DocxWriter implements WordWriter
{
    private const NS = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';

    /** Page size and margins, in twentieths of a point. A4. */
    private const PAGE_W = 11906;

    private const PAGE_H = 16838;

    private const MARGIN = 1080;

    /** @var array{latin: string, thaana: string, arabic: string, size: int, table_size: int} */
    private array $fonts;

    /** @param array{latin?: string, thaana?: string, arabic?: string, size?: int, table_size?: int} $fonts sizes in points */
    public function __construct(array $fonts = [])
    {
        $this->fonts = $fonts + ['latin' => 'Times New Roman', 'thaana' => 'Faruma', 'arabic' => 'Traditional Arabic', 'size' => 13, 'table_size' => 12];
    }

    /** The .docx file's bytes. */
    public function write(Tree $tree): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not open a zip to write the document.');
        }
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->packageRels());
        $zip->addFromString('docProps/core.xml', $this->core($tree));
        $zip->addFromString('docProps/app.xml', $this->app());
        $zip->addFromString('word/_rels/document.xml.rels', $this->documentRels());
        $zip->addFromString('word/styles.xml', $this->styles($tree));
        $zip->addFromString('word/settings.xml', $this->settings());
        $zip->addFromString('word/footer1.xml', $this->footer($tree));
        $zip->addFromString('word/document.xml', $this->document($tree));
        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    private function document(Tree $tree): string
    {
        $body = '';
        $last = count($tree->sections) - 1;
        foreach ($tree->sections as $i => $section) {
            foreach ($section->blocks as $block) {
                $body .= $this->block($block, $this->textWidth($section));
            }
            // A section ends with its own properties: in the last paragraph, or the body's last child.
            $body .= $i < $last ? '<w:p><w:pPr>'.$this->sectPr($section).'</w:pPr></w:p>' : $this->sectPr($section);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document '.self::NS.'><w:body>'.$body.'</w:body></w:document>';
    }

    private function textWidth(Section $section): int
    {
        return ($section->orientation === 'landscape' ? self::PAGE_H : self::PAGE_W) - 2 * self::MARGIN;
    }

    private function sectPr(Section $section): string
    {
        $landscape = $section->orientation === 'landscape';
        $size = $landscape
            ? '<w:pgSz w:w="'.self::PAGE_H.'" w:h="'.self::PAGE_W.'" w:orient="landscape"/>'
            : '<w:pgSz w:w="'.self::PAGE_W.'" w:h="'.self::PAGE_H.'"/>';
        $m = self::MARGIN;

        return '<w:sectPr><w:footerReference w:type="default" r:id="rIdFooter1"/>'.$size
            ."<w:pgMar w:top=\"{$m}\" w:right=\"{$m}\" w:bottom=\"{$m}\" w:left=\"{$m}\" w:header=\"567\" w:footer=\"567\" w:gutter=\"0\"/>"
            .'<w:cols w:space="708"/></w:sectPr>';
    }

    private function block(object $block, int $width): string
    {
        return match (true) {
            $block instanceof Heading => $this->paragraph(
                new Paragraph($block->text, $block->dir, $block->align, null, false, 'heading'.$block->level),
            ),
            $block instanceof Paragraph => $this->paragraph($block),
            $block instanceof ListBlock => implode('', array_map(fn (Paragraph $p) => $this->paragraph($p), $block->paragraphs())),
            $block instanceof Table => $this->table($block, $width),
            $block instanceof PageBreak => '<w:p><w:r><w:br w:type="page"/></w:r></w:p>',
            default => throw new RuntimeException('Unknown block '.get_class($block)),
        };
    }

    private function paragraph(Paragraph $p, ?int $size = null, bool $keepNext = false): string
    {
        $rtl = $p->direction() === 'rtl';
        $style = match ($p->style) {
            'heading0' => 'Title',
            'heading1' => 'Heading1',
            'heading2' => 'Heading2',
            'heading3' => 'Heading3',
            default => null,
        };
        $ppr = ($style ? '<w:pStyle w:val="'.$style.'"/>' : '')
            .($keepNext ? '<w:keepNext/>' : '')
            .($rtl ? '<w:bidi/>' : '')
            .$this->jc($p->align, $rtl);
        $runs = '';
        $last = count($p->runs) - 1;
        foreach ($p->runs as $i => $run) {
            if ($i === $last) {
                $run = new Run(Script::settle($run->text, $p->direction()), $run->bold, $run->italic);
            }
            $runs .= $this->runs($run, $p->size ?? $size);
        }

        return '<w:p>'.($ppr !== '' ? '<w:pPr>'.$ppr.'</w:pPr>' : '').$runs.'</w:p>';
    }

    /**
     * Alignment. 'start' writes nothing: a paragraph aligns to its own side,
     * right for a right-to-left one. 'end' is written the way Word writes a
     * right-to-left paragraph's other side.
     */
    private function jc(string $align, bool $rtl): string
    {
        return match ($align) {
            'center' => '<w:jc w:val="center"/>',
            'end' => '<w:jc w:val="'.($rtl ? 'left' : 'right').'"/>',
            default => '',
        };
    }

    private function runs(Run $run, ?int $size): string
    {
        $out = '';
        $points = $size ?? $this->fonts['size'];
        foreach (Script::runs($run->text) as $part) {
            $rtl = Script::isRtl($part['script']);
            $cs = $part['script'] === Script::ARABIC ? $this->fonts['arabic'] : $this->fonts['thaana'];
            $lang = $part['script'] === Script::ARABIC ? 'ar-SA' : 'dv-MV';
            $half = (int) round($points * 2);
            $rpr = '<w:rFonts w:ascii="'.$this->attr($this->fonts['latin']).'" w:hAnsi="'.$this->attr($this->fonts['latin']).'" w:cs="'.$this->attr($cs).'"/>'
                .($run->bold ? '<w:b/><w:bCs/>' : '')
                .($run->italic ? '<w:i/><w:iCs/>' : '')
                .'<w:sz w:val="'.$half.'"/><w:szCs w:val="'.$half.'"/>'
                .($rtl ? '<w:rtl/>' : '')
                .'<w:lang w:val="en-GB" w:bidi="'.$lang.'"/>';
            $out .= '<w:r><w:rPr>'.$rpr.'</w:rPr><w:t xml:space="preserve">'.$this->text($part['text']).'</w:t></w:r>';
        }

        return $out;
    }

    private function table(Table $table, int $width): string
    {
        $total = array_sum($table->widths) ?: 1;
        $cols = [];
        $used = 0;
        foreach (array_values($table->widths) as $i => $w) {
            $cols[$i] = $i === count($table->widths) - 1 ? $width - $used : (int) floor($width * $w / $total);
            $used += $cols[$i];
        }
        $xml = '<w:tbl><w:tblPr>'
            .($table->dir === 'rtl' ? '<w:bidiVisual/>' : '')
            .'<w:tblW w:w="'.$width.'" w:type="dxa"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:left w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:right w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/><w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'</w:tblBorders><w:tblLayout w:type="fixed"/>'
            .'<w:tblCellMar><w:left w:w="85" w:type="dxa"/><w:right w:w="85" w:type="dxa"/></w:tblCellMar>'
            .'<w:tblLook w:val="0000" w:firstRow="0" w:lastRow="0" w:firstColumn="0" w:lastColumn="0" w:noHBand="1" w:noVBand="1"/>'
            .'</w:tblPr><w:tblGrid>';
        foreach ($cols as $w) {
            $xml .= '<w:gridCol w:w="'.$w.'"/>';
        }
        $xml .= '</w:tblGrid>';
        foreach ($table->grid() as $r => $line) {
            // Heading rows repeat on every page the table runs onto; they and
            // the first row after them stay on one page with each other.
            $heading = $r < $table->headerRows;
            $keep = $r < $table->headerRows + $table->keepRows;
            $xml .= '<w:tr><w:trPr><w:cantSplit/>'.($heading ? '<w:tblHeader/>' : '').'</w:trPr>';
            foreach ($line as $slot) {
                $cell = $slot['cell'];
                $w = array_sum(array_slice($cols, $slot['column'], $cell->colspan));
                $tcpr = '<w:tcW w:w="'.$w.'" w:type="dxa"/>'
                    .($cell->colspan > 1 ? '<w:gridSpan w:val="'.$cell->colspan.'"/>' : '')
                    .($cell->rowspan > 1 ? ($slot['first'] ? '<w:vMerge w:val="restart"/>' : '<w:vMerge/>') : '')
                    .($cell->shade ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$this->attr(strtoupper($cell->shade)).'"/>' : '')
                    .'<w:vAlign w:val="center"/>';
                $content = '';
                if ($slot['first']) {
                    foreach ($cell->blocks as $block) {
                        $content .= $block instanceof ListBlock
                            ? implode('', array_map(fn (Paragraph $p) => $this->paragraph($p, $this->fonts['table_size'], $keep), $block->paragraphs()))
                            : $this->paragraph($block, $this->fonts['table_size'], $keep);
                    }
                }
                // Every cell holds at least one paragraph, the continuation of a merge included.
                $xml .= '<w:tc><w:tcPr>'.$tcpr.'</w:tcPr>'.($content !== '' ? $content : ($keep ? '<w:p><w:pPr><w:keepNext/></w:pPr></w:p>' : '<w:p/>')).'</w:tc>';
            }
            $xml .= '</w:tr>';
        }

        return $xml.'</w:tbl><w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>';
    }

    private function styles(Tree $tree): string
    {
        $latin = $this->attr($this->fonts['latin']);
        $cs = $this->attr($tree->lang === 'ar' ? $this->fonts['arabic'] : $this->fonts['thaana']);
        $size = (int) round($this->fonts['size'] * 2);
        $heading = fn (string $id, string $name, int $level, int $sz, int $before) => '<w:style w:type="paragraph" w:styleId="'.$id.'"><w:name w:val="'.$name.'"/>'
            .'<w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:uiPriority w:val="9"/><w:qFormat/>'
            .'<w:pPr><w:keepNext/><w:spacing w:before="'.$before.'" w:after="80"/><w:outlineLvl w:val="'.$level.'"/></w:pPr>'
            .'<w:rPr><w:b/><w:bCs/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/></w:rPr></w:style>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles '.self::NS.'>'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'
            ."<w:rFonts w:ascii=\"{$latin}\" w:hAnsi=\"{$latin}\" w:eastAsia=\"{$latin}\" w:cs=\"{$cs}\"/>"
            ."<w:sz w:val=\"{$size}\"/><w:szCs w:val=\"{$size}\"/><w:lang w:val=\"en-GB\" w:eastAsia=\"en-GB\" w:bidi=\"dv-MV\"/>"
            .'</w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="80" w:line="264" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
            .'<w:pPr><w:spacing w:after="120"/></w:pPr><w:rPr><w:b/><w:bCs/><w:sz w:val="40"/><w:szCs w:val="40"/></w:rPr></w:style>'
            .$heading('Heading1', 'heading 1', 0, 28, 240)
            .$heading('Heading2', 'heading 2', 1, 26, 160)
            .$heading('Heading3', 'heading 3', 2, 26, 120)
            .'<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/><w:uiPriority w:val="99"/><w:semiHidden/>'
            .'<w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/>'
            .'<w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style>'
            .'</w:styles>';
    }

    private function settings(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:settings '.self::NS.'><w:defaultTabStop w:val="720"/><w:characterSpacingControl w:val="doNotCompress"/>'
            .'<w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat>'
            .'</w:settings>';
    }

    private function footer(Tree $tree): string
    {
        $text = $tree->footer !== null ? '<w:r><w:t xml:space="preserve">'.$this->text($tree->footer).'   </w:t></w:r>' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:ftr '.self::NS.'><w:p><w:pPr><w:jc w:val="center"/></w:pPr>'.$text
            .'<w:fldSimple w:instr=" PAGE "><w:r><w:t>1</w:t></w:r></w:fldSimple></w:p></w:ftr>';
    }

    private function contentTypes(): string
    {
        $o = fn (string $part, string $type) => '<Override PartName="'.$part.'" ContentType="'.$type.'"/>';
        $wml = 'application/vnd.openxmlformats-officedocument.wordprocessingml.';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .$o('/word/document.xml', $wml.'document.main+xml')
            .$o('/word/styles.xml', $wml.'styles+xml')
            .$o('/word/settings.xml', $wml.'settings+xml')
            .$o('/word/footer1.xml', $wml.'footer+xml')
            .$o('/docProps/core.xml', 'application/vnd.openxmlformats-package.core-properties+xml')
            .$o('/docProps/app.xml', 'application/vnd.openxmlformats-officedocument.extended-properties+xml')
            .'</Types>';
    }

    private function packageRels(): string
    {
        $base = 'http://schemas.openxmlformats.org/';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.$base.'package/2006/relationships">'
            .'<Relationship Id="rId1" Type="'.$base.'officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'<Relationship Id="rId2" Type="'.$base.'package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="'.$base.'officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    private function documentRels(): string
    {
        $base = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rIdStyles" Type="'.$base.'styles" Target="styles.xml"/>'
            .'<Relationship Id="rIdSettings" Type="'.$base.'settings" Target="settings.xml"/>'
            .'<Relationship Id="rIdFooter1" Type="'.$base.'footer" Target="footer1.xml"/>'
            .'</Relationships>';
    }

    private function core(Tree $tree): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/"'
            .' xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$this->text($tree->title).'</dc:title><dc:creator>Akuru Curriculum</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function app(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>Akuru Curriculum</Application></Properties>';
    }

    /** Text for an element: escaped, with characters XML cannot hold removed. */
    private function text(string $text): string
    {
        return htmlspecialchars((string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function attr(string $value): string
    {
        return $this->text($value);
    }
}
