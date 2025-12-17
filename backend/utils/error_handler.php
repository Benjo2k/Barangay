<?php
require_once __DIR__ . '/Response.php';

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        // This error code is not included in error_reporting
        return;
    }
    Response::error("PHP Error: [$severity] $message in $file on line $line", 500);
});

set_exception_handler(function ($exception) {
    Response::error("PHP Exception: " . $exception->getMessage(), 500);
});
?>
