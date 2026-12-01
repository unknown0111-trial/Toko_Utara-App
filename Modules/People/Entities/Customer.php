<?php

namespace Modules\People\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{

    use HasFactory;

    public const WALK_IN_NAME = 'Pelanggan Umum';

    protected $guarded = [];

    protected static function newFactory() {
        return \Modules\People\Database\factories\CustomerFactory::new();
    }

    public function isWalkIn(): bool
    {
        return $this->customer_name === self::WALK_IN_NAME;
    }

}