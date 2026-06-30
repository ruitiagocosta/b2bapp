<?php

namespace App\Modules\CatalogModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CatalogModule\Models\PriceList;
use Illuminate\Http\JsonResponse;

class PriceListController extends Controller
{
    public function index(): JsonResponse
    {
        $priceLists = PriceList::where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        return response()->json([
            'data' => $priceLists,
            'meta' => ['timestamp' => now()->toIso8601String()],
        ]);
    }
}
