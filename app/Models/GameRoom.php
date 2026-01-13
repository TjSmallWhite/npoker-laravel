<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameRoom extends Model
{
    protected $fillable = [
        'name', 'type',
        'small_blind', 'big_blind',
        'min_buy_in', 'max_buy_in',
        'max_players', 'current_players',
        'status'
    ];

    // 房间里的座位
    public function seats()
    {
        return $this->hasMany(GameSeat::class);
    }

    // 房间里的历史牌局
    public function hands()
    {
        return $this->hasMany(GameHand::class);
    }
}
