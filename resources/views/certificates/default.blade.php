<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Certificate of Completion</title>
    <style>
        /* 1. Page Reset */
        @page { margin: 0px; }
        body { margin: 0px; padding: 0px; font-family: 'Times New Roman', serif; }

        /* 2. Fixed Border Container (Solves the "2 pages" and "missing border" issues) */
        .border-container {
            position: fixed;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 10px solid #2d3436; /* Outer Dark Border */
            padding: 5px;
            z-index: -1; /* Keeps it behind content if needed */
        }

        .inner-border {
            width: 100%;
            height: 100%; /* Relative to the fixed parent */
            border: 3px solid #D4AF37; /* Inner Gold Border */
            box-sizing: border-box; /* Ensures padding doesn't expand width */
            background-color: #fff;
        }

        /* 3. Content Wrapper (Centers the actual text) */
        .content-wrapper {
            padding: 60px;
            text-align: center;
            width: 100%;
            box-sizing: border-box;
            position: absolute; /* Floats over the border background */
            top: 20px;
        }

        /* 4. Typography */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 100px;
            color: #f0f0f0;
            z-index: -2;
            font-weight: bold;
            opacity: 0.5;
            letter-spacing: 10px;
        }

        .org-name {
            font-family: 'Helvetica', sans-serif;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 3px;
            color: #636e72;
            margin-bottom: 40px;
        }

        .title {
            font-size: 50px;
            font-weight: bold;
            text-transform: uppercase;
            color: #2d3436;
            margin: 0;
            letter-spacing: 2px;
            line-height: 1;
        }

        .subtitle {
            font-size: 20px;
            font-style: italic;
            color: #D4AF37;
            margin-top: 10px;
            margin-bottom: 30px;
        }

        .certify-text { font-size: 16px; color: #555; font-style: italic; }

        .student-name {
            font-family: 'Helvetica', sans-serif;
            font-size: 38px;
            font-weight: bold;
            color: #000;
            margin: 20px auto;
            padding-bottom: 10px;
            border-bottom: 2px solid #D4AF37;
            width: 70%;
        }

        .completion-text { font-size: 16px; color: #555; margin-bottom: 20px; line-height: 1.5; }

        .course-title {
            font-size: 28px;
            font-weight: bold;
            color: #2d3436;
            margin-bottom: 50px;
        }

        /* 5. Footer Table */
        .footer-table { width: 100%; margin-top: 20px; }
        .signature-block { text-align: center; vertical-align: bottom; }
        .signature-line {
            border-top: 1px solid #333;
            width: 80%;
            margin: 0 auto;
            padding-top: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        /* CSS Seal */
        .seal {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 4px double #D4AF37;
            color: #D4AF37;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            line-height: 80px;
            text-transform: uppercase;
            margin: 0 auto;
        }

        .verify-id {
            position: fixed;
            bottom: 35px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #aaa;
            font-family: 'Helvetica', sans-serif;
        }
    </style>
</head>
<body>

    <div class="border-container">
        <div class="inner-border"></div>
    </div>

    <div class="watermark">OFFICIAL</div>

    <div class="content-wrapper">
        
        <div class="org-name">{{ $platform_name }}</div>

        <div class="title">Certificate</div>
        <div class="subtitle">of Completion</div>

        <p class="certify-text">This is to certify that</p>
        
        <div class="student-name">{{ $student_name }}</div>
        
        <p class="completion-text">
            has successfully completed all requirements and coursework <br/>
            prescribed for the online course:
        </p>
        
        <div class="course-title">{{ $course_title }}</div>

        <table class="footer-table">
            <tr>
                <td width="30%" class="signature-block">
                    <div style="margin-bottom: 5px; font-size: 16px;">{{ $date }}</div>
                    <div class="signature-line">Date Issued</div>
                </td>

                <td width="40%" style="text-align: center;">
                    <div class="seal">
                        Verified<br>Secure
                    </div>
                </td>

                <td width="30%" class="signature-block">
                    <div style="font-family: 'Brush Script MT', cursive; font-size: 20px; margin-bottom: 5px;">Director</div>
                    <div class="signature-line">Authorized Signature</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="verify-id">
        Certificate ID: {{ $certificate_id }}
    </div>

</body>
</html>