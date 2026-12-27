<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 親テーブル（users）を先に作り、その後に子テーブル（attendance_records等）を作る
        $this->call([
            UserSeeder::class,
            AttendanceSeeder::class,
        ]);
    }
}