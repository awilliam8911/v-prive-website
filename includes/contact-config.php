<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

// Enquiry delivery currently uses PHP mail(); configure valid domain mailboxes.
return [
    'recipient' => velora_env('VELORA_MAIL_RECIPIENT', 'support@velorapriveag.com'),
    'sender' => velora_env('VELORA_MAIL_SENDER', 'no-reply@velorapriveag.com'),
];
