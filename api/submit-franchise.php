<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/form-utils.php';

public_form_start_session();
$wantsJson = public_form_wants_json();

function franchise_response(bool $success, string $message, array $errors = [], int $status = 200): never
{
    global $wantsJson;
    http_response_code($status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>$success,'message'=>$message,'errors'=>$errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $_SESSION['franchise_form_message']=['type'=>$success?'success':'error','message'=>$message];
    header('Location: '.url('franchise.php').'#franchise-form',true,303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') franchise_response(false,'This endpoint accepts form submissions only.',[],405);

if (public_form_input('website') !== '') franchise_response(true,'Thank you. Your franchise inquiry has been received.');

$csrf=public_form_input('csrf_token');
if ($csrf==='' || empty($_SESSION['franchise_csrf']) || !hash_equals((string)$_SESSION['franchise_csrf'],$csrf)) {
    franchise_response(false,'Your form session expired. Please refresh the page and try again.',[],419);
}

$data=[
    'name'=>public_form_input('name'),'company'=>public_form_input('company'),'email'=>public_form_input('email'),
    'phone'=>public_form_input('phone'),'country_city'=>public_form_input('country_city'),
    'investment_interest'=>public_form_input('investment_interest'),'message'=>public_form_input('message'),
];
$errors=[];
if($data['name']===''||public_form_length($data['name'])>190)$errors['name']='Please enter your name.';
if(public_form_length($data['company'])>190)$errors['company']='Company name is too long.';
if(!filter_var($data['email'],FILTER_VALIDATE_EMAIL)||public_form_length($data['email'])>190)$errors['email']='Please enter a valid email address.';
if(!public_form_valid_phone($data['phone']))$errors['phone']='Please enter a valid phone number.';
if($data['country_city']===''||public_form_length($data['country_city'])>190)$errors['country_city']='Please enter your country and city.';
if($data['investment_interest']===''||public_form_length($data['investment_interest'])>255)$errors['investment_interest']='Please select or describe your investment interest.';
if($data['message']===''||public_form_length($data['message'])>5000)$errors['message']='Please tell us a little about your franchise interest.';
if($errors)franchise_response(false,'Please review the highlighted fields.',$errors,422);

try{
    $statement=database()->prepare(
        'INSERT INTO franchise_inquiries (name,company,email,phone,country_city,investment_interest,message,status,internal_notes)
         VALUES (:name,:company,:email,:phone,:country_city,:investment_interest,:message,:status,NULL)'
    );
    $statement->execute([
        'name'=>$data['name'],'company'=>$data['company']!==''?$data['company']:null,'email'=>$data['email'],
        'phone'=>$data['phone'],'country_city'=>$data['country_city'],'investment_interest'=>$data['investment_interest'],
        'message'=>$data['message'],'status'=>'new',
    ]);
    franchise_response(true,'Thank you! Your franchise inquiry has been received. Our team will contact you soon.');
}catch(Throwable $exception){
    error_log('Franchise inquiry submission failed: '.$exception->getMessage());
    franchise_response(false,'We could not send your inquiry right now. Please try again shortly.',[],500);
}
