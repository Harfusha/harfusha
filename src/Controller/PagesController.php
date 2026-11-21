<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Pages Controller
 *
 */
class PagesController extends AppController {

    public function welcome(): null {
        return null;
    }

    public function hasher(): \Cake\Http\Response|null {
        if (!$this->getRequest()->is(['POST'])) {
            return null;
        }

        $data = $this->getRequest()->getData();
        if (isset($data['encrypt'])) {
            $output = encrypt(trim($data['encrypt']));
        } elseif (isset($data['decrypt'])) {
            $output = decrypt(trim($data['decrypt']));
        }

        return $this->getResponse()->withStringBody($output);
    }

    public function networkBenchmark(): \Cake\Http\Response {
        if ($this->getRequest()->clientIp() !== '46.174.154.118') {
            return $this->getResponse()->withStatus(403);
        }

        $getParams = $this->getRequest()->getQueryParams();
        if (empty($getParams['request_time']) || !is_numeric($getParams['request_time'])) {
            return $this->getResponse()->withStatus(417);
        }

        $requestTime = time() - ((int) $getParams['request_time']);
        return $this->getResponse()->withStatus(200)->withStringBody((string) $requestTime);
    }
}
