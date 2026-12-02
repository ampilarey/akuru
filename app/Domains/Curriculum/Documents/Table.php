<?php

namespace App\Domains\Curriculum\Documents;

/**
 * A table. `widths` are relative column widths, one per grid column; every
 * row's cells, with their spans and the rows spanned from above, must fill
 * the grid exactly. `dir` 'rtl' puts the first column on the right.
 * `headerRows` are repeated on each page the table runs onto; they and the
 * next `keepRows` rows are kept on one page (a shaded title row never sits
 * alone at the foot of a page).
 */
final class Table
{
    /**
     * @param  list<int|float>  $widths
     * @param  list<list<Cell>>  $rows
     */
    public function __construct(
        public readonly array $widths,
        public readonly array $rows,
        public readonly string $dir = 'ltr',
        public readonly int $headerRows = 0,
        public readonly int $keepRows = 1,
    ) {}

    /**
     * The grid: for each row, each column's cell, or a marker for a column
     * filled by a cell from a row above.
     *
     * @return list<list<array{cell: Cell, first: bool, column: int}>>
     */
    public function grid(): array
    {
        $columns = count($this->widths);
        $carried = array_fill(0, $columns, 0);
        $carriedCell = array_fill(0, $columns, null);
        $grid = [];
        foreach ($this->rows as $r => $cells) {
            $line = [];
            $queue = array_values($cells);
            $column = 0;
            while ($column < $columns) {
                if ($carried[$column] > 0) {
                    $cell = $carriedCell[$column];
                    $line[] = ['cell' => $cell, 'first' => false, 'column' => $column];
                    for ($c = $column; $c < $column + $cell->colspan; $c++) {
                        $carried[$c]--;
                    }
                    $column += $cell->colspan;

                    continue;
                }
                $cell = array_shift($queue);
                if ($cell === null) {
                    throw new \LogicException("Row {$r} does not fill the table's {$columns} columns.");
                }
                if ($column + $cell->colspan > $columns) {
                    throw new \LogicException("Row {$r} runs past the table's {$columns} columns.");
                }
                $line[] = ['cell' => $cell, 'first' => true, 'column' => $column];
                if ($cell->rowspan > 1) {
                    for ($c = $column; $c < $column + $cell->colspan; $c++) {
                        $carried[$c] = $cell->rowspan - 1;
                        $carriedCell[$c] = $cell;
                    }
                }
                $column += $cell->colspan;
            }
            if ($queue !== []) {
                throw new \LogicException("Row {$r} has more cells than the table's {$columns} columns.");
            }
            $grid[] = $line;
        }

        return $grid;
    }
}
