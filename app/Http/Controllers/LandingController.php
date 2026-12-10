<?php

namespace App\Http\Controllers;

use App\Services\CurrencyRateBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class LandingController extends Controller
{
    /**
     * Display the Emerald Mint landing page.
     */
    public function index(CurrencyRateBoard $rates): View
    {
        return view('landing', [
            'fx' => $rates->board(),
        ]);
    }

    /**
     * Live currency board polled by the landing page.
     */
    public function rates(CurrencyRateBoard $rates): JsonResponse
    {
        return response()->json($rates->board());
    }
}
