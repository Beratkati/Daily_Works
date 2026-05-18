<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$id = (int) ($_GET['id'] ?? 0);
$userId = current_user()['id'];

if ($id > 0) {
    $stmt = db()->prepare('DELETE FROM jobs WHERE id = ? AND agency_id = ?');
    $stmt->execute([$id, $userId]);
    flash('success', 'İlan silindi.');
}

redirect('agency/jobs.php');
