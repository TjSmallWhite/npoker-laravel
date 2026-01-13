<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// 如果你用 Sanctum 做 API 认证

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'chips',
        'gems',
        'vip_level',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'chips' => 'decimal:2', // 自动转为数字，保留2位小数
        'gems' => 'decimal:2',
    ];

    // --- 关联关系 ---

    // 1. 我的所有资金流水
    public function transactions()
    {
        return $this->hasMany(Transaction::class)->orderBy('id', 'desc');
    }

    // 2. 我参与过的所有牌局详情
    public function handRecords()
    {
        return $this->hasMany(GameHandPlayer::class)->orderBy('id', 'desc');
    }

    // 3. 我当前坐的座位 (一个人同一时间只能坐一个位置)
    public function currentSeat()
    {
        return $this->hasOne(GameSeat::class);
    }
}
