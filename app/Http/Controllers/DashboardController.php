<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\SizePreset;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\CartSummary;
use App\Services\CurrencyService;
use App\Services\PromoService;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard yang sesuai berdasarkan mode login (Admin/User).
     * Sudah dilengkapi fitur Search, Dynamic Cart Count, dan Currency Global untuk user dashboard.
     */
    public function index(Request $request, CurrencyService $currencyService): View
    {
        $mode = $request->session()->get('login_as');
        $search = $request->query('q');

        if ($mode === 'admin') {
            // --- DASHBOARD ADMIN ---
            $incompleteSizePresetsCount = SizePreset::where('is_active', true)
                ->where(function ($query) {
                    $query->where('is_provisional', true)
                        ->orWhereNull('pack_weight_g')
                        ->orWhere('pack_weight_g', '<=', 0);
                })
                ->count();

            $totalRevenue = (int) Order::where('payment_status', 'paid')->sum('total');
            $newUsersCount = User::where('created_at', '>=', now()->startOfMonth())->count();

            $data = [
                'mode'                       => $mode,
                'totalProducts'              => Product::count(),
                'totalCategories'            => Category::count(),
                'totalUsers'                 => User::count(),
                'newUsersCount'              => $newUsersCount,
                'totalOrders'                => Order::count(),
                'totalRevenue'               => $totalRevenue,
                'recentProducts'             => Product::with(['category', 'variants'])->latest()->take(5)->get(),
                'recentOrders'               => Order::with('user')->latest()->take(5)->get(),
                'incompleteSizePresetsCount' => $incompleteSizePresetsCount,
            ];

            return view('dashboard', $data);

        } else {
            // --- DASHBOARD USER ---
            $currency = $currencyService->getCurrentCurrency();

            $result = $currencyService->getRate($currency);
            $rate = $result['rate'];
            $apiStatus = $result['success'] ? 'success' : 'failed';
            $errorMessage = $result['message'];

            $categories = Category::select('id', 'name', 'slug')->get();

            $popularProducts = Product::with(['category', 'variants'])
                ->when($search, function ($query, $search) {
                    return $query->where('name', 'like', "%{$search}%")
                                 ->orWhere('description', 'like', "%{$search}%");
                })
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            foreach ($popularProducts as $product) {
                $product->converted_price = $product->price_from * $rate;
            }

            $bannerProduct = Product::with('variants')->inRandomOrder()->first();

            if ($bannerProduct) {
                $bannerProduct->converted_price = $bannerProduct->price_from * $rate;
            }

            $cartCount = app(CartSummary::class)->fromSession($request)['total_qty'];
            $activeEvents = app(PromoService::class)->activeEvents();

            return view('dashboard', [
                'mode'            => $mode,
                'categories'      => $categories,
                'popularProducts' => $popularProducts,
                'bannerProduct'   => $bannerProduct,
                'cartCount'       => $cartCount,
                'activeEvents'    => $activeEvents,
                'search'          => $search,
                'currency'        => $currency,
                'rate'            => $rate,
                'apiStatus'       => $apiStatus,
                'errorMessage'    => $errorMessage,
            ]);
        }
    }
}
