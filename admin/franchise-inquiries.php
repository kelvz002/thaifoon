<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$inquiryConfig = [
    'table' => 'franchise_inquiries',
    'file' => 'franchise-inquiries.php',
    'title' => 'Franchise Inquiries',
    'singular' => 'Franchise inquiry',
    'statuses' => ['new'=>'New','contacted'=>'Contacted','qualified'=>'Qualified','closed'=>'Closed'],
    'summary_label' => 'Location',
    'summary_field' => 'country_city',
    'fields' => ['name'=>'Name','company'=>'Company','email'=>'Email','phone'=>'Phone','country_city'=>'Country / City','investment_interest'=>'Investment Interest','message'=>'Message'],
];

require __DIR__ . '/includes/inquiry-manager.php';
