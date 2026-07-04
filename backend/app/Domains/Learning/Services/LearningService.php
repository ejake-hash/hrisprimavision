<?php

namespace App\Domains\Learning\Services;

use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Enrollment;

/** LMS enrollment + progress (FR-LMS-3..5). Reaching 100% completes the course and issues a cert. */
class LearningService
{
    public function enroll(Course $course, int $employeeId): Enrollment
    {
        return Enrollment::firstOrCreate(
            ['course_id' => $course->id, 'employee_id' => $employeeId],
            ['progress' => 0],
        );
    }

    public function updateProgress(Enrollment $enrollment, float $progress): Enrollment
    {
        $progress = max(0, min(100, $progress));
        $attributes = ['progress' => $progress];

        if ($progress >= 100 && $enrollment->completed_at === null) {
            $attributes['completed_at'] = now();
            $attributes['certificate_path'] = "certificates/course-{$enrollment->course_id}-emp-{$enrollment->employee_id}.pdf";
        }

        $enrollment->update($attributes);

        return $enrollment->refresh();
    }
}
