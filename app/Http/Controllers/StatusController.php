<?php

namespace App\Http\Controllers;

use App\Services\OperatingStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class StatusController extends Controller
{
    public function index(OperatingStatus $status): View
    {
        return view('pages.status', [
            'report' => $status->report(),
        ]);
    }

    public function feed(OperatingStatus $status): JsonResponse
    {
        return response()->json($status->report());
    }
}
