<?php

// Set DEMO_MODE, DEMO_DATABASE_NAME, and each DEMO_*_PASSWORD in the external
// environment configuration, then run: php public_html/api/demo/seed_doctors.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';

function failDemoDoctorSeed(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if (!DEMO_MODE) {
    failDemoDoctorSeed('Demo doctor seeding is disabled. Set DEMO_MODE=true only for a dedicated demo database.');
}

$expectedDatabase = trim((string) cfg('DEMO_DATABASE_NAME', ''));
if ($expectedDatabase === '') {
    failDemoDoctorSeed('Set DEMO_DATABASE_NAME to the dedicated demo database name.');
}

$passwordConfig = [
    'consultant_doctor' => 'DEMO_CONSULTANT_PASSWORD',
    'doctor' => 'DEMO_DOCTOR_PASSWORD',
    'assistant_professor' => 'DEMO_ASSISTANT_PROFESSOR_PASSWORD',
    'associate_professor' => 'DEMO_ASSOCIATE_PROFESSOR_PASSWORD',
    'professor' => 'DEMO_PROFESSOR_PASSWORD',
    'assistant_registrar' => 'DEMO_ASSISTANT_REGISTRAR_PASSWORD',
    'registrar' => 'DEMO_REGISTRAR_PASSWORD',
    'medical_officer' => 'DEMO_MEDICAL_OFFICER_PASSWORD',
];
$passwords = [];
foreach ($passwordConfig as $role => $configKey) {
    $password = (string) cfg($configKey, '');
    if (validatePasswordStrength($password) !== null) {
        failDemoDoctorSeed('Set ' . $configKey . ' outside the repository.');
    }
    $passwords[$role] = $password;
}

$accounts = [
    [
        'email' => 'demo.consultant@example.test',
        'full_name' => 'Demo Consultant Doctor',
        'role' => 'consultant_doctor',
        'specialization' => 'Cardiology',
        'department' => 'Cardiology',
    ],
    [
        'email' => 'demo.doctor@example.test',
        'full_name' => 'Demo Doctor',
        'role' => 'doctor',
        'specialization' => 'General Medicine',
        'department' => 'Medicine',
    ],
    [
        'email' => 'demo.assistant.professor@example.test',
        'full_name' => 'Demo Assistant Professor',
        'role' => 'assistant_professor',
        'specialization' => 'Cardiology',
        'department' => 'Cardiology',
    ],
    [
        'email' => 'demo.associate.professor@example.test',
        'full_name' => 'Demo Associate Professor',
        'role' => 'associate_professor',
        'specialization' => 'Cardiology',
        'department' => 'Cardiology',
    ],
    [
        'email' => 'demo.professor@example.test',
        'full_name' => 'Demo Professor',
        'role' => 'professor',
        'specialization' => 'Cardiology',
        'department' => 'Cardiology',
    ],
    [
        'email' => 'demo.assistant.registrar@example.test',
        'full_name' => 'Demo Assistant Registrar',
        'role' => 'assistant_registrar',
        'specialization' => 'Medicine',
        'department' => 'Medicine',
    ],
    [
        'email' => 'demo.registrar@example.test',
        'full_name' => 'Demo Registrar',
        'role' => 'registrar',
        'specialization' => 'Medicine',
        'department' => 'Medicine',
    ],
    [
        'email' => 'demo.medical.officer@example.test',
        'full_name' => 'Demo Medical Officer',
        'role' => 'medical_officer',
        'specialization' => 'Internal Medicine',
        'department' => 'Medicine',
    ],
];

try {
    $db = Database::getInstance();
    $actualDatabase = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    if ($actualDatabase !== $expectedDatabase) {
        throw new RuntimeException('DB_NAME does not match DEMO_DATABASE_NAME; refusing to seed accounts.');
    }

    $schema = ensureUsersSchema($db);
    if (!$schema['ok']) {
        throw new RuntimeException('Could not ensure the users schema: ' . ($schema['error'] ?? 'unknown error'));
    }

    $db->beginTransaction();
    $findUser = $db->prepare('SELECT id, role FROM users WHERE email=:email LIMIT 1 FOR UPDATE');
    $insertUser = $db->prepare(
        'INSERT INTO users
           (email, password_hash, full_name, role, actual_role, specialization, department,
             is_active, registration_status, approval_status)
         VALUES
           (:email, :password_hash, :full_name, :role, :actual_role, :specialization, :department,
             1, \'approved\', \'approved\')'
    );
    $updateUser = $db->prepare(
        'UPDATE users
         SET password_hash=:password_hash, full_name=:full_name, actual_role=:role,
             specialization=:specialization, department=:department, is_active=1,
             registration_status=\'approved\', approval_status=\'approved\', updated_at=NOW()
         WHERE id=:id'
    );
    $findRole = $db->prepare('SELECT id FROM admin_roles WHERE slug=:role AND is_active=1 LIMIT 1');
    $clearUserRoles = $db->prepare('DELETE FROM user_roles WHERE user_id=:user_id');
    $assignUserRole = $db->prepare(
        'INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (:user_id, :role_id, NULL)'
    );
    $messages = [];

    foreach ($accounts as $account) {
        $findRole->execute([':role' => $account['role']]);
        $roleId = (int) $findRole->fetchColumn();
        if ($roleId === 0) {
            throw new RuntimeException('Missing active central role: ' . $account['role'] . '. Run the auth migrations first.');
        }

        $passwordHash = password_hash($passwords[$account['role']], PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Could not hash the password for ' . $account['email'] . '.');
        }

        $findUser->execute([':email' => $account['email']]);
        $existing = $findUser->fetch();
        if ($existing && $existing['role'] !== $account['role']) {
            throw new RuntimeException(
                'Refusing to change the existing role for ' . $account['email'] . '. Resolve the demo account conflict manually.'
            );
        }

        $values = [
            ':email' => $account['email'],
            ':password_hash' => $passwordHash,
            ':full_name' => $account['full_name'],
            ':role' => $account['role'],
            ':specialization' => $account['specialization'],
            ':department' => $account['department'],
        ];

        if ($existing) {
            $updateUser->execute($values + [':id' => (int) $existing['id']]);
            $userId = (int) $existing['id'];
            $action = 'Updated';
        } else {
            $insertUser->execute($values + [':actual_role' => $account['role']]);
            $userId = (int) $db->lastInsertId();
            $action = 'Created';
        }

        $clearUserRoles->execute([':user_id' => $userId]);
        $assignUserRole->execute([':user_id' => $userId, ':role_id' => $roleId]);
        $messages[] = $action . ' ' . $account['role'] . ' demo account: ' . $account['email'];
    }

    $db->commit();
    foreach ($messages as $message) {
        fwrite(STDOUT, $message . PHP_EOL);
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Demo doctor seeding failed: ' . $error->getMessage());
    failDemoDoctorSeed('Demo doctor setup failed: ' . $error->getMessage());
}
