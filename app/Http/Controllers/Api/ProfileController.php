<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    // GET /api/history
    public function history(Request $request)
    {
        $user = $request->user();

        // 查询我在所有牌局里的记录，按时间倒序
        $history = $user->handRecords()
            ->with(['hand.room']) // 关联查询 Hand 和 Room 信息
            ->limit(20) // 只取最近 20 条
            ->get()
            ->map(function ($record) {
                return [
                    'id' => $record->hand->hand_uuid,
                    'date' => $record->created_at, // "2 hours ago"
                    'roomName' => $record->hand->room->name ?? 'Unknown Room',
                    'blinds' => '$' . ($record->hand->room->small_blind ?? 0) . '/$' . ($record->hand->room->big_blind ?? 0),
                    'handCards' => $record->hole_cards ?? [], // ["As", "Kh"]
                    'profit' => $record->profit,
                    'result' => $record->result_status, // WIN, LOSS, FOLD
                ];
            });

        return response()->json($history);
    }

    // GET /api/wallet/transactions
    public function transactions(Request $request)
    {
        $user = $request->user();

        $transactions = $user->transactions()
            ->limit(50)
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'type' => $tx->type, // DEPOSIT, GAME_PROFIT
                    'amount' => $tx->amount,
                    'date' => $tx->created_at->format('Y-m-d H:i'),
                    'status' => 'Success', // 简化的状态
                    'balance_after' => $tx->balance_after
                ];
            });

        return response()->json($transactions);
    }
}
