<?php

namespace Modules\SalesReturn\Http\Controllers;

use Modules\SalesReturn\DataTables\SaleReturnPaymentsDataTable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\SalesReturn\Entities\SaleReturn;
use Modules\SalesReturn\Entities\SaleReturnPayment;
use App\Services\PaymentBalanceService;


class SaleReturnPaymentsController extends Controller
{

    public function index($sale_return_id, SaleReturnPaymentsDataTable $dataTable) {
        abort_if(Gate::denies('access_sale_return_payments'), 403);

        $sale_return = SaleReturn::findOrFail($sale_return_id);

        return $dataTable->render('salesreturn::payments.index', compact('sale_return'));
    }


    public function create($sale_return_id) {
        abort_if(Gate::denies('access_sale_return_payments'), 403);

        $sale_return = SaleReturn::findOrFail($sale_return_id);

        return view('salesreturn::payments.create', compact('sale_return'));
    }


    
public function store(Request $request, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_sale_return_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'sale_return_id' => ['required', 'exists:sale_returns,id'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $service) {
        $transaction = SaleReturn::lockForUpdate()->findOrFail($data['sale_return_id']);
        $service->create($transaction, 'saleReturnPayments', $data);
    });

    toast('Sale Return Payment Created!', 'success');
    return redirect()->route('sale-returns.index');
}

public function update(Request $request, SaleReturnPayment $saleReturnPayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_sale_return_payments'), 403);

    $data = $request->validate([
        'date' => ['required', 'date'],
        'reference' => ['required', 'string', 'max:255'],
        'amount' => ['required', 'numeric', 'gt:0'],
        'note' => ['nullable', 'string', 'max:1000'],
        'payment_method' => ['required', 'string', 'max:255'],
    ]);

    DB::transaction(function () use ($data, $saleReturnPayment, $service) {
        $transaction = SaleReturn::lockForUpdate()->findOrFail($saleReturnPayment->sale_return_id);
        $payment = $transaction->saleReturnPayments()->findOrFail($saleReturnPayment->id);
        $service->update($transaction, 'saleReturnPayments', $payment, $data);
    });

    toast('Sale Return Payment Updated!', 'success');
    return redirect()->route('sale-returns.index');
}

public function destroy(SaleReturnPayment $saleReturnPayment, PaymentBalanceService $service)
{
    abort_if(Gate::denies('access_sale_return_payments'), 403);

    DB::transaction(function () use ($saleReturnPayment, $service) {
        $transaction = SaleReturn::lockForUpdate()->findOrFail($saleReturnPayment->sale_return_id);
        $payment = $transaction->saleReturnPayments()->findOrFail($saleReturnPayment->id);
        $service->delete($transaction, 'saleReturnPayments', $payment);
    });

    toast('Sale Return Payment Deleted!', 'success');
    return redirect()->route('sale-returns.index');
}

}
