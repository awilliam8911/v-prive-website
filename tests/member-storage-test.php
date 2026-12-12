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

$ip = '203.0.113.10';
$account = 'member@example.com';
$keys = member_login_rate_limit_keys($ip, $account);
if (!isset($keys['ip'], $keys['account']) || $keys['account'] === $account) {
    throw new RuntimeException('Member throttling must use separate opaque IP and account keys.');
}
$decision = member_login_rate_limit_decision([], $ip, $account, $now);
if (!$decision['allowed'] || count($decision['attempts'][$keys['ip']]) !== 1 || count($decision['attempts'][$keys['account']]) !== 1) {
    throw new RuntimeException('An allowed member login attempt must update both IP and account buckets.');
}
$blockedAccount = member_login_rate_limit_decision([
    $keys['ip'] => [$now - 1],
    $keys['account'] => array_fill(0, 10, $now - 1),
], '203.0.113.11', $account, $now);
if ($blockedAccount['allowed']) throw new RuntimeException('Account throttling must stop password spraying across different IP addresses.');
$blockedIp = member_login_rate_limit_decision([
    $keys['ip'] => array_fill(0, 10, $now - 1),
], $ip, 'another@example.com', $now);
if ($blockedIp['allowed']) throw new RuntimeException('IP throttling must continue to stop repeated attempts across accounts.');
$bounded = [];
for ($index = 0; $index < 5001; $index++) $bounded[hash('sha256', 'bucket-' . $index)] = [$index === 0 ? $now : $now - 1];
$bounded = member_prune_login_attempts($bounded, $now);
if (count($bounded) !== 5000 || !isset($bounded[hash('sha256', 'bucket-0')])) {
    throw new RuntimeException('Member login rate-limit state must be bounded and retain the most recent active buckets.');
}
$boundedDecision = member_login_rate_limit_decision($bounded, '203.0.113.99', 'new-member@example.com', $now);
$newKeys = member_login_rate_limit_keys('203.0.113.99', 'new-member@example.com');
if (count($boundedDecision['attempts']) !== 5000 || !isset($boundedDecision['attempts'][$newKeys['ip']], $boundedDecision['attempts'][$newKeys['account']])) {
    throw new RuntimeException('Recording a new IP/account pair must not exceed the global active-bucket cap.');
}

$privateRoot = dirname(__DIR__) . '/velora-private';
$memberData = $privateRoot . '/member-data';
$legacyMemberData = dirname(__DIR__) . '/includes/.private';
if (file_exists($memberData) || is_link($memberData) || file_exists($legacyMemberData) || is_link($legacyMemberData)) throw new RuntimeException('Unexpected private member data directory exists before isolated storage test.');
$originalPrivateMode = fileperms($privateRoot) & 0777;
$originalPrivateDir = getenv('VELORA_PRIVATE_DIR');
$originalSetupKey = getenv('VELORA_SETUP_KEY');
putenv('VELORA_PRIVATE_DIR');
putenv('VELORA_SETUP_KEY=member-setup-env-test-secret-32-characters');
$memberConfig = require dirname(__DIR__) . '/includes/member-config.php';
if (($memberConfig['setup_key'] ?? null) !== 'member-setup-env-test-secret-32-characters') throw new RuntimeException('Member setup key must be loaded from the private environment.');
putenv('VELORA_SETUP_KEY');
try {
    chmod($privateRoot, 0700);
    mkdir($legacyMemberData, 0700);
    file_put_contents($legacyMemberData . '/members.json', '{}');
    chmod($legacyMemberData . '/members.json', 0600);
    $legacyResolved = member_private_dir();
    if (realpath($legacyMemberData) !== $legacyResolved) throw new RuntimeException('Existing includes/.private member records must remain in place until explicitly migrated.');
    @unlink($legacyMemberData . '/members.json');
    @rmdir($legacyMemberData);
    $resolvedMemberDir = member_private_dir();
    $resolvedPrivateRoot = realpath($privateRoot);
    if ($resolvedPrivateRoot === false || !str_starts_with($resolvedMemberDir, rtrim($resolvedPrivateRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Default member data must stay inside the protected project-local private folder.');
    }
    if ((fileperms($resolvedMemberDir) & 0077) !== 0) throw new RuntimeException('Default member data directory must use 0700 permissions.');
    $runtimeIp = '198.51.100.10';
    $runtimeAccount = 'rate-limit@example.com';
    for ($attempt = 0; $attempt < 10; $attempt++) {
        if (!member_login_allowed($runtimeIp, $runtimeAccount)) throw new RuntimeException('Member IP/account login attempts were blocked before the ten-attempt threshold.');
    }
    if (member_login_allowed($runtimeIp, $runtimeAccount)) throw new RuntimeException('Member IP/account login attempts must be blocked at the ten-attempt threshold.');
    $attemptFile = $resolvedMemberDir . '/login-attempts.json';
    $attemptState = file_get_contents($attemptFile);
    if (!is_string($attemptState) || str_contains($attemptState, $runtimeAccount) || (fileperms($attemptFile) & 0077) !== 0) {
        throw new RuntimeException('Member login throttle state must be private and must not contain plaintext account identifiers.');
    }
    member_login_clear($runtimeIp, $runtimeAccount);
    if (!member_login_allowed($runtimeIp, $runtimeAccount)) throw new RuntimeException('Successful member authentication must clear both throttle buckets.');
    member_login_clear($runtimeIp, $runtimeAccount);
    for ($attempt = 0; $attempt < 10; $attempt++) {
        if (!member_login_allowed('198.51.100.' . ($attempt + 1), $runtimeAccount)) throw new RuntimeException('Account-level throttle blocked before its threshold across different IP addresses.');
    }
    if (member_login_allowed('198.51.100.99', $runtimeAccount)) throw new RuntimeException('Account-level throttle must stop distributed attempts across different IP addresses.');
    $externalMemberDir = sys_get_temp_dir() . '/velora-member-env-' . bin2hex(random_bytes(5));
    mkdir($externalMemberDir, 0700);
    chmod($privateRoot, 0755);
    putenv('VELORA_PRIVATE_DIR=' . $externalMemberDir);
    if (member_private_dir() !== realpath($externalMemberDir)) throw new RuntimeException('Explicit VELORA_PRIVATE_DIR path was not honored independently of project-local private storage permissions.');
    putenv('VELORA_PRIVATE_DIR');
    @rmdir($externalMemberDir);
} finally {
    @unlink($legacyMemberData . '/members.json');
    @rmdir($legacyMemberData);
    @unlink($memberData . '/login-attempts.json');
    @rmdir($memberData);
    if ($originalPrivateDir === false) putenv('VELORA_PRIVATE_DIR'); else putenv('VELORA_PRIVATE_DIR=' . $originalPrivateDir);
    if ($originalSetupKey === false) putenv('VELORA_SETUP_KEY'); else putenv('VELORA_SETUP_KEY=' . $originalSetupKey);
    @chmod($privateRoot, $originalPrivateMode);
}

echo "Member storage and login rate-limit tests passed.\n";
