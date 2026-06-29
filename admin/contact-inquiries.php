<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$inquiryConfig = [
    'table' => 'contact_inquiries',
    'file' => 'contact-inquiries.php',
    'title' => 'Contact Inquiries',
    'singular' => 'Contact inquiry',
    'statuses' => ['new'=>'New','read'=>'Read','replied'=>'Replied','closed'=>'Closed'],
    'summary_label' => 'Subject',
    'summary_field' => 'subject',
    'fields' => ['name'=>'Name','email'=>'Email','phone'=>'Phone','subject'=>'Subject','message'=>'Message'],
];

require __DIR__ . '/includes/inquiry-manager.php';
