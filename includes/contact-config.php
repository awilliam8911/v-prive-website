<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

// Enquiry delivery currently uses PHP mail(); configure valid domain mailboxes.
return [
    'recipient' => velora_env_value('VELORA_MAIL_RECIPIENT', 'support@velorapriveag.com') ?? 'support@velorapriveag.com',
    'sender' => velora_env_value('VELORA_MAIL_SENDER', 'no-reply@velorapriveag.com') ?? 'no-reply@velorapriveag.com',
];
