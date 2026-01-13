<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});


Broadcast::channel('room.{roomId}', function ($user, $roomId) {
    // 这里写权限逻辑。比如：用户必须在数据库的 game_seats 表里？
    // 为了演示，先直接返回 true，允许任何登录用户监听
    return true;
});
