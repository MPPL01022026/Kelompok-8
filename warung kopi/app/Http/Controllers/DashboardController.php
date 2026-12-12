<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'pesananHariIni' => Order::query()->whereDate('ordered_at', today())->count(),
            'pesananAktif' => Order::query()->whereIn('status', ['menunggu', 'diproses'])->count(),
            'pendapatanHariIni' => Payment::query()
                ->where('status', 'lunas')
                ->whereDate('paid_at', today())
                ->sum('total_amount'),
            'menuTersedia' => Menu::query()->where('is_available', true)->count(),
            'pesananTerbaru' => Order::query()
                ->with('diningTable:id,number')
                ->withCount('items')
                ->latest('ordered_at')
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }
}
