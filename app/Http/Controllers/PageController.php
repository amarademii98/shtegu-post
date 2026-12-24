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
            'title' => "Porosia {$order->code}", 'order' => $order, 'barcode' => $barcode,
        ]);
    }

    /** Etiketa që printohet dhe ngjitet në pako. */
    public function label(Request $request, int $id, BarcodeService $barcode): View
    {
        $order = Order::visibleTo($request->user())->with('client.user', 'packageSize', 'zone')->findOrFail($id);

        return view('label', ['orders' => collect([$order]), 'barcode' => $barcode]);
    }

    /** Shumë etiketa në një printim: /etiketat?ids=1,2,3 */
    public function labels(Request $request, BarcodeService $barcode): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($id) => (int) $id)->filter()->unique()->take(200);
        $orders = Order::visibleTo($request->user())->with('client.user', 'packageSize', 'zone')->whereIn('id', $ids)->orderBy('id')->get();
        abort_if($orders->isEmpty(), 404, 'Zgjidh së paku një porosi për printim.');

        return view('label', ['orders' => $orders, 'barcode' => $barcode]);
    }
}
