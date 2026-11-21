let activeAction = null;
let activeActionId = null;
$((() => {
    $(document).on('click', '.js-shifts-action-select', function () {
        const $this = $(this);
        const isActive = $this.hasClass('active');

        $('.js-shifts-action-select').removeClass('active');

        if ($this.hasClass('togglable') && isActive) {
            activeAction = null;
            activeActionId = null;
            return;
        }

        if ($this.hasClass('togglable') && !isActive) {
            $this.addClass('active');
        }

        setAction($this);
    });

    $('.js-shifts-calendar-field').click(function () {
        if (activeAction === null) {
            return;
        }

        const $this = $(this);
        activeAction($this);
    });

    $(document).on('click', '.js-shifts-worker-delete', function () {
        if (!confirm(shiftsStrings.workerDeletion)) {
            return;
        }

        const worker = $(this).closest('.shifts-worker');
        $(`.js-shifts-calendar-field[data-assigned="${worker.data('id')}"]`).attr('data-assigned', '');
        worker.remove();
    });
}));

function setAction($this) {
    activeAction = null;
    activeActionId = null;

    switch ($this.data('action')) {
        case 'unassign':
            activeAction = unassign;
            break;
        case 'reset':
            activeAction = reset;
            break;
        case 'holiday':
            activeAction = holiday;
            break;
        case 'worker':
            activeAction = assignWorker;
            activeActionId = $this.closest('.shifts-worker').data('id');
            break;
        case 'fill':
            fill(); // Single use so no need to set it as active action
            break;
        case 'add_worker':
            addWorker(); // Single use so no need to set it as active action
            break;
        case 'reset_all':
            resetAll(); // Single use so no need to set it as active action
            break;
        default:
            return;
    }
}

function fill() {
    console.log('fill');
}

function addWorker() {
    let lastId = parseInt($('.shifts-worker').last().data('id'));
    if (isNaN(lastId)) {
        lastId = 0;
    }

    const newWorker = $($('.js-worker-template').html());
    newWorker.attr('data-id', lastId + 1);
    newWorker.appendTo($('.shifts-workers'));
}

function resetAll() {
    $('.js-shifts-calendar-field').attr('data-holiday', '').attr('data-assigned', '');
}

function unassign(field) {
    field.attr('data-assigned', '');
}

function reset(field) {
    field.attr('data-holiday', '');
    field.attr('data-assigned', '');
}

function holiday(field) {
    field.attr('data-holiday', 1);
}

function assignWorker(field) {
    if (activeActionId === null) {
        return;
    }

    field.attr('data-assigned', activeActionId);
}