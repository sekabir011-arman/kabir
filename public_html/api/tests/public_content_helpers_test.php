<?php

foreach ([
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'super_admin_unit_test',
    'DB_USER' => 'unit_test',
    'DB_PASS' => 'unit_test_only',
    'JWT_SECRET' => 'unit-test-secret-that-is-not-used-for-auth',
] as $key => $value) {
    if (getenv($key) === false || getenv($key) === '') {
        putenv($key . '=' . $value);
    }
}

$_SERVER['SCRIPT_NAME'] = '/tests/public_content_helpers_test.php';
require_once __DIR__ . '/../content/common.php';

function assertPublicContentHelper(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

foreach ([
    'publicContentDocumentForUpdate',
    'publicContentVersionForUpdate',
    'publicContentCleanInteger',
    'publicContentCleanStringListUnique',
] as $function) {
    assertPublicContentHelper(function_exists($function), "{$function} is available after loading content helpers.");
}

assertPublicContentHelper(publicContentCleanBool(true, 'visible'), 'True values are accepted.');
assertPublicContentHelper(!publicContentCleanBool(false, 'visible'), 'False values are accepted repeatedly.');
assertPublicContentHelper(
    publicContentCleanInteger('12', 0, 100, 'yearsExperience') === 12,
    'Integer strings are normalized within the configured range.'
);
assertPublicContentHelper(
    publicContentCleanStringListUnique(['Cardiology', ' cardiology ', ''], 5, 40, 'specialties')
        === ['Cardiology'],
    'String lists are trimmed, empty values removed, and duplicates ignored case-insensitively.'
);

echo "Public content helper checks passed.\n";
