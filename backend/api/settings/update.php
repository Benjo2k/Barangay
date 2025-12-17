<?php
// backend/api/settings/update.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
}

$input = $_POST;
// Support JSON body as well
if (empty($input)) {
    $raw = file_get_contents('php://input');
    if ($raw) {
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $input = $decoded;
        }
    }
}

// Whitelist of keys that map to constants
$keys = [
    'BARANGAY_NAME',
    'BARANGAY_FULL_NAME',
    'PROVINCE_NAME',
    'MUNICIPALITY_NAME',
    'BARANGAY_ADDRESS',
    'BARANGAY_PHONE',
    'BARANGAY_EMAIL',
    'SYSTEM_NAME',
    'SYSTEM_VERSION',
    'DOCUMENT_HEADER_FONT_SIZE',
    'DOCUMENT_TITLE_FONT_SIZE',
    'SECTION_HEADER_FONT_SIZE',
    'BODY_TEXT_FONT_SIZE',
    'FOOTER_FONT_SIZE',
    'PDF_LEFT_MARGIN',
    'PDF_TOP_MARGIN',
    'PDF_RIGHT_MARGIN'
];

$config = [];
foreach ($keys as $k) {
    if (isset($input[$k])) {
        $config[$k] = $input[$k];
    }
}

if (empty($config)) {
    Response::error('No settings provided', 400);
}

// Sanitize basic scalars
foreach ($config as $k => $v) {
    if (is_string($v)) {
        $config[$k] = trim($v);
    }
}

$configFile = __DIR__ . '/../../../config/barangay_config.php';

// Build PHP file contents safely
$lines = [];
$lines[] = "<?php";
$lines[] = "/**";
$lines[] = " * Barangay Configuration File (auto-generated)";
$lines[] = " * WARNING: Changes made here via editor may be overwritten by the app.";
$lines[] = " */";
$lines[] = "";

// Write constants. Quote strings, cast ints for numeric fields
$emit = function($name, $value) {
    $numeric = [
        'DOCUMENT_HEADER_FONT_SIZE', 'DOCUMENT_TITLE_FONT_SIZE', 'SECTION_HEADER_FONT_SIZE',
        'BODY_TEXT_FONT_SIZE', 'FOOTER_FONT_SIZE', 'PDF_LEFT_MARGIN', 'PDF_TOP_MARGIN', 'PDF_RIGHT_MARGIN'
    ];
    if (in_array($name, $numeric, true)) {
        $val = (int)$value;
        return "define('{$name}', {$val});";
    }
    // Escape single quotes
    $escaped = str_replace("'", "\\'", (string)$value);
    return "define('{$name}', '{$escaped}');";
};

// Use existing defaults if some values not provided by request
require_once $configFile;
$defaults = [
    'BARANGAY_NAME' => defined('BARANGAY_NAME') ? BARANGAY_NAME : '',
    'BARANGAY_FULL_NAME' => defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : '',
    'PROVINCE_NAME' => defined('PROVINCE_NAME') ? PROVINCE_NAME : '',
    'MUNICIPALITY_NAME' => defined('MUNICIPALITY_NAME') ? MUNICIPALITY_NAME : '',
    'BARANGAY_ADDRESS' => defined('BARANGAY_ADDRESS') ? BARANGAY_ADDRESS : '',
    'BARANGAY_PHONE' => defined('BARANGAY_PHONE') ? BARANGAY_PHONE : '',
    'BARANGAY_EMAIL' => defined('BARANGAY_EMAIL') ? BARANGAY_EMAIL : '',
    'SYSTEM_NAME' => defined('SYSTEM_NAME') ? SYSTEM_NAME : '',
    'SYSTEM_VERSION' => defined('SYSTEM_VERSION') ? SYSTEM_VERSION : '',
    'DOCUMENT_HEADER_FONT_SIZE' => defined('DOCUMENT_HEADER_FONT_SIZE') ? DOCUMENT_HEADER_FONT_SIZE : 18,
    'DOCUMENT_TITLE_FONT_SIZE' => defined('DOCUMENT_TITLE_FONT_SIZE') ? DOCUMENT_TITLE_FONT_SIZE : 24,
    'SECTION_HEADER_FONT_SIZE' => defined('SECTION_HEADER_FONT_SIZE') ? SECTION_HEADER_FONT_SIZE : 14,
    'BODY_TEXT_FONT_SIZE' => defined('BODY_TEXT_FONT_SIZE') ? BODY_TEXT_FONT_SIZE : 11,
    'FOOTER_FONT_SIZE' => defined('FOOTER_FONT_SIZE') ? FOOTER_FONT_SIZE : 9,
    'PDF_LEFT_MARGIN' => defined('PDF_LEFT_MARGIN') ? PDF_LEFT_MARGIN : 20,
    'PDF_TOP_MARGIN' => defined('PDF_TOP_MARGIN') ? PDF_TOP_MARGIN : 20,
    'PDF_RIGHT_MARGIN' => defined('PDF_RIGHT_MARGIN') ? PDF_RIGHT_MARGIN : 20,
];

$final = array_merge($defaults, $config);

foreach ($final as $name => $value) {
    $lines[] = $emit($name, $value);
}
$lines[] = "?>";

$tmpFile = $configFile . '.tmp';
$content = implode(PHP_EOL, $lines) . PHP_EOL;
if (file_put_contents($tmpFile, $content) === false) {
    Response::error('Failed to write configuration (temp)', 500);
}

// Atomic replace
if (!rename($tmpFile, $configFile)) {
    @unlink($tmpFile);
    Response::error('Failed to replace configuration file', 500);
}

Response::success('Settings updated');
