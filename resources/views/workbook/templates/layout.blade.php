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
                margin-top: 1.42in;
            }
        @elseif (in_array($sheetSlug ?? null, ['rog-midterm-grade', 'rog-final-grade'], true))
            @page {
                margin-top: 1.52in;
            }
        @elseif (($sheetSlug ?? null) === 'grading-sheet-midterm')
            @page {
                margin-top: 1.62in;
            }
        @elseif (in_array($sheetSlug ?? null, ['performance-tasks', 'written-works'], true))
            @page {
                margin: .96in .34in .82in;
            }
        @elseif (($sheetSlug ?? null) === 'student-names')
            @page {
                margin: .96in .34in .82in;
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
                width: 42%;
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
            top: -1.42in;
            height: 1.32in;
            border-bottom: none;
        }

        .pdf-header.grading-header.final-grade-sheet-header {
            top: -1.32in;
        }

        .pdf-header table,
        .pdf-meta {
            width: 100%;
            border-collapse: collapse;
        }

        .pdf-header.grading-header table {
            height: .78in;
            border-bottom: 1px solid #777;
        }

        .grading-header .pdf-logos {
            width: 42%;
            text-align: left;
            white-space: nowrap;
            line-height: 0;
        }

        .grading-header .pdf-logos img {
            display: inline-block;
            width: .58in;
            height: .58in;
            margin-right: 4px;
            object-fit: contain;
            vertical-align: middle;
        }

        .grading-header .pdf-heading {
            padding-left: 8px;
            color: #777;
            font-size: 11pt;
            line-height: 1.08;
            text-align: left;
        }

        .grading-header .pdf-heading strong {
            color: #333;
        }

        .grading-document-heading {
            padding-top: 0;
            text-align: center;
        }

        .grading-header .grading-institute {
            display: block;
            margin-top: 0;
            font-size: 13pt;
        }

        .grading-header .grading-document-title {
            display: block;
            margin-top: 5pt;
            font-size: 14pt;
        }

        .pdf-header td {
            vertical-align: middle;
        }

        .pdf-logos {
            width: 42%;
            white-space: nowrap;
            line-height: 0;
        }

        .pdf-logos img {
            display: inline-block;
            width: .58in;
            height: .58in;
            margin-right: 4px;
            object-fit: contain;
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
        @elseif (in_array($sheetSlug ?? null, ['rog-midterm-grade', 'rog-final-grade'], true))
            .pdf-footer {
                bottom: -.72in;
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

        .pdf-document {
            font-family: Tahoma, sans-serif;
        }

    </style>
</head>
<body class="pdf-document">
    <header @class([
        'pdf-header',
        'student-header' => ($sheetSlug ?? null) === 'student-names',
        'grading-header' => in_array($sheetSlug ?? null, ['grading-sheet-finals', 'grading-sheet-midterm', 'rog-midterm-grade', 'rog-final-grade'], true),
        'final-grade-sheet-header' => ($sheetSlug ?? null) === 'grading-sheet-finals',
        'performance-header' => in_array($sheetSlug ?? null, ['performance-tasks', 'written-works'], true),
    ])>
        @if (in_array($sheetSlug ?? null, ['grading-sheet-finals', 'grading-sheet-midterm', 'rog-midterm-grade', 'rog-final-grade'], true))
            <table>
                <tr>
                    <td class="pdf-logos">
                        @if (extension_loaded('gd'))
                            <img src="{{ public_path('assets/img/partner-catbalogan.png') }}" alt="Catbalogan City">
                            <img src="{{ public_path('assets/img/partner-bagong-pilipinas.png') }}" alt="Bagong Pilipinas">
                            <img src="{{ public_path('assets/img/partner-ched.png') }}" alt="CHED">
                        @else
                            <img src="{{ public_path('assets/img/prospectus-pdf/partner-catbalogan.jpg') }}" alt="Catbalogan City">
                            <img src="{{ public_path('assets/img/prospectus-pdf/partner-bagong-pilipinas.jpg') }}" alt="Bagong Pilipinas">
                            <img src="{{ public_path('assets/img/prospectus-pdf/cccc.jpg') }}" alt="CHED">
                        @endif
                    </td>
                    <td class="pdf-heading">
                        <span>Republic of the Philippines</span><br>
                        <span>Province of Samar</span>
                        <strong>CITY OF CATBALOGAN</strong>
                        <strong>Catbalogan City Community College</strong>
                    </td>
                </tr>
            </table>
            <div class="grading-document-heading">
                <strong class="grading-institute">Office of the Registrar</strong>
                <strong class="grading-document-title">{{ $sheetSlug === 'grading-sheet-finals' ? 'FINAL GRADE SHEET' : ($sheetSlug === 'grading-sheet-midterm' ? 'MID TERM GRADING SHEET' : ($sheetSlug === 'rog-midterm-grade' ? 'MIDTERM REPORT OF GRADES' : 'REPORT OF GRADES')) }}</strong>
            </div>
        @else
            <table>
                <tr>
                    <td class="pdf-logos">
                        @if (extension_loaded('gd'))
                            <img src="{{ public_path('assets/img/partner-catbalogan.png') }}" alt="Catbalogan City">
                            <img src="{{ public_path('assets/img/partner-bagong-pilipinas.png') }}" alt="Bagong Pilipinas">
                            <img src="{{ public_path('assets/img/partner-ched.png') }}" alt="CHED">
                        @else
                            <img src="{{ public_path('assets/img/prospectus-pdf/partner-catbalogan.jpg') }}" alt="Catbalogan City">
                            <img src="{{ public_path('assets/img/prospectus-pdf/partner-bagong-pilipinas.jpg') }}" alt="Bagong Pilipinas">
                            <img src="{{ public_path('assets/img/prospectus-pdf/cccc.jpg') }}" alt="CCCC">
                        @endif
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

    <footer @class([
        'pdf-footer',
        'student-footer' => ($sheetSlug ?? null) === 'student-names',
    ])>
        @if (extension_loaded('gd'))
            <img class="qr" src="{{ public_path('assets/img/QR.png') }}" alt="">
        @else
            <img class="qr" src="{{ public_path('assets/img/prospectus-pdf/QR.jpg') }}" alt="">
        @endif
        <div class="contact">
            <span>Brgy. Payao, Catbalogan City, Samar, Philippines 6700</span>
            <span>09703366759 &nbsp; <a href="https://www.catbalogancity.gov.ph">www.catbalogancity.gov.ph</a> &nbsp; catbalogancitycommunitycollege@gmail.com</span>
        </div>
        @if (extension_loaded('gd'))
            <img class="mark" src="{{ public_path('assets/img/footer1.png') }}" alt="">
            <img class="captivating" src="{{ public_path('assets/img/captivating.png') }}" alt="Captivating Catbalogan">
        @else
            <img class="mark" src="{{ public_path('assets/img/prospectus-pdf/footer1.jpg') }}" alt="">
            <img class="captivating" src="{{ public_path('assets/img/prospectus-pdf/captivating.jpg') }}" alt="Captivating Catbalogan">
        @endif
    </footer>

    @yield('content')

</body>
</html>
