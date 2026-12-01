<form class="default" action="<?= htmlReady($controller->url_for('task_groups/copy', ['cid' => $cid])) ?>" method="post">
    <?= CSRFProtection::tokenTag() ?>
    <? foreach ($taskGroups as $taskGroup): ?>
        <input type="hidden" name="task_group_ids[]" value="<?= htmlReady($taskGroup->id) ?>">
    <? endforeach ?>

    <? if ($courses): ?>
        <label>
            <?= _('Zielveranstaltung auswählen') ?>
            <select name="target_course" required>
                <option value=""><?= _('Bitte wählen') ?></option>
                <? foreach ($courses as $course): ?>
                    <option value="<?= htmlReady($course->id) ?>"><?= htmlReady($course->name . ' (' . $course->getTextualSemester() . ')') ?></option>
                <? endforeach ?>
            </select>
        </label>
        <footer data-dialog-button>
            <?= Studip\Button::createAccept(_('Kopieren')) ?>
        </footer>
    <? else: ?>
        <?= MessageBox::info(_('Sie haben keine Veranstaltungen, in die Sie Fragensammlungen kopieren können.')) ?>
    <? endif ?>
</form>
