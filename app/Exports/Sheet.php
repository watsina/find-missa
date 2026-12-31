<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;

/**
 * One sheet of an Excel file. The parent class writes every value as text, so
 * a name that starts with "=" can't become a formula.
 */
class Sheet extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithTitle
{
    protected const int LONGEST_TITLE = 31;

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(protected string $title, protected array $headings, protected array $rows) {}

    public function title(): string
    {
        // Excel doesn't allow these characters.
        return mb_substr(str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $this->title), 0, self::LONGEST_TITLE);
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->rows;
    }
}
