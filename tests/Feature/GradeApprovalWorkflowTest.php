<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\GradeChangeRequest;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitted_course_requires_dean_then_mis_approval_and_limits_each_assessment_save(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'students' => $students, 'assessments' => $assessments] = $this->createGradebook();
        [$selectedStudent, $lockedStudent] = $students;
        [$firstAssessment, $secondAssessment] = $assessments;

        foreach ($assessments as $assessment) {
            StudentScore::query()->create([
                'student_id' => $selectedStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 3,
            ]);
            StudentScore::query()->create([
                'student_id' => $lockedStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 7,
            ]);
        }

        $this->actingAs($teacher)
            ->post(route('grades.submit'))
            ->assertRedirect(route('assessments.index'));

        $this->assertNotNull($course->fresh()->grades_submitted_at);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'category' => ActivityLog::CATEGORY_GRADES,
            'event' => 'grades.submitted',
        ]);
        $submissionActivity = ActivityLog::query()->where('event', 'grades.submitted')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            array_map(fn (Student $student): string => $student->fullName(), $students),
            $submissionActivity->student_names,
        );

        $this->post(route('students.store'), [
            'student_number' => 'STUDENT-003',
            'first_name' => 'New',
            'last_name' => 'Student',
        ])->assertForbidden();
        $this->assertDatabaseMissing('students', ['student_number' => 'STUDENT-003']);

        $this->post(route('assessments.scores', $firstAssessment), [
            'scores' => [$selectedStudent->id => 5],
        ])->assertSessionHasErrors('scores');
        $this->assertSame(3.0, $selectedStudent->scores()->where('assessment_id', $firstAssessment->id)->firstOrFail()->score);

        $dean = User::factory()->create(['role' => User::ROLE_DEAN]);
        $mis = User::factory()->create(['role' => User::ROLE_MIS]);

        $this->post(route('grade-change-requests.store'), [
            'student_ids' => [$selectedStudent->id],
        ])->assertRedirect(route('assessments.index'));

        $changeRequest = GradeChangeRequest::query()->firstOrFail();
        $this->assertSame(GradeChangeRequest::STATUS_PENDING_DEAN, $changeRequest->status);
        $this->assertSame([$selectedStudent->id], $changeRequest->students()->pluck('students.id')->all());
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'category' => ActivityLog::CATEGORY_GRADES,
            'event' => 'grade_change.requested',
        ]);
        $requestActivity = ActivityLog::query()->where('event', 'grade_change.requested')->firstOrFail();
        $this->assertSame([$selectedStudent->fullName()], $requestActivity->student_names);
        $this->assertContains('grade_change.requested', $teacher->notifications()->get()->pluck('data.event')->all());
        $this->assertSame('grade_change.pending_dean', $dean->notifications()->firstOrFail()->data['event']);
        $this->assertSame(0, $mis->notifications()->count());

        $this->actingAs($mis)
            ->post(route('approvals.mis.approve', $changeRequest))
            ->assertNotFound();

        $this->actingAs($dean)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee($selectedStudent->student_number);

        $this->post(route('approvals.dean.approve', $changeRequest))
            ->assertRedirect(route('approvals.index'));
        $this->assertSame(GradeChangeRequest::STATUS_PENDING_MIS, $changeRequest->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $dean->id,
            'category' => ActivityLog::CATEGORY_GRADES,
            'event' => 'grade_change.dean_approved',
        ]);
        $deanActivity = ActivityLog::query()->where('event', 'grade_change.dean_approved')->firstOrFail();
        $this->assertSame([$selectedStudent->fullName()], $deanActivity->student_names);
        $this->assertSame('grade_change.pending_mis', $mis->notifications()->firstOrFail()->data['event']);

        $this->post(route('approvals.dean.approve', $changeRequest))->assertNotFound();

        $this->actingAs($mis)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee($selectedStudent->student_number);
        $this->post(route('approvals.mis.approve', $changeRequest))
            ->assertRedirect(route('approvals.index'));
        $this->assertSame(GradeChangeRequest::STATUS_APPROVED, $changeRequest->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $mis->id,
            'category' => ActivityLog::CATEGORY_GRADES,
            'event' => 'grade_change.mis_approved',
        ]);
        $misActivity = ActivityLog::query()->where('event', 'grade_change.mis_approved')->firstOrFail();
        $this->assertSame([$selectedStudent->fullName()], $misActivity->student_names);
        $this->assertContains('grade_change.mis_approved', $teacher->notifications()->get()->pluck('data.event')->all());

        $this->actingAs($teacher);
        $assessmentPage = $this->get(route('assessments.index'))->assertOk();
        $assessmentPage->assertSee('Approved edit');
        $this->assertMatchesRegularExpression(
            '/name="scores\['.$lockedStudent->id.'\]"[^>]*disabled/',
            $assessmentPage->getContent()
        );

        $this->post(route('assessments.scores', $firstAssessment), [
            'scores' => [$selectedStudent->id => null],
        ])->assertSessionHasErrors([
            'scores' => 'Previously submitted scores cannot be cleared. Enter a replacement score through the approved grade-change workflow.',
        ]);
        $this->assertSame(3.0, $selectedStudent->scores()->where('assessment_id', $firstAssessment->id)->firstOrFail()->score);

        $this->post(route('assessments.scores', $firstAssessment), [
            'scores' => [$selectedStudent->id => 5],
        ])->assertRedirect(route('assessments.index', [
            'term' => $firstAssessment->term,
            'assessment' => $firstAssessment->id,
        ]));
        $this->assertSame(5.0, $selectedStudent->scores()->where('assessment_id', $firstAssessment->id)->firstOrFail()->score);

        $this->post(route('assessments.scores', $firstAssessment), [
            'scores' => [$selectedStudent->id => 6],
        ])->assertSessionHasErrors('scores');
        $this->assertSame(5.0, $selectedStudent->scores()->where('assessment_id', $firstAssessment->id)->firstOrFail()->score);

        $this->post(route('assessments.scores', $secondAssessment), [
            'scores' => [$lockedStudent->id => 8],
        ])->assertSessionHasErrors('scores');
        $this->assertSame(7.0, $lockedStudent->scores()->where('assessment_id', $secondAssessment->id)->firstOrFail()->score);

        $this->post(route('assessments.scores', $secondAssessment), [
            'scores' => [$selectedStudent->id => 6],
        ])->assertRedirect(route('assessments.index', [
            'term' => $secondAssessment->term,
            'assessment' => $secondAssessment->id,
        ]));

        $this->assertSame(6.0, $selectedStudent->scores()->where('assessment_id', $secondAssessment->id)->firstOrFail()->score);
        $this->assertSame(GradeChangeRequest::STATUS_CONSUMED, $changeRequest->fresh()->status);
    }

    public function test_teacher_cannot_request_a_student_from_another_course(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'assessments' => $assessments] = $this->createGradebook();
        $otherCourse = Course::factory()->for($teacher, 'teacher')->create([
            'course_title' => 'Another Course',
        ]);
        $otherStudent = $otherCourse->students()->create([
            'student_number' => 'OTHER-001',
            'last_name' => 'Student',
            'first_name' => 'Other',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->post(route('grades.submit'))
            ->assertRedirect(route('assessments.index'));

        $this->post(route('grade-change-requests.store'), [
            'student_ids' => [$otherStudent->id],
        ])->assertSessionHasErrors('student_ids.0');

        $this->assertDatabaseCount('grade_change_requests', 0);
    }

    /**
     * @return array{teacher: User, course: Course, students: list<Student>, assessments: list<Assessment>}
     */
    private function createGradebook(): array
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $students = [];

        foreach ([
            ['STUDENT-001', 'Ada', 'Santos'],
            ['STUDENT-002', 'Jordan', 'Rivera'],
        ] as [$studentNumber, $firstName, $lastName]) {
            $students[] = $course->students()->create([
                'student_number' => $studentNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        }

        $assessments = [];

        foreach (['Written Work 1', 'Written Work 2'] as $title) {
            $assessments[] = $course->assessments()->create([
                'term' => 'midterm',
                'category' => 'written',
                'title' => $title,
                'max_score' => 10,
            ]);
        }

        return [
            'teacher' => $teacher,
            'course' => $course,
            'students' => $students,
            'assessments' => $assessments,
        ];
    }
}
