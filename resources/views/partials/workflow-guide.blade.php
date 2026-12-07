<div
    class="workflow-tour"
    data-workflow-tour
    data-tour-user="{{ auth()->id() }}"
    data-tour-page="{{ request()->route()->getName() }}{{ request()->route('sheet') ? ':'.request()->route('sheet') : '' }}"
    hidden
>
    <div class="workflow-tour-backdrop" aria-hidden="true"></div>
    <div class="workflow-tour-spotlight" data-tour-spotlight aria-hidden="true" hidden></div>

    <section
        class="workflow-tour-card"
        id="workflow-tour"
        role="dialog"
        aria-modal="true"
        aria-labelledby="workflow-tour-title"
        aria-describedby="workflow-tour-description"
        tabindex="-1"
    >
        <div class="workflow-tour-heading">
            <span class="workflow-tour-mark" aria-hidden="true"><img src="{{ asset('assets/img/cccc.png') }}" alt=""></span>
            <div>
                <span class="workflow-tour-eyebrow" data-tour-eyebrow>YOUR QUICK-START QUEST</span>
                <span class="workflow-tour-step-count" data-tour-step-count></span>
            </div>
            <button class="workflow-tour-skip-icon" type="button" data-tour-skip aria-label="Skip the tour">×</button>
        </div>

        <div class="workflow-tour-progress" role="progressbar" aria-label="Tour progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-tour-progress-track>
            <span data-tour-progress-bar></span>
        </div>

        <span class="workflow-tour-kicker" data-tour-kicker></span>
        <h2 id="workflow-tour-title" data-tour-title></h2>
        <p id="workflow-tour-description" data-tour-description></p>

        <div class="workflow-tour-footer">
            <button class="workflow-tour-skip" type="button" data-tour-skip>Skip tour</button>
            <div class="workflow-tour-controls">
                <button class="button button-light button-small" type="button" data-tour-previous>Back</button>
                <button class="button button-dark button-small" type="button" data-tour-next>Next</button>
            </div>
        </div>
    </section>

    <ol class="workflow-tour-steps" data-tour-steps hidden>
        @if (auth()->user()->isTeacher())
            <li
                data-tour-step
                data-target="[data-tour='active-course']"
                data-fallback="[data-tour='course-context']"
                data-kicker="LEVEL 1 · YOUR CLASS"
                data-title="Choose your class"
                data-description="The active-class picker switches the records you are working with. If you have no class yet, open My Courses to set one up."
            ></li>
            <li data-tour-step data-target="[data-tour='courses']" data-kicker="LEVEL 2 · COURSE SETUP" data-title="Manage your classes" data-description="Review your course details and select which class is active before updating its roster or grades."></li>
            <li data-tour-step data-target="[data-tour='students']" data-kicker="LEVEL 3 · ROSTER" data-title="Build your class roster" data-description="Add students and keep their names and student numbers up to date."></li>
            <li data-tour-step data-target="[data-tour='attendance']" data-kicker="LEVEL 4 · DAILY ROUTINE" data-title="Record attendance" data-description="Choose a class date, mark absences, and save the attendance register."></li>
            <li data-tour-step data-target="[data-tour='assessments']" data-kicker="LEVEL 5 · SCORES" data-title="Enter assessment scores" data-description="Set up written works, performance tasks, and exams, then enter student scores."></li>
            <li data-tour-step data-target="[data-tour='past-assessments']" data-kicker="LEVEL 6 · RECORDS" data-title="Find past assessments" data-description="Use past assessments to review earlier assessment records and saved results."></li>
            <li data-tour-step data-target="[data-tour='grades']" data-kicker="LEVEL 7 · RESULTS" data-title="Review grade reports" data-description="Check computed grades, equivalents, and remarks for students in your active class."></li>
            <li data-tour-step data-target="[data-tour='workbook']" data-kicker="BONUS · WORKBOOK" data-title="Explore the workbook sheets" data-description="Open the Excel-inspired sheets to review attendance, scores, and grading calculations in one place."></li>
        @else
            <li data-tour-step data-target="[data-tour='dashboard']" data-kicker="LEVEL 1 · OVERVIEW" data-title="Start from your dashboard" data-description="Your dashboard summarizes the teachers assigned to your program and their class activity."></li>
            <li data-tour-step data-target="[data-tour='teacher-records']" data-kicker="LEVEL 2 · TEACHERS" data-title="Find a teacher's records" data-description="Open teacher records to review courses, student rosters, attendance, assessments, and grades."></li>
            <li data-tour-step data-target="[data-tour='workbook']" data-kicker="BONUS · WORKBOOK" data-title="Explore workbook sheets" data-description="Review the spreadsheet-style gradebook views for your assigned teachers."></li>
        @endif
    </ol>
    <ol class="workflow-tour-steps" data-page-tour-steps hidden>
        @include('partials.page-tour-steps')
    </ol>
</div>