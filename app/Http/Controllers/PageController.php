<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BarcodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function order(Request $request, int $id, BarcodeService $barcode): View
    {
        $order = Order::visibleTo($request->user())->with('client.user', 'packageSize', 'zone')->findOrFail($id);

        return view('pages.porosia', [
            'title' => "Porosia {$order->code}", 'order' => $order, 'barcode' => $barcode->svg($order->code),
        ]);
    }

    /** Etiketa që printohet dhe ngjitet në pako. */
    public function label(Request $request, int $id, BarcodeService $barcode): View
    {
        $order = Order::visibleTo($request->user())->with('client.user', 'packageSize', 'zone')->findOrFail($id);

        return view('label', ['order' => $order, 'barcode' => $barcode->svg($order->code)]);
    }
}
