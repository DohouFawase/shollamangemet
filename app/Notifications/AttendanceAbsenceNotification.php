<?php

namespace App\Notifications;

use App\Models\Domain\Attendance\Models\Attendance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AttendanceAbsenceNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Attendance $attendance) {}

    /** @return array<int, string> */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray($notifiable): array
    {
        $this->attendance->loadMissing('enrollment.student', 'enrollment.school');
        $student = $this->attendance->enrollment->student;

        return [
            'type' => 'student_absence',
            'school_id' => $this->attendance->school_id,
            'attendance_id' => $this->attendance->getKey(),
            'student_id' => $student->getKey(),
            'student_name' => trim($student->first_name.' '.$student->last_name),
            'school_name' => $this->attendance->enrollment->school?->name,
            'attendance_date' => $this->attendance->attendance_date?->toDateString(),
            'absence_reason' => $this->attendance->absence_reason,
            'message' => 'Une absence a été enregistrée pour votre enfant.',
        ];
    }
}
