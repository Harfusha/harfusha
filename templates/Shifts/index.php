<?php

/**
 * @var \App\View\AppView $this
 */
?>

<div class="row">
    <div class="col-12 text-center mb-3">
        <h1><?= __('Shifts') ?></h1>
    </div>
</div>
<div class="row">
    <div class="col-12 col-md-5">
        <div class="shifts-actions">
            <h4><?= __('Actions:') ?></h4>
            <button type="button" class="btn btn-lg btn-outline-primary m-1 togglable js-shifts-action-select" data-toggle="tooltip" title="<?= __('Unassign worker from calendar. Select this action and then click into the calendar.') ?>" data-action="unassign"><?= __('Unassign') ?></button>
            <button type="button" class="btn btn-lg btn-outline-primary m-1 togglable js-shifts-action-select" data-toggle="tooltip" title="<?= __('Reset day in calendar. Select this action and then click into the day, that you want to reset.') ?>" data-action="reset"><?= __('Reset') ?></button>
            <button type="button" class="btn btn-lg btn-outline-primary m-1 togglable js-shifts-action-select" data-toggle="tooltip" title="<?= __('Mark day as holiday. Select this action and then click into the day, that you want to mark as holiday.') ?>" data-action="holiday"><?= __('Holiday') ?></button>
            <button type="button" class="btn btn-lg btn-primary m-1 js-shifts-action-select" data-toggle="tooltip" title="<?= __('Fill calendar. Click this action to fill empty spaces of calendar automatically.') ?>" data-action="fill"><?= __('Fill') ?></button>
            <button type="button" class="btn btn-lg btn-primary m-1 js-shifts-action-select" data-toggle="tooltip" title="<?= __('Resets everything. Click this action to reset whole calendar.') ?>" data-action="reset_all"><?= __('Reset all') ?></button>
        </div>
        <div class="shifts-workers">
            <h4 class="my-3"><?= __('Workers:') ?> <button type="button" class="btn btn-primary float-end js-shifts-action-select" data-toggle="tooltip" title="<?= __('Add worker. Click this action to add worker.') ?>" data-action="add_worker"><?= __('Add worker') ?></button></h4>
            <div class="d-none js-worker-template">
                <?= $this->element('shifts/worker', []); ?>
            </div>
            <?php
            foreach ($workers as $id => $name) {
                echo $this->element('shifts/worker', ['id' => $id, 'name' => $name]);
            }
            ?>
        </div>
    </div>
    <div class="col-0 col-md-1"></div>
    <div class="col-12 col-md-6">
        <table class="table table-striped table-bordered shifts-box">
            <thead>
                <tr>
                    <th><?= __x('weekDays', 'Mo') ?></th>
                    <th><?= __x('weekDays', 'Tu') ?></th>
                    <th><?= __x('weekDays', 'We') ?></th>
                    <th><?= __x('weekDays', 'Th') ?></th>
                    <th><?= __x('weekDays', 'Fr') ?></th>
                    <th><?= __x('weekDays', 'Sa') ?></th>
                    <th><?= __x('weekDays', 'Su') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $weekDaysMap = \Cake\Core\Configure::read('Maps.weekDays');
                foreach ($calendar as $week => $days) {
                ?>
                    <tr class="shifts-week" data-week="<?= $week ?>">
                        <?php
                            for ($weekDay = 1; $weekDay <= 7; ++$weekDay) {
                                $currentDay = $days[$weekDay] ?? null;
                                if (empty($currentDay)) {
                                    ?>
                                        <td>&nbsp;</td>
                                    <?php
                                    continue;
                                }

                                ?>
                                <td class="shifts-day js-shifts-calendar-field" data-day="<?= $currentDay['day'] ?>" data-holiday="<?= $currentDay['holiday'] ?>" data-weekend="<?= $currentDay['weekend'] ?>" data-assigned="<?= $currentDay['assigned'] ?>"><?= $currentDay['day'] ?></td>
                                <?php
                            }
                        ?>
                    </tr>
                <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<h3>TODO</h3>
<ul>
    <li>Better vizualizations who is assigned</li>
    <li>Hours counting</li>
    <li>Automatical filling (Fill button)</li>
</ul>