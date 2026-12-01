<?php

namespace Modules\ProductRequest\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;

class ProductRequest extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';
    public const STATUS_FULFILLED = 'Fulfilled';

    protected $table = 'product_requests';

    // Kolom status, reference, dan audit (recorded/reviewed/fulfilled) sengaja
    // tidak ada di sini: hanya diisi lewat forceFill() di controller.
    protected $fillable = [
        'request_date',
        'requester_name',
        'requester_contact',
        'category_id',
        'product_id',
        'requested_product_name',
        'requested_variant',
        'requested_quantity',
        'notes',
    ];

    protected $casts = [
        'request_date' => 'date',
        'reviewed_at' => 'datetime',
        'fulfilled_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function fulfiller()
    {
        return $this->belongsTo(User::class, 'fulfilled_by');
    }
}
