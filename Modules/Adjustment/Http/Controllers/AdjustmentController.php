<?php

namespace Modules\Adjustment\Http\Controllers;

use Modules\Adjustment\DataTables\AdjustmentsDataTable;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Adjustment\Entities\AdjustedProduct;
use Modules\Adjustment\Entities\Adjustment;
use Modules\Product\Entities\Product;
use App\Services\StockMovementService;
use Illuminate\Validation\ValidationException;

class AdjustmentController extends Controller
{

    public function index(AdjustmentsDataTable $dataTable) {
        abort_if(Gate::denies('access_adjustments'), 403);

        return $dataTable->render('adjustment::index');
    }


    public function create() {
        abort_if(Gate::denies('create_adjustments'), 403);

        return view('adjustment::create');
    }


    public function store(Request $request)
{
    abort_if(Gate::denies('create_adjustments'), 403);

    $validated = $request->validate([
        'reference' => 'required|string|max:255',
        'date' => 'required|date',
        'note' => 'nullable|string|max:1000',
        'product_ids' => 'required|array|min:1',
        'product_ids.*' => 'required|integer|exists:products,id',
        'quantities' => 'required|array|min:1',
        'quantities.*' => 'required|integer|min:1',
        'types' => 'required|array|min:1',
        'types.*' => 'required|in:add,sub',
    ]);

    if (
        count($validated['product_ids']) !== count($validated['quantities']) ||
        count($validated['product_ids']) !== count($validated['types']) ||
        array_keys($validated['product_ids']) !== array_keys($validated['quantities']) ||
        array_keys($validated['product_ids']) !== array_keys($validated['types'])
    ) {
        throw ValidationException::withMessages([
            'product_ids' => 'Data produk, jumlah, dan tipe adjustment tidak cocok.',
        ]);
    }

    DB::transaction(function () use ($validated) {
        $adjustment = Adjustment::create([
            'date' => $validated['date'],
            'note' => $validated['note'] ?? null,
        ]);

        foreach ($validated['product_ids'] as $key => $productId) {
            $quantity = (int) $validated['quantities'][$key];
            $type = $validated['types'][$key];

            AdjustedProduct::create([
                'adjustment_id' => $adjustment->id,
                'product_id' => $productId,
                'quantity' => $quantity,
                'type' => $type,
            ]);

            app(StockMovementService::class)->record(
                productId: (int) $productId,
                quantity: $quantity,
                direction: $type === 'add' ? 'IN' : 'OUT',
                movementType: $type === 'add' ? 'adjustment_in' : 'adjustment_out',
                referenceType: 'Adjustment',
                referenceId: $adjustment->id,
                note: $validated['note'] ?? 'Koreksi stok'
            );
        }
    });

    toast('Adjustment Created!', 'success');

    return redirect()->route('adjustments.index');
}


    public function show(Adjustment $adjustment) {
        abort_if(Gate::denies('show_adjustments'), 403);

        return view('adjustment::show', compact('adjustment'));
    }


    public function edit(Adjustment $adjustment) {
        abort_if(Gate::denies('edit_adjustments'), 403);

        return view('adjustment::edit', compact('adjustment'));
    }


    public function update(Request $request, Adjustment $adjustment)
{
    abort_if(Gate::denies('edit_adjustments'), 403);

    throw ValidationException::withMessages([
        'adjustment' => 'Adjustment yang sudah tercatat tidak dapat diedit. Buat adjustment koreksi baru.',
    ]);
}


    public function destroy(Adjustment $adjustment)
{
    abort_if(Gate::denies('delete_adjustments'), 403);

    throw ValidationException::withMessages([
        'adjustment' => 'Adjustment yang sudah tercatat tidak dapat dihapus agar riwayat stok tetap utuh.',
    ]);
}
}
