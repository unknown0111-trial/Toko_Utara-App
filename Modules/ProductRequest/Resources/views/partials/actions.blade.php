@can('show_product_requests')
    <a href="{{ route('product-requests.show', $data->id) }}" class="btn btn-primary btn-sm">
        <i class="bi bi-eye"></i>
    </a>
@endcan
