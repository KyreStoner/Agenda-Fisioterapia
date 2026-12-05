<?php
/**
 * Funcionalidade (avaliação): 3 a 5 tarefas que o paciente não consegue realizar e o grau de dificuldade de cada uma
 * (0 = sem dificuldade, 10 = não consegue). Cada tarefa ganha um id, para a evolução reavaliar a mesma tarefa.
 *
 * Variáveis:
 *  - string $ti_name  Nome do campo (ex.: "fields[functional_tasks]").
 *  - array  $ti_value Tarefas salvas: [['id', 'task', 'difficulty'], ...].
 */
$ti_rows = array_values($ti_value);
?>

<div class="tasks-input">
    <?php for ($index = 0; $index < Clinical_records_model::MAX_TASKS; $index++): ?>
        <?php $task = $ti_rows[$index] ?? ['id' => '', 'task' => '', 'difficulty' => null]; ?>
        <div class="row g-1 align-items-center mb-2">
            <div class="col-12 col-md-8">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><?= $index + 1 ?></span>
                    <input type="hidden" name="<?= e($ti_name) ?>[<?= $index ?>][id]" value="<?= e($task['id']) ?>">
                    <input type="text" class="form-control" maxlength="200" name="<?= e($ti_name) ?>[<?= $index ?>][task]"
                           value="<?= e($task['task']) ?>" placeholder="<?= e(lang('cr_task_placeholder')) ?>"
                           aria-label="<?= e(lang('cr_task') . ' ' . ($index + 1)) ?>">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <select class="form-select form-select-sm" name="<?= e($ti_name) ?>[<?= $index ?>][difficulty]"
                        aria-label="<?= e(lang('cr_task_difficulty') . ' ' . ($index + 1)) ?>">
                    <option value=""><?= lang('cr_task_difficulty') ?></option>
                    <?php foreach (range(0, 10) as $grade): ?>
                        <option value="<?= $grade ?>" <?= $task['difficulty'] !== null && (int) $task['difficulty'] === $grade ? 'selected' : '' ?>>
                            <?= $grade ?><?= $grade === 0 ? ' – ' . lang('cr_task_grade_none') : ($grade === 10 ? ' – ' . lang('cr_task_grade_cannot') : '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    <?php endfor; ?>
    <div class="form-text mt-0"><?= lang('cr_tasks_hint') ?></div>
</div>
