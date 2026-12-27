<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MantaAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_openai_read_tools_only_return_the_teachers_active_class_and_log_the_read(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create(['passing_threshold' => 45]);
        $student = $course->students()->create([
            'student_number' => 'OWN-001',
            'first_name' => 'Own',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $course->students()->create([
            'student_number' => 'OWN-002',
            'first_name' => 'Unscored',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Midterm Written',
            'max_score' => 100,
            'position' => 1,
        ]);
        StudentScore::query()->create([
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 0,
        ]);
        $otherTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $otherCourse = Course::factory()->for($otherTeacher, 'teacher')->create();
        $otherCourse->students()->create([
            'student_number' => 'OTHER-001',
            'first_name' => 'Foreign',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [$this->toolCall('list_students_by_status', '{"status":"passed"}')],
                        ],
                        'finish_reason' => 'tool_calls',
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => ['role' => 'assistant', 'content' => 'Own Student passed.'],
                        'finish_reason' => 'stop',
                    ]],
                ]),
        ]);

        $response = $this->actingAs($teacher)
            ->withSession(['active_course_id' => $otherCourse->id])
            ->postJson(route('manta.ask'), ['question' => 'Show passing students']);

        $response->assertOk()
            ->assertJsonPath('mode', 'openai')
            ->assertJsonPath('results.0.rows.0.0', 'Own Student');
        $this->assertStringNotContainsString('Foreign Student', json_encode($response->json()));

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'event' => 'manta.tool.list_students_by_status',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'student_names' => json_encode(['Own Student']),
        ]);

        Http::assertSent(fn (ClientRequest $request): bool => count($request->data()['messages'] ?? []) === 4
            && str_contains($request->data()['messages'][3]['content'] ?? '', 'Own Student')
            && ! str_contains($request->data()['messages'][3]['content'] ?? '', 'Foreign Student'));
    }

    public function test_grade_summary_student_details_and_report_use_verified_gradebook_data(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create(['passing_threshold' => 75]);
        $topStudent = $course->students()->create([
            'student_number' => 'MANTA-010',
            'first_name' => 'Avery',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $lowStudent = $course->students()->create([
            'student_number' => 'MANTA-011',
            'first_name' => 'Blair',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $assessments = collect([
            ['term' => 'midterm', 'category' => 'written'],
            ['term' => 'midterm', 'category' => 'performance'],
            ['term' => 'midterm', 'category' => 'major'],
            ['term' => 'final', 'category' => 'written'],
            ['term' => 'final', 'category' => 'performance'],
            ['term' => 'final', 'category' => 'major'],
            ['term' => 'final', 'category' => 'final_output'],
        ])->map(fn (array $attributes, int $index): Assessment => $course->assessments()->create([
            ...$attributes,
            'title' => 'Assessment '.($index + 1),
            'max_score' => 100,
            'position' => $index + 1,
        ]));

        foreach ($assessments as $assessment) {
            StudentScore::query()->create([
                'student_id' => $topStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 100,
            ]);
            StudentScore::query()->create([
                'student_id' => $lowStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 0,
            ]);
        }

        $this->configureOpenAi();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [
                                $this->toolCall('get_class_summary', '{}', 'call_summary'),
                                $this->toolCall('get_student_grade', '{"student_query":"MANTA-010"}', 'call_grade'),
                                $this->toolCall('export_grade_report', '{"status":"all"}', 'call_report'),
                            ],
                        ],
                        'finish_reason' => 'tool_calls',
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => ['role' => 'assistant', 'content' => 'The class report is ready.'],
                        'finish_reason' => 'stop',
                    ]],
                ]),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Summarize, look up Avery, and prepare a report'])
            ->assertOk()
            ->assertJsonPath('results.0.metrics.2.1', '75.0%')
            ->assertJsonPath('results.0.metrics.4.1', '50.0%')
            ->assertJsonPath('results.1.summary', 'Final grade: 100.0% · Passed · passing threshold: 75.0%')
            ->assertJsonPath('results.2.download', true)
            ->assertJsonPath('results.2.rows.0.0', 'Avery Student')
            ->assertJsonPath('results.2.rows.1.0', 'Blair Student');
    }

    public function test_ai_grade_updates_wait_for_teacher_confirmation_before_saving(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $student = $course->students()->create([
            'student_number' => 'MANTA-002',
            'first_name' => 'Taylor',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Quiz 1',
            'max_score' => 20,
            'position' => 1,
        ]);
        StudentScore::query()->create([
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 10,
        ]);
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [$this->toolCall(
                            'update_student_grade',
                            '{"student_query":"MANTA-002","assessment_query":"Quiz 1","new_score":15}',
                        )],
                    ],
                    'finish_reason' => 'tool_calls',
                ]],
            ]),
        ]);

        $response = $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Change Taylor Learner Quiz 1 to 15']);

        $response->assertOk()
            ->assertJsonPath('confirmation.student', 'Taylor Learner')
            ->assertJsonPath('confirmation.old_score', 10)
            ->assertJsonPath('confirmation.new_score', 15);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 10,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'event' => 'manta.grade_update.proposed',
        ]);

        $this->postJson(route('manta.confirm'), [
            'confirmation_id' => $response->json('confirmation.confirmation_id'),
        ])->assertOk()->assertJsonPath('answer', 'Confirmed. Taylor Learner’s score for Quiz 1 is now 15.00 out of 20.00.');

        $this->assertDatabaseHas('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 15,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'event' => 'manta.grade_update.confirmed',
        ]);
    }

    public function test_ai_cannot_propose_changes_to_submitted_course_grades(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create(['grades_submitted_at' => now()]);
        $student = $course->students()->create([
            'student_number' => 'MANTA-003',
            'first_name' => 'Morgan',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Quiz 2',
            'max_score' => 20,
            'position' => 1,
        ]);
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [$this->toolCall(
                                'update_student_grade',
                                '{"student_query":"MANTA-003","assessment_query":"Quiz 2","new_score":12}',
                            )],
                        ],
                        'finish_reason' => 'tool_calls',
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => ['role' => 'assistant', 'content' => 'Submitted grades are locked.'],
                        'finish_reason' => 'stop',
                    ]],
                ]),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Change this score to 12'])
            ->assertOk()
            ->assertJsonMissingPath('confirmation');

        $this->assertDatabaseMissing('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
        ]);
    }

    public function test_openai_server_errors_fall_back_to_local_gradebook_answers_without_changes(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['error' => 'upstream unavailable'], 503),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Summarize my class'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('answer', 'Here is the calculated summary for your active class.')
            ->assertJsonPath('notice', 'OpenAI was unavailable (HTTP 503). Manta answered using local gradebook logic; general AI answers and chat-based score changes require OpenAI.');

        $this->assertDatabaseCount('student_scores', 0);
    }

    public function test_openai_connection_failures_fall_back_to_local_gradebook_answers(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::failedConnection(),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Summarize my class'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('notice', 'OpenAI was unavailable. Manta answered using local gradebook logic; general AI answers and chat-based score changes require OpenAI.');
    }

    public function test_openai_rejected_credentials_fall_back_to_local_answers_without_changes(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Invalid API key'],
            ], 401),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Summarize my class'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath(
                'notice',
                'OpenAI was unavailable (HTTP 401). Manta answered using local gradebook logic; general AI answers and chat-based score changes require OpenAI.',
            );

        $this->assertDatabaseCount('student_scores', 0);
    }

    public function test_openai_rate_limit_falls_back_to_local_answers_without_changes(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $this->configureOpenAi();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => ['type' => 'rate_limit_exceeded'],
            ], 429),
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Summarize my class'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath(
                'notice',
                'OpenAI was unavailable (HTTP 429). Manta answered using local gradebook logic; general AI answers and chat-based score changes require OpenAI.',
            );

        $this->assertDatabaseCount('student_scores', 0);
    }

    public function test_local_mode_can_summarize_roster_and_export_a_grade_report(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $course->students()->create([
            'student_number' => 'MANTA-LOCAL-001',
            'first_name' => 'Local',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        config(['services.openai.api_key' => null]);
        Http::preventStrayRequests();

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Show my grade summary'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('results.0.type', 'metrics')
            ->assertJsonPath('results.0.metrics.0.1', 1)
            ->assertJsonPath('results.0.metrics.2.1', 'No grades yet');

        $this->postJson(route('manta.ask'), ['question' => 'List active students'])
            ->assertOk()
            ->assertJsonPath('results.0.rows.0.0', 'Local Student');

        $this->postJson(route('manta.ask'), ['question' => 'Export grade report'])
            ->assertOk()
            ->assertJsonPath('results.0.download', true)
            ->assertJsonPath('results.0.rows.0.0', 'Local Student');
    }

    public function test_local_mode_can_look_up_a_student_without_openai(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $course->students()->create([
            'student_number' => 'MANTA-LOCAL-002',
            'first_name' => 'Offline',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);
        config(['services.openai.api_key' => null]);
        Http::preventStrayRequests();

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'What is Offline Learner’s grade?'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('answer', 'Offline Learner has no scores entered yet.')
            ->assertJsonPath('results.0.summary', 'No scores entered · Not graded · passing threshold: 75.0%');
    }

    public function test_local_mode_does_not_apply_chat_based_grade_changes(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $student = $course->students()->create([
            'student_number' => 'MANTA-LOCAL-003',
            'first_name' => 'Offline',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Offline Quiz',
            'max_score' => 100,
            'position' => 1,
        ]);
        config(['services.openai.api_key' => null]);
        Http::preventStrayRequests();

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'Set Offline Learner’s Offline Quiz score to 90'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath(
                'answer',
                'Local mode cannot prepare chat-based grade changes. Use Assessments to enter scores; no gradebook data was changed.',
            );

        $this->assertDatabaseMissing('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
        ]);
    }

    public function test_teacher_small_talk_uses_local_responses_without_an_openai_request(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $this->configureOpenAi();
        Http::preventStrayRequests();

        $this->actingAs($teacher)
            ->postJson(route('manta.ask'), ['question' => 'Tell me a joke'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('answer', 'Why did the student bring a ladder to class? They wanted to go to high school!');
    }

    public function test_manta_chat_is_limited_per_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($user)
                ->postJson(route('manta.ask'), ['question' => 'Hello'])
                ->assertOk();
        }

        $this->actingAs($user)
            ->postJson(route('manta.ask'), ['question' => 'Hello'])
            ->assertTooManyRequests();
    }

    public function test_local_teacher_answers_do_not_present_ungraded_students_as_having_scores(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = Course::factory()->for($teacher, 'teacher')->create();
        $course->students()->create([
            'student_number' => 'MANTA-012',
            'first_name' => 'Unscored',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        config(['services.openai.api_key' => null]);
        Http::preventStrayRequests();

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), ['question' => 'What is Unscored Student’s grade?'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonPath('answer', 'Unscored Student has no scores entered yet.');

        $this->postJson(route('manta.ask'), ['question' => 'Who are the top students?'])
            ->assertOk()
            ->assertJsonPath('answer', 'No graded active students are available for a ranking.');
    }

    public function test_non_teacher_receives_403_when_confirming_an_ai_grade_change(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->postJson(route('manta.confirm'), ['confirmation_id' => 'd2719d31-c6a4-4a7b-80ba-6617bf3b1336'])
            ->assertForbidden();
    }

    private function configureOpenAi(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.model' => 'gpt-4.1-mini',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function toolCall(string $name, string $arguments, string $id = 'call_manta'): array
    {
        return [
            'id' => $id,
            'type' => 'function',
            'function' => [
                'name' => $name,
                'arguments' => $arguments,
            ],
        ];
    }
}
