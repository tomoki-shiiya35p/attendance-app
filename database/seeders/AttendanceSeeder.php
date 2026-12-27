<?php

namespace Database\Seeders;

use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::where('email', 'user1@example.com')->firstOrFail();
        $user2 = User::where('email', 'user2@example.com')->firstOrFail();
        $user3 = User::where('email', 'user3@example.com')->firstOrFail();

        $today = Carbon::today();

        // 1. user1：過去5ヶ月(各15日) + 当月(17日) = 計92日分
        //    レポート予測値：総労働744時間・総残業10時間・平均8時間5分・遅刻2回・早退1回・長時間労働1日
        for ($m = 5; $m >= 1; $m--) {
            $monthStart = $today->copy()->subMonthsNoOverflow($m)->startOfMonth();
            $weekdays = $this->getWeekdaysInMonth($monthStart, 15);

            foreach ($weekdays as $date) {
                $this->createRecordWithFixedBreak($user1->id, $date, '09:00:00', '18:00:00');
            }
        }

        $currentMonthDates = $this->getDatesForCurrentMonth($today, 17);

        $patterns = array_merge(
            array_fill(0, 10, ['09:00:00', '18:00:00', null, false]),
            array_fill(0, 3,  ['09:00:00', '20:00:00', '残業対応のため', false]),
            array_fill(0, 2,  ['09:30:00', '18:00:00', '電車遅延のため', false]),
            array_fill(0, 1,  ['09:00:00', '17:00:00', '体調不良のため', false]),
            array_fill(0, 1,  ['08:00:00', '22:00:00', 'リリース作業対応', true])
        );

        foreach ($currentMonthDates as $index => $date) {
            [$in, $out, $comment, $hasExtraBreak] = $patterns[$index];
            $record = $this->createRecordWithFixedBreak($user1->id, $date, $in, $out, $comment);

            if ($hasExtraBreak) {
                BreakTime::create([
                    'attendance_record_id' => $record->id,
                    'break_start' => '18:00:00',
                    'break_end' => '19:00:00',
                ]);
            }
        }

        // 2. user2：直近3ヶ月(各10日) + 修正申請サンプル2件
        $user2Records = [];
        for ($m = 2; $m >= 0; $m--) {
            $targetMonth = $today->copy()->subMonthsNoOverflow($m)->startOfMonth();
            $limitDate = ($m === 0) ? $today->copy()->subDay() : null;
            $dates = $this->getWeekdaysInMonth($targetMonth, 10, $limitDate);

            foreach ($dates as $date) {
                $user2Records[] = $this->createRecordWithFixedBreak(
                    $user2->id,
                    $date,
                    '09:00:00',
                    '18:00:00'
                );
            }
        }

        // user2 の勤怠に対する修正申請サンプル（承認待ち1件・承認済み1件）
        if (count($user2Records) >= 2) {
            $pendingTarget = $user2Records[count($user2Records) - 1];
            AttendanceCorrectRequest::create([
                'attendance_record_id' => $pendingTarget->id,
                'user_id' => $user2->id,
                'requested_clock_in' => '09:00:00',
                'requested_clock_out' => '19:30:00',
                'requested_breaks' => [
                    ['break_start' => '12:00', 'break_end' => '13:00'],
                    ['break_start' => '17:30', 'break_end' => '17:45'],
                ],
                'reason' => '顧客対応により退勤および休憩時間の打刻漏れがあったため修正申請します。',
                'status' => AttendanceCorrectRequest::STATUS_PENDING,
            ]);

            $approvedTarget = $user2Records[count($user2Records) - 2];
            $approvedTarget->update([
                'clock_out' => '19:00:00',
                'comment' => '定例会議延長のため（承認済み）',
            ]);
            AttendanceCorrectRequest::create([
                'attendance_record_id' => $approvedTarget->id,
                'user_id' => $user2->id,
                'requested_clock_in' => '09:00:00',
                'requested_clock_out' => '19:00:00',
                'requested_breaks' => [
                    ['break_start' => '12:00', 'break_end' => '13:00'],
                ],
                'reason' => '定例会議延長のため',
                'status' => AttendanceCorrectRequest::STATUS_APPROVED,
            ]);
        }

        // 3. user3（管理者）：直近2ヶ月(各10日)
        for ($m = 1; $m >= 0; $m--) {
            $targetMonth = $today->copy()->subMonthsNoOverflow($m)->startOfMonth();
            $limitDate = ($m === 0) ? $today->copy()->subDay() : null;
            $dates = $this->getWeekdaysInMonth($targetMonth, 10, $limitDate);

            foreach ($dates as $date) {
                $this->createRecordWithFixedBreak($user3->id, $date, '08:45:00', '18:15:00');
            }
        }
    }

    private function createRecordWithFixedBreak(
        int $userId,
        Carbon $date,
        string $clockIn,
        string $clockOut,
        ?string $comment = null
    ): AttendanceRecord {
        $record = AttendanceRecord::create([
            'user_id' => $userId,
            'date' => $date->toDateString(),
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'status' => AttendanceRecord::STATUS_FINISHED,
            'comment' => $comment,
        ]);

        BreakTime::create([
            'attendance_record_id' => $record->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        return $record;
    }

    private function getWeekdaysInMonth(Carbon $monthStart, int $count, ?Carbon $maxDate = null): array
    {
        $dates = [];
        $cursor = $monthStart->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        if ($maxDate && $maxDate->lt($monthEnd)) {
            $monthEnd = $maxDate->copy();
        }

        while ($cursor->lte($monthEnd) && count($dates) < $count) {
            if ($cursor->isWeekday()) {
                $dates[] = $cursor->copy();
            }
            $cursor->addDay();
        }

        return $dates;
    }

    private function getDatesForCurrentMonth(Carbon $today, int $needed): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $yesterday = $today->copy()->subDay();

        // 1. 昨日までの平日を優先取得
        $dates = $yesterday->gte($monthStart)
            ? $this->getWeekdaysInMonth($monthStart, $needed, $yesterday)
            : [];

        $used = array_map(fn (Carbon $d) => $d->toDateString(), $dates);

        // 2. 足りない場合は当月の残り平日（今日以外）を追加
        $cursor = $monthStart->copy();
        while (count($dates) < $needed && $cursor->lte($monthEnd)) {
            $str = $cursor->toDateString();
            if ($cursor->isWeekday() && !$cursor->isSameDay($today) && !in_array($str, $used, true)) {
                $dates[] = $cursor->copy();
                $used[] = $str;
            }
            $cursor->addDay();
        }

        // 3. それでも足りない場合は当月の土日（今日以外）で補完
        $cursor = $monthStart->copy();
        while (count($dates) < $needed && $cursor->lte($monthEnd)) {
            $str = $cursor->toDateString();
            if (!$cursor->isSameDay($today) && !in_array($str, $used, true)) {
                $dates[] = $cursor->copy();
                $used[] = $str;
            }
            $cursor->addDay();
        }

        usort($dates, fn (Carbon $a, Carbon $b) => $a->timestamp <=> $b->timestamp);

        return $dates;
    }
}