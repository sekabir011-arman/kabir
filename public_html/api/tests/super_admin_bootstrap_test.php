<?php

require_once __DIR__ . '/../auth/super_admin_bootstrap_service.php';

function assertBootstrap(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$validPassword = str_repeat('a', 12);
assertBootstrap(
    initialSuperAdminPasswordError($validPassword, $validPassword) === null,
    'A matching 12-character password is accepted.'
);
assertBootstrap(
    initialSuperAdminPasswordError('short', 'short') !== null,
    'Passwords shorter than 12 characters are rejected.'
);
assertBootstrap(
    initialSuperAdminPasswordError($validPassword, str_repeat('b', 12)) !== null,
    'Password confirmation mismatch is rejected.'
);
assertBootstrap(
    initialSuperAdminPasswordError(str_repeat('é', 12), str_repeat('é', 12)) === null,
    'The minimum is counted in UTF-8 characters, not bytes.'
);
assertBootstrap(
    initialSuperAdminPasswordError("\xFF" . str_repeat('a', 12), "\xFF" . str_repeat('a', 12)) !== null,
    'Invalid UTF-8 passwords are rejected.'
);

$taken = ['superadmin_001' => true, 'superadmin_002' => true];
$username = generateInitialSuperAdminUsername(
    static fn(string $candidate): bool => isset($taken[$candidate])
);
assertBootstrap($username === 'superadmin_003', 'Username generation skips collisions.');
assertBootstrap(
    generateInitialSuperAdminUsername(static fn(string $candidate): bool => false) === 'superadmin_001',
    'Username generation starts with the documented first identifier.'
);
assertBootstrap(
    initialSuperAdminEmailIdentity('superadmin_001', false) === null,
    'No email identity is created when the account schema allows an omitted or null email.'
);
assertBootstrap(
    initialSuperAdminEmailIdentity('superadmin_001', true) === 'superadmin_001@accounts.invalid',
    'Legacy schemas requiring a non-null email receive a non-deliverable reserved identity.'
);

$passwordHash = password_hash($validPassword, PASSWORD_DEFAULT);
assertBootstrap(
    is_string($passwordHash) && password_verify($validPassword, $passwordHash),
    'The selected PHP password hash verifies through the existing login mechanism.'
);
assertBootstrap(
    !password_verify(str_repeat('b', 12), (string) $passwordHash),
    'A different password does not verify against the generated hash.'
);

foreach ([
    'manage_announcements',
    'manage_hero_section',
    'manage_homepage_content',
    'manage_settings',
    'manage_roles',
] as $permission) {
    assertBootstrap(
        in_array($permission, SUPER_ADMIN_REQUIRED_PERMISSIONS, true),
        "The required Super Admin permission {$permission} is present."
    );
}

echo "Super Admin bootstrap validation checks passed.\n";
