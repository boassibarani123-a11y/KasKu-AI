<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Payments\MidtransGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UpgradeController extends Controller
{
    public function show(Request $request): View
    {
        return view('upgrade', [
            'user' => $request->user(),
            'price' => config('billing.price'),
            'currency' => config('billing.currency'),
            'configured' => app(MidtransGateway::class)->isConfigured(),
            'pendingOrder' => Order::where('user_id', $request->user()->id)
                ->where('status', Order::PENDING)->latest('id')->first(),
        ]);
    }
}
