<?php
/**
 * Funcionalidade (evolução): a dificuldade de hoje em cada tarefa da avaliação mais recente (0 a 10), com o valor da
 * avaliação e o da última reavaliação para comparar.
 *
 * Variáveis:
 *  - string $tc_name     Nome do campo (ex.: "fields[tasks_check]").
 *  - array  $tc_progress Clinical_records_model::tasks_progress(): ['tasks' => [...], 'latest' => [...]].
 *  - array  $tc_value    Valores salvos: [id da tarefa => dificuldade].
 */
$tc_tasks = $tc_progress['tasks'] ?? [];
?>

<?php if (!$tc_tasks): ?>
    <p class="small text-muted mb-0"><?= lang('cr_tasks_check_empty') ?></p>
<?php else: ?>
    <div class="tasks-check">
        <?php foreach ($tc_tasks as $index => $task): ?>
            <?php
            $field_id = 'tc-' . $task['id'];
            $current = $tc_value[$task['id']] ?? null;
            $last = $tc_progress['latest'][$task['id']]['difficulty'] ?? null;
            ?>
            <div class="row g-1 align-items-center border-bottom py-1">
                <div class="col-12 col-md-8 small">
                    <label for="<?= e($field_id) ?>" class="fw-semibold"><?= $index + 1 ?>. <?= e($task['task']) ?></label>
                    <div class="text-muted">
                        <?php if ($task['difficulty'] !== null): ?>
                            <?= lang('cr_tasks_on_assessment') ?> <?= (int) $task['difficulty'] ?>
                        <?php endif; ?>
                        <?php if ($last !== null): ?>
                            · <?= lang('cr_tasks_last') ?> <?= (int) $last ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <select class="form-select form-select-sm" id="<?= e($field_id) ?>" name="<?= e($tc_name) ?>[<?= e($task['id']) ?>]">
                        <option value=""><?= lang('cr_task_difficulty_today') ?></option>
                        <?php foreach (range(0, 10) as $grade): ?>
                            <option value="<?= $grade ?>" <?= $current !== null && (int) $current === $grade ? 'selected' : '' ?>><?= $grade ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="form-text"><?= lang('cr_tasks_hint') ?></div>
    </div>
<?php endif; ?>
