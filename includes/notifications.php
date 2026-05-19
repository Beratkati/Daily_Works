<?php

declare(strict_types=1);

function repair_notification_unicode_text()
{
    ensure_notifications_table();

    try {
        $rows = db()->query('SELECT id, title, body FROM notifications')->fetchAll();
        if (!$rows) {
            return;
        }
        $update = db()->prepare('UPDATE notifications SET title = ?, body = ? WHERE id = ?');
        foreach ($rows as $row) {
            $fixedTitle = tr_fix_unicode_literals($row['title']);
            $fixedBody = $row['body'] !== null ? tr_fix_unicode_literals($row['body']) : null;
            if ($fixedTitle === $row['title'] && $fixedBody === $row['body']) {
                continue;
            }
            $update->execute(array($fixedTitle, $fixedBody, (int) $row['id']));
        }
    } catch (Exception $e) {
        // Tablo henuz yoksa atla.
    }
}

function ensure_notifications_table()
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS notifications (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                type VARCHAR(40) NOT NULL,
                title VARCHAR(200) NOT NULL,
                body TEXT DEFAULT NULL,
                link VARCHAR(255) DEFAULT NULL,
                application_id INT UNSIGNED DEFAULT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_read (user_id, is_read, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        repair_notification_unicode_text();
    } catch (Exception $e) {
        // Veritabani henuz kurulmamis olabilir.
    }
}

function notifications_path_for_role($role)
{
    return $role === 'agency' ? 'agency/notifications.php' : 'worker/notifications.php';
}

function create_notification($userId, $type, $title, $body, $link = null, $applicationId = null)
{
    ensure_notifications_table();

    $stmt = db()->prepare(
        'INSERT INTO notifications (user_id, type, title, body, link, application_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute(array(
        (int) $userId,
        $type,
        $title,
        $body ?: null,
        $link,
        $applicationId ? (int) $applicationId : null,
    ));

    return (int) db()->lastInsertId();
}

function unread_notification_count($userId)
{
    ensure_notifications_table();

    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute(array((int) $userId));

    return (int) $stmt->fetchColumn();
}

function get_user_notifications($userId, $limit = 50)
{
    ensure_notifications_table();

    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?'
    );
    $stmt->bindValue(1, (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, (int) $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function mark_notification_read($notificationId, $userId)
{
    ensure_notifications_table();

    $stmt = db()->prepare(
        'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?'
    );
    $stmt->execute(array((int) $notificationId, (int) $userId));
}

function mark_all_notifications_read($userId)
{
    ensure_notifications_table();

    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $stmt->execute(array((int) $userId));
}

function notify_agency_new_application($applicationId, $jobId, $workerId)
{
    $stmt = db()->prepare(
        'SELECT j.title AS job_title, j.agency_id, u.full_name AS worker_name
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN users u ON u.id = a.worker_id
         WHERE a.id = ? AND j.id = ? AND a.worker_id = ?'
    );
    $stmt->execute(array($applicationId, $jobId, $workerId));
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }

    $title = sprintf(t('notif.agency.title'), $row['job_title']);
    $body = sprintf(t('notif.agency.body'), $row['worker_name']);
    $link = 'agency/applications.php';

    create_notification((int) $row['agency_id'], 'application_received', $title, $body, $link, $applicationId);
}

function notify_worker_application_status($applicationId, $status)
{
    if (!in_array($status, array('accepted', 'rejected'), true)) {
        return;
    }

    $stmt = db()->prepare(
        'SELECT a.worker_id, a.id AS app_id, j.title, j.work_date, j.district, j.location, j.job_duration,
                j.daily_wage, j.salary_min, j.salary_max, j.description,
                u.company_name, u.full_name AS agency_contact, u.phone AS agency_phone, u.company_address
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN users u ON u.id = j.agency_id
         WHERE a.id = ?'
    );
    $stmt->execute(array($applicationId));
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }

    $jobLocation = format_job_location($row);
    $salary = format_salary_range($row);
    $workDate = format_date($row['work_date']);

    if ($status === 'accepted') {
        $title = sprintf(t('notif.worker.accepted.title'), $row['title']);
        $agencyLabel = $row['company_name'] ?: $row['agency_contact'];
        $phone = $row['agency_phone'] ?: "\u{2014}";
        $body = "Tebrikler! Se\u{00E7}ildiniz.\n\n";
        $body .= "Ajans: " . $agencyLabel . "\n";
        $body .= t('app.agency_phone') . ": " . $phone . "\n";
        if (!empty($row['company_address'])) {
            $body .= t('app.agency_address') . ": " . $row['company_address'] . "\n";
        }
        $body .= t('app.job_location') . ": " . $jobLocation . "\n";
        $body .= t('app.work_date') . ": " . $workDate . "\n";
        $body .= t('app.salary') . ": " . $salary . "\n";
        if (!empty($row['job_duration'])) {
            $body .= t('app.duration') . ": " . $row['job_duration'] . "\n";
        }
        $type = 'application_accepted';
    } else {
        $title = sprintf(t('notif.worker.rejected.title'), $row['title']);
        $body = sprintf(t('notif.worker.rejected.body'), $row['title']);
        $type = 'application_rejected';
    }

    create_notification(
        (int) $row['worker_id'],
        $type,
        $title,
        $body,
        'worker/applications.php',
        $applicationId
    );
}

function notification_type_label($type)
{
    $key = 'notif.type.' . $type;
    $label = t($key);

    return $label !== $key ? $label : 'Bildirim';
}
