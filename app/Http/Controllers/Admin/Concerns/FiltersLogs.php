<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait FiltersLogs
{
    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;
    }

    private function archivedFilter(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->query('archived') === 'yes', fn (Builder $query) => $query->whereNotNull('archived_at'))
            ->when($request->query('archived') === 'no' || ! $request->filled('archived'), fn (Builder $query) => $query->whereNull('archived_at'));
    }

    private function streamCsv(string $filename, array $headers, iterable $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
