<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutletStaff extends Model
{
    use HasFactory;

    protected $table = 'outlet_staff';

    protected $fillable = [
        'franchisee_id',
        'washer_id',
        'name',
        'phone',
        'email',
        'role_title',
        'salary',
        'joining_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'salary'       => 'float',
        'joining_date' => 'date:Y-m-d',
    ];

    public function franchisee()
    {
        return $this->belongsTo(Franchisee::class);
    }

    public function washer()
    {
        return $this->belongsTo(Washer::class);
    }
}
