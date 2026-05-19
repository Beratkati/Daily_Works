<?php

declare(strict_types=1);

require_once __DIR__ . '/encoding.php';

session_start();

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/tr.php';
require_once __DIR__ . '/locations.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications.php';

ensure_user_profile_columns();
ensure_job_columns();
ensure_notifications_table();
