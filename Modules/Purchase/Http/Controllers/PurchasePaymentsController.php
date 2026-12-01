<?php

namespace Modules\Purchase\Http\Controllers;

use Modules\Purchase\DataTables\PurchasePaymentsDataTable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Purchase\Entities\Purchase;
use Modules\Purchase\Entities\PurchasePayment;
use App\Services\PaymentBalanceService;


class PurchasePaymentsController extends Controller
{

    public function index($purchase_id, PurchasePaymentsDataTable $dataTable) {
        abort_if(Gate::denies('access_purchase_payments'), 403);

        $purchase = Purchase::findOrFail($purchase_id);

        return $dataTable->render('purchase::payments.index', compact('purchase'));
    }


    public function create($purchase_id) {
        abort_if(Gate::denies('access_purchase_payments'), 403);

        $purchase = Purchase::findOrFail($purchase_id);

        return view('purchase::payments.create', compact('purchase'));
    }


    
public function store(Request $request, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'purchase_id' => ['required', 'exists:purchases,id'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $service) {
        $purchase = Purchase::lockForUpdate()->findOrFail($data['purchase_id']);
        $service->create($purchase, 'purchasePayments', $data);
    });

    toast('Purchase Payment Created!', 'success');
    return redirect()->route('purchases.index');
}

public function edit($purchase_id, PurchasePayment $purchasePayment)
{
    abort_if(Gate::denies('access_purchase_payments'), 403);

    $purchase = \Modules\Purchase\Entities\Purchase::findOrFail($purchase_id);

    abort_if((int) $purchasePayment->purchase_id !== (int) $purchase->id, 404);

    return view('purchase::payments.edit', compact('purchase', 'purchasePayment'));
}


public function update(Request $request, PurchasePayment $purchasePayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $purchasePayment, $service) {
        $purchase = Purchase::lockForUpdate()->findOrFail($purchasePayment->purchase_id);
        $payment = $purchase->purchasePayments()->findOrFail($purchasePayment->id);
        $service->update($purchase, 'purchasePayments', $payment, $data);
    });

    toast('Purchase Payment Updated!', 'success');
    return redirect()->route('purchases.index');
}

public function destroy(PurchasePayment $purchasePayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_payments'), 403);

    DB::transaction(function () use ($purchasePayment, $service) {
        $purchase = Purchase::lockForUpdate()->findOrFail($purchasePayment->purchase_id);
        $payment = $purchase->purchasePayments()->findOrFail($purchasePayment->id);
        $service->delete($purchase, 'purchasePayments', $payment);
    });

    toast('Purchase Payment Deleted!', 'success');
    return redirect()->route('purchases.index');
}

}
