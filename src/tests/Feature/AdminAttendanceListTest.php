<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Stringable;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    public function minutesFormatConvert($mins)
    {
        if ($mins === null) return null;

        $hours = floor($mins / 60);
        $minutes = $mins % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }

    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_スタッフ一覧表示確認()
    {
        // Arrange
        $users = User::factory(2)->create();
        $this->loginAsAdmin();

        // Act
        $response = $this->get('admin/staff/list');

        // Assert
        foreach ($users as $user) {
            $response->assertSee($user->family_name)
                ->assertSee($user->given_name)
                ->assertSee($user->email);
        }
    }

    public function test_勤怠情報一覧表示()
    {
        // Arrange
        $now = now();
        $user = User::factory()->create();
        $this->loginAsAdmin();

        $attendanceData = [
            [
                'attendance' => [
                    'user_id' => $user->id,
                    'date' => $now->copy()->subDay(1)->format('Y-m-d'),
                    'status' => Attendance::OFF_DUTY[0],
                    'start_time' => '09:00',
                    'end_time' => '18:00',
                ],
                'break' => [
                    'start_time' => '13:20',
                    'end_time' => '14:50',
                ],
            ],
            [
                'attendance' => [
                    'user_id' => $user->id,
                    'date' => $now->copy()->subDay(2)->format('Y-m-d'),
                    'status' => Attendance::OFF_DUTY[0],
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                ],
                'break' => [
                    'start_time' => '12:00',
                    'end_time' => '13:00',
                ],
            ],
            [
                'attendance' => [
                    'user_id' => $user->id,
                    'date' => $now->copy()->subDay(3)->format('Y-m-d'),
                    'status' => Attendance::OFF_DUTY[0],
                    'start_time' => '07:00',
                    'end_time' => '16:00',
                ],
                'break' => [
                    'start_time' => '11:00',
                    'end_time' => '12:00',
                ],
            ]
        ];

        foreach ($attendanceData as $data) {
            $attendance = Attendance::create($data['attendance']);
            $data['break']['attendance_id'] = $attendance->id;
            BreakTime::create($data['break']);
        }

        // Act
        $response = $this->get(sprintf('admin/attendance/staff/%s/%s/%s',
            $now->format('Y'),
            $now->format('m'),
            $user->id,
        ));

        // Assert
        $response->assertOk();

        foreach ($attendanceData as $data) {
            $startTime = Carbon::parse($data['attendance']['start_time']);
            $endTime = Carbon::parse($data['attendance']['end_time']);
            $breakStartTime = Carbon::parse($data['break']['start_time']);
            $breakEndTime = Carbon::parse($data['break']['end_time']);

            $diffBreakTimeInMinutes = $breakStartTime->diffInMinutes($breakEndTime);
            $diffWorkTimeInMinutes = $startTime->diffInMinutes($endTime);
            $totalWorkTimeInMinutes = $diffWorkTimeInMinutes - $diffBreakTimeInMinutes;

            $breakTime = $this->minutesFormatConvert($diffBreakTimeInMinutes);
            $totalWorkTime = $this->minutesFormatConvert($totalWorkTimeInMinutes);

            $response->assertSeeInOrder([
                Carbon::parse($data['attendance']['date'])->isoFormat('MM月DD日(ddd)'),
                $data['attendance']['start_time'],
                $data['attendance']['end_time'],
                $breakTime,
                $totalWorkTime
            ]);
        }
    }

    public function test_前月のリンク存在確認()
    {
        // Arrange
        $now = now();
        $user = $this->login();
        $this->loginAsAdmin();

        // Act
        $response = $this->get(sprintf('admin/attendance/staff/%s/%s/%s',
            $now->format('Y'),
            $now->format('m'),
            $user->id,
        ));

        $link = sprintf('admin/attendance/staff/%s/%s/%s',
                $now->copy()->subMonth()->format('Y'),
                $now->copy()->subMonth()->format('m'),
                $user->id,
            );

        // Assert
        $response->assertOk()
            ->assertSee($link);

        $this->get($link)
            ->assertOk();
    }

    public function test_翌月のリンク存在確認()
    {
        // Arrange
        $now = now();
        $user = $this->login();
        $this->loginAsAdmin();

        // Act
        $response = $this->get(sprintf('admin/attendance/staff/%s/%s/%s',
            $now->copy()->subMonth()->format('Y'),
            $now->copy()->subMonth()->format('m'),
            $user->id,
        ));

        $link = sprintf('admin/attendance/staff/%s/%s/%s',
                $now->format('Y'),
                $now->format('m'),
                $user->id,
            );

        // Assert
        $response->assertOk()
            ->assertSee($link);

        $this->get($link)
            ->assertOk();
    }

    public function test_詳細表示リンク存在確認()
    {
        // Arrange
        $user = $this->login();
        $now = now();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => $now->copy()->subDay()->format('Y-m-d'),
            'status' => Attendance::OFF_DUTY[0],
            'start_time' => '09:00',
            'end_time' => '18:00',
        ]);

        // Act
        $response = $this->get(sprintf('attendance/list/%s/%s',
            $now->format('Y'),
            $now->format('m'),
        ));

        // Assert
        $response->assertOk()
            ->assertSee('attendance/'.$attendance->id);
    }

    public function test_管理者勤怠詳細画面表示確認（スタッフ別勤怠一覧（管理者）から）()
    {
        // Arrange
        $now = now();
        $user = User::factory()->create();
        $this->loginAsAdmin();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => $now->copy()->subDay(1)->format('Y-m-d'),
            'status' => Attendance::OFF_DUTY[0],
            'start_time' => '09:00',
            'end_time' => '18:00',
        ]);

        $breakTime = BreakTime::create([
            'attendance_id' => $attendance->id,
            'start_time' => '13:20',
            'end_time' => '14:50',
        ]);

        // Act
        $response = $this->get(sprintf('admin/attendance/staff/%s/%s/%s',
                $now->format('Y'),
                $now->format('m'),
                $user->id,
            ));

        $link = 'admin/attendance/'.$attendance->id;

        // Assert
        $response->assertOk()
            ->assertSee($link);

        $this->get($link)->assertSeeInOrder([
                $user->family_name,
                $user->given_name,
                $attendance->start_time,
                $attendance->end_time,
                $breakTime->start_time,
                $breakTime->end_time,
            ]);
    }
}
