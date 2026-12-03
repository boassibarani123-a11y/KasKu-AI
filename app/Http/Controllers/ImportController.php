<?php

namespace App\Http\Controllers;

use App\Http\Requests\Imports\ConfirmImportRequest;
use App\Http\Requests\Imports\ImportMappingRequest;
use App\Http\Requests\Imports\UploadCsvRequest;
use App\Services\Import\CsvReader;
use App\Services\Import\CsvTransactionSource;
use App\Services\Import\TransactionImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/**
 * Impor CSV mutasi: unggah → petakan kolom & pratinjau (duplikat ditandai) → konfirmasi.
 * File sementara disimpan privat dan hanya bisa diakses dari sesi pengunggahnya.
 */
class ImportController extends Controller
{
    public function create(): View
    {
        return view('imports.create');
    }

    public function store(UploadCsvRequest $request): RedirectResponse
    {
        $user = $request->user();
        $token = (string) Str::uuid();
        $path = $request->file('file')->storeAs('imports/'.$user->current_workspace_id, $token.'.csv', 'local');

        try {
            CsvReader::fromPath(Storage::disk('local')->path($path));
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['file' => 'CSV tidak bisa dibaca: '.$e->getMessage()]);
        }

        $request->session()->put("imports.$token", [
            'path' => $path,
            'name' => Str::limit($request->file('file')->getClientOriginalName(), 80),
            'workspace_id' => $user->current_workspace_id,
        ]);

        return redirect()->route('imports.show', $token);
    }

    public function show(ImportMappingRequest $request, string $token, TransactionImporter $importer): View
    {
        [$meta, $csv] = $this->load($request, $token);
        $mapping = $request->mapping() ?? CsvTransactionSource::guessMapping($csv->header);
        $this->assertColumns($mapping, $csv);

        $rows = $importer->preview(new CsvTransactionSource($csv, $mapping));

        return view('imports.show', [
            'token' => $token,
            'meta' => $meta,
            'csv' => $csv,
            'mapping' => $mapping,
            'rows' => $rows,
            'stats' => [
                'new' => count(array_filter($rows, fn ($r) => $r->valid() && ! $r->duplicate)),
                'duplicate' => count(array_filter($rows, fn ($r) => $r->duplicate)),
                'invalid' => count(array_filter($rows, fn ($r) => ! $r->valid())),
            ],
        ]);
    }

    public function confirm(ConfirmImportRequest $request, string $token, TransactionImporter $importer): RedirectResponse
    {
        [$meta, $csv] = $this->load($request, $token);
        $mapping = $request->mapping();
        $this->assertColumns($mapping, $csv);

        $result = $importer->import(
            new CsvTransactionSource($csv, $mapping),
            $request->user(),
            array_map('intval', $request->validated('selected')),
            trim($request->validated('wallet')),
        );

        $this->discard($request, $token, $meta);

        return redirect()->route('transactions.index')->with('success', "{$result['imported']} transaksi berhasil diimpor, {$result['skipped']} baris dilewati.");
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        if ($meta = $request->session()->get("imports.$token")) {
            $this->discard($request, $token, $meta);
        }

        return redirect()->route('imports.create')->with('success', 'Impor dibatalkan, file dihapus.');
    }

    /** @return array{0: array, 1: CsvReader} */
    private function load(Request $request, string $token): array
    {
        $meta = $request->session()->get("imports.$token");
        abort_unless(
            Str::isUuid($token) && $meta && $meta['workspace_id'] === $request->user()->current_workspace_id
                && Storage::disk('local')->exists($meta['path']),
            404,
        );

        try {
            return [$meta, CsvReader::fromPath(Storage::disk('local')->path($meta['path']))];
        } catch (RuntimeException) {
            abort(404);
        }
    }

    private function assertColumns(array $mapping, CsvReader $csv): void
    {
        $max = count($csv->header) - 1;
        foreach (['date', 'description', 'amount', 'debit', 'credit', 'type'] as $key) {
            if ($mapping[$key] !== null && $mapping[$key] > $max) {
                throw ValidationException::withMessages([$key => 'Kolom yang dipilih tidak ada di file.']);
            }
        }
    }

    private function discard(Request $request, string $token, array $meta): void
    {
        Storage::disk('local')->delete($meta['path']);
        $request->session()->forget("imports.$token");
    }
}
