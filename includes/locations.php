<?php

declare(strict_types=1);

function istanbul_districts(): array
{
    return array(
        'Adalar',
        "Arnavutk\u{00F6}y",
        "Ata\u{015F}ehir",
        "Avc\u{0131}lar",
        "Ba\u{011F}c\u{0131}lar",
        "Bah\u{00E7}elievler",
        "Bak\u{0131}rk\u{00F6}y",
        "Ba\u{015F}ak\u{015F}ehir",
        "Bayrampa\u{015F}a",
        "Be\u{015F}ikta\u{015F}",
        'Beykoz',
        "Beylikd\u{00FC}z\u{00FC}",
        "Beyo\u{011F}lu",
        "B\u{00FC}y\u{00FC}k\u{00E7}ekmece",
        "\u{00C7}atalca",
        "\u{00C7}ekmek\u{00F6}y",
        'Esenler',
        'Esenyurt',
        "Ey\u{00FC}psultan",
        'Fatih',
        "Gaziosmanpa\u{015F}a",
        "G\u{00FC}ng\u{00F6}ren",
        "Kad\u{0131}k\u{00F6}y",
        "Ka\u{011F}\u{0131}thane",
        'Kartal',
        "K\u{00FC}\u{00E7}\u{00FC}k\u{00E7}ekmece",
        'Maltepe',
        'Pendik',
        'Sancaktepe',
        "Sar\u{0131}yer",
        'Silivri',
        'Sultanbeyli',
        'Sultangazi',
        "\u{015E}ile",
        "\u{015E}i\u{015F}li",
        'Tuzla',
        "\u{00DC}mraniye",
        "\u{00DC}sk\u{00FC}dar",
        'Zeytinburnu',
    );
}

function profession_groups(): array
{
    return array(
        'Host / Hostes',
        "Promot\u{00F6}r",
        'Komi / Garson',
        'Etkinlik Personeli',
        'Fuar & Stand',
        'Depo & Lojistik',
        'Paketleme',
        'Temizlik',
        "G\u{00FC}venlik",
        "Sat\u{0131}\u{015F} Dan\u{0131}\u{015F}man\u{0131}",
        'Kurye',
        'Ofis Destek',
        "\u{00C7}ocuk Etkinli\u{011F}i",
        "Foto\u{011F}raf / Video",
        "Di\u{011F}er",
    );
}

function gender_options(): array
{
    return array(
        'female' => "Kad\u{0131}n",
        'male' => 'Erkek',
        'other' => "Di\u{011F}er",
    );
}

function job_gender_requirement_options(): array
{
    return array(
        'any' => 'Fark etmez',
        'female' => "Kad\u{0131}n",
        'male' => 'Erkek',
    );
}

function experience_requirement_options(): array
{
    return array(
        'not_required' => "Tecr\u{00FC}be \u{015F}art de\u{011F}il",
        'required' => "Tecr\u{00FC}be gerekli",
        'preferred' => "Tecr\u{00FC}be tercih edilir",
    );
}

function meal_travel_options(): array
{
    return array(
        'yes' => 'Yol ve yemek dahil',
        'meal_only' => "Yaln\u{0131}zca yemek dahil",
        'travel_only' => "Yaln\u{0131}zca yol dahil",
        'no' => "Dahil de\u{011F}il",
    );
}

function job_duration_presets(): array
{
    return array(
        '2-4 saat',
        '4-6 saat',
        "Tam g\u{00FC}n (8 saat)",
        "1 g\u{00FC}n",
        "2-3 g\u{00FC}n",
        '1 hafta',
        "S\u{00FC}rekli / D\u{00F6}nemsel",
    );
}

function city_istanbul(): string
{
    return "\u{0130}stanbul";
}

function format_job_location(array $job): string
{
    $district = trim($job['district'] ?? '');
    if ($district !== '') {
        return city_istanbul() . ' - ' . $district;
    }

    $location = trim($job['location'] ?? '');
    if ($location !== '') {
        return $location;
    }

    return city_istanbul();
}

function format_salary_range(array $job): string
{
    $min = isset($job['salary_min']) && $job['salary_min'] !== null && $job['salary_min'] !== ''
        ? (float) $job['salary_min']
        : null;
    $max = isset($job['salary_max']) && $job['salary_max'] !== null && $job['salary_max'] !== ''
        ? (float) $job['salary_max']
        : null;
    if ($max === null && isset($job['daily_wage'])) {
        $max = (float) $job['daily_wage'];
    }

    if ($min !== null && $max !== null && $min > 0 && $max > 0 && abs($min - $max) > 0.009) {
        return format_money($min) . " \u{2013} " . format_money($max);
    }

    if ($max !== null && $max > 0) {
        return format_money($max);
    }

    if ($min !== null && $min > 0) {
        return format_money($min);
    }

    return "\u{2014}";
}

function job_requirements_summary(array $job): string
{
    $parts = array();

    if (!empty($job['profession_group'])) {
        $parts[] = $job['profession_group'];
    }

    $gender = $job['req_gender'] ?? 'any';
    if ($gender !== 'any' && isset(job_gender_requirement_options()[$gender])) {
        $parts[] = job_gender_requirement_options()[$gender];
    }

    if (!empty($job['req_age_min']) || !empty($job['req_age_max'])) {
        $agePart = "Ya\u{015F}: ";
        if (!empty($job['req_age_min']) && !empty($job['req_age_max'])) {
            $agePart .= (int) $job['req_age_min'] . "\u{2013}" . (int) $job['req_age_max'];
        } elseif (!empty($job['req_age_min'])) {
            $agePart .= (int) $job['req_age_min'] . '+';
        } else {
            $agePart .= 'en fazla ' . (int) $job['req_age_max'];
        }
        $parts[] = $agePart;
    }

    if (!empty($job['req_height_min']) || !empty($job['req_height_max'])) {
        $h = 'Boy: ';
        if (!empty($job['req_height_min']) && !empty($job['req_height_max'])) {
            $h .= (int) $job['req_height_min'] . "\u{2013}" . (int) $job['req_height_max'] . ' cm';
        } elseif (!empty($job['req_height_min'])) {
            $h .= (int) $job['req_height_min'] . '+ cm';
        } else {
            $h .= 'en fazla ' . (int) $job['req_height_max'] . ' cm';
        }
        $parts[] = $h;
    }

    if (!empty($job['experience_required']) && $job['experience_required'] !== 'not_required') {
        $parts[] = experience_requirement_options()[$job['experience_required']] ?? '';
    }

    if (!empty($job['job_duration'])) {
        $parts[] = "S\u{00FC}re: " . $job['job_duration'];
    }

    if (!empty($job['meal_travel']) && isset(meal_travel_options()[$job['meal_travel']])) {
        $parts[] = meal_travel_options()[$job['meal_travel']];
    }

    return implode(" \u{00B7} ", array_filter($parts));
}
