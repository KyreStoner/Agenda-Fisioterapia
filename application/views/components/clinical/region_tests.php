<?php
/**
 * Fichas das regiões marcadas no bonequinho (e das fichas marcadas à parte, como a de Dor), no formulário do prontuário.
 *
 * Cada ficha vem de application/config/clinical_catalog.php: seções (testes, avaliação motora ativa, força, padrão
 * temporal, sensibilidade, anotações) e questionários. Uma ficha por área e lado (ex.: Ombro direito).
 *
 * Variáveis:
 *  - string $rt_name     Nome do campo (ex.: "fields[region_tests]").
 *  - string $rt_map_name Nome do campo do mapa corporal de onde vêm as regiões (ex.: "fields[pain_regions]").
 *  - array  $rt_value    Valores salvos: [bloco => ['tests' => [...], 'movements' => [...], ...], '_fichas' => [...]].
 *  - array  $rt_selected Regiões marcadas.
 *  - array  $rt_blocks   Todos os blocos possíveis (área + lado e fichas à parte), de Clinical_records_model::region_blocks().
 *  - array  $rt_catalog  Catálogo clínico.
 *
 * Todos os blocos vão para a página; só os das regiões e fichas marcadas aparecem (e só eles são salvos).
 */
$rt_region_keys = [];

foreach ($rt_catalog['regions'] as $region_id => $region) {
    if ($region['area']) {
        $rt_region_keys[$region['area'] . ($region['side'] ? '_' . $region['side'] : '')][] = $region_id;
    }
}

$rt_manual_selected = array_map('strval', (array) ($rt_value['_fichas'] ?? []));
$rt_manual_areas = Clinical_records_model::manual_areas($rt_catalog);
$rt_any_visible = (bool) $rt_selected || (bool) array_intersect($rt_manual_areas, $rt_manual_selected);
?>

