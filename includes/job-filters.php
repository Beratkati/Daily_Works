<?php

declare(strict_types=1);

/** @var string $filterAction */
/** @var string $search */
/** @var string $filterDistrict */
/** @var string $filterProfession */
/** @var bool $compact */

$compact = $compact ?? false;
$filterDistrict = $filterDistrict ?? '';
$filterProfession = $filterProfession ?? '';
$search = $search ?? '';
$tag = 'div';
?>
<form method="get" action="<?= e($filterAction) ?>" class="filter-panel form-card<?= $compact ? ' filter-panel--compact' : '' ?>">
    <h2 class="filter-panel__title"><?= e(t('filter.title')) ?></h2>
    <p class="filter-panel__hint"><?= e(t('filter.hint')) ?></p>

    <<?= $tag ?> class="filter-grid">
        <<?= $tag ?> class="filter-field">
            <label for="filter_city"><?= e(t('filter.city')) ?></label>
            <select id="filter_city" disabled>
                <option selected><?= e(t('filter.istanbul')) ?></option>
            </select>
            <input type="hidden" name="city" value="<?= e(city_istanbul()) ?>">
        </<?= $tag ?>>
        <<?= $tag ?> class="filter-field">
            <label for="filter_district"><?= e(t('filter.district')) ?></label>
            <select id="filter_district" name="district">
                <option value=""><?= e(t('filter.all_districts')) ?></option>
                <?php foreach (istanbul_districts() as $district): ?>
                    <option value="<?= e($district) ?>" <?= $filterDistrict === $district ? 'selected' : '' ?>>
                        <?= e($district) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </<?= $tag ?>>
        <<?= $tag ?> class="filter-field">
            <label for="filter_profession"><?= e(t('filter.profession')) ?></label>
            <select id="filter_profession" name="profession">
                <option value=""><?= e(t('filter.all_professions')) ?></option>
                <?php foreach (profession_groups() as $group): ?>
                    <option value="<?= e($group) ?>" <?= $filterProfession === $group ? 'selected' : '' ?>>
                        <?= e($group) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </<?= $tag ?>>
        <<?= $tag ?> class="filter-field filter-field--wide">
            <label for="q"><?= e(t('filter.keyword')) ?></label>
            <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('filter.keyword_ph')) ?>">
        </<?= $tag ?>>
    </<?= $tag ?>>
    <<?= $tag ?> class="filter-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('filter.submit')) ?></button>
        <a href="<?= e($filterAction) ?>" class="btn btn-outline"><?= e(t('filter.clear')) ?></a>
    </<?= $tag ?>>
</form>
