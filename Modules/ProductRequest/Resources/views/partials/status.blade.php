@if ($data->status == 'Pending')
    <span class="badge badge-warning">Pending</span>
@elseif ($data->status == 'Approved')
    <span class="badge badge-info">Approved</span>
@elseif ($data->status == 'Rejected')
    <span class="badge badge-danger">Rejected</span>
@elseif ($data->status == 'Fulfilled')
    <span class="badge badge-success">Fulfilled</span>
@else
    <span class="badge badge-secondary">{{ $data->status }}</span>
@endif
