<?php

namespace App\Http\Controllers;

use App\ListPageSize;
use App\Services\LaunchPromo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RentOutController extends Controller
{
    public function __invoke(Request $request, LaunchPromo $promo): View
    {
        $user = $request->user();

        return view('rent-out', [
            'promoRunning' => $promo->isRunning(),
            'itemsCount' => $user?->items()->count() ?? 0,
            'hasItems' => $user ? $user->items()->exists() : false,
            'ownedItems' => $user
                ? $user->items()
                    ->with(['category', 'primaryPhoto'])
                    ->latest()
                    ->orderByDesc('id')
                    ->paginate(ListPageSize::resolve($request), ['*'], 'barang_page')->withQueryString()
                : null,
        ]);
    }
}
