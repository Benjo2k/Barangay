<?php
// backend/api/settings/get.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../utils/Response.php';
$configFile = __DIR__ . '/../../../config/barangay_config.php';

if (!file_exists($configFile)) {
    Response::error('Configuration file not found', 500);
}

// Load constants
require_once $configFile;

$payload = [
    'BARANGAY_NAME' => defined('BARANGAY_NAME') ? BARANGAY_NAME : '',
    'BARANGAY_FULL_NAME' => defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : '',
    'PROVINCE_NAME' => defined('PROVINCE_NAME') ? PROVINCE_NAME : '',
    'MUNICIPALITY_NAME' => defined('MUNICIPALITY_NAME') ? MUNICIPALITY_NAME : '',
    'BARANGAY_ADDRESS' => defined('BARANGAY_ADDRESS') ? BARANGAY_ADDRESS : '',
    'BARANGAY_PHONE' => defined('BARANGAY_PHONE') ? BARANGAY_PHONE : '',
    'BARANGAY_EMAIL' => defined('BARANGAY_EMAIL') ? BARANGAY_EMAIL : '',
    'SYSTEM_NAME' => defined('SYSTEM_NAME') ? SYSTEM_NAME : '',
    'SYSTEM_VERSION' => defined('SYSTEM_VERSION') ? SYSTEM_VERSION : '',
    'DOCUMENT_HEADER_FONT_SIZE' => defined('DOCUMENT_HEADER_FONT_SIZE') ? (int)DOCUMENT_HEADER_FONT_SIZE : 18,
    'DOCUMENT_TITLE_FONT_SIZE' => defined('DOCUMENT_TITLE_FONT_SIZE') ? (int)DOCUMENT_TITLE_FONT_SIZE : 24,
    'SECTION_HEADER_FONT_SIZE' => defined('SECTION_HEADER_FONT_SIZE') ? (int)SECTION_HEADER_FONT_SIZE : 14,
    'BODY_TEXT_FONT_SIZE' => defined('BODY_TEXT_FONT_SIZE') ? (int)BODY_TEXT_FONT_SIZE : 11,
    'FOOTER_FONT_SIZE' => defined('FOOTER_FONT_SIZE') ? (int)FOOTER_FONT_SIZE : 9,
    'PDF_LEFT_MARGIN' => defined('PDF_LEFT_MARGIN') ? (int)PDF_LEFT_MARGIN : 20,
    'PDF_TOP_MARGIN' => defined('PDF_TOP_MARGIN') ? (int)PDF_TOP_MARGIN : 20,
    'PDF_RIGHT_MARGIN' => defined('PDF_RIGHT_MARGIN') ? (int)PDF_RIGHT_MARGIN : 20,
];

Response::success('Settings fetched', $payload);
