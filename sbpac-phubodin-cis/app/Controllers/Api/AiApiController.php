<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Gemini;
use App\Libraries\Pdpa;

class AiApiController extends BaseController
{
    private function scope(): array
    {
        $scope = $this->request->getGetPost('scope');
        if ($scope === null) {
            $json  = json_decode((string) $this->request->getBody(), true);
            $scope = is_array($json) ? ($json['scope'] ?? null) : null;
        }
        $scope = is_string($scope) ? $scope : 'overview';
        $moo   = session('user')['assigned_moo'] ?? null;

        return [isset(Gemini::SCOPES[$scope]) ? $scope : 'overview', $moo !== null ? (int) $moo : null];
    }

    /** บทสรุปล่าสุด (ไม่เรียก AI) */
    public function show()
    {
        [$scope, $moo] = $this->scope();

        return $this->response->setJSON(['ready' => Gemini::ready(), 'summary' => Gemini::cached($scope, $moo), 'scope_label' => Gemini::SCOPES[$scope]]);
    }

    /** สร้างบทสรุปใหม่ด้วย Gemini */
    public function generate()
    {
        [$scope, $moo] = $this->scope();
        try {
            $out = Gemini::summary($scope, $moo, true);
            if (! $out['cached']) {
                Pdpa::audit('AI_SUMMARY', $scope);
            }

            return $this->response->setJSON(['ready' => true, 'summary' => $out]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(Gemini::ready() ? 502 : 409)->setJSON(['error' => $e->getMessage()]);
        }
    }
}
