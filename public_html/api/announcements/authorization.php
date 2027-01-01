<?php

function isAnnouncementAdministrator(array $user): bool {
    return ($user['session_type'] ?? '') === 'admin_content'
        && ($user['role'] ?? '') === 'super_admin';
}
