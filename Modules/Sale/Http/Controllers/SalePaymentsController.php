<?php

namespace Modules\Sale\Http\Controllers;

use Modules\Sale\DataTables\SalePaymentsDataTable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Sale\Entities\Sale;
use Modules\Sale\Entities\SalePayment;
use App\Services\PaymentBalanceService;


class SalePaymentsController extends Controller
{

    public function index($sale_id, SalePaymentsDataTable $dataTable) {
        abort_if(Gate::denies('access_sale_payments'), 403);

        $sale = Sale::findOrFail($sale_id);

        return $dataTable->render('sale::payments.index', compact('sale'));
    }


    public function create($sale_id) {
        abort_if(Gate::denies('access_sale_payments'), 403);

        $sale = Sale::findOrFail($sale_id);

        return view('sale::payments.create', compact('sale'));
    }


    public function store(Request $request, PaymentBalanceService $service)
    {
        abort_if(Gate::denies('access_sale_payments'), 403);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'reference' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'sale_id' => ['required', 'exists:sales,id'],
            'payment_method' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $service) {
            $sale = Sale::lockForUpdate()->findOrFail($data['sale_id']);
            $service->create($sale, 'salePayments', $data);
        });

        toast('Sale Payment Created!', 'success');
        return redirect()->route('sales.index');
    }


    public function edit($sale_id, SalePayment $salePayment)
    {
        abort_if(Gate::denies('edit_sale_payments'), 403);

        $sale = Sale::findOrFail($sale_id);

        abort_if((int) $salePayment->sale_id !== (int) $sale->id, 404);

        return view('sale::payments.edit', compact('sale', 'salePayment'));
    }


    public function update(Request $request, SalePayment $salePayment, PaymentBalanceService $service)
    {
        abort_if(Gate::denies('edit_sale_payments'), 403);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'reference' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $salePayment, $service) {
            $sale = Sale::lockForUpdate()->findOrFail($salePayment->sale_id);
            $payment = $sale->salePayments()->findOrFail($salePayment->id);
            $service->update($sale, 'salePayments', $payment, $data);
        });

        toast('Sale Payment Updated!', 'success');
        return redirect()->route('sales.index');
    }


    public function destroy(SalePayment $salePayment, PaymentBalanceService $service)
    {
        abort_if(Gate::denies('delete_sale_payments'), 403);

        DB::transaction(function () use ($salePayment, $service) {
            $sale = Sale::lockForUpdate()->findOrFail($salePayment->sale_id);
            $payment = $sale->salePayments()->findOrFail($salePayment->id);
            $service->delete($sale, 'salePayments', $payment);
        });

        toast('Sale Payment Deleted!', 'success');
        return redirect()->route('sales.index');
    }

}