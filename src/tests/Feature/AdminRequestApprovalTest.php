<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\StampCorrectionRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Stringable;
use Tests\TestCase;

class AdminRequestApprovalTest extends TestCase
{
    private array $attendanceData;
    private array $requestData;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();
        $this->attendanceData = [
            [
                'attendance' => [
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
        ];

        $this->requestData = [
            [
                'start_time' => '10:00',
                'end_time' => '17:00',
                'break_start_time' => ['13:00'],
                'break_end_time' => ['14:00'],
                'remarks' => '申請理由その1です',
            ],
            [
                'start_time' => '11:00',
                'end_time' => '21:00',
                'break_start_time' => ['15:00'],
                'break_end_time' => ['17:00'],
                'remarks' => '申請理由その2です',
            ],
        ];
    }

    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_承認待ち申請の表示()
    {
        // Arrange
        $now = now();
        $users = User::factory(2)->create();

        // ユーザでログインし勤怠データと申請データを作成

        foreach($users as $index => $user) {
            // ユーザログイン
            $this->login($user);

            // 勤怠データ作成
            $this->attendanceData[$index]['attendance']['user_id'] = $user->id;
            $attendance = Attendance::create($this->attendanceData[$index]['attendance']);

            $this->attendanceData[$index]['break']['attendance_id'] = $attendance->id;
            BreakTime::create($this->attendanceData[$index]['break']);

            // 申請データ作成
            $this->post('stamp_correction_request/'.$attendance->id, $this->requestData[$index]);

            // ユーザログアウト
            $this->post('logout');
        }

        // 管理者でログイン
        $this->loginAsAdmin();

        // Act+Assert
        foreach ($users as $user) {
            $this->get('admin/stamp_correction_request/list')
                ->assertOk()
                ->assertSeeInOrder([
                    '<div id="first-tab" class="tab first-tab">',
                    $user->family_name,
                    $user->given_name,
                    '<div id="second-tab" class="tab second-tab js-hidden">',
                ], false);
        }
    }

    public function test_承認済み申請の表示()
    {
        // Arrange
        $now = now();
        $users = User::factory(2)->create();

        // ユーザでログインし勤怠データと申請データを作成

        foreach($users as $index => $user) {
            // ユーザログイン
            $this->login($user);

            // 勤怠データ作成
            $this->attendanceData[$index]['attendance']['user_id'] = $user->id;
            $attendance = Attendance::create($this->attendanceData[$index]['attendance']);

            $this->attendanceData[$index]['break']['attendance_id'] = $attendance->id;
            BreakTime::create($this->attendanceData[$index]['break']);

            // 申請データ作成
            $this->post('stamp_correction_request/'.$attendance->id, $this->requestData[$index]);

            // ユーザログアウト
            $this->post('logout');

            // 管理者ログイン
            $this->loginAsAdmin();

            // 対象の申請を取得
            $request = StampCorrectionRequest::where('attendance_id', $attendance->id)
                ->where('is_approved', false)
                ->first();

            // 申請承認
            $this->post('admin/stamp_correction_request/approve/'.$request->id);

            // 管理者ログアウト
            $this->post('admin/logout');
        }


        // 管理者でログイン
        $this->loginAsAdmin();

        // Act+Assert
        foreach ($users as $user) {
            $this->get('admin/stamp_correction_request/list')
                ->assertOk()
                ->assertSeeInOrder([
                    '<div id="second-tab" class="tab second-tab js-hidden">',
                    $user->family_name,
                    $user->given_name,
                ], false);
        }
    }

    public function test_申請内容の表示確認()
    {
        // Arrange
        $now = now();
        $users = User::factory(2)->create();

        // ユーザでログインし勤怠データと申請データを作成

        foreach($users as $index => $user) {
            // ユーザログイン
            $this->login($user);

            // 勤怠データ作成
            $this->attendanceData[$index]['attendance']['user_id'] = $user->id;
            $attendance = Attendance::create($this->attendanceData[$index]['attendance']);

            $this->attendanceData[$index]['break']['attendance_id'] = $attendance->id;
            BreakTime::create($this->attendanceData[$index]['break']);

            // 申請データ作成
            $this->post('stamp_correction_request/'.$attendance->id, $this->requestData[$index]);

            // ユーザログアウト
            $this->post('logout');
        }

        // 管理者でログイン
        $this->loginAsAdmin();

        // Act+Assert
        foreach ($users as $index => $user) {
            $request = StampCorrectionRequest::where('user_id', $user->id)
                ->first();

            $this->get('admin/stamp_correction_request/approve/'.$request->id)
                ->assertOk()
                ->assertSeeInOrder([
                    $user->family_name,
                    $user->given_name,
                    Carbon::parse($this->attendanceData[$index]['attendance']['date'])->isoFormat('YYYY年MM月DD日'),
                ], false);
        }
    }

        public function test_承認確認()
    {
        // Arrange
        $now = now();
        $user = User::factory()->create();

        // ユーザログイン
        $this->login($user);

        // 勤怠データ作成
        $this->attendanceData[0]['attendance']['user_id'] = $user->id;
        $attendance = Attendance::create($this->attendanceData[0]['attendance']);

        $this->attendanceData[0]['break']['attendance_id'] = $attendance->id;
        BreakTime::create($this->attendanceData[0]['break']);

        // 申請データ作成
        $this->post('stamp_correction_request/'.$attendance->id, $this->requestData[0]);

        // ユーザログアウト
        $this->post('logout');

        // 管理者でログイン
        $this->loginAsAdmin();

        // Act
        $request = StampCorrectionRequest::where('user_id', $user->id)
            ->first();

        // 承認
        $this->post('stamp_correction_request/approve/'.$request->id);

        $response = $this->get('admin/attendance/'.$attendance->id);

        // Assert
        $response->assertOk()
            ->assertSeeInOrder([
                $this->requestData[0]['start_time'],
                $this->requestData[0]['end_time'],
                $this->requestData[0]['break_start_time'][0],
                $this->requestData[0]['break_end_time'][0],
            ], false);
    }
}