<div class="region-tests" data-map-name="<?= e($rt_map_name) ?>">
    <?php if ($rt_manual_areas): ?>
        <div class="d-flex flex-wrap gap-3 mb-2">
            <?php foreach ($rt_manual_areas as $area_id): ?>
                <div class="form-check">
                    <input class="form-check-input region-tests-manual" type="checkbox" id="rt-manual-<?= e($area_id) ?>"
                           name="<?= e($rt_name) ?>[_fichas][]" value="<?= e($area_id) ?>"
                        <?= in_array($area_id, $rt_manual_selected, true) ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="rt-manual-<?= e($area_id) ?>">
                        <?= e($rt_catalog['areas'][$area_id]['label']) ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="region-tests-empty small text-muted <?= $rt_any_visible ? 'd-none' : '' ?>"><?= lang('cr_region_tests_empty') ?></p>

    <?php foreach ($rt_blocks as $key => $block): ?>
        <?php
        $area = $rt_catalog['areas'][$block['area']];
        $is_manual = !empty($area['manual']);
        $regions = $rt_region_keys[$key] ?? [];
        $visible = $is_manual ? in_array($block['area'], $rt_manual_selected, true) : (bool) array_intersect($regions, $rt_selected);
        $items = Clinical_records_model::area_items($area);
        ?>
        <div class="region-tests-block card mb-2 <?= $visible ? '' : 'd-none' ?>"
             data-regions="<?= e(implode(' ', $regions)) ?>" <?= $is_manual ? 'data-manual="' . e($block['area']) . '"' : '' ?>>
            <div class="card-header py-2 d-flex flex-wrap justify-content-between gap-1">
                <span class="fw-semibold"><?= e($block['label']) ?></span>
                <?php if (!empty($area['source'])): ?>
                    <span class="small text-muted"><?= e($area['source']) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body py-2">
                <?php foreach ($area['groups'] ?? [] as $group_index => $group): ?>
                    <?php // Seção de um item só com o mesmo nome (padrão temporal da dor): o nome aparece uma vez. ?>
                    <?php if (count($group['items']) > 1 || !in_array($group['label'], (array) $group['items'], true)): ?>
                        <div class="small text-uppercase text-muted fw-semibold mt-2 mb-1"><?= e($group['label']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($group['hint'])): ?>
                        <div class="form-text mt-0 mb-1"><?= e($group['hint']) ?></div>
                    <?php endif; ?>

                    <?php foreach ($items as $item_id => $item): ?>
                        <?php if ($item['group'] !== $group_index) {
                            continue;
                        } ?>
                        <?php
                        $bucket = Clinical_records_model::item_bucket($item['kind']);
                        $field_id = 'rt-' . $key . '-' . $item_id;
                        $field_name = $rt_name . '[' . $key . '][' . $bucket . '][' . $item_id . ']';
                        $current = (string) ($rt_value[$key][$bucket][$item_id] ?? '');
                        $options = Clinical_records_model::item_options($item, $rt_catalog);
                        ?>
                        <?php if ($item['kind'] === 'notes'): ?>
                            <div class="mb-2">
                                <label class="form-label small mb-1" for="<?= e($field_id) ?>"><?= e($item['label']) ?></label>
                                <textarea class="form-control form-control-sm" rows="2" maxlength="2000" id="<?= e($field_id) ?>"
                                          name="<?= e($field_name) ?>"><?= e($current) ?></textarea>
                            </div>
                        <?php else: ?>
                            <div class="row g-1 align-items-center mb-1">
                                <label class="col-12 col-sm-7 col-form-label col-form-label-sm py-0"
                                       for="<?= e($field_id) ?>"><?= e($item['label']) ?></label>
                                <div class="col-12 col-sm-5">
                                    <?php if ($options === null): ?>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" maxlength="30" id="<?= e($field_id) ?>"
                                                   name="<?= e($field_name) ?>" value="<?= e($current) ?>">
                                            <?php if ($item['unit']): ?>
                                                <span class="input-group-text"><?= e($item['unit']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <select class="form-select form-select-sm" id="<?= e($field_id) ?>" name="<?= e($field_name) ?>">
                                            <option value="">—</option>
                                            <?php foreach ($options as $option => $option_label): ?>
                                                <option value="<?= e((string) $option) ?>" <?= $current === (string) $option ? 'selected' : '' ?>>
                                                    <?= e($option_label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <?php $questionnaires = Clinical_records_model::area_questionnaires($block['area'], $rt_catalog); ?>
                <?php if ($questionnaires): ?>
                    <div class="small text-uppercase text-muted fw-semibold mt-2 mb-1"><?= lang('cr_questionnaires') ?></div>
                    <?php foreach ($questionnaires as $questionnaire_id => $questionnaire_label): ?>
                        <?php
                        $q_id = 'rq-' . $key . '-' . $questionnaire_id;
                        $q_form = $rt_catalog['questionnaire_forms'][$questionnaire_id] ?? null;
                        $q_answers = $rt_value[$key]['answers'][$questionnaire_id] ?? [];
                        ?>
                        <div class="questionnaire mb-2" data-scoring="<?= e($q_form['scoring'] ?? 'sum') ?>"
                             data-subscale="<?= e(json_encode($q_form['subscale'] ?? [])) ?>">
                            <div class="row g-1 align-items-center">
                                <label class="col-12 col-sm-7 col-form-label col-form-label-sm py-0"
                                       for="<?= e($q_id) ?>"><?= e($questionnaire_label) ?></label>
                                <div class="col-12 col-sm-5">
                                    <input type="text" maxlength="80" class="form-control form-control-sm questionnaire-score"
                                           id="<?= e($q_id) ?>"
                                           name="<?= e($rt_name) ?>[<?= e($key) ?>][questionnaires][<?= e($questionnaire_id) ?>]"
                                           placeholder="<?= e(lang('cr_score')) ?>"
                                           value="<?= e((string) ($rt_value[$key]['questionnaires'][$questionnaire_id] ?? '')) ?>">
                                </div>
                            </div>

                            <?php if ($q_form): ?>
                                <details class="mt-1" <?= $q_answers ? 'open' : '' ?>>
                                    <summary class="small text-primary">
                                        <?= lang('cr_questionnaire_answer') ?> (<?= count($q_form['questions']) ?> <?= lang('cr_questions') ?>)
                                    </summary>
                                    <div class="border rounded p-2 mt-1">
                                        <?php foreach ($q_form['questions'] as $index => $question): ?>
                                            <fieldset class="mb-2">
                                                <legend class="small fw-semibold mb-1"><?= $index + 1 ?>. <?= e($question['text']) ?></legend>
                                                <?php foreach ($question['options'] as $option_index => [$option_label, $points]): ?>
                                                    <?php $o_id = $q_id . '-' . $index . '-' . $option_index; ?>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input questionnaire-option" type="radio"
                                                               id="<?= e($o_id) ?>" value="<?= $option_index ?>" data-points="<?= e((string) $points) ?>"
                                                               data-question="<?= $index ?>"
                                                               name="<?= e($rt_name) ?>[<?= e($key) ?>][answers][<?= e($questionnaire_id) ?>][<?= $index ?>]"
                                                            <?= isset($q_answers[$index]) && (int) $q_answers[$index] === $option_index ? 'checked' : '' ?>>
                                                        <label class="form-check-label small" for="<?= e($o_id) ?>">
                                                            <?= e($option_label) ?> <span class="text-muted">(<?= e((string) $points) ?>)</span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </fieldset>
                                        <?php endforeach; ?>
                                        <div class="small fw-semibold questionnaire-total" data-questions="<?= count($q_form['questions']) ?>"></div>
                                        <?php if (!empty($q_form['interpretation'])): ?>
                                            <div class="form-text"><?= e($q_form['interpretation']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($q_form['source'])): ?>
                                            <div class="form-text fst-italic"><?= e($q_form['source']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
    // Questionários com perguntas: calcula a pontuação quando todas forem respondidas (a conta final é refeita no
    // servidor, em Clinical_records_model::questionnaire_score).
    document.addEventListener('change', (event) => {
        if (!event.target.classList.contains('questionnaire-option')) {
            return;
        }

        const container = event.target.closest('.questionnaire');
        const total = container.querySelector('.questionnaire-total');
        const questions = Number(total.dataset.questions);
        const answered = [...container.querySelectorAll('.questionnaire-option:checked')];
        const points = answered.reduce((sum, input) => sum + Number(input.dataset.points), 0);
        const groups = {};

        container.querySelectorAll('.questionnaire-option').forEach((input) => {
            groups[input.name] = Math.max(groups[input.name] ?? 0, Number(input.dataset.points));
        });

        const max = Object.values(groups).reduce((sum, value) => sum + value, 0);

        if (answered.length < questions) {
            total.textContent = '<?= e(lang('cr_questionnaire_progress')) ?> ' + answered.length + '/' + questions;
            return;
        }

        let score = points + '/' + max;

        if (container.dataset.scoring === 'percent') {
            score = Math.round((points / max) * 100) + '%';
        }

        if (container.dataset.scoring === 'start_back') {
            const subscaleQuestions = JSON.parse(container.dataset.subscale || '[]');
            const subscale = answered
                .filter((input) => subscaleQuestions.includes(Number(input.dataset.question)))
                .reduce((sum, input) => sum + Number(input.dataset.points), 0);
            const risk =
                subscale >= 4
                    ? '<?= e(lang('cr_risk_high')) ?>'
                    : points >= 4
                      ? '<?= e(lang('cr_risk_medium')) ?>'
                      : '<?= e(lang('cr_risk_low')) ?>';

            score = points + '/' + questions + ' · <?= e(lang('cr_start_back_psychosocial')) ?> ' + subscale + '/' +
                subscaleQuestions.length + ' · ' + risk;
        }

        container.querySelector('.questionnaire-score').value = score;
        total.textContent = '<?= e(lang('cr_questionnaire_total')) ?> ' + score;
    });

    // Mostra só as fichas das regiões marcadas no bonequinho e das fichas marcadas à parte (Ficha de Dor).
    function refreshRegionTests(container, regions) {
        const manual = [...container.querySelectorAll('.region-tests-manual:checked')].map((input) => input.value);
        let any = false;

        container.querySelectorAll('.region-tests-block').forEach((block) => {
            const visible = block.dataset.manual
                ? manual.includes(block.dataset.manual)
                : block.dataset.regions.split(' ').some((region) => regions.includes(region));
            block.classList.toggle('d-none', !visible);
            any = any || visible;
        });

        container.querySelector('.region-tests-empty').classList.toggle('d-none', any);
    }

    document.addEventListener('body-map-change', (event) => {
        document.querySelectorAll('.region-tests[data-map-name="' + event.detail.name + '"]').forEach((container) => {
            container.dataset.regions = JSON.stringify(event.detail.regions);
            refreshRegionTests(container, event.detail.regions);
        });
    });

    document.addEventListener('change', (event) => {
        if (!event.target.classList.contains('region-tests-manual')) {
            return;
        }

        const container = event.target.closest('.region-tests');
        const regions = JSON.parse(container.dataset.regions || 'null') ?? <?= json_encode(array_values($rt_selected), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        refreshRegionTests(container, regions);
    });
</script>
