<?php
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
requireSuperAdmin();
requireCsrfToken();
successResponse(['legacy_migration' => false], 'Classroom schema is initialized only from database/initial_schema.sql.');
