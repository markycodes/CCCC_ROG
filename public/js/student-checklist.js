(() => {
    const curriculum = window.studentCurriculum;
    const totalUnits = window.studentTotalUnits;
    const courses = curriculum.flatMap((year, yearIndex) => year.semesters.flatMap((semester, semesterIndex) =>
        semester.courses.map((course) => ({ ...course, yearIndex, semesterIndex })),
    ));

    let courseGrades = new Map(Object.entries(window.completedCourseGrades || {}));
    let completed = new Set(
        [...courseGrades.entries()]
            .filter(([, gradeDetails]) => gradeDetails?.passed)
            .map(([code]) => code),
    );
    let activeYear = 0;
    let activeSemester = 0;
    let searchQuery = '';

    const yearTabs = document.querySelector('#year-tabs');
    const courseList = document.querySelector('#course-list');
    const searchInput = document.querySelector('#course-search');
    const semesterTabs = document.querySelector('#semester-tabs');
    const semesterButtons = [...document.querySelectorAll('.semester-tab')];
    const firstInvalidField = document.querySelector('.student-edit-form input[aria-invalid="true"]');

    if (firstInvalidField) firstInvalidField.focus();

    function currentSemester() {
        return curriculum[activeYear].semesters[activeSemester];
    }

    function renderYearTabs() {
        yearTabs.replaceChildren(...curriculum.map((year, index) => {
            const yearCourses = courses.filter((course) => course.yearIndex === index);
            const done = yearCourses.filter((course) => completed.has(course.code)).length;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `year-tab${index === activeYear ? ' is-active' : ''}`;
            button.id = `year-tab-${index}`;
            button.setAttribute('role', 'tab');
            button.setAttribute('aria-selected', String(index === activeYear));
            button.setAttribute('aria-controls', 'course-list');
            button.tabIndex = index === activeYear ? 0 : -1;

            const number = document.createElement('span');
            number.className = 'year-number';
            number.textContent = `0${index + 1}`;

            const copy = document.createElement('span');
            copy.className = 'year-tab-copy';
            const name = document.createElement('strong');
            name.textContent = year.name;
            const count = document.createElement('span');
            count.textContent = `${done} / ${yearCourses.length} courses`;
            copy.append(name, count);
            button.append(number, copy);

            if (done === yearCourses.length) {
                const check = document.createElement('span');
                check.className = 'year-tab-check';
                check.setAttribute('aria-label', 'Year complete');
                check.textContent = '✓';
                button.append(check);
            }

            button.addEventListener('click', () => {
                activeYear = index;
                activeSemester = 0;
                render();
            });

            return button;
        }));
    }

    function renderCourses() {
        const semester = currentSemester();
        const filteredCourses = semester.courses.filter((course) =>
            `${course.code} ${course.title}`.toLowerCase().includes(searchQuery),
        );

        courseList.replaceChildren(...filteredCourses.map((course) => {
            const row = document.createElement('article');
            const isComplete = completed.has(course.code);
            row.className = `course-row${isComplete ? ' is-complete' : ''}`;
            row.dataset.courseId = course.code;

            const main = document.createElement('div');
            main.className = 'course-main';

            const gradeInput = document.createElement('input');
            gradeInput.className = 'course-grade-input';
            gradeInput.type = 'number';
            gradeInput.inputMode = 'numeric';
            gradeInput.min = '0';
            gradeInput.max = '100';
            gradeInput.step = '1';
            gradeInput.placeholder = '0-100';
            gradeInput.disabled = true;
            gradeInput.setAttribute('aria-label', `Percentage score for ${course.code} ${course.title}`);

            const savedGrade = courseGrades.get(course.code);
            if (savedGrade?.percentage_score !== null && savedGrade?.percentage_score !== undefined) {
                gradeInput.value = String(savedGrade.percentage_score);
            }
            gradeInput.classList.toggle(
                'is-failing-grade',
                Boolean(savedGrade && savedGrade.grade !== null && !savedGrade.passed),
            );

            const copy = document.createElement('span');
            copy.className = 'course-copy';
            const title = document.createElement('span');
            title.className = 'course-title';
            title.textContent = course.title;
            const code = document.createElement('span');
            code.className = 'course-code';
            code.textContent = course.code;
            copy.append(title, code);
            if (savedGrade?.grade !== null && savedGrade?.grade !== undefined) {
                const equivalent = document.createElement('span');
                equivalent.className = 'course-grade-equivalent';
                equivalent.textContent = savedGrade.percentage_score === null
                    ? `Legacy grade point: ${savedGrade.grade}`
                    : `${savedGrade.percentage_score}% → ${savedGrade.grade} · ${savedGrade.letter_grade}`;
                copy.append(equivalent);
            }
            main.append(gradeInput, copy);

            const credit = document.createElement('span');
            credit.className = 'course-credit';
            credit.textContent = `${course.units} ${course.units === 1 ? 'unit' : 'units'}`;

            const status = document.createElement('span');
            status.className = 'course-status';
            const rowGrade = courseGrades.get(course.code);
            status.textContent = rowGrade?.grade === null || rowGrade === undefined
                ? 'Grade needed'
                : (rowGrade.passed ? 'Passed' : 'Not passed');
            row.append(main, credit, status);
            return row;
        }));

        const semesterCourses = semester.courses;
        const doneCount = semesterCourses.filter((course) => completed.has(course.code)).length;
        const semesterUnits = semesterCourses.reduce((sum, course) => sum + course.units, 0);
        const yearNumber = ['ONE', 'TWO', 'THREE', 'FOUR'][activeYear];
        const yearFocus = curriculum[activeYear].focus;
        document.querySelector('#semester-kicker').textContent = `YEAR ${yearNumber}${yearFocus ? ` · ${yearFocus.toUpperCase()}` : ''}`;
        document.querySelector('#semester-title').textContent = semester.name;
        document.querySelector('#semester-subtitle').textContent = `${semesterCourses.length} courses · ${semesterUnits} units`;
        document.querySelector('#semester-progress-text').textContent = `${doneCount} / ${semesterCourses.length}`;
        document.querySelector('#semester-progress-bar').style.width = `${semesterCourses.length ? (doneCount / semesterCourses.length) * 100 : 0}%`;
        document.querySelector('#empty-state').hidden = filteredCourses.length > 0;
        courseList.hidden = filteredCourses.length === 0;
        document.querySelectorAll('.course-list-head').forEach((head) => { head.hidden = filteredCourses.length === 0; });
        semesterButtons.forEach((button, index) => {
            const selected = index === activeSemester;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-selected', String(selected));
            button.tabIndex = selected ? 0 : -1;
        });
    }

    function renderOverview() {
        const completeCourses = courses.filter((course) => completed.has(course.code));
        const count = completeCourses.length;
        const percent = Math.round((count / courses.length) * 100);
        const earned = completeCourses.reduce((sum, course) => sum + course.units, 0);
        const nextCourse = courses.find((course) => !completed.has(course.code));

        document.querySelector('#overall-percent').innerHTML = `${percent}<span> %</span>`;
        document.querySelector('#overall-detail').textContent = `${count} of ${courses.length} courses complete`;
        document.querySelector('#completed-count').textContent = count;
        document.querySelector('#course-count-detail').textContent = `across ${curriculum.length * 2} semesters`;
        document.querySelector('#earned-units').innerHTML = `${earned}<span class="unit-suffix"> / ${totalUnits}</span>`;
        document.querySelector('#ring-percent').textContent = `${percent}%`;
        document.querySelector('#progress-ring').style.setProperty('--progress', `${percent}%`);
        document.querySelector('#progress-ring').setAttribute('aria-label', `${percent} percent of courses completed`);
        document.querySelector('#next-course-title').textContent = nextCourse ? nextCourse.title : 'All courses completed';
        document.querySelector('#next-course-detail').textContent = nextCourse ? `${nextCourse.code} · ${nextCourse.units} ${nextCourse.units === 1 ? 'unit' : 'units'}` : 'All courses in this curriculum are marked complete.';
    }

    function render() {
        renderYearTabs();
        renderCourses();
        renderOverview();
    }

    semesterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeSemester = Number(button.dataset.semester);
            render();
        });
    });

    yearTabs.addEventListener('keydown', (event) => {
        const currentTab = event.target.closest('.year-tab');
        if (!currentTab) return;

        let nextYear = activeYear;
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') nextYear = (activeYear + 1) % curriculum.length;
        else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') nextYear = (activeYear - 1 + curriculum.length) % curriculum.length;
        else if (event.key === 'Home') nextYear = 0;
        else if (event.key === 'End') nextYear = curriculum.length - 1;
        else return;

        event.preventDefault();
        activeYear = nextYear;
        activeSemester = 0;
        render();
        yearTabs.querySelector(`#year-tab-${activeYear}`).focus();
    });

    semesterTabs.addEventListener('keydown', (event) => {
        let nextSemester = activeSemester;
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') nextSemester = (activeSemester + 1) % semesterButtons.length;
        else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') nextSemester = (activeSemester - 1 + semesterButtons.length) % semesterButtons.length;
        else if (event.key === 'Home') nextSemester = 0;
        else if (event.key === 'End') nextSemester = semesterButtons.length - 1;
        else return;

        event.preventDefault();
        activeSemester = nextSemester;
        render();
        semesterButtons[nextSemester].focus();
    });

    searchInput.addEventListener('input', () => {
        searchQuery = searchInput.value.trim().toLowerCase();
        renderCourses();
    });

    document.addEventListener('keydown', (event) => {
        const activeElement = document.activeElement;
        const isInteractive = ['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON', 'A'].includes(activeElement.tagName)
            || activeElement.isContentEditable;

        if (event.key === '/' && !isInteractive) {
            event.preventDefault();
            searchInput.focus();
        }
        if (event.key === 'Escape' && document.activeElement === searchInput) {
            searchInput.value = '';
            searchQuery = '';
            renderCourses();
            searchInput.blur();
        }
    });

    const studentSwitcherSearch = document.querySelector('#student-switcher-search');
    if (studentSwitcherSearch) {
        const studentSwitcherItems = [...document.querySelectorAll('.student-switcher-item')];
        const studentSwitcherEmpty = document.querySelector('#student-switcher-empty');

        studentSwitcherSearch.addEventListener('input', () => {
            const query = studentSwitcherSearch.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            studentSwitcherItems.forEach((item) => {
                const searchableText = `${item.dataset.studentName} ${item.dataset.studentId}`.toLocaleLowerCase();
                const matches = searchableText.includes(query);
                item.hidden = !matches;
                if (matches) visibleCount += 1;
            });

            studentSwitcherEmpty.hidden = visibleCount > 0;
        });
    }

    render();
})();
