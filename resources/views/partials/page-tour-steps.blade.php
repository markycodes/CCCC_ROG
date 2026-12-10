@if (request()->routeIs('dashboard'))
    <li data-page-tour-step data-target=".welcome-row" data-kicker="YOUR DASHBOARD" data-title="Start with today's class" data-description="This overview highlights your active class and gives you a quick route to attendance, student records, and scores."></li>
    <li data-page-tour-step data-target=".course-banner" data-kicker="CLASS CONTEXT" data-title="Check the active course" data-description="Confirm the course and section shown here. Switch classes from the selector in the top bar before editing class records."></li>
    <li data-page-tour-step data-target=".stat-grid" data-kicker="CLASS SNAPSHOT" data-title="Read the progress cards" data-description="These cards summarize roster size, grades, attendance, and score entry for the active course."></li>
    <li data-page-tour-step data-target=".quick-actions-panel" data-kicker="NEXT STEPS" data-title="Jump into common tasks" data-description="Use these shortcuts to manage students, take attendance, or enter assessment scores."></li>
@elseif (request()->routeIs('oversight.dashboard'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="YOUR TEACHER OVERVIEW" data-title="Start with your teacher overview" data-description="See the teachers assigned to your program and get a snapshot of their class activity."></li>
    <li data-page-tour-step data-target=".stat-grid" data-kicker="AT A GLANCE" data-title="Understand the totals" data-description="These cards show the number of teachers, classes, students, and assessments in your dashboard scope."></li>
    <li data-page-tour-step data-target=".quick-actions-panel" data-kicker="SHORTCUTS" data-title="Open your next task" data-description="Use these links to review teacher records or browse workbook sheets."></li>
    <li data-page-tour-step data-target=".admin-teacher-list" data-kicker="TEACHER ACTIVITY" data-title="Find teachers and classes" data-description="Search the directory and open a teacher's records to review their roster, attendance, assessments, and grades."></li>
@elseif (request()->routeIs('students.index'))
    <li data-page-tour-step data-target=".student-create-panel" data-kicker="NEW RECORD" data-title="Add a student" data-description="Enter a student's roster details here. New students are added to the active course only."></li>
    <li data-page-tour-step data-target=".students-directory-filters" data-kicker="FIND A RECORD" data-title="Search and filter the roster" data-description="Search by student name or number, filter by program, and choose a sort order for the active class."></li>
    <li data-page-tour-step data-target=".student-directory-grid" data-kicker="KEEP DETAILS CURRENT" data-title="Review and update students" data-description="Open a student record to edit details or change enrollment status. Saved scores and attendance stay linked to that student."></li>
@elseif (request()->routeIs('students.edit'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="STUDENT RECORD" data-title="Confirm who you are editing" data-description="Check the student's name and use Back to students if you opened the wrong record."></li>
    <li data-page-tour-step data-target=".admin-form-section" data-kicker="ROSTER DETAILS" data-title="Update the student information" data-description="Edit the student number, name, or status. Changes affect this course's roster."></li>
    <li data-page-tour-step data-target=".admin-form-actions" data-kicker="SAVE CHANGES" data-title="Keep existing gradebook records" data-description="Save your updates here. Scores and attendance already recorded for this student stay attached."></li>
@elseif (request()->routeIs('attendance.index'))
    <li data-page-tour-step data-target=".date-select-form" data-kicker="CLASS REGISTER" data-title="Choose a class date and term" data-description="Select the meeting date and term, then view the register you want to update."></li>
    <li data-page-tour-step data-target=".attendance-panel" data-kicker="MARK ATTENDANCE" data-title="Mark only the absent students" data-description="Unchecked students count as present. Review the present and absent totals before saving."></li>
    <li data-page-tour-step data-target=".attendance-footer" data-kicker="SAVE THE REGISTER" data-title="Record attendance" data-description="Save the register so it appears in the recent history and updates workbook calculations."></li>
    <li data-page-tour-step data-target=".recent-attendance-panel" data-kicker="PAST REGISTERS" data-title="Reopen a saved class date" data-description="Recent registers provide a quick way to review attendance you recorded earlier."></li>
@elseif (request()->routeIs('assessments.index'))
    <li data-page-tour-step data-target=".page-heading-row [data-open-modal='new-assessment']" data-kicker="ASSESSMENT SETUP" data-title="Create an assessment" data-description="Add a written work, performance task, or exam with its term, category, and maximum score."></li>
    <li data-page-tour-step data-target=".term-switcher" data-kicker="TERM WORKSPACE" data-title="Switch between midterm and final" data-description="Each term has its own assessment structure and weighting, following the source workbook."></li>
    <li data-page-tour-step data-target=".assessment-workspace" data-kicker="SCORES" data-title="Select an assessment and enter scores" data-description="Choose an assessment, enter scores for the roster, and save. Weighted grades recalculate from the saved entries."></li>
@elseif (request()->routeIs('assessments.edit'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="ASSESSMENT SETUP" data-title="Confirm the assessment" data-description="Review the assessment you are updating and return to the assessment workspace if needed."></li>
    <li data-page-tour-step data-target=".admin-form-section" data-kicker="ASSESSMENT DETAILS" data-title="Update the term, category, or maximum score" data-description="Change the assessment details while keeping previously saved student scores attached."></li>
    <li data-page-tour-step data-target=".admin-form-actions" data-kicker="SAVE CHANGES" data-title="Recalculate the gradebook" data-description="Save the assessment to apply the updated details to grade calculations."></li>
@elseif (request()->routeIs('grades.index'))
    <li data-page-tour-step data-target=".term-switcher" data-kicker="GRADE REPORT" data-title="Choose a grading period" data-description="Switch between the midterm and final report to review each term's results."></li>
    <li data-page-tour-step data-target=".grade-summary-grid" data-kicker="CLASS SUMMARY" data-title="Review class performance" data-description="See the active-student count, average, passing total, and workbook grade scale."></li>
    <li data-page-tour-step data-target=".grade-report-panel" data-kicker="STUDENT RESULTS" data-title="Review each student's grade" data-description="The report lists calculated scores, grade equivalents, and remarks. Use Print report to create a paper copy."></li>
@elseif (request()->routeIs('past-assessments.index'))
    <li data-page-tour-step data-target=".search-form" data-kicker="ASSESSMENT ARCHIVE" data-title="Find an earlier assessment" data-description="Search saved assessments across your courses by assessment or class details."></li>
    <li data-page-tour-step data-target=".data-table" data-kicker="SAVED RESULTS" data-title="Open an archived record" data-description="Select an assessment to review the saved student scores and enrollment status for that record."></li>
@elseif (request()->routeIs('past-assessments.show'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="ASSESSMENT ARCHIVE" data-title="Check the saved assessment" data-description="Review the course, term, category, and maximum score before reading the results."></li>
    <li data-page-tour-step data-target=".admin-record-panel" data-kicker="STUDENT RESULTS" data-title="Review archived scores" data-description="This read-only view shows each student's saved score and status for the selected assessment."></li>
@elseif (request()->routeIs('courses.index'))
    <li data-page-tour-step data-target=".page-heading-row [data-open-modal='add-course']" data-kicker="COURSE WORKSPACES" data-title="Add another class" data-description="Create a separate workspace for each course or section so student and grade records stay organized."></li>
    <li data-page-tour-step data-target=".data-table" data-kicker="MANAGE YOUR CLASSES" data-title="Switch or edit a course" data-description="Set the active class or open its details. Each course keeps its own roster, attendance, and grades."></li>
@elseif (request()->routeIs('courses.create', 'courses.edit'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="COURSE WORKSPACE" data-title="Confirm the course action" data-description="Use the page heading to check whether you are adding a new class or editing an existing one."></li>
    <li data-page-tour-step data-target=".admin-form-section" data-kicker="COURSE DETAILS" data-title="Set up the class information" data-description="Enter the semester, academic year, code, title, section, and any schedule or room details."></li>
    <li data-page-tour-step data-target=".admin-form-actions" data-kicker="SAVE THE WORKSPACE" data-title="Create or update the course" data-description="Save the form to keep this course's records separate from your other classes."></li>
@elseif (request()->routeIs('profile.edit'))
    <li data-page-tour-step data-target=".admin-form-section" data-kicker="YOUR ACCOUNT" data-title="Update your sign-in details" data-description="Change your name or email here. Leave the password fields blank if you do not want to change your password."></li>
    <li data-page-tour-step data-target=".admin-form-actions" data-kicker="SAVE YOUR PROFILE" data-title="Apply your account changes" data-description="Save the form to update your profile. Your teacher role and course data remain unchanged."></li>
@elseif (request()->routeIs('oversight.teachers.index'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="TEACHER DIRECTORY" data-title="Review your assigned teachers" data-description="Search your assigned teachers and open a record to review class information."></li>
    <li data-page-tour-step data-target=".admin-teacher-list .search-form" data-kicker="FIND A TEACHER" data-title="Search the directory" data-description="Search by teacher or course, then open a record to review the available class information."></li>
    <li data-page-tour-step data-target=".admin-teacher-list .data-table" data-kicker="REVIEW RECORDS" data-title="Open a teacher workspace" data-description="Select View records to review that teacher's courses, students, attendance, assessments, and grades."></li>
@elseif (request()->routeIs('oversight.teachers.show'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="TEACHER RECORDS" data-title="Check the teacher and class" data-description="Confirm the teacher and selected class before reviewing the class records."></li>
    <li data-page-tour-step data-target=".admin-course-banner, .unassigned-detail" data-kicker="COURSE SNAPSHOT" data-title="Review the course summary" data-description="Check the course, section, and overview figures. If no course is assigned, the page explains that status."></li>
    <li data-page-tour-step data-target=".admin-record-panel" data-kicker="CLASS RECORDS" data-title="Review students, attendance, and assessments" data-description="These panels summarize the teacher's class activity and records."></li>
@elseif (request()->routeIs('workbook.index', 'oversight.workbook.index'))
    <li data-page-tour-step data-target=".workbook-course-filter" data-kicker="WORKBOOK FILTERS" data-title="Choose the records to review" data-description="Filter by academic year and date range to focus on the teacher's saved class records."></li>
    <li data-page-tour-step data-target=".workbook-sheet-grid" data-kicker="WORKBOOK PAGES" data-title="Open a spreadsheet page" data-description="Choose a sheet to review its live gradebook data. Use the floating page menu inside a sheet to switch to another workbook page."></li>
@elseif (request()->routeIs('workbook.show', 'oversight.workbook.show'))
    <li data-page-tour-step data-target=".page-heading-row" data-kicker="WORKBOOK SHEET" data-title="Review {{ $sheet['title'] }}" data-description="{{ $sheet['description'] }} Use the filters above the sheet to narrow the saved records."></li>
    <li data-page-tour-step data-target=".workbook-formula-panel" data-kicker="SOURCE WORKBOOK" data-title="Understand the sheet calculations" data-description="This panel explains the workbook formulas and how saved class data is presented on this page."></li>
    <li data-page-tour-step data-target=".workbook-sheet-switcher" data-kicker="MOVE BETWEEN SHEETS" data-title="Switch workbook pages" data-description="Open this floating menu to jump to another workbook sheet without returning to the sheet list."></li>
@endif
