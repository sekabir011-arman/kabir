<?php
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
requireSuperAdmin();
requireCsrfToken();

successResponse([
    'initialized_from' => 'database/initial_schema.sql',
    'legacy_migration' => false,
], 'The canonical initial schema is the only database schema source.');
