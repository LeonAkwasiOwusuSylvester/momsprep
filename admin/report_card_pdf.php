<?php
require_once("../config/db.php");
require('../fpdf/fpdf.php');

$student_id = $_GET['student_id'] ?? 0;
$exam_id    = $_GET['exam_id']    ?? 0;

if (!$student_id || !$exam_id) {
    die("Invalid request. Please select a student and an exam.");
}

// ── Fetch data ────────────────────────────────────────
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();

if (!$student || !$exam) {
    die("Record not found.");
}

$stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = ?");
$stmt->bind_param("i", $student['class_id']);
$stmt->execute();
$class_name = $stmt->get_result()->fetch_assoc()['class_name'] ?? 'N/A';

$stmt = $conn->prepare("
    SELECT s.subject_name, r.score
    FROM results r
    JOIN subjects s ON r.subject_id = s.id
    WHERE r.student_id = ? AND r.exam_id = ?
    ORDER BY s.subject_name ASC
");
$stmt->bind_param("ii", $student_id, $exam_id);
$stmt->execute();
$results_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ── Grade helper ──────────────────────────────────────
function getGrade(float $score): string {
    return match(true) {
        $score >= 90 => 'A+',
        $score >= 80 => 'A',
        $score >= 70 => 'B+',
        $score >= 60 => 'B',
        $score >= 50 => 'C',
        default      => 'F',
    };
}

// ── Compute totals ─────────────────────────────────────
$total   = 0;
$count   = 0;
foreach ($results_data as $r) { $total += $r['score']; $count++; }
$average = $count > 0 ? round($total / $count, 1) : 0;
$passed  = $average >= 50;

// ── Colour palette (Moms Prep: Slate Navy & Crimson) ───
define('C_PRIMARY_R', 15);   define('C_PRIMARY_G',  23);  define('C_PRIMARY_B',  42);  // #0f172a
define('C_ACCENT_R',  222);  define('C_ACCENT_G',   51);  define('C_ACCENT_B',   51);  // #de3333
define('C_WHITE_R',   255);  define('C_WHITE_G',   255);  define('C_WHITE_B',   255);  // #ffffff
define('C_OFFWH_R',   248);  define('C_OFFWH_G',   250);  define('C_OFFWH_B',   252);  // #f8fafc
define('C_BORDER_R',  226);  define('C_BORDER_G',  232);  define('C_BORDER_B',  240);  // #e2e8f0
define('C_MID_R',     71);   define('C_MID_G',      85);  define('C_MID_B',     105);  // #475569
define('C_PASS_R',    22);   define('C_PASS_G',    163);  define('C_PASS_B',    74);   // #16a34a
define('C_FAIL_R',    220);  define('C_FAIL_G',     38);  define('C_FAIL_B',    38);   // #dc2626

// ════════════════════════════════════════════════════════
// CUSTOM PDF CLASS
// ════════════════════════════════════════════════════════
class ReportCardPDF extends FPDF {

    // ── Page margins ─────────────────────────────────
    public float $ml = 14;  // left
    public float $mr = 14;  // right
    public float $pw;        // printable width (set in constructor)

    function __construct() {
        parent::__construct('P', 'mm', 'A4');
        $this->pw = 210 - $this->ml - $this->mr;
    }

    // ── Helpers ──────────────────────────────────────
    function setPrimary() { $this->SetTextColor(C_PRIMARY_R, C_PRIMARY_G, C_PRIMARY_B);  }
    function setAccent()  { $this->SetTextColor(C_ACCENT_R,  C_ACCENT_G,  C_ACCENT_B);  }
    function setMid()     { $this->SetTextColor(C_MID_R,     C_MID_G,     C_MID_B);   }
    function setWhite()   { $this->SetTextColor(C_WHITE_R,   C_WHITE_G,   C_WHITE_B); }
    function setPass()    { $this->SetTextColor(C_PASS_R,    C_PASS_G,    C_PASS_B);  }
    function setFail()    { $this->SetTextColor(C_FAIL_R,    C_FAIL_G,    C_FAIL_B);  }

    function fillPrimary(){ $this->SetFillColor(C_PRIMARY_R, C_PRIMARY_G, C_PRIMARY_B);  }
    function fillAccent() { $this->SetFillColor(C_ACCENT_R,  C_ACCENT_G,  C_ACCENT_B);  }
    function fillOffWh()  { $this->SetFillColor(C_OFFWH_R,   C_OFFWH_G,   C_OFFWH_B);  }
    function fillBorder() { $this->SetFillColor(C_BORDER_R,  C_BORDER_G,  C_BORDER_B); }
    function fillWhite()  { $this->SetFillColor(C_WHITE_R,   C_WHITE_G,   C_WHITE_B);  }
    function fillPass()   { $this->SetFillColor(240, 253, 244); } // #f0fdf4
    function fillFail()   { $this->SetFillColor(254, 242, 242); } // #fef2f2

    function drawAccent() { $this->SetDrawColor(C_ACCENT_R,  C_ACCENT_G,  C_ACCENT_B); }
    function drawBorder() { $this->SetDrawColor(C_BORDER_R,  C_BORDER_G,  C_BORDER_B); }
    function drawPrimary(){ $this->SetDrawColor(C_PRIMARY_R, C_PRIMARY_G, C_PRIMARY_B); }

    // Score-semantic colour
    function setScoreColor(float $score) {
        if ($score >= 75)      { $this->SetTextColor(C_PASS_R, C_PASS_G, C_PASS_B); }
        elseif ($score >= 50)  { $this->SetTextColor(217, 119, 6); } // Amber #d97706
        else                   { $this->SetTextColor(C_FAIL_R, C_FAIL_G, C_FAIL_B); }
    }
    function setScoreFill(float $score) {
        if ($score >= 75)      { $this->SetFillColor(240, 253, 244); }
        elseif ($score >= 50)  { $this->SetFillColor(254, 243, 199); } // Amber bg #fef3c7
        else                   { $this->SetFillColor(254, 242, 242); }
    }

    // ── HEADER BAND ──────────────────────────────────
    function drawHeader(): void {
        // Slate Navy background rectangle (full width, 42mm tall)
        $this->fillPrimary();
        $this->drawPrimary();
        $this->Rect(0, 0, 210, 42, 'F');

        // Crimson bottom stripe (3mm)
        $this->fillAccent();
        $this->Rect(0, 39, 210, 3, 'F');

        // School name (Using Arial Bold to mimic Poppins)
        $this->SetFont('Arial', 'B', 22);
        $this->setWhite();
        $this->SetXY(0, 8);
        $this->Cell(210, 10, 'MOMS PREPARATORY', 0, 1, 'C');

        // Sub-label in Crimson
        $this->SetFont('Arial', 'B', 8);
        $this->setAccent();
        $this->SetXY(0, 19);
        $this->Cell(210, 5, 'OFFICIAL ACADEMIC REPORT CARD', 0, 1, 'C');

        // Decorative divider line
        $this->drawAccent();
        $this->SetLineWidth(0.4);
        $this->Line(60, 26, 150, 26);

        // Tagline
        $this->SetFont('Arial', '', 8);
        $this->setWhite();
        $this->SetXY(0, 29);
        $this->Cell(210, 6, 'Knowledge, Character, Success', 0, 1, 'C');

        // Reset line width
        $this->SetLineWidth(0.2);
    }

    // ── STUDENT INFO STRIP ────────────────────────────
    function drawStudentInfo(array $student, string $class_name, array $exam): void {
        $y = 48;

        // Off-white background band
        $this->fillOffWh();
        $this->drawBorder();
        $this->Rect($this->ml, $y, $this->pw, 24, 'FD');

        // Crimson left accent bar
        $this->fillAccent();
        $this->Rect($this->ml, $y, 2.5, 24, 'F');

        $col1x = $this->ml + 6;
        $col2x = $this->ml + 6 + 90;

        // Row 1
        $this->SetXY($col1x, $y + 4);
        $this->SetFont('Arial', 'B', 8);
        $this->setMid();
        $this->Cell(28, 5, 'STUDENT NAME', 0, 0);
        
        $this->SetFont('Arial', 'B', 12);
        $this->setPrimary();
        $this->Cell(60, 5, strtoupper($student['first_name'] . ' ' . $student['last_name']), 0, 0);

        $this->SetXY($col2x, $y + 4);
        $this->SetFont('Arial', 'B', 8);
        $this->setMid();
        $this->Cell(22, 5, 'STUDENT ID', 0, 0);
        
        $this->SetFont('Arial', 'B', 10);
        $this->setPrimary();
        $this->Cell(0, 5, $student['student_id'] ?? 'N/A', 0, 0);

        // Row 2
        $this->SetXY($col1x, $y + 13);
        $this->SetFont('Arial', 'B', 8);
        $this->setMid();
        $this->Cell(28, 5, 'CLASS', 0, 0);
        
        $this->SetFont('Arial', '', 10);
        $this->setPrimary();
        $this->Cell(60, 5, $class_name, 0, 0);

        $this->SetXY($col2x, $y + 13);
        $this->SetFont('Arial', 'B', 8);
        $this->setMid();
        $this->Cell(22, 5, 'EXAMINATION', 0, 0);
        
        $this->SetFont('Arial', '', 10);
        $this->setPrimary();
        $this->Cell(0, 5, $exam['exam_name'] . '  (' . $exam['year'] . ')', 0, 0);
    }

    // ── SECTION HEADING ──────────────────────────────
    function drawSectionHeading(string $label, float $y): void {
        $this->SetFont('Arial', 'B', 8);
        $this->setAccent();
        $this->SetXY($this->ml, $y);
        $this->Cell(16, 4, $label, 0, 0);

        // Thin line extending to right
        $this->drawBorder();
        $this->SetLineWidth(0.2);
        $this->Line($this->ml + 30, $y + 2, $this->ml + $this->pw, $y + 2);
    }

    // ── RESULTS TABLE ────────────────────────────────
    function drawResultsTable(array $rows, float $startY): float {
        $x      = $this->ml;
        $y      = $startY;
        $wSubj  = $this->pw * 0.52;   // 52% for subject
        $wScore = $this->pw * 0.24;   // 24% for score
        $wGrade = $this->pw * 0.24;   // 24% for grade
        $rowH   = 9;

        // ── Table header ─────────────────────────────
        $this->fillPrimary();
        $this->SetTextColor(C_WHITE_R, C_WHITE_G, C_WHITE_B);
        $this->SetFont('Arial', 'B', 8.5);
        $this->drawBorder();

        $this->SetXY($x, $y);
        $this->Cell($wSubj,  $rowH, '  SUBJECT',          1, 0, 'L', true);
        $this->Cell($wScore, $rowH, 'SCORE / 100',         1, 0, 'C', true);
        $this->Cell($wGrade, $rowH, 'GRADE',               1, 1, 'C', true);

        $y += $rowH;

        // ── Subject rows ─────────────────────────────
        $this->drawBorder();
        $this->SetFont('Arial', '', 9.5);

        foreach ($rows as $i => $row) {
            $score = (float)$row['score'];
            $grade = getGrade($score);

            // Alternate row background
            if ($i % 2 === 0) {
                $this->fillWhite();
            } else {
                $this->fillOffWh();
            }

            // Subject cell (primary text)
            $this->setPrimary();
            $this->SetFont('Arial', 'B', 9);
            $this->SetXY($x, $y);
            $this->Cell($wSubj, $rowH, '  ' . $row['subject_name'], 1, 0, 'L', true);

            // Score cell — semantic colour
            $this->setScoreFill($score);
            $this->SetFont('Arial', 'B', 10);
            $this->setScoreColor($score);
            $this->Cell($wScore, $rowH, number_format($score, 1), 1, 0, 'C', true);

            // Grade cell
            $this->Cell($wGrade, $rowH, $grade, 1, 1, 'C', true);

            $y += $rowH;
        }

        return $y; // return final Y for callers
    }

    // ── SUMMARY BAR ──────────────────────────────────
    function drawSummary(float $total, float $average, bool $passed, int $count, float $startY): void {
        $x     = $this->ml;
        $y     = $startY + 4;
        $wL    = $this->pw * 0.52;
        $wR    = $this->pw * 0.48;
        $rowH  = 10;

        // Off-white background
        $this->fillOffWh();
        $this->drawBorder();
        $this->Rect($x, $y, $this->pw, $rowH * 2 + 2, 'FD');

        // Total row
        $this->SetFont('Arial', 'B', 9);
        $this->setMid();
        $this->SetXY($x + 4, $y + 1.5);
        $this->Cell($wL - 4, $rowH - 1, 'TOTAL MARKS', 0, 0);
        $this->SetFont('Arial', 'B', 14);
        $this->setPrimary();
        $this->Cell($wR, $rowH - 1, number_format($total, 1), 0, 0, 'C');

        // Average row
        $this->SetFont('Arial', 'B', 9);
        $this->setMid();
        $this->SetXY($x + 4, $y + $rowH + 1.5);
        $this->Cell($wL - 4, $rowH - 1, 'CLASS AVERAGE  (' . $count . ' subjects)', 0, 0);
        $this->SetFont('Arial', 'B', 14);
        $this->setPrimary();
        $this->Cell($wR, $rowH - 1, $average . '%', 0, 0, 'C');

        // Divider between total/avg
        $this->drawBorder();
        $this->Line($x, $y + $rowH, $x + $this->pw, $y + $rowH);

        // ── PASS / FAIL badge ────────────────────────
        $badgeY = $y + $rowH * 2 + 8;
        $badgeW = 50;
        $badgeX = 210 / 2 - $badgeW / 2;

        if ($passed) {
            $this->fillPass();
            $this->SetDrawColor(C_PASS_R, C_PASS_G, C_PASS_B);
            $this->setPass();
        } else {
            $this->fillFail();
            $this->SetDrawColor(C_FAIL_R, C_FAIL_G, C_FAIL_B);
            $this->setFail();
        }

        $this->SetLineWidth(0.4);
        $this->Rect($badgeX, $badgeY, $badgeW, 12, 'FD');
        $this->SetFont('Arial', 'B', 14);
        $this->SetXY($badgeX, $badgeY + 1.5);
        $this->Cell($badgeW, 9, $passed ? 'PASS' : 'FAIL', 0, 1, 'C');

        $this->SetLineWidth(0.2);
    }

    // ── PERFORMANCE INDICATORS ───────────────────────
    function drawPerformanceKey(float $y): void {
        $this->SetFont('Arial', 'B', 7);
        $this->setMid();
        $this->SetXY($this->ml, $y);
        $this->Cell(0, 4, 'GRADING SCALE', 0, 1);

        // Updated Colors for Moms Prep
        $grades = [
            ['A+', '90-100', 220, 252, 231, C_PASS_R, C_PASS_G, C_PASS_B], // Green
            ['A',  '80-89',  220, 252, 231, C_PASS_R, C_PASS_G, C_PASS_B], // Green
            ['B+', '70-79',  224, 242, 254, 2,    132, 199],   // Blue
            ['B',  '60-69',  224, 242, 254, 2,    132, 199],   // Blue
            ['C',  '50-59',  254, 243, 199, 217,  119, 6],     // Amber
            ['F',  '0-49',   254, 242, 242, C_FAIL_R, C_FAIL_G, C_FAIL_B], // Red
        ];

        $this->SetFont('Arial', '', 7.5);
        $bx = $this->ml;
        $by = $y + 5;
        $bw = $this->pw / count($grades) - 1;

        foreach ($grades as $g) {
            [$label, $range, $fr, $fg, $fb, $tr, $tg, $tb] = $g;
            $this->SetFillColor($fr, $fg, $fb);
            $this->SetDrawColor($tr, $tg, $tb);
            $this->SetTextColor($tr, $tg, $tb);
            $this->SetXY($bx, $by);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($bw, 7, $label, 1, 0, 'C', true);
            $this->SetXY($bx, $by + 7);
            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(100, 100, 100);
            $this->Cell($bw, 4, $range, 0, 0, 'C');
            $bx += $bw + 1;
        }
    }

    // ── FOOTER ───────────────────────────────────────
    function Footer(): void {
        $this->SetY(-18);

        // Line above footer
        $this->drawAccent();
        $this->SetLineWidth(0.4);
        $this->Line($this->ml, $this->GetY(), $this->ml + $this->pw, $this->GetY());
        $this->SetLineWidth(0.2);
        $this->Ln(2);

        $this->SetFont('Arial', 'I', 7.5);
        $this->setMid();
        $this->Cell(0, 5, 'This is a computer-generated report card.  Generated on: ' . date('d F Y, g:i A') . '  |  Moms Preparatory SMS', 0, 1, 'C');
        $this->SetFont('Arial', '', 7);
        $this->Cell(0, 4, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }
}

// ════════════════════════════════════════════════════════
// BUILD PDF
// ════════════════════════════════════════════════════════
$pdf = new ReportCardPDF();
$pdf->SetMargins($pdf->ml, 14, $pdf->mr);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

// 1. Header band
$pdf->drawHeader();

// 2. Student info strip
$pdf->drawStudentInfo($student, $class_name, $exam);

// 3. Section label: Results
$pdf->drawSectionHeading('SUBJECT RESULTS', 78);

// 4. Results table (starts at y=84)
$tableEndY = $pdf->drawResultsTable($results_data, 84);

// 5. Summary
$pdf->drawSummary($total, $average, $passed, $count, $tableEndY);

// 6. Grading key
$keyY = $tableEndY + 42;
$pdf->drawPerformanceKey($keyY);

// 7. Signatures section
$sigY = $keyY + 28;
$pdf->SetFont('Arial', '', 8.5);
$pdf->setPrimary();

$sigLabels = ["Class Teacher's Signature", "Head Teacher's Signature", "Date Issued"];
$sigW      = $pdf->pw / 3;
$sigX      = $pdf->ml;
foreach ($sigLabels as $lbl) {
    // Line
    $pdf->SetDrawColor(C_PRIMARY_R, C_PRIMARY_G, C_PRIMARY_B);
    $pdf->Line($sigX + 4, $sigY + 8, $sigX + $sigW - 4, $sigY + 8);
    // Label
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->setMid();
    $pdf->SetXY($sigX, $sigY + 10);
    $pdf->Cell($sigW, 5, $lbl, 0, 0, 'C');
    $sigX += $sigW;
}

// ── Output ────────────────────────────────────────────
$filename = $student['first_name'] . '_' . $student['last_name'] . '_Report_Card.pdf';
$pdf->Output('I', $filename);