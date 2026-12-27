<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 一般ユーザー1（PG14レポート検証用）
        User::create([
            'name' => '一般ユーザー1',
            'email' => 'user1@example.com',
            'email_verified_at' => now(),
            'password' => 'password', // Userモデルの$casts['password' => 'hashed']で自動ハッシュ化
            'role' => User::ROLE_USER,
        ]);

        // 2. 一般ユーザー2（修正申請サンプル用）
        User::create([
            'name' => '一般ユーザー2',
            'email' => 'user2@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
            'role' => User::ROLE_USER,
        ]);

        // 3. 管理者（PG07〜PG13 管理者画面検証用）
        User::create([
            'name' => '管理者ユーザー',
            'email' => 'user3@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);
    }
}
