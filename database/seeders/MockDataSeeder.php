<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Illuminate\Support\Str;

class MockDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 清空旧数据 (顺序很重要，先删子表)
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('transactions')->truncate();
        DB::table('game_hand_players')->truncate();
        DB::table('game_hands')->truncate();
        DB::table('game_rooms')->truncate();
        DB::table('users')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. 创建"你自己" (Hero User)
        $heroId = DB::table('users')->insertGetId([
            'name' => 'PokerKing_99',
            'email' => 'test@example.com', // 你的登录账号
            'password' => Hash::make('password'), // 你的登录密码
            'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Felix', // 随机头像
            'chips' => 25800.00,
            'gems' => 120,
            'vip_level' => 3,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $this->command->info("User created! Email: test@example.com / Password: password");

        // 3. 创建几个机器人 (Bots)
        $botIds = [];
        $botNames = ['Tom Dwan', 'Phil Ivey', 'Daniel Negreanu', 'Durrrr'];
        foreach ($botNames as $name) {
            $botIds[] = DB::table('users')->insertGetId([
                'name' => $name,
                'email' => Str::slug($name) . '@bot.com',
                'password' => Hash::make('password'),
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $name,
                'chips' => rand(50000, 200000),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }

        // 4. 创建房间 (Rooms)
        $roomNoviceId = DB::table('game_rooms')->insertGetId([
            'name' => 'Novice Room',
            'type' => 'NLHE',
            'small_blind' => 1.00,
            'big_blind' => 2.00,
            'min_buy_in' => 100.00,
            'max_buy_in' => 400.00,
            'max_players' => 9,
            'current_players' => 8,
            'status' => 'active',
            'created_at' => Carbon::now(),
        ]);

        $roomRegularId = DB::table('game_rooms')->insertGetId([
            'name' => 'Regular Table',
            'type' => 'NLHE',
            'small_blind' => 5.00,
            'big_blind' => 10.00,
            'min_buy_in' => 500.00,
            'max_buy_in' => 2000.00,
            'max_players' => 9,
            'current_players' => 5,
            'status' => 'active',
            'created_at' => Carbon::now(),
        ]);

        DB::table('game_rooms')->insert([
            'name' => 'High Rollers',
            'type' => 'NLHE',
            'small_blind' => 50.00,
            'big_blind' => 100.00,
            'min_buy_in' => 5000.00,
            'max_buy_in' => 20000.00,
            'max_players' => 6,
            'current_players' => 2,
            'status' => 'active',
            'created_at' => Carbon::now(),
        ]);

        // 5. 生成战绩 (Game History) - 对应前端 History Page
        // 场景 A: 刚才赢了一把大的 (High Rollers)
        $handId1 = DB::table('game_hands')->insertGetId([
            'game_room_id' => $roomRegularId,
            'hand_uuid' => 'H-88293',
            'community_cards' => json_encode(['As', 'Kh', 'Td', '2c', '5s']),
            'total_pot' => 5600.00,
            'rake' => 50.00,
            'winner_ids' => json_encode([$heroId]), // 我赢了
            'started_at' => Carbon::now()->subMinutes(5),
            'ended_at' => Carbon::now()->subMinutes(2),
        ]);

        // 记录我在这一把的表现
        DB::table('game_hand_players')->insert([
            'game_hand_id' => $handId1,
            'user_id' => $heroId,
            'hole_cards' => json_encode(['Ah', 'Ac']), // AA
            'bet_amount' => 2000.00,
            'win_amount' => 5600.00,
            'profit' => 3600.00, // 净赚
            'result_status' => 'WIN',
            'hand_rank_name' => 'Three of a Kind',
        ]);

        // 场景 B: 输了一把
        $handId2 = DB::table('game_hands')->insertGetId([
            'game_room_id' => $roomNoviceId,
            'hand_uuid' => 'H-88292',
            'community_cards' => json_encode(['7h', '8h', '9h', 'Ks', 'Qd']),
            'total_pot' => 800.00,
            'rake' => 5.00,
            'winner_ids' => json_encode([$botIds[0]]), // 机器人赢了
            'started_at' => Carbon::now()->subMinutes(20),
            'ended_at' => Carbon::now()->subMinutes(18),
        ]);

        DB::table('game_hand_players')->insert([
            'game_hand_id' => $handId2,
            'user_id' => $heroId,
            'hole_cards' => json_encode(['Ah', 'Jh']), // 同花听牌没到
            'bet_amount' => 200.00,
            'win_amount' => 0.00,
            'profit' => -200.00,
            'result_status' => 'LOSS',
            'hand_rank_name' => 'High Card',
        ]);

        // 6. 生成钱包流水 (Transactions) - 对应前端 Wallet Page
        DB::table('transactions')->insert([
            [
                'user_id' => $heroId,
                'reference_type' => 'manual', // 模拟
                'reference_id' => 0,
                'type' => 'DEPOSIT',
                'amount' => 5000.00,
                'balance_after' => 5000.00,
                'remark' => 'Initial Deposit',
                'created_at' => Carbon::now()->subDays(2),
            ],
            [
                'user_id' => $heroId,
                'reference_type' => 'game_hand',
                'reference_id' => $handId1,
                'type' => 'GAME_PROFIT',
                'amount' => 3600.00,
                'balance_after' => 8600.00, // 假设计算逻辑
                'remark' => 'Hand #88293 Win',
                'created_at' => Carbon::now()->subMinutes(2),
            ]
        ]);

        $this->command->info("Mock Data Seeded Successfully!");
    }
}
