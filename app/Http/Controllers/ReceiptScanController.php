<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\UploadReceiptRequest;
use App\Jobs\ProcessReceiptScan;
use App\Models\Category;
use App\Models\ReceiptScan;
use App\Services\Ai\AiQuotaExceededException;
use App\Services\Ai\AiStatus;
use App\Services\Ai\AiUsageTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptScanController extends Controller
{
    public function __construct(private AiStatus $status, private AiUsageTracker $usage) {}

    public function create(Request $request): View
    {
        return view('scans.create', [
            'ocrEnabled' => $this->status->ocrEnabled(),
            'aiEnabled' => $this->status->enabled(),
            'remaining' => $this->usage->remaining($request->user()),
        ]);
    }

    public function store(UploadReceiptRequest $request): RedirectResponse
    {
        if (! $this->status->ocrEnabled()) {
            return back()->with('error', 'Scan struk sedang tidak tersedia. Silakan catat manual.');
        }

        $user = $request->user();
        $file = $request->file('receipt');
        $path = $file->storeAs('receipts/'.$user->current_workspace_id, Str::uuid().'.'.$file->extension(), 'local');

        $scan = ReceiptScan::create(['user_id' => $user->id, 'status' => 'pending', 'image_path' => $path]);

        // Merapikan dengan model memakai 1 kuota; jika habis/AI mati tetap jalan dengan parser cadangan.
        $usageId = null;
        if ($this->status->enabled()) {
            try {
                $usageId = $this->usage->reserve($user, 'receipt')->id;
            } catch (AiQuotaExceededException) {
            }
        }

        ProcessReceiptScan::dispatch($scan->id, $scan->workspace_id, $usageId);

        return redirect()->route('scans.show', $scan);
    }

    public function show(ReceiptScan $scan): View|RedirectResponse
    {
        if ($scan->transaction_id) {
            return redirect()->route('transactions.edit', $scan->transaction_id);
        }

        return view('scans.show', [
            'scan' => $scan,
            'categories' => Category::where('type', 'expense')->orderBy('name')->get(),
        ]);
    }

    public function status(ReceiptScan $scan): JsonResponse
    {
        return response()->json(['status' => $scan->status]);
    }

    public function image(ReceiptScan $scan): StreamedResponse
    {
        abort_unless($scan->image_path && Storage::disk('local')->exists($scan->image_path), 404);

        return Storage::disk('local')->response($scan->image_path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
