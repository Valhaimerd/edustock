<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ImportBatch;
use App\Models\Item;
use App\Models\Location;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InventoryImportService
{
    public const SESSION_KEY = 'inventory_import_preview';

    public const HEADINGS = [
        'asset_code',
        'name',
        'category',
        'location',
        'quantity',
        'unit',
        'low_stock_threshold',
        'condition_status',
        'availability_status',
        'description',
        'brand',
        'model',
        'serial_number',
        'purchase_date',
        'purchase_cost',
    ];

    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        $rows = $this->readCsv($file);
        $seen = [];
        $validRows = [];
        $errorRows = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $errors = $this->validateRow($row, $seen);
            if ($assetCode = trim((string) ($row['asset_code'] ?? ''))) {
                $seen[] = strtolower($assetCode);
            }

            if ($errors) {
                $errorRows[] = [
                    'line' => $line,
                    'row' => $row,
                    'errors' => $errors,
                ];
                continue;
            }

            $validRows[] = $this->normalizeRow($row, $line);
        }

        return [
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => count($rows),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $preview
     */
    public function commit(array $preview, User $user, Request $request): ImportBatch
    {
        $batch = ImportBatch::create([
            'user_id' => $user->id,
            'import_type' => 'items',
            'file_name' => $preview['file_name'] ?? 'inventory-import.csv',
            'total_rows' => (int) ($preview['total_rows'] ?? 0),
            'success_count' => 0,
            'failure_count' => count($preview['error_rows'] ?? []),
            'status' => ImportBatch::STATUS_PROCESSING,
            'metadata_json' => ['preview_committed_at' => now()->toISOString()],
        ]);

        $success = 0;
        foreach ($preview['valid_rows'] ?? [] as $row) {
            $data = $row['data'];
            $this->inventoryService->createItem($data, $user, $request, []);
            $success++;
        }

        $errorPath = null;
        if (! empty($preview['error_rows'])) {
            $errorPath = $this->writeErrorReport($batch, $preview['error_rows']);
        }

        $batch->update([
            'success_count' => $success,
            'failure_count' => count($preview['error_rows'] ?? []),
            'status' => empty($preview['error_rows']) ? ImportBatch::STATUS_COMPLETED : ImportBatch::STATUS_FAILED,
            'error_report_path' => $errorPath,
            'metadata_json' => array_merge($batch->metadata_json ?? [], [
                'valid_rows' => count($preview['valid_rows'] ?? []),
                'error_rows' => count($preview['error_rows'] ?? []),
            ]),
        ]);

        $this->auditService->record('import', 'inventory_import_committed', $user, $batch, newValues: $batch->fresh()->toArray(), request: $request);
        $this->notificationService->createForUser(
            $user,
            $batch->failure_count > 0 ? Notification::TYPE_WARNING : Notification::TYPE_SYSTEM,
            'Inventory import completed',
            "Imported {$batch->success_count} item row(s); {$batch->failure_count} failed.",
            ['category' => 'inventory', 'import_batch_id' => $batch->id]
        );

        return $batch->fresh();
    }

    public function templateCsv(): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::HEADINGS);
        fputcsv($stream, [
            'ASSET-1001',
            'LCD Projector',
            'Electronics',
            'ICT Lab',
            '5',
            'pcs',
            '2',
            Item::CONDITION_GOOD,
            Item::AVAILABILITY_AVAILABLE,
            'Portable classroom projector',
            'Epson',
            'X1',
            'SN1001',
            now()->subMonth()->toDateString(),
            '1200.00',
        ]);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv ?: '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $errorRows
     */
    public function writeErrorReport(ImportBatch $batch, array $errorRows): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, array_merge(['line', 'errors'], self::HEADINGS));
        foreach ($errorRows as $errorRow) {
            $row = $errorRow['row'];
            fputcsv($stream, array_merge([
                $errorRow['line'],
                implode('; ', $errorRow['errors']),
            ], array_map(fn ($heading) => $row[$heading] ?? '', self::HEADINGS)));
        }
        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        $path = 'imports/errors/import-'.$batch->id.'-errors.csv';
        Storage::disk('local')->put($path, $csv);

        return $path;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return [];
        }

        $headings = fgetcsv($handle) ?: [];
        $headings = array_map(fn ($heading) => Str::snake(trim((string) $heading)), $headings);
        $rows = [];

        while (($values = fgetcsv($handle)) !== false) {
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($headings as $index => $heading) {
                $row[$heading] = trim((string) ($values[$index] ?? ''));
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<int, string>  $seen
     * @return array<int, string>
     */
    private function validateRow(array $row, array $seen): array
    {
        $errors = [];
        foreach (['asset_code', 'name', 'category', 'location', 'quantity', 'unit', 'low_stock_threshold', 'condition_status', 'availability_status'] as $field) {
            if (($row[$field] ?? '') === '') {
                $errors[] = "{$field} is required";
            }
        }

        $assetCode = trim((string) ($row['asset_code'] ?? ''));
        if ($assetCode !== '') {
            if (Item::where('asset_code', $assetCode)->exists()) {
                $errors[] = 'asset_code already exists';
            }
            if (in_array(strtolower($assetCode), $seen, true)) {
                $errors[] = 'asset_code is duplicated in this file';
            }
        }

        if (($row['category'] ?? '') !== '' && ! $this->category($row['category'])) {
            $errors[] = 'category was not found';
        }
        if (($row['location'] ?? '') !== '' && ! $this->location($row['location'])) {
            $errors[] = 'location was not found';
        }
        if (($row['quantity'] ?? '') !== '' && (! is_numeric($row['quantity']) || (int) $row['quantity'] < 0)) {
            $errors[] = 'quantity must be a non-negative number';
        }
        if (($row['low_stock_threshold'] ?? '') !== '' && (! is_numeric($row['low_stock_threshold']) || (int) $row['low_stock_threshold'] < 0)) {
            $errors[] = 'low_stock_threshold must be a non-negative number';
        }
        if (($row['condition_status'] ?? '') !== '' && ! in_array($row['condition_status'], Item::CONDITIONS, true)) {
            $errors[] = 'condition_status is invalid';
        }
        if (($row['availability_status'] ?? '') !== '' && ! in_array($row['availability_status'], Item::AVAILABILITIES, true)) {
            $errors[] = 'availability_status is invalid';
        }
        if (($row['purchase_cost'] ?? '') !== '' && ! is_numeric($row['purchase_cost'])) {
            $errors[] = 'purchase_cost must be numeric';
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row, int $line): array
    {
        return [
            'line' => $line,
            'data' => [
                'asset_code' => $row['asset_code'],
                'name' => $row['name'],
                'category_id' => $this->category($row['category'])->id,
                'location_id' => $this->location($row['location'])->id,
                'quantity' => (int) $row['quantity'],
                'unit' => $row['unit'],
                'low_stock_threshold' => (int) $row['low_stock_threshold'],
                'condition_status' => $row['condition_status'],
                'availability_status' => $row['availability_status'],
                'description' => $row['description'] ?? null,
                'brand' => $row['brand'] ?? null,
                'model' => $row['model'] ?? null,
                'serial_number' => $row['serial_number'] ?? null,
                'purchase_date' => ($row['purchase_date'] ?? '') !== '' ? $row['purchase_date'] : null,
                'purchase_cost' => ($row['purchase_cost'] ?? '') !== '' ? $row['purchase_cost'] : null,
            ],
        ];
    }

    private function category(string $name): ?Category
    {
        return Category::where('name', $name)->orWhere('code', Str::slug($name))->first();
    }

    private function location(string $name): ?Location
    {
        return Location::where('name', $name)->first();
    }
}
