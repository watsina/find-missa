<?php

namespace App\Imports;

use App\Models\Diocese;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Illuminate\Validation\ValidationException as InvalidFile;
use Maatwebsite\Excel\Validators\ValidationException as InvalidRows;

/**
 * Imports a CSV or Excel file, for the whole country or for one diocese.
 *
 * Every row is checked first, and nothing is saved if one of them is wrong.
 * Records that exist already aren't added twice, so a file can be imported again
 * after changing it.
 *
 * The parent class reads every cell as text, which keeps the "+" and the zeros
 * at the start of phone numbers.
 */
abstract class SheetImport extends StringValueBinder implements SkipsEmptyRows, ToCollection, WithCustomValueBinder, WithHeadingRow, WithValidation
{
    public int $added = 0;

    public int $updated = 0;

    public int $existing = 0;

    public function __construct(protected ?Diocese $diocese = null) {}

    /**
     * @throws InvalidFile
     */
    public function import(UploadedFile $file): void
    {
        try {
            Excel::import($this, $file);
        } catch (InvalidRows $exception) { // @phpstan-ignore catch.neverThrown
            $this->fail(collect($exception->failures())->flatMap(fn (Failure $failure) => array_map(
                fn (string $error) => "Row {$failure->values()['row']}: {$error}",
                $failure->errors(),
            ))->all());
        }
    }

    /**
     * @param  array<string, ?string>  $data
     * @return array<string, int|string|null>
     */
    public function prepareForValidation(array $data, int $index): array
    {
        $data = array_map(fn (?string $value) => trim($value ?? '') ?: null, $data);

        return [
            ...$data,
            'row' => $index,
            'diocese_name' => $data['diocese_name'] ?? $this->diocese?->name,
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'diocese_name' => ['required', 'max:255', ...($this->diocese ? ["in:{$this->diocese->name}"] : [])],
            'parish_name' => ['required', 'max:255'],
            'sub_parish_name' => ['nullable', 'max:255'],
            'church_name' => ['required', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function customValidationMessages(): array
    {
        return [
            'diocese_name.in' => 'This file is for another diocese (:input).',
        ];
    }

    /**
     * @param  array<int, string>  $errors
     *
     * @throws InvalidFile
     */
    protected function fail(array $errors): never
    {
        throw InvalidFile::withMessages(['file' => $errors]);
    }
}
