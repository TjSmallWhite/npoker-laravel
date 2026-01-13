<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameHand extends Model
{
    protected $fillable = [
        'game_room_id', 'hand_uuid',
        'community_cards',
        'total_pot', 'rake',
        'action_log', 'winner_ids',
        'started_at', 'ended_at'
    ];

    protected $casts = [
        'community_cards' => 'array', // 自动 JSON 转 Array
        'action_log' => 'array',
        'winner_ids' => 'array',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'total_pot' => 'decimal:2',
    ];

    // 这一手牌属于哪个房间
    public function room()
    {
        return $this->belongsTo(GameRoom::class, 'game_room_id');
    }

    // 这一手牌有哪些玩家参与
    public function players()
    {
        return $this->hasMany(GameHandPlayer::class);
    }
}
