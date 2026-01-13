<?php

namespace App\Events;

use App\Models\GameRoom;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow; // 注意用 Now
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// 必须实现 ShouldBroadcastNow，保证不进队列，立即发送
class GameStateUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $roomId;
    public $type;
    public $payload;

    /**
     * @param int $roomId 房间ID
     * @param string $type 消息类型 (e.g., 'SIT_DOWN', 'DEAL_CARDS')
     * @param array $payload 具体数据 (e.g., 最新的 players 列表)
     */
    public function __construct($roomId, $type, $payload)
    {
        $this->roomId = $roomId;
        $this->type = $type;
        $this->payload = $payload;
    }

    // 定义广播频道：room.{id}
    public function broadcastOn(): array
    {
        // 使用 PresenceChannel (在线频道)，方便以后做"谁在线"的功能
        // 或者简单点先用 PrivateChannel
        return [
            new Channel('room.' . $this->roomId),
        ];
    }

    // 广播出去的数据别名
    public function broadcastAs()
    {
        return 'game.updated';
    }
}
