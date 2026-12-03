<?php

namespace App\Http\Controllers;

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
        ]);
    }
}
