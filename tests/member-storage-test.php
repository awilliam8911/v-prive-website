<?php
declare(strict_types=1);

require __DIR__ . '/../includes/member-lib.php';

function expect_invalid_member_store(string $raw): void {
    try {
        member_decode_users($raw);
    } catch (RuntimeException) {
        return;
    }
    throw new RuntimeException('Expected malformed member storage to be rejected.');
}

$email = 'member@example.com';
$record = [
    $email => [
        'email' => $email,
        'password_hash' => password_hash('a-long-test-password', PASSWORD_DEFAULT),
        'role' => 'member',
        'active' => true,
        'created_at' => gmdate('c'),
    ],
];
$encoded = json_encode($record, JSON_THROW_ON_ERROR);
$decoded = member_decode_users($encoded);
$legacyWithoutEmbeddedEmail = member_decode_users(json_encode([$email=>['password_hash'=>$record[$email]['password_hash'],'role'=>'member','active'=>true]], JSON_THROW_ON_ERROR));
if (!isset($legacyWithoutEmbeddedEmail[$email])) throw new RuntimeException('A valid legacy member record without an embedded email field must remain importable.');
if (!isset($decoded[$email]) || $decoded[$email]['role'] !== 'member') {
    throw new RuntimeException('A valid member record was not decoded correctly.');
}

foreach ([
    '{',
    'null',
    '{"not-an-email":{"password_hash":"hash","role":"admin","active":true}}',
    '{"admin@example.com":{"password_hash":"hash","role":"owner","active":true}}',
    '{"admin@example.com":{"password_hash":"hash","role":"admin","active":"yes"}}',
    '{"admin@example.com":{"role":"admin","active":true}}',
] as $invalid) {
    expect_invalid_member_store($invalid);
}

if (member_decode_users('[]') !== []) {
    throw new RuntimeException('An empty member store should remain valid.');
}

$now = 2000;
$validKey = str_repeat('a', 64);
$staleKey = str_repeat('b', 64);
$pruned = member_prune_login_attempts([
    $validKey => [$now - 901, $now - 899, 'not-a-timestamp', $now + 1],
    $staleKey => [$now - 901],
    'invalid-key' => [$now - 1],
], $now);
if ($pruned !== [$validKey => [$now - 899]]) {
    throw new RuntimeException('Login rate-limit pruning did not remove stale or invalid entries.');
}

echo "Member storage and login rate-limit tests passed.\n";
