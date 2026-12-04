<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 1.12in .34in .82in;
        }

        @if (($sheetSlug ?? null) === 'grading-sheet-finals')
            @page {
                margin: 0 .34in .82in;
            }
        @elseif (in_array($sheetSlug ?? null, ['performance-tasks', 'written-works'], true))
            @page {
                margin: .96in .34in .82in;
            }
        @elseif (($sheetSlug ?? null) === 'student-names')
            @page {
                margin: .96in .34in .82in;
            }
        @elseif (($sheetSlug ?? null) === 'grading-sheet-midterm')
            @page {
                margin-top: 1.95in;
            }
        @elseif (in_array($sheetSlug ?? null, ['rog-midterm-grade', 'rog-final-grade'], true))
            @page {
                margin-top: 1.72in;
            }
        @endif

        body {
            color: #202020;
            font-family: Arial, sans-serif;
            font-size: 8pt;
        }

        .pdf-header {
            position: fixed;
            top: -.88in;
            right: 0;
            left: 0;
            height: .78in;
            border-bottom: 1px solid #777;
        }

        .pdf-header.student-header {
            top: -.84in;
        }

        @if (in_array($sheetSlug ?? null, ['performance-tasks', 'written-works'], true))
            .pdf-header.performance-header {
                top: -.80in;
            }

            .pdf-header.performance-header .pdf-logos {
                padding-left: .12in;
                padding-right: 0;
                width: 20%;
                white-space: nowrap;
            }

            .pdf-header.performance-header table {
                table-layout: fixed;
            }

            .pdf-header.performance-header .pdf-logos img:last-child {
                margin-right: 0;
            }

            .pdf-header.performance-header .pdf-heading {
                padding-left: 0;
            }
        @endif

        .pdf-header.grading-header {
            top: -1.65in;
            height: 1.55in;
            border-bottom: none;
            text-align: center;
        }

        .pdf-header.rog-header {
            top: -1.59in;
        }

        .pdf-header table,
        .pdf-meta {
            width: 100%;
            border-collapse: collapse;
        }

        .pdf-header.grading-header table {
            height: 100%;
        }

        .grading-header .pdf-logos {
            width: 100%;
            height: .46in;
            text-align: center;
            white-space: nowrap;
        }

        .grading-header .pdf-logos img {
            max-width: .42in;
            max-height: .42in;
            margin: 0 3px;
        }

        .grading-header .pdf-heading {
            padding-left: 0;
            color: #202020;
            font-size: 9pt;
            line-height: 1.02;
            text-align: center;
        }

        .grading-header .pdf-heading strong {
            color: #111;
        }

        .grading-header .grading-institute {
            display: block;
            margin-top: 2pt;
            font-size: 13pt;
        }

        .grading-header .grading-document-title {
            display: block;
            margin-top: 2pt;
            font-size: 14pt;
        }

        .pdf-header td {
            vertical-align: middle;
        }

        .pdf-logos {
            width: 28%;
        }

        .pdf-logos img {
            max-width: .66in;
            max-height: .65in;
            margin-right: 5px;
            vertical-align: middle;
        }

        .pdf-heading {
            padding-left: 8px;
            color: #777;
            font-size: 11pt;
            line-height: 1.08;
        }

        .pdf-heading strong {
            display: block;
            color: #333;
        }

        .pdf-footer {
            position: fixed;
            right: 0;
            bottom: -.62in;
            left: 0;
            height: .64in;
            border-top: 1px solid #888;
        }

        .pdf-footer.student-footer {
            bottom: -.70in;
        }

        @if (in_array($sheetSlug ?? null, ['grading-sheet-finals', 'performance-tasks', 'written-works'], true))
            .pdf-footer {
                bottom: -.75in;
            }
        @endif

        .pdf-footer .qr {
            position: absolute;
            top: .05in;
            left: 0;
            width: .48in;
            height: .48in;
        }

        .pdf-footer .contact {
            position: absolute;
            top: .09in;
            left: .62in;
            width: 4.55in;
            color: #666;
            font-size: 7.5pt;
            white-space: nowrap;
        }

        .pdf-footer .contact span {
            display: block;
            line-height: 1.3;
        }

        .pdf-footer .contact a {
            color: #55a1dc;
            text-decoration: none;
        }

        .pdf-footer .captivating {
            position: absolute;
            top: .09in;
            right: 0;
            width: 1.9in;
            max-height: .42in;
        }

        .pdf-footer .mark {
            position: absolute;
            top: .14in;
            right: 2.08in;
            width: .32in;
            height: .32in;
        }

        @if (in_array($sheetSlug ?? null, ['student-names', 'attendance-record', 'performance-tasks', 'written-works', 'major-exams'], true))
            .pdf-document {
                font-family: Tahoma, sans-serif;
            }
        @else
            .pdf-document {
                font-family: Calibri, sans-serif;
            }
        @endif

        @if (in_array($sheetSlug ?? null, ['rog-midterm-grade', 'rog-final-grade'], true))
            .rog-course-meta,
            .rog-grade-scale {
                font-family: Tahoma, sans-serif;
            }
        @endif

    </style>
