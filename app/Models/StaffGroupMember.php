<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffGroupMember extends Model
{
    protected $fillable = ['cashier_id', 'invited_by', 'joined_at'];

    protected $casts = [
        'joined_at' => 'datetime',
    ];

    public function cashier()
    {
        return $this->belongsTo(Cashier::class);
    }

    public function inviter()
    {
        return $this->belongsTo(Admin::class, 'invited_by');
    }
}
