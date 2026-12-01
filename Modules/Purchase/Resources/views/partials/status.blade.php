@if ($data->status == 'Pending')
    <span class="badge badge-info">Pending</span>
@elseif ($data->status == 'Approved')
    <span class="badge badge-primary">Approved</span>
@elseif ($data->status == 'Completed')
    <span class="badge badge-success">Completed</span>
@elseif ($data->status == 'Cancelled')
    <span class="badge badge-danger">Cancelled</span>
@else
    <span class="badge badge-secondary">{{ $data->status }}</span>
@endif
