<?php

namespace Modules\PurchasesReturn\Http\Controllers;

use Modules\PurchasesReturn\DataTables\PurchaseReturnPaymentsDataTable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\PurchasesReturn\Entities\PurchaseReturn;
use Modules\PurchasesReturn\Entities\PurchaseReturnPayment;
use App\Services\PaymentBalanceService;


class PurchaseReturnPaymentsController extends Controller
{

    public function index($purchase_return_id, PurchaseReturnPaymentsDataTable $dataTable) {
        abort_if(Gate::denies('access_purchase_return_payments'), 403);

        $purchase_return = PurchaseReturn::findOrFail($purchase_return_id);

        return $dataTable->render('purchasesreturn::payments.index', compact('purchase_return'));
    }


    public function create($purchase_return_id) {
        abort_if(Gate::denies('access_purchase_return_payments'), 403);

        $purchase_return = PurchaseReturn::findOrFail($purchase_return_id);

        return view('purchasesreturn::payments.create', compact('purchase_return'));
    }


    
public function store(Request $request, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_return_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'purchase_return_id' => ['required', 'exists:purchase_returns,id'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $service) {
        $transaction = PurchaseReturn::lockForUpdate()->findOrFail($data['purchase_return_id']);
        $service->create($transaction, 'purchaseReturnPayments', $data);
    });

    toast('Purchase Return Payment Created!', 'success');
    return redirect()->route('purchase-returns.index');
}

public function update(Request $request, PurchaseReturnPayment $purchaseReturnPayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_return_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $purchaseReturnPayment, $service) {
        $transaction = PurchaseReturn::lockForUpdate()->findOrFail($purchaseReturnPayment->purchase_return_id);
        $payment = $transaction->purchaseReturnPayments()->findOrFail($purchaseReturnPayment->id);
        $service->update($transaction, 'purchaseReturnPayments', $payment, $data);
    });

    toast('Purchase Return Payment Updated!', 'success');
    return redirect()->route('purchase-returns.index');
}

public function destroy(PurchaseReturnPayment $purchaseReturnPayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_purchase_return_payments'), 403);

    DB::transaction(function () use ($purchaseReturnPayment, $service) {
        $transaction = PurchaseReturn::lockForUpdate()->findOrFail($purchaseReturnPayment->purchase_return_id);
        $payment = $transaction->purchaseReturnPayments()->findOrFail($purchaseReturnPayment->id);
        $service->delete($transaction, 'purchaseReturnPayments', $payment);
    });

    toast('Purchase Return Payment Deleted!', 'success');
    return redirect()->route('purchase-returns.index');
}

}
