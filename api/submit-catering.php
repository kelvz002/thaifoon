<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/form-utils.php';

public_form_start_session();
$wantsJson = public_form_wants_json();

http_response_code(503);

if ($wantsJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Catering inquiries are coming soon.',
        'errors' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$_SESSION['contact_form_message'] = [
    'type' => 'error',
    'message' => 'Catering inquiries are coming soon. Please contact ThaiFoon directly for general questions.',
];

header('Location: ' . url('contact.php'), true, 303);
exit;
