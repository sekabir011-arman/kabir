<?php
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
requireSuperAdmin();
requireCsrfToken();
successResponse(['restored' => false], 'Navigation defaults are managed by the canonical initial schema.');
