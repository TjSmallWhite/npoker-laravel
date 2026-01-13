<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'reference_type', 'reference_id',
        'type',
        'amount', 'balance_after',
        'remark'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 获取关联对象 (可能是 GameHand，也可能是 Order)
    public function reference()
    {
        return $this->morphTo();
    }
}
