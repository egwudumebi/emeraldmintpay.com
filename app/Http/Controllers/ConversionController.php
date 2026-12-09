<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MarketRateGateway;
use App\Services\OperatingStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ConversionController extends Controller
{
    public function index(MarketRateGateway $rates, OperatingStatus $status): View
    {
        $user = auth()->user();

        return view('conversion.index', [
            'book' => $rates->book(),
            'rateStatus' => $status->component('rates'),
            'custody' => $user instanceof User && $user->hasLeftSampleBook(),
        ]);
    }

    public function rates(MarketRateGateway $rates): JsonResponse
    {
        return response()->json($rates->book());
    }
}
