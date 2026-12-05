<?php
/**
 * Avaliação motora funcional + força muscular (miótomos, força 0 a 5) e avaliação sensorial (dermátomos), lado direito
 * e esquerdo, como nas fichas da clínica.
 *
 * Aparece conforme as regiões marcadas no mapa corporal: membro superior/cervical (C3 a T1) ou membro inferior/lombar
 * (L1 a S1). A sensibilidade por dermátomo só aparece nas fichas que pedem (lombar: "neuro_sensory" no catálogo).
 *
 * Variáveis:
 *  - string $ns_name     Nome do campo (ex.: "fields[neuro_screen]").
 *  - string $ns_map_name Nome do campo do mapa corporal (ex.: "fields[pain_regions]").
 *  - array  $ns_value    Valores salvos: [nível => ['derm_d', 'derm_e', 'myo_d', 'myo_e']].
 *  - array  $ns_selected Regiões marcadas.
 *  - array  $ns_catalog  Catálogo clínico.
 */
$ns_quadrants = Clinical_records_model::neuro_quadrants($ns_selected, $ns_catalog);
$ns_sensory = Clinical_records_model::neuro_sensory_quadrants($ns_selected, $ns_catalog);

// Região → metade do corpo e se pede sensibilidade, para o JavaScript acompanhar o bonequinho.
$ns_region_map = [];

foreach ($ns_catalog['regions'] as $region_id => $region) {
    $area = $region['area'] ? $ns_catalog['areas'][$region['area']] ?? [] : [];

    if (!empty($area['quadrant'])) {
        $ns_region_map[$region_id] = ['q' => $area['quadrant'], 's' => !empty($area['neuro_sensory'])];
    }
}

$ns_groups = ['upper' => lang('cr_neuro_upper'), 'lower' => lang('cr_neuro_lower')];

$ns_select = function (string $level, string $side, array $options) use ($ns_name, $ns_value): string {
    $html = '<select class="form-select form-select-sm" name="' . e($ns_name) . '[' . e($level) . '][' . $side . ']" aria-label="' .
        e($level . ' ' . lang('cr_neuro_' . $side)) . '"><option value="">' . lang('cr_neuro_' . $side) . '</option>';

    foreach ($options as $value => $label) {
        $selected = (string) ($ns_value[$level][$side] ?? '') === (string) $value ? ' selected' : '';
        $html .= '<option value="' . e((string) $value) . '"' . $selected . '>' . e($label) . '</option>';
    }

    return $html . '</select>';
};

$ns_grades = [];

foreach (range(5, 0) as $grade) {
    $ns_grades[$grade] = lang('cr_neuro_grade') . ' ' . $grade;
}
?>

<div class="neuro-screen" data-map-name="<?= e($ns_map_name) ?>" data-region-map="<?= e(json_encode($ns_region_map)) ?>">
    <p class="neuro-screen-empty small text-muted <?= $ns_quadrants ? 'd-none' : '' ?>"><?= lang('cr_neuro_empty') ?></p>

    <?php foreach ($ns_groups as $quadrant => $group_label): ?>
        <div class="neuro-screen-group card mb-2 <?= in_array($quadrant, $ns_quadrants, true) ? '' : 'd-none' ?>"
             data-quadrant="<?= $quadrant ?>">
            <div class="card-header py-2 fw-semibold"><?= e($group_label) ?></div>
            <div class="card-body py-2">
                <div class="small text-uppercase text-muted fw-semibold mb-1"><?= lang('cr_neuro_motor') ?></div>
                <?php foreach ($ns_catalog['neuro_levels'] as $level => $info): ?>
                    <?php if ($info['quadrant'] !== $quadrant || empty($info['myotome'])) {
                        continue;
                    } ?>
                    <div class="row g-1 align-items-center border-bottom py-1">
                        <div class="col-12 col-md-6 small">
                            <span class="fw-semibold"><?= e($level) ?></span>
                            <span class="text-muted">· <?= e($info['myotome']) ?></span>
                        </div>
                        <div class="col-6 col-md-3"><?= $ns_select($level, 'myo_d', $ns_grades) ?></div>
                        <div class="col-6 col-md-3"><?= $ns_select($level, 'myo_e', $ns_grades) ?></div>
                    </div>
                <?php endforeach; ?>

                <?php $has_dermatomes = (bool) array_filter($ns_catalog['neuro_levels'], fn($info) => $info['quadrant'] === $quadrant && !empty($info['dermatome'])); ?>
                <?php if ($has_dermatomes): ?>
                    <div class="neuro-screen-sensory <?= in_array($quadrant, $ns_sensory, true) ? '' : 'd-none' ?>">
                        <div class="small text-uppercase text-muted fw-semibold mt-3 mb-1"><?= lang('cr_neuro_sensory') ?></div>
                        <?php foreach ($ns_catalog['neuro_levels'] as $level => $info): ?>
                            <?php if ($info['quadrant'] !== $quadrant || empty($info['dermatome'])) {
                                continue;
                            } ?>
                            <div class="row g-1 align-items-center border-bottom py-1">
                                <div class="col-12 col-md-6 small">
                                    <span class="fw-semibold"><?= e($level) ?></span>
                                    <span class="text-muted">· <?= e($info['dermatome']) ?></span>
                                </div>
                                <div class="col-6 col-md-3"><?= $ns_select($level, 'derm_d', $ns_catalog['sensation_results']) ?></div>
                                <div class="col-6 col-md-3"><?= $ns_select($level, 'derm_e', $ns_catalog['sensation_results']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="form-text"><?= lang('cr_neuro_hint') ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
    // Mostra os níveis (superior/inferior) e a sensibilidade conforme as regiões marcadas no bonequinho.
    document.addEventListener('body-map-change', (event) => {
        document.querySelectorAll('.neuro-screen[data-map-name="' + event.detail.name + '"]').forEach((container) => {
            const map = JSON.parse(container.dataset.regionMap);
            const marked = event.detail.regions.map((region) => map[region]).filter(Boolean);
            const quadrants = marked.map((info) => info.q);
            const sensory = marked.filter((info) => info.s).map((info) => info.q);

            container.querySelectorAll('.neuro-screen-group').forEach((group) => {
                group.classList.toggle('d-none', !quadrants.includes(group.dataset.quadrant));
                group.querySelector('.neuro-screen-sensory')?.classList.toggle('d-none', !sensory.includes(group.dataset.quadrant));
            });

            container.querySelector('.neuro-screen-empty').classList.toggle('d-none', quadrants.length > 0);
        });
    });
</script>
