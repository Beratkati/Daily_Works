<?php

declare(strict_types=1);

function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    if (strpos($path, 'http') !== 0) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function format_date($date)
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);

    return $dt ? $dt->format('d.m.Y') : $date;
}

function format_money($amount)
{
    return number_format((float) $amount, 2, ',', '.') . ' ₺';
}

function status_label($status)
{
    $labels = array(
        'pending' => 'Beklemede',
        'accepted' => 'Kabul Edildi',
        'rejected' => 'Reddedildi',
        'active' => 'Aktif',
        'closed' => 'Kapalı',
    );

    return isset($labels[$status]) ? $labels[$status] : $status;
}
