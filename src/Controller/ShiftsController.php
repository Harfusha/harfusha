<?php

declare(strict_types=1);

namespace App\Controller;

use Cake\Cache\Cache;
use Cake\Chronos\ChronosDate;

/**
 * Shifts Controller
 *
 */
class ShiftsController extends AppController {

    public function initialize(): void {
    }

    public function index(string|null $date = null): null {
        $workers = [];
        $calendar = [];
        $date = new ChronosDate();

        $hash = $this->getRequest()->getQuery('hash');

        if (!empty($hash)) {
            $data = Cache::read('shifts_' . strtolower($hash), 'shifts');
            if (isset($data['date'])) {
                $date = $data['date'];
            }

            if (isset($data['workers'])) {
                $workers = $data['workers'];
            }

            if (isset($data['calendar'])) {
                $calendar = $data['calendar'];
            }
        }

        if (empty($calendar)) {
            $calendar = $this->convertDateToCalendar($date);
        }

        $this->set(['workers' => $workers, 'calendar' => $calendar, 'date' => $date]);
        return null;
    }

    public function cacheShift(string $hash): \Cake\Http\Response {
        //$this->getRequest()->allowMethod(['PUT', 'PATCH']);

        Cache::write('shifts_' . strtolower($hash), [
            'date' => new ChronosDate(),
            'workers' => [
                0 => 'Jednička',
                1 => 'Dvojka',
                2 => 'Trojka',
            ],
            'calendar' => [],
        ], 'shifts');

        return $this->getResponse()->withStatus(200);
    }

    private function convertDateToCalendar(ChronosDate $date): array {
        $date = $date->firstOfMonth();

        $calendar = [];
        $itteratedDate = clone $date;

        for ($day = 0; $day <= $date->diffInDays($date->endOfMonth()); ++$day) {
            $calendar[$itteratedDate->weekOfYear][$itteratedDate->dayOfWeek] = [
                'day' => $itteratedDate->day,
                'assigned' => false,
                'holiday' => false,
                'weekend' => ($itteratedDate->dayOfWeek >= 6),
            ];
            $itteratedDate = $itteratedDate->addDays(1);
        }

        return $calendar;
    }
}
