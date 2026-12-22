@extends('layouts.app')

@section('title', 'Compute GWA')

@section('content')
    <main class="page-shell gwa-page">
        <section class="welcome-row" aria-labelledby="gwa-title">
            <div class="welcome-copy">
                <div class="eyebrow"><span class="eyebrow-line"></span> REGISTRAR WORKSPACE <span class="eyebrow-year">GRADE TOOL</span></div>
                <h1 id="gwa-title">Compute GWA.</h1>
                <p class="welcome-intro">Choose a program, year, and semester to load its official prospectus courses. GWA = total of (final grade × units) ÷ total units.</p>
            </div>
        </section>

        <section class="gwa-panel gwa-selection-panel" aria-labelledby="gwa-selection-title">
            <div class="gwa-panel-heading">
                <div>
                    <span class="gwa-eyebrow">CURRICULUM</span>
                    <h2 id="gwa-selection-title">Choose a semester</h2>
                </div>
                <p>Course code, title, and units are loaded from the selected program prospectus.</p>
            </div>
            <form method="GET" action="{{ route('registrar.gwa.index') }}" class="gwa-selection-form">
                <label>
                    <span>Program</span>
                    <select name="program" required>
                        @foreach ($programOptions as $programCode => $programName)
                            <option value="{{ $programCode }}" @selected($program === $programCode)>{{ $programCode }} · {{ $programName }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Year level</span>
                    <select name="year" required>
                        @foreach ($yearOptions as $yearOptionIndex => $yearLabel)
                            <option value="{{ $yearOptionIndex }}" @selected($yearIndex === $yearOptionIndex)>{{ \Illuminate\Support\Str::title(strtolower($yearLabel)) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Semester</span>
                    <select name="semester" required>
                        @foreach ($semesterOptions as $semesterOptionIndex => $semesterLabel)
                            <option value="{{ $semesterOptionIndex }}" @selected($semesterIndex === $semesterOptionIndex)>{{ \Illuminate\Support\Str::title(strtolower($semesterLabel)) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="primary-link gwa-load-button" type="submit">Load courses <span aria-hidden="true">→</span></button>
            </form>
        </section>

        <section class="gwa-panel gwa-course-panel" aria-labelledby="gwa-courses-title">
            <div class="gwa-panel-heading">
                <div>
                    <span class="gwa-eyebrow">{{ $program }} · {{ \Illuminate\Support\Str::title(strtolower($yearOptions[$yearIndex])) }} · {{ \Illuminate\Support\Str::title(strtolower($semesterOptions[$semesterIndex])) }}</span>
                    <h2 id="gwa-courses-title">Enter final grades</h2>
                </div>
                <p>PE/PATHFit and NSTP are excluded. Final percentage grades are weighted directly by units; no grade-point conversion is applied.</p>
            </div>

            @if ($errors->any())
                <div class="gwa-validation-message" role="alert">
                    <strong>Please check the form:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('registrar.gwa.store') }}">
                @csrf
                <input type="hidden" name="program" value="{{ $program }}">
                <input type="hidden" name="year" value="{{ $yearIndex }}">
                <input type="hidden" name="semester" value="{{ $semesterIndex }}">
                <div class="gwa-table-wrap">
                    <table class="gwa-table">
                        <thead>
                            <tr>
                                <th scope="col">COURSE CODE</th>
                                <th scope="col">COURSE TITLE</th>
                                <th scope="col">UNITS</th>
                                <th scope="col">FINAL GRADE (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($courses as $courseIndex => $course)
                                <tr>
                                    <td class="gwa-course-code">{{ $course['code'] }}</td>
                                    <td>{{ $course['title'] }}</td>
                                    <td>{{ $course['units'] }}</td>
                                    <td>
                                        <input
                                            class="gwa-grade-input"
                                            type="number"
                                            inputmode="decimal"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            name="grades[{{ $courseIndex }}]"
                                            value="{{ old('grades.'.$courseIndex) }}"
                                            placeholder="0.00"
                                            aria-label="Final grade for {{ $course['code'] }} — {{ $course['title'] }}"
                                            @if ($errors->has('grades.'.$courseIndex)) aria-invalid="true" @endif
                                            required
                                        >
                                        @error('grades.'.$courseIndex)
                                            <span class="gwa-field-error">{{ $message }}</span>
                                        @enderror
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="gwa-empty-state" colspan="4">No GWA-eligible courses are listed for this semester.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($courses !== [])
                    <div class="gwa-form-footer">
                        <span>Enter final grades from 0 to 100, with up to 2 decimal places. No grades are saved to student records.</span>
                        <button class="primary-link gwa-compute-button" type="submit">Compute GWA <span aria-hidden="true">→</span></button>
                    </div>
                @endif
            </form>
        </section>

        @if (is_array($gwaResult))
            <section class="gwa-result-panel" aria-labelledby="gwa-result-title" aria-live="polite">
                <div>
                    <span class="gwa-eyebrow">SEMESTER RESULT</span>
                    <h2 id="gwa-result-title">General Weighted Average</h2>
                    <p>{{ number_format($gwaResult['total_weighted_grade'], 2) }} weighted grade ÷ {{ $gwaResult['total_units'] }} eligible units.</p>
                </div>
                <strong class="gwa-result-value">{{ number_format($gwaResult['gwa'], 2) }}</strong>
                <div class="gwa-table-wrap gwa-result-table-wrap">
                    <table class="gwa-table">
                        <thead>
                            <tr>
                                <th scope="col">COURSE CODE</th>
                                <th scope="col">COURSE TITLE</th>
                                <th scope="col">UNITS</th>
                                <th scope="col">FINAL GRADE (%)</th>
                                <th scope="col">GRADE × UNITS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gwaResult['courses'] as $course)
                                <tr>
                                    <td class="gwa-course-code">{{ $course['code'] }}</td>
                                    <td>{{ $course['title'] }}</td>
                                    <td>{{ $course['units'] }}</td>
                                    <td>{{ $course['final_grade'] }}</td>
                                    <td>{{ number_format($course['weighted_grade'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </main>
@endsection
