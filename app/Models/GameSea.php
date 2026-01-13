<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSeat extends Model
{
    protected $fillable = [
        'game_room_id', 'user_id',
        'seat_index', 'stack',
        'is_sitting_out'
    ];

    protected $casts = [
        'stack' => 'decimal:2',
        'is_sitting_out' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(GameRoom::class, 'game_room_id');
    }
}