</head>
<body class="pdf-document">
    @if (($sheetSlug ?? null) !== 'grading-sheet-finals')
        <header @class([
            'pdf-header',
            'student-header' => ($sheetSlug ?? null) === 'student-names',
            'grading-header' => in_array($sheetSlug ?? null, ['grading-sheet-midterm', 'rog-midterm-grade', 'rog-final-grade'], true),
            'rog-header' => ($sheetSlug ?? null) === 'rog-midterm-grade',
            'performance-header' => in_array($sheetSlug ?? null, ['performance-tasks', 'written-works'], true),
        ])>
            @if (in_array($sheetSlug ?? null, ['grading-sheet-midterm', 'rog-midterm-grade', 'rog-final-grade'], true))
                <table>
                    <tr>
                        <td class="pdf-logos">
                            <img src="{{ public_path('assets/img/citycatba.jpg') }}" alt="">
                            <img src="{{ public_path('assets/img/bagongpilipinas.png') }}" alt="">
                            <img src="{{ public_path('assets/img/cccc.png') }}" alt="">
                        </td>
                    </tr>
                    <tr>
                        <td class="pdf-heading">
                            <span>Republic of the Philippines</span><br>
                            <span>Province of Samar</span>
                            <strong>City of Catbalogan</strong>
                            <strong>Catbalogan City Community College</strong>
                            <strong class="grading-institute">Institute of Criminal Justice Education and Safety</strong>
                            <strong class="grading-document-title">{{ $sheetSlug === 'rog-midterm-grade' ? 'MIDTERM REPORT OF GRADES' : ($sheetSlug === 'rog-final-grade' ? 'REPORT OF GRADES' : 'MID TERM GRADING SHEET') }}</strong>
                        </td>
                    </tr>
                </table>
            @else
                <table>
                    <tr>
                        <td class="pdf-logos">
                            <img src="{{ public_path('assets/img/citycatba.jpg') }}" alt="">
                            <img src="{{ public_path('assets/img/bagongpilipinas.png') }}" alt="">
                            <img src="{{ public_path('assets/img/cccc.png') }}" alt="">
                        </td>
                        <td class="pdf-heading">
                            <span>Republic of the Philippines</span><br>
                            <span>Province of Samar</span>
                            <strong>CITY OF CATBALOGAN</strong>
                            <strong>Catbalogan City Community College</strong>
                        </td>
                    </tr>
                </table>
            @endif
        </header>
    @endif

    <footer @class([
        'pdf-footer',
        'student-footer' => ($sheetSlug ?? null) === 'student-names',
    ])>
        <img class="qr" src="{{ public_path('assets/img/QR.png') }}" alt="">
        <div class="contact">
            <span>Brgy. Payao, Catbalogan City, Samar, Philippines 6700</span>
            <span>09703366759 &nbsp; <a href="https://www.catbalogancity.gov.ph">www.catbalogancity.gov.ph</a> &nbsp; catbalogancitycommunitycollege@gmail.com</span>
        </div>
        <img class="mark" src="{{ public_path('assets/img/footer1.png') }}" alt="">
        <img class="captivating" src="{{ public_path('assets/img/captivating.png') }}" alt="">
    </footer>

    @yield('content')

</body>
</html>
