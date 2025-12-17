<?php
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Official.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

try {
    $official = new Official($pdo);

    $search = trim($_GET['search'] ?? '');
    $position = trim($_GET['position'] ?? '');
    $filters = [
        'search' => $search,
        'position' => $position
    ];

    $separated = $official->getSeparatedOfficials($filters);
    $expiringSoon = $official->getExpiringSoon(30);

    $activePositions = [];
    foreach ($separated['active'] as $activeOfficial) {
        $posKey = strtolower(trim($activeOfficial['position'] ?? ''));
        if ($posKey !== '') {
            $activePositions[$posKey] = true;
        }
    }

    $latestArchivedByPosition = [];
    foreach ($separated['archived'] as $archivedOfficial) {
        $pos = strtolower(trim($archivedOfficial['position'] ?? ''));
        if ($pos === '') {
            continue;
        }
        $existing = $latestArchivedByPosition[$pos] ?? null;
        $currentDate = $archivedOfficial['term_end'] ?: $archivedOfficial['archived_at'] ?? null;
        $existingDate = $existing['term_end'] ?? $existing['archived_at'] ?? null;
        if ($existing === null || ($currentDate && (!$existingDate || strtotime($currentDate) > strtotime($existingDate)))) {
            $latestArchivedByPosition[$pos] = $archivedOfficial;
        }
    }

    $vacancies = [];
    foreach ($latestArchivedByPosition as $positionKey => $archivedOfficial) {
        if (!isset($activePositions[$positionKey])) {
            $vacancies[] = [
                'position' => $archivedOfficial['position'],
                'label' => 'Vacant ' . $archivedOfficial['position'],
                'last_official' => $archivedOfficial['fullname'],
                'term_end' => $archivedOfficial['term_end'],
                'archived_at' => $archivedOfficial['archived_at'],
                'archived_reason' => $archivedOfficial['archived_reason'] ?? 'Term ended'
            ];
        }
    }

    $response = [
        'active' => $separated['active'],
        'archived' => $separated['archived'],
        'expiring_soon' => $expiringSoon,
        'vacancies' => $vacancies,
        'summary' => [
            'active_total' => count($separated['active']),
            'archived_total' => count($separated['archived']),
            'expiring_soon_total' => count($expiringSoon),
            'vacancies_total' => count($vacancies)
        ],
        'filters' => $filters
    ];

    Response::success('Officials retrieved successfully', $response);
} catch (Exception $e) {
    error_log('Officials API error: ' . $e->getMessage());
    Response::error('Failed to retrieve officials: ' . $e->getMessage());
}
?>
