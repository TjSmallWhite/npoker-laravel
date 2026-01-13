<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameHandPlayer extends Model
{
    protected $fillable = [
        'game_hand_id', 'user_id',
        'hole_cards',
        'bet_amount', 'win_amount', 'profit',
        'result_status', 'hand_rank_name'
    ];

    protected $casts = [
        'hole_cards' => 'array', // 自动转数组
        'bet_amount' => 'decimal:2',
        'win_amount' => 'decimal:2',
        'profit' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hand()
    {
        return $this->belongsTo(GameHand::class, 'game_hand_id');
    }
}
