<div class="btn-group dropleft">
    <button type="button" class="btn btn-ghost-primary dropdown rounded" data-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-three-dots-vertical"></i>
    </button>
    <div class="dropdown-menu">
        @can('access_purchase_payments')
            <a href="{{ route('purchase-payments.index', $data->id) }}" class="dropdown-item">
                <i class="bi bi-cash-coin mr-2 text-warning" style="line-height: 1;"></i> Show Payments
            </a>
        @endcan
        @can('access_purchase_payments')
            @if($data->due_amount > 0 && in_array($data->status, ['Approved', 'Completed'], true))
                <a href="{{ route('purchase-payments.create', $data->id) }}" class="dropdown-item">
                    <i class="bi bi-plus-circle-dotted mr-2 text-success" style="line-height: 1;"></i> Add Payment
                </a>
            @endif
        @endcan
        @can('edit_purchases')
            @if($data->status === 'Pending')
                <a href="{{ route('purchases.edit', $data->id) }}" class="dropdown-item">
                    <i class="bi bi-pencil mr-2 text-primary" style="line-height: 1;"></i> Edit
                </a>
            @endif
        @endcan
        @can('show_purchases')
            <a href="{{ route('purchases.show', $data->id) }}" class="dropdown-item">
                <i class="bi bi-eye mr-2 text-info" style="line-height: 1;"></i> Details
            </a>
        @endcan
        @can('approve_purchases')
            @if($data->status === 'Pending')
                <button class="dropdown-item" onclick="
                    event.preventDefault();
                    if (confirm('Setujui pembelian ini?')) {
                        document.getElementById('approve{{ $data->id }}').submit();
                    }">
                    <i class="bi bi-check2-circle mr-2 text-success" style="line-height: 1;"></i> Approve
                    <form id="approve{{ $data->id }}" class="d-none" action="{{ route('purchases.approve', $data->id) }}" method="POST">
                        @csrf
                    </form>
                </button>
            @endif
        @endcan
        @can('complete_purchases')
            @if($data->status === 'Approved')
                <button class="dropdown-item" onclick="
                    event.preventDefault();
                    if (confirm('Konfirmasi barang dan faktur sudah diterima? Stok akan bertambah.')) {
                        document.getElementById('complete{{ $data->id }}').submit();
                    }">
                    <i class="bi bi-box-seam mr-2 text-success" style="line-height: 1;"></i> Terima Barang
                    <form id="complete{{ $data->id }}" class="d-none" action="{{ route('purchases.complete', $data->id) }}" method="POST">
                        @csrf
                    </form>
                </button>
            @endif
        @endcan
        @can('void_purchases')
            @if($data->status !== 'Cancelled')
                <button class="dropdown-item" onclick="
                    event.preventDefault();
                    var reason = prompt('Alasan pembatalan (wajib, minimal 5 karakter):');
                    if (reason !== null) {
                        if (reason.trim().length >= 5) {
                            var f = document.getElementById('void{{ $data->id }}');
                            f.querySelector('[name=cancel_reason]').value = reason.trim();
                            f.submit();
                        } else {
                            alert('Alasan minimal 5 karakter.');
                        }
                    }">
                    <i class="bi bi-x-octagon mr-2 text-danger" style="line-height: 1;"></i> Void
                    <form id="void{{ $data->id }}" class="d-none" action="{{ route('purchases.void', $data->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="cancel_reason">
                    </form>
                </button>
            @endif
        @endcan
        @can('delete_purchases')
            @if($data->status === 'Pending')
                <button id="delete" class="dropdown-item" onclick="
                    event.preventDefault();
                    if (confirm('Are you sure? It will delete the data permanently!')) {
                    document.getElementById('destroy{{ $data->id }}').submit()
                    }">
                    <i class="bi bi-trash mr-2 text-danger" style="line-height: 1;"></i> Delete
                    <form id="destroy{{ $data->id }}" class="d-none" action="{{ route('purchases.destroy', $data->id) }}" method="POST">
                        @csrf
                        @method('delete')
                    </form>
                </button>
            @endif
        @endcan
    </div>
</div>
