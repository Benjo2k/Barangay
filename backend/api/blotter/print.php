<?php
require_once dirname(__DIR__, 2) . '/session_check.php';
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Blotter.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid blotter ID.';
    exit;
}

$model = new Blotter($pdo);
$blotter = $model->findById($id);

if (!$blotter) {
    http_response_code(404);
    echo 'Blotter record not found.';
    exit;
}

try {
    $participants = $model->getParticipants($id);
} catch (Throwable $t) {
    error_log('Blotter print participants error: ' . $t->getMessage());
    $participants = [];
}

function formatDateValue(?string $value, string $format): string {
    if (!$value) return '—';
    try {
        $dt = new DateTime($value);
        return $dt->format($format);
    } catch (Exception $e) {
        return $value;
    }
}

function formatParticipantName(array $row): string {
    if (!empty($row['isResident'])) {
        $name = trim(implode(' ', array_filter([
            $row['Firstname'] ?? '',
            $row['Middlename'] ?? '',
            $row['Lastname'] ?? ''
        ])));
        return $name !== '' ? $name : 'Resident #' . ($row['Resident_ID'] ?? 'N/A');
    }

    $name = trim(implode(' ', array_filter([
        $row['First_name'] ?? '',
        $row['Middle_name'] ?? '',
        $row['Last_name'] ?? ''
    ])));
    return $name !== '' ? $name : 'Non-resident';
}

$incidentTime = formatDateValue($blotter['blotterTime'] ?? null, 'F j, Y \\a\\t g:i A');
$filedDate = formatDateValue($blotter['blotterFileDate'] ?? null, 'F j, Y');
$status = $blotter['status'] ?? 'Pending';
$purok = $blotter['blotterPurok'] ? 'Purok ' . $blotter['blotterPurok'] : '—';

$participantHtml = '';
if (!empty($participants)) {
    foreach ($participants as $participant) {
        $participantHtml .= '<tr>';
        $participantHtml .= '<td>' . htmlspecialchars(formatParticipantName($participant)) . '</td>';
        $participantHtml .= '<td>' . htmlspecialchars($participant['Role'] ?? 'Witness') . '</td>';
        $participantHtml .= '<td>' . htmlspecialchars($participant['Handled_by'] ?? '—') . '</td>';
        $participantHtml .= '</tr>';
    }
} else {
    $participantHtml = '<tr><td colspan="3" style="text-align:center;color:#666;">No participants recorded.</td></tr>';
}

$description = nl2br(htmlspecialchars($blotter['blotterDescription'] ?? 'No incident description provided.'));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Blotter Case <?= htmlspecialchars($blotter['blotterCode'] ?? 'Details'); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 30px;
            background: #f5f5f7;
            color: #111827;
        }
        .document {
            background: #fff;
            padding: 28px 32px;
            border-radius: 14px;
            max-width: 900px;
            margin: 0 auto;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.12);
        }
        header {
            text-align: center;
            margin-bottom: 25px;
        }
        header h1 {
            margin: 0;
            font-size: 26px;
        }
        header p {
            margin: 6px 0 0;
            color: #6b7280;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .meta-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 14px;
            background: #f9fafb;
        }
        .meta-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6b7280;
            margin-bottom: 6px;
        }
        .meta-value {
            font-size: 15px;
            font-weight: 600;
            color: #111827;
        }
        .section {
            margin-top: 24px;
        }
        .section h2 {
            margin: 0 0 10px;
            font-size: 18px;
            color: #111827;
        }
        .description-box {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            line-height: 1.6;
            background: #fff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #e5e7eb;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #f3f4f6;
            font-size: 12px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #4b5563;
        }
        .footer-note {
            margin-top: 35px;
            font-size: 12px;
            color: #6b7280;
            text-align: center;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .document { box-shadow: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="document">
        <header>
            <h1>Blotter Report</h1>
            <p>Case Code: <strong><?= htmlspecialchars($blotter['blotterCode'] ?? 'N/A'); ?></strong></p>
        </header>

        <section class="meta-grid">
            <div class="meta-card">
                <div class="meta-label">Incident Time</div>
                <div class="meta-value"><?= htmlspecialchars($incidentTime); ?></div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Filed Date</div>
                <div class="meta-value"><?= htmlspecialchars($filedDate); ?></div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Status</div>
                <div class="meta-value"><?= htmlspecialchars($status); ?></div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Purok</div>
                <div class="meta-value"><?= htmlspecialchars($purok); ?></div>
            </div>
        </section>

        <section class="section">
            <h2>Incident Description</h2>
            <div class="description-box"><?= $description; ?></div>
        </section>

        <section class="section">
            <h2>Participants</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Handled By</th>
                    </tr>
                </thead>
                <tbody>
                    <?= $participantHtml; ?>
                </tbody>
            </table>
        </section>

        <div class="footer-note">
            Generated on <?= date('F j, Y \\a\\t g:i A'); ?> |
            <?= htmlspecialchars($_SESSION['name'] ?? 'Barangay System'); ?>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(() => window.print(), 300);
        });
        window.addEventListener('afterprint', function () {
            window.close();
        });
    </script>
</body>
</html>
