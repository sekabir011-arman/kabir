<?php
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
requireSuperAdmin();
requireCsrfToken();
successResponse(['legacy_migration' => false], 'Initial schema migration is not required.');
