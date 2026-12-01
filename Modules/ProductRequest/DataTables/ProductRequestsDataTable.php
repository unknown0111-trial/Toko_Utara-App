<?php

namespace Modules\ProductRequest\DataTables;

use Modules\ProductRequest\Entities\ProductRequest;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ProductRequestsDataTable extends DataTable
{
    public function dataTable($query)
    {
        return datatables()
            ->eloquent($query)
            ->editColumn('request_date', function ($data) {
                return $data->request_date->format('d M Y');
            })
            ->addColumn('status', function ($data) {
                return view('productrequest::partials.status', compact('data'));
            })
            ->addColumn('action', function ($data) {
                return view('productrequest::partials.actions', compact('data'));
            })
            ->rawColumns(['status', 'action']);
    }

    public function query(ProductRequest $model)
    {
        return $model->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('product-requests-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom("<'row'<'col-md-3'l><'col-md-5 mb-2'B><'col-md-4'f>> .
                                        'tr' .
                                        <'row'<'col-md-5'i><'col-md-7 mt-2'p>>")
            ->orderBy(7, 'desc')
            ->buttons(
                Button::make('excel')
                    ->text('<i class="bi bi-file-earmark-excel-fill"></i> Excel'),
                Button::make('print')
                    ->text('<i class="bi bi-printer-fill"></i> Print'),
                Button::make('reset')
                    ->text('<i class="bi bi-x-circle"></i> Reset'),
                Button::make('reload')
                    ->text('<i class="bi bi-arrow-repeat"></i> Reload')
            );
    }

    protected function getColumns()
    {
        return [
            Column::make('request_date')
                ->title('Tanggal')
                ->className('text-center align-middle'),

            Column::make('reference')
                ->title('Referensi')
                ->className('text-center align-middle'),

            Column::make('requester_name')
                ->title('Pemohon')
                ->className('align-middle'),

            Column::make('requested_product_name')
                ->title('Produk Diminta')
                ->className('align-middle'),

            Column::make('requested_quantity')
                ->title('Jumlah')
                ->className('text-center align-middle'),

            Column::computed('status')
                ->title('Status')
                ->className('text-center align-middle'),

            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->className('text-center align-middle'),

            Column::make('created_at')
                ->visible(false),
        ];
    }

    protected function filename(): string
    {
        return 'ProductRequests_' . date('YmdHis');
    }
}
