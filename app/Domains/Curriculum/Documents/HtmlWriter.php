<?php

namespace App\Domains\Curriculum\Documents;

/**
 * Writes a Tree as one HTML page, for the screen and for headless Chrome to
 * print as the PDF (through PdfConverterInterface). It reads the same tree
 * as DocxWriter, so the PDF and the Word file say the same thing.
 *
 * Fonts come as @font-face rules from the caller: for Chrome opening a file,
 * PrintFontFaces::forFile() (Faruma and Amiri ship with the app); Traditional
 * Arabic and Times New Roman are named first where the reader has them.
 */
final class HtmlWriter
{
    public function write(Tree $tree, string $fontCss = ''): string
    {
        $body = '';
        foreach ($tree->sections as $i => $section) {
            $body .= '<section class="'.($section->orientation === 'landscape' ? 'landscape' : 'portrait').'">';
            foreach ($section->blocks as $block) {
                $body .= $this->block($block);
            }
            $body .= '</section>';
        }
        // A fixed element prints on every page in Chrome: the preview's mark cannot be cut off with a page.
        $mark = $tree->preview ? '<div class="preview-mark" aria-hidden="true">'.$this->e(Preview::MARK).'</div>' : '';
        $footer = $tree->footer !== null ? '<p class="footer" dir="auto">'.$this->runs(new Run($tree->footer)).'</p>' : '';

        return '<!DOCTYPE html><html lang="'.$this->e($tree->lang).'"><head><meta charset="utf-8"><title>'.$this->e($tree->title).'</title>'
            .'<style>'.$fontCss.self::CSS.'</style></head><body>'.$mark.$body.$footer.'</body></html>';
    }

    private const CSS = <<<'CSS'

@page { size: A4 portrait; margin: 19mm; }
@page wide { size: A4 landscape; margin: 19mm; }
section.landscape { page: wide; }
section + section { break-before: page; }
body { font-family: 'Times New Roman', 'Liberation Serif', serif; font-size: 13pt; line-height: 1.35; color: #000; margin: 0; }
.dv { font-family: 'Faruma', 'Noto Sans Thaana', serif; }
.ar { font-family: 'Traditional Arabic', 'Amiri', serif; font-size: 1.1em; }
h1, h2, h3, h4 { margin: 0; break-after: avoid; }
h1 { font-size: 20pt; margin-bottom: 6pt; }
h2 { font-size: 14pt; margin: 12pt 0 4pt; }
h3 { font-size: 13pt; margin: 8pt 0 4pt; }
p { margin: 0 0 4pt; }
p.center, h1.center, h2.center { text-align: center; }
p.end { text-align: end; }
table { border-collapse: collapse; width: 100%; table-layout: fixed; margin: 2pt 0 8pt; font-size: 12pt; }
tr { break-inside: avoid; }
tr.keep { break-after: avoid; }
thead { display: table-header-group; }
td { border: 0.75pt solid #000; padding: 2pt 4pt; vertical-align: middle; overflow-wrap: break-word; hyphens: manual; }
td p { margin: 0; }
.pagebreak { break-after: page; }
.footer { margin-top: 12pt; font-size: 11pt; }
.preview-mark { position: fixed; top: 45%; left: 0; right: 0; text-align: center; transform: rotate(-30deg); font: bold 34pt sans-serif; color: rgba(200, 0, 0, 0.18); pointer-events: none; z-index: 10; }
CSS;

    private function block(object $block): string
    {
        return match (true) {
            $block instanceof Heading => $this->heading($block),
            $block instanceof Paragraph => $this->paragraph($block),
            $block instanceof ListBlock => implode('', array_map(fn (Paragraph $p) => $this->paragraph($p), $block->paragraphs())),
            $block instanceof Table => $this->table($block),
            $block instanceof PageBreak => '<div class="pagebreak"></div>',
            default => '',
        };
    }

    private function heading(Heading $h): string
    {
        $tag = 'h'.min(4, $h->level + 1);
        $class = $h->align === 'center' ? ' class="center"' : '';

        return '<'.$tag.' dir="'.$h->direction().'"'.$class.'>'.$this->runs(new Run($h->text)).'</'.$tag.'>';
    }

    private function paragraph(Paragraph $p): string
    {
        $class = match ($p->align) {
            'center' => ' class="center"',
            'end' => ' class="end"',
            default => '',
        };
        $style = $p->size !== null ? ' style="font-size:'.$p->size.'pt"' : '';
        $html = '';
        $last = count($p->runs) - 1;
        foreach ($p->runs as $i => $run) {
            if ($i === $last) {
                $run = new Run(Script::settle($run->text, $p->direction()), $run->bold, $run->italic);
            }
            $html .= $this->runs($run);
        }

        return '<p dir="'.$p->direction().'"'.$class.$style.'>'.$html.'</p>';
    }

    private function runs(Run $run): string
    {
        $html = '';
        foreach (Script::runs($run->text) as $part) {
            $text = $this->e($part['text']);
            $text = match ($part['script']) {
                Script::THAANA => '<span class="dv" lang="dv">'.$text.'</span>',
                Script::ARABIC => '<span class="ar" lang="ar">'.$text.'</span>',
                default => $text,
            };
            $html .= $text;
        }
        if ($run->bold) {
            $html = '<b>'.$html.'</b>';
        }
        if ($run->italic) {
            $html = '<i>'.$html.'</i>';
        }

        return $html;
    }

    private function table(Table $table): string
    {
        $total = array_sum($table->widths) ?: 1;
        $html = '<table dir="'.$table->dir.'"><colgroup>';
        foreach ($table->widths as $w) {
            $html .= '<col style="width:'.round(100 * $w / $total, 3).'%">';
        }
        $html .= '</colgroup>';
        $grid = $table->grid();
        foreach ($grid as $r => $line) {
            // Heading rows go in <thead>, which Chrome repeats on each page.
            if ($r === 0 && $table->headerRows > 0) {
                $html .= '<thead>';
            }
            if ($r === $table->headerRows) {
                $html .= $table->headerRows > 0 ? '</thead><tbody>' : '<tbody>';
            }
            $keep = $r < $table->headerRows + $table->keepRows - 1 ? ' class="keep"' : '';
            $html .= '<tr'.$keep.'>';
            foreach ($line as $slot) {
                if (! $slot['first']) {
                    continue;
                }
                $cell = $slot['cell'];
                $attrs = ($cell->colspan > 1 ? ' colspan="'.$cell->colspan.'"' : '')
                    .($cell->rowspan > 1 ? ' rowspan="'.$cell->rowspan.'"' : '')
                    .($cell->shade ? ' style="background:#'.$this->e(strtolower($cell->shade)).'"' : '');
                $content = '';
                foreach ($cell->blocks as $block) {
                    $content .= $this->block($block);
                }
                $html .= '<td'.$attrs.'>'.$content.'</td>';
            }
            $html .= '</tr>';
        }

        if (count($grid) <= $table->headerRows) {
            $html .= '</thead>';
        } else {
            $html .= '</tbody>';
        }

        return $html.'</table>';
    }

    private function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
