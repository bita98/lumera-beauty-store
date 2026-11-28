<?php

function infoDisplayValue(mixed $value): string
{
    return trim((string) ($value ?? ''));
}

/**
 * @param array<int, array{
 *     label: string,
 *     value?: mixed,
 *     ltr?: bool,
 *     wide?: bool,
 *     multiline?: bool,
 *     keep?: bool
 * }> $fields
 */
function renderInfoPanel(string $title, array $fields, string $actionHtml = '', string $variant = ''): void
{
    $visible = [];

    foreach ($fields as $field) {
        $raw = infoDisplayValue($field['value'] ?? '');
        $keep = !empty($field['keep']) || !empty($field['wide']);

        if ($raw === '' && !$keep) {
            continue;
        }

        $field['_raw'] = $raw;
        $visible[] = $field;
    }

    if ($visible === []) {
        return;
    }

    $variantClass = $variant === 'wide' ? ' customer-info--wide' : '';
    ?>
    <section class="customer-info<?= $variantClass ?>">
        <div class="customer-info__header">
            <h2 class="customer-info__title"><?= e($title) ?></h2>
            <?php if ($actionHtml !== ''): ?>
                <div class="customer-info__action"><?= $actionHtml ?></div>
            <?php endif; ?>
        </div>
        <div class="customer-info__grid">
            <?php foreach ($visible as $field): ?>
                <?php
                $raw = $field['_raw'];
                $isEmpty = $raw === '';
                $ltr = !empty($field['ltr']);
                $multiline = !empty($field['multiline']);
                $wide = !empty($field['wide']);
                $valueClass = 'customer-info__value';

                if ($isEmpty) {
                    $valueClass .= ' customer-info__value--empty';
                }

                if ($multiline && !$isEmpty) {
                    $valueClass .= ' customer-info__value--multiline';
                }
                ?>
                <div class="customer-info__field<?= $wide ? ' customer-info__field--wide' : '' ?>">
                    <span class="customer-info__label"><?= e($field['label']) ?></span>
                    <span class="<?= $valueClass ?>"><?php
                        if ($isEmpty) {
                            echo '—';
                        } elseif ($ltr) {
                            echo '<bdi dir="ltr">' . e($raw) . '</bdi>';
                        } else {
                            echo e($raw);
                        }
                    ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}
