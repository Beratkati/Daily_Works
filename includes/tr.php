<?php

declare(strict_types=1);

/**
 * Turkce arayuz metinleri (UTF-8 guvenli - dosya yalnizca ASCII).
 */
/**
 * Veritabanina veya tek tirnak yuzunden bozuk kalmis \u{XXXX} metinlerini duzeltir.
 */
function tr_fix_unicode_literals(string $text): string
{
    if ($text === '' || strpos($text, '\\u{') === false) {
        return $text;
    }

    return preg_replace_callback(
        '/\\\\u\{([0-9A-Fa-f]+)\}/',
        static function (array $matches): string {
            return mb_chr((int) hexdec($matches[1]), 'UTF-8');
        },
        $text
    );
}

function t(string $key): string
{
    static $strings = null;

    if ($strings === null) {
        $strings = array(
            'filter.title' => "\u{0130}\u{015F} ilanlar\u{0131}n\u{0131} filtrele",
            'filter.hint' => "Yaln\u{0131}zca \u{0130}stanbul'daki g\u{00FC}nl\u{00FC}k i\u{015F} f\u{0131}rsatlar\u{0131} listelenir.",
            'filter.city' => "\u{015E}ehir",
            'filter.istanbul' => "\u{0130}stanbul",
            'filter.district' => "\u{0130}l\u{00E7}e",
            'filter.all_districts' => "T\u{00FC}m il\u{00E7}eler",
            'filter.profession' => 'Meslek grubu',
            'filter.all_professions' => "T\u{00FC}m meslekler",
            'filter.keyword' => 'Anahtar kelime',
            'filter.keyword_ph' => "Ba\u{015F}l\u{0131}k, a\u{00E7}\u{0131}klama...",
            'filter.submit' => 'Filtrele',
            'filter.clear' => 'Temizle',
            'nav.notifications' => 'Bildirimler',
            'notif.empty' => "Bildiriminiz bulunmuyor.",
            'notif.mark_all' => "T\u{00FC}m\u{00FC}n\u{00FC} okundu i\u{015F}aretle",
            'notif.new_badge' => 'yeni',
            'notif.type.application_received' => "Yeni ba\u{015F}vuru",
            'notif.type.application_accepted' => 'Kabul edildi',
            'notif.type.application_rejected' => 'Reddedildi',
            'notif.agency.title' => "Yeni ba\u{015F}vuru: %s",
            'notif.agency.body' => "%s ilan\u{0131}n\u{0131}za ba\u{015F}vurdu.",
            'notif.worker.accepted.title' => "Ba\u{015F}vurunuz kabul edildi: %s",
            'notif.worker.rejected.title' => "Ba\u{015F}vurunuz reddedildi: %s",
            'notif.worker.rejected.body' => "%s ilan\u{0131}na yapt\u{0131}\u{011F}\u{0131}n\u{0131}z ba\u{015F}vuru kabul edilmedi.",
            'app.contact_heading' => "\u{0130}\u{015F} ve ileti\u{015F}im bilgileri",
            'app.agency_phone' => 'Ajans telefonu',
            'app.agency_address' => 'Ajans adresi',
            'app.job_location' => 'Konum',
            'app.work_date' => "\u{00C7}al\u{0131}\u{015F}ma tarihi",
            'app.salary' => "\u{00DC}cret",
            'app.duration' => "S\u{00FC}re",
            'notif.detail' => 'Detaya git',
            'notif.read' => 'Okundu',
            'notif.marked_all' => "T\u{00FC}m bildirimler okundu olarak i\u{015F}aretlendi.",
            'app.job_desc' => "\u{0130}\u{015F} tan\u{0131}m\u{0131}",
            'app.note' => 'Not',
            'app.your_message' => "Ba\u{015F}vuru mesaj\u{0131}n\u{0131}z",
        );
    }

    $value = $strings[$key] ?? $key;

    return tr_fix_unicode_literals($value);
}
