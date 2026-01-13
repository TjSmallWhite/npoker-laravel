<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameRoom;
use Illuminate\Http\Request;

class GameRoomController extends Controller
{
    // GET /api/rooms
    public function index()
    {
        // 返回所有活跃房间，按在线人数排序 (制造火爆感)
        $rooms = GameRoom::where('status', 'active')
            ->orderBy('current_players', 'desc')
            ->get()
            ->map(function ($room) {
                return [
                    'id' => (string)$room->id, // 前端 id 定义为 string
                    'name' => $room->name,
                    'type' => $room->type,
                    'blinds' => $room->small_blind . '/' . $room->big_blind, // 拼装 "5/10"
                    'minBuyIn' => $room->min_buy_in,
                    'maxPlayers' => $room->max_players,
                    'currentPlayers' => $room->current_players,
                    'isHot' => $room->current_players >= 5, // 简单的逻辑：大于5人算火爆
                ];
            });

        return response()->json($rooms);
    }

    // GET /api/rooms/{id}
    public function show($id)
    {
        // 获取房间详情，并带上当前坐在里面的玩家
        $room = GameRoom::with(['seats.user'])->findOrFail($id);

        return response()->json($room);
    }
}
