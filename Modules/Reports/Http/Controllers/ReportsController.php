<?php

namespace Modules\Reports\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\ProductRequest\Entities\ProductRequest;

class ReportsController extends Controller
{
    public function profitLossReport() {
        abort_if(Gate::denies('access_reports'), 403);

        return view('reports::profit-loss.index');
    }

    public function paymentsReport() {
        abort_if(Gate::denies('access_reports'), 403);

        return view('reports::payments.index');
    }

    public function salesReport() {
        abort_if(Gate::denies('access_reports'), 403);

        return view('reports::sales.index');
    }

    public function purchasesReport() {
        abort_if(Gate::denies('access_reports'), 403);

        return view('reports::purchases.index');
    }

    // Retur berada di luar scope PRD/DFD Toko Utara, jadi laporannya dinonaktifkan.
    public function salesReturnReport() {
        abort_if(Gate::denies('access_reports'), 403);
        abort(404);
    }

    public function purchasesReturnReport() {
        abort_if(Gate::denies('access_reports'), 403);
        abort(404);
    }

    public function stockReport(Request $request) {
        abort_if(Gate::denies('access_reports'), 403);

        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'stock_status' => ['nullable', 'in:out,low,ok'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $categoryId = $data['category_id'] ?? null;
        $stockStatus = $data['stock_status'] ?? null;
        $startDate = $data['start_date'] ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $data['end_date'] ?? now()->format('Y-m-d');

        $products = Product::with('category')
            ->when($categoryId, function ($query, $value) {
                return $query->where('category_id', $value);
            })
            ->when($stockStatus === 'out', function ($query) {
                return $query->where('product_quantity', '<=', 0);
            })
            ->when($stockStatus === 'low', function ($query) {
                return $query->where('product_quantity', '>', 0)
                    ->whereColumn('product_quantity', '<=', 'product_stock_alert');
            })
            ->when($stockStatus === 'ok', function ($query) {
                return $query->whereColumn('product_quantity', '>', 'product_stock_alert');
            })
            ->orderBy('product_name')
            ->get();

        $summary = [
            'total' => $products->count(),
            'out' => $products->filter(function ($p) {
                return $p->product_quantity <= 0;
            })->count(),
            'low' => $products->filter(function ($p) {
                return $p->product_quantity > 0 && $p->product_quantity <= $p->product_stock_alert;
            })->count(),
            'value' => $products->sum(function ($p) {
                return $p->product_cost * max($p->product_quantity, 0);
            }),
        ];

        // Mutasi dihitung dari selisih stock_after - stock_before agar tidak bergantung pada arah pencatatan.
        $movements = DB::table('stock_movements')
            ->selectRaw('product_id, product_name, '
                . 'SUM(GREATEST(stock_after - stock_before, 0)) AS qty_in, '
                . 'SUM(GREATEST(stock_before - stock_after, 0)) AS qty_out, '
                . 'COUNT(*) AS total_movements')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->when($categoryId, function ($query, $value) {
                return $query->whereIn('product_id', Product::where('category_id', $value)->select('id'));
            })
            ->groupBy('product_id', 'product_name')
            ->orderBy('product_name')
            ->get();

        return view('reports::stock.index', [
            'products' => $products,
            'summary' => $summary,
            'movements' => $movements,
            'categories' => Category::orderBy('category_name')->get(),
            'filters' => [
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function productRequestReport(Request $request) {
        abort_if(Gate::denies('access_reports'), 403);

        $data = $request->validate([
            'status' => ['nullable', 'in:Pending,Approved,Rejected,Fulfilled'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $status = $data['status'] ?? null;
        $startDate = $data['start_date'] ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $data['end_date'] ?? now()->format('Y-m-d');

        $requests = ProductRequest::with(['category', 'recorder', 'reviewer', 'fulfiller'])
            ->whereDate('request_date', '>=', $startDate)
            ->whereDate('request_date', '<=', $endDate)
            ->when($status, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->orderByDesc('request_date')
            ->orderByDesc('id')
            ->get();

        $counts = [];
        foreach (['Pending', 'Approved', 'Rejected', 'Fulfilled'] as $s) {
            $counts[$s] = $requests->where('status', $s)->count();
        }

        return view('reports::product-requests.index', [
            'requests' => $requests,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}
