<?php

declare(strict_types=1);

/**
 * Turkce karakter destegi: tum sayfalarda UTF-8 kullanilir.
 */
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
    mb_http_output('UTF-8');
    mb_regex_encoding('UTF-8');
}

ini_set('default_charset', 'UTF-8');

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
