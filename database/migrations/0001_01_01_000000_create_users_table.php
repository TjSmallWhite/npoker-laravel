<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 关键步骤：先禁用外键检查，防止因顺序问题或残留数据导致的报错
        Schema::disableForeignKeyConstraints();

        // ==========================================
        // 0. 先创建 Users 表 (必须在最前面！)
        // ==========================================
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar')->nullable();

            // 游戏核心字段
            $table->decimal('chips', 16, 2)->default(0); // 筹码
            $table->decimal('gems', 16, 2)->default(0);  // 钻石
            $table->unsignedInteger('vip_level')->default(0);

            $table->rememberToken();
            $table->timestamps();
        });

        // ==========================================
        // 1. 创建密码重置表 & Sessions
        // ==========================================
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // ==========================================
        // 2. 房间表
        // ==========================================
        Schema::create('game_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('NLHE');

            $table->decimal('small_blind', 10, 2);
            $table->decimal('big_blind', 10, 2);
            $table->decimal('min_buy_in', 10, 2);
            $table->decimal('max_buy_in', 10, 2);

            $table->unsignedTinyInteger('max_players')->default(9);
            $table->integer('current_players')->default(0);
            $table->string('status')->default('active');

            $table->timestamps();
        });

        // ==========================================
        // 3. 牌局记录表 (引用 game_rooms)
        // ==========================================
        Schema::create('game_hands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained('game_rooms')->index(); // 显式指定表名
            $table->string('hand_uuid')->unique();

            $table->json('community_cards')->nullable();
            $table->decimal('total_pot', 12, 2)->default(0);
            $table->decimal('rake', 10, 2)->default(0);
            $table->json('action_log')->nullable();
            $table->json('winner_ids')->nullable();

            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
        });

        // ==========================================
        // 4. 玩家战绩详情表 (引用 users, game_hands)
        // ==========================================
        Schema::create('game_hand_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_hand_id')->constrained('game_hands')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users'); // 显式指定表名

            $table->json('hole_cards')->nullable();
            $table->decimal('bet_amount', 12, 2)->default(0);
            $table->decimal('win_amount', 12, 2)->default(0);
            $table->decimal('profit', 12, 2)->default(0);
            $table->string('result_status', 20);
            $table->string('hand_rank_name')->nullable();

            $table->index(['user_id', 'id']);
        });

        // ==========================================
        // 5. 资金流水表 (引用 users)
        // ==========================================
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            // 修复点：去掉了 ->index()，因为 constrained() 已经会自动创建外键索引
            $table->foreignId('user_id')->constrained('users');

            $table->nullableMorphs('reference');
            $table->string('type', 30)->index();
            $table->decimal('amount', 16, 2);
            $table->decimal('balance_after', 16, 2);
            $table->string('remark')->nullable();
            $table->timestamps();
        });

        // ==========================================
        // 6. 当前座位表 (引用 users, game_rooms)
        // ==========================================
        Schema::create('game_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained('game_rooms');
            $table->foreignId('user_id')->constrained('users');

            $table->unsignedTinyInteger('seat_index');
            $table->decimal('stack', 12, 2);
            $table->boolean('is_sitting_out')->default(false);

            $table->timestamps();

            $table->unique(['game_room_id', 'seat_index']);
            $table->unique(['user_id']);
        });

        // 重新启用外键检查
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('game_seats');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('game_hand_players');
        Schema::dropIfExists('game_hands');
        Schema::dropIfExists('game_rooms');

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        Schema::enableForeignKeyConstraints();
    }
};
