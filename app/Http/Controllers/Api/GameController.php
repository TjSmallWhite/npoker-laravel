<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameRoom;
use App\Models\GameSeat;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    // GET /api/rooms/{id}/state
    // 获取房间的实时状态（前端进房间后第一时间调用这个）
    public function gameState($id)
    {
        $room = GameRoom::with(['seats.user'])->findOrFail($id);

        // 构造前端需要的 players 数组
        $players = $room->seats->map(function ($seat) {
            return [
                'id' => $seat->user->id,
                'name' => $seat->user->name,
                'avatar' => $seat->user->avatar,
                'chips' => $seat->stack, // 注意：桌上的钱叫 stack
                'position' => $seat->seat_index,
                'status' => $seat->is_sitting_out ? 'sitting_out' : 'active',
                // 下面这些状态暂时没法持久化，先给默认值，后面接 WebSocket 解决
                'cards' => null,
                'bet' => 0,
                'isDealer' => false,
            ];
        });

        return response()->json([
            'room' => $room,
            'players' => $players,
            // 以后这里要加 communityCards, pot 等
        ]);
    }

    // POST /api/rooms/{id}/sit
    // 买入坐下
    public function sit(Request $request, $id)
    {
        $request->validate([
            'seatIndex' => 'required|integer|min:0|max:8',
            'amount' => 'required|numeric|min:1',
        ]);

        $user = $request->user();
        $room = GameRoom::findOrFail($id);
        $amount = $request->amount;

        // 1. 检查钱够不够
        if ($user->chips < $amount) {
            return response()->json(['message' => 'Insufficient chips'], 400);
        }

        // 2. 检查买入限制
        if ($amount < $room->min_buy_in || $amount > $room->max_buy_in) {
            return response()->json(['message' => 'Invalid buy-in amount'], 400);
        }

        // 3. 检查座位是否有人
        $seatTaken = GameSeat::where('game_room_id', $id)
            ->where('seat_index', $request->seatIndex)
            ->exists();
        if ($seatTaken) {
            return response()->json(['message' => 'Seat already taken'], 400);
        }

        // 4. 检查我是否已经在房间里坐着了
        $alreadySeated = GameSeat::where('game_room_id', $id)
            ->where('user_id', $user->id)
            ->exists();
        if ($alreadySeated) {
            return response()->json(['message' => 'You are already seated'], 400);
        }

        // === 开启事务：扣钱 + 坐下 ===
        DB::transaction(function () use ($user, $room, $amount, $request) {
            // A. 扣除用户余额
            $user->decrement('chips', $amount);

            // B. 记录流水
            Transaction::create([
                'user_id' => $user->id,
                'reference_type' => GameSeat::class, // 关联到座位
                'reference_id' => 0, // 暂时填0，或者创建完 Seat 后回填
                'type' => 'GAME_BUY_IN',
                'amount' => -$amount,
                'balance_after' => $user->chips, // 此时已扣除
                'remark' => "Sit at Room {$room->id}, Seat {$request->seatIndex}"
            ]);

            // C. 创建座位记录
            GameSeat::create([
                'game_room_id' => $room->id,
                'user_id' => $user->id,
                'seat_index' => $request->seatIndex,
                'stack' => $amount,
                'is_sitting_out' => false,
            ]);

            // D. 更新房间人数
            $room->increment('current_players');
        });

        $updatedPlayers = $room->seats()->with('user')->get()->map(function ($seat) {
            return [
                'id' => $seat->user->id,
                'name' => $seat->user->name,
                'avatar' => $seat->user->avatar,
                'chips' => $seat->stack,
                'position' => $seat->seat_index,
                'status' => 'active',
            ];
        });

// 🚀 发射广播！告诉房间里所有人：有人坐下了，这是最新的座位表
        GameStateUpdated::dispatch($id, 'PLAYER_SIT', [
            'players' => $updatedPlayers
        ]);
        return response()->json(['message' => 'Sit down successful']);
    }
}
