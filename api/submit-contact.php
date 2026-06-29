<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/form-utils.php';

public_form_start_session();
$wantsJson = public_form_wants_json();

function contact_response(bool $success, string $message, array $errors = [], int $status = 200): never
{
    global $wantsJson;
    http_response_code($status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>$success,'message'=>$message,'errors'=>$errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $_SESSION['contact_form_message'] = ['type'=>$success?'success':'error','message'=>$message];
    header('Location: ' . url('contact.php') . '#contact-form', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') contact_response(false, 'This endpoint accepts form submissions only.', [], 405);
$csrf = public_form_input('csrf_token');
if ($csrf === '' || empty($_SESSION['contact_csrf']) || !hash_equals((string) $_SESSION['contact_csrf'], $csrf)) contact_response(false, 'Your form session expired. Please refresh the page and try again.', [], 419);
if (public_form_input('website') !== '') contact_response(true, 'Thank you. Your message has been received.');

$data = ['name'=>public_form_input('name'),'email'=>public_form_input('email'),'phone'=>public_form_input('phone'),'subject'=>public_form_input('subject'),'message'=>public_form_input('message')];
$errors = [];
if ($data['name'] === '' || public_form_length($data['name']) > 190) $errors['name'] = 'Please enter your name.';
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || public_form_length($data['email']) > 190) $errors['email'] = 'Please enter a valid email address.';
if (!public_form_valid_phone($data['phone'], false)) $errors['phone']='Please enter a valid phone number.';
if ($data['subject'] === '' || public_form_length($data['subject']) > 255) $errors['subject'] = 'Please enter a subject.';
if ($data['message'] === '' || public_form_length($data['message']) > 5000) $errors['message'] = 'Please enter your message.';
if ($errors) contact_response(false, 'Please review the highlighted fields.', $errors, 422);

try {
    $statement=database()->prepare('INSERT INTO contact_inquiries (name,email,phone,subject,message,status,internal_notes) VALUES (:name,:email,:phone,:subject,:message,:status,NULL)');
    $statement->execute(['name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone']!==''?$data['phone']:null,'subject'=>$data['subject'],'message'=>$data['message'],'status'=>'new']);
    contact_response(true, 'Thank you! Your message has been received. Our team will contact you soon.');
} catch (Throwable $exception) {
    error_log('Contact inquiry submission failed: '.$exception->getMessage());
    contact_response(false, 'We could not send your message right now. Please try again shortly.', [], 500);
}
