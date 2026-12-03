<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\StorePushSubscriptionRequest;
use App\Http\Requests\Settings\UpdateReminderRequest;
use App\Models\PushSubscription;
use App\Services\Push\PushNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan pribadi: pengingat harian (Web Push) dan tampilan. */
class SettingsController extends Controller
{
    public function index(Request $request, PushNotifier $notifier): View
    {
        return view('settings.index', [
            'user' => $request->user(),
            'pushEnabled' => $notifier->enabled(),
            'vapidKey' => config('kasku.push.public_key'),
            'devices' => $request->user()->pushSubscriptions()->count(),
        ]);
    }

    public function updateReminder(UpdateReminderRequest $request): RedirectResponse
    {
        $request->user()->forceFill($request->validated())->save();

        return redirect()->route('settings.index')->with('success', $request->validated('reminder_enabled')
            ? 'Pengingat aktif setiap hari pukul '.$request->validated('reminder_time').' WIB.'
            : 'Pengingat dimatikan.');
    }

    public function subscribe(StorePushSubscriptionRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Endpoint unik global: jika perangkat dipakai akun lain sebelumnya, pindahkan ke akun ini.
        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])],
            ['user_id' => $request->user()->id, 'endpoint' => $data['endpoint'], 'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth']],
        );

        return response()->json(['devices' => $request->user()->pushSubscriptions()->count()], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint');
        $request->user()->pushSubscriptions()->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))->delete();

        return response()->json(['devices' => $request->user()->pushSubscriptions()->count()]);
    }

    public function test(Request $request, PushNotifier $notifier): RedirectResponse
    {
        $sent = $notifier->send($request->user());

        return back()->with($sent > 0 ? 'success' : 'error', $sent > 0
            ? "Notifikasi uji dikirim ke {$sent} perangkat."
            : 'Belum ada perangkat yang aktif menerima notifikasi. Tekan "Aktifkan di perangkat ini" dulu.');
    }
}
