<div class="shifts-worker input-group my-2" data-id="<?= $id ?? '' ?>">
    <input type="text" value="<?= $name ?? '' ?>" class="form-control shifts-worker-name">
    <button type="button" class="btn btn-outline-primary togglable js-shifts-action-select" data-action="worker" data-toggle="tooltip" title="<?= __('Select worker for assigning to the calendar. Select this action and then click into the calendar to assign currently selected worker.') ?>"><?= __('Select') ?></button>
    <button type="button" class="btn btn-sm btn-danger fs-5 js-shifts-worker-delete">&times;</button>
</div>