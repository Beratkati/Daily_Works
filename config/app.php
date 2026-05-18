<?php

declare(strict_types=1);

define('BASE_URL', '/Daily_Works');

function url($path = '')
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}
