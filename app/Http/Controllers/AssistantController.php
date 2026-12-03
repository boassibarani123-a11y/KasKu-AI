<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\AskAssistantRequest;
use App\Jobs\AnswerChatMessage;
use App\Models\AiMessage;
use App\Services\Ai\AiQuotaExceededException;
use App\Services\Ai\AiStatus;
use App\Services\Ai\AiUsageTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function __construct(private AiUsageTracker $usage, private AiStatus $status) {}

    public function index(Request $request): View
    {
        return view('assistant', [
            'messages' => AiMessage::latest('id')->limit(40)->get()->reverse()->values(),
            'remaining' => $this->usage->remaining($request->user()),
            'limit' => $this->usage->limit(),
            'enabled' => $this->status->enabled(),
        ]);
    }

    public function ask(AskAssistantRequest $request): JsonResponse
    {
        if (! $this->status->enabled()) {
            return response()->json(['message' => 'Asisten AI sedang tidak aktif. Fitur lain tetap bisa dipakai.'], 503);
        }

        try {
            $usage = $this->usage->reserve($request->user(), 'chat');
        } catch (AiQuotaExceededException $e) {
            return response()->json(['message' => $e->getMessage(), 'remaining' => 0], 429);
        }

        [$question, $reply] = DB::transaction(function () use ($request) {
            $question = AiMessage::create(['user_id' => $request->user()->id, 'role' => 'user', 'content' => $request->validated('question'), 'status' => 'done']);
            $reply = AiMessage::create(['user_id' => $request->user()->id, 'role' => 'assistant', 'content' => null, 'status' => 'pending']);

            return [$question, $reply];
        });

        AnswerChatMessage::dispatch($reply->id, $reply->workspace_id, $usage->id);

        return response()->json([
            'messages' => [$this->present($question), $this->present($reply->fresh())],
            'remaining' => $this->usage->remaining($request->user()),
        ], 202);
    }

    /** Polling: pesan setelah id tertentu, atau status balasan yang masih pending. */
    public function messages(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($i) => (int) $i)->filter()->take(20);

        return response()->json([
            'messages' => AiMessage::whereIn('id', $ids)->get()->map(fn ($m) => $this->present($m)),
            'remaining' => $this->usage->remaining($request->user()),
        ]);
    }

    public function clear(): RedirectResponse
    {
        AiMessage::query()->delete();

        return redirect()->route('assistant')->with('success', 'Percakapan dihapus.');
    }

    private function present(AiMessage $m): array
    {
        return ['id' => $m->id, 'role' => $m->role, 'content' => $m->content, 'status' => $m->status, 'draft' => $m->draft()];
    }
}
