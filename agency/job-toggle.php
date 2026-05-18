<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$id = (int) ($_GET['id'] ?? 0);
$userId = current_user()['id'];

if ($id > 0) {
    $stmt = db()->prepare(
        "UPDATE jobs SET status = IF(status='active','closed','active') WHERE id = ? AND agency_id = ?"
    );
    $stmt->execute([$id, $userId]);
    flash('success', 'İlan durumu güncellendi.');
}

redirect('agency/jobs.php');
