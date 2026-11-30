<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;

class BookingSearch extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    public const UPDATED_AT = null;

    protected $fillable = ['business_id', 'service_id', 'staff_id', 'searched_date', 'slots_available', 'session_hash'];

    protected function casts(): array
    {
        return ['searched_date' => 'date', 'slots_available' => 'integer'];
    }
}
