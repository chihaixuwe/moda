<?php

namespace App\AI\OpenClaw\Agents;

use App\AI\OpenClaw\Core\OpenClawBase;
use Illuminate\Support\Facades\Http;

class POSIntegrator extends OpenClawBase
{
    public function __construct()
    {
        parent::__construct('POSIntegrator');
    }

    public function runTask(array $params): array
    {
        $designs = $params['designs'] ?? [];
        $skus = [];
        foreach ($designs as $d) {
            $skus[] = $this->pushToPOS($d);
        }
        return ['count' => count($skus), 'skus' => $skus];
    }

    private function pushToPOS(array $design): array
    {
        // Call existing POS controller API for adding product
        try {
            $res = Http::post(config('app.url') . '/api/pos/add', [
                'design' => $design,
            ]);
            if ($res->ok()) {
                return $res->json();
            }
        } catch (\Exception $e) {
            // fallback: local sku
        }

        return [
            'sku' => uniqid('SKU_'),
            'designId' => $design['designId'] ?? null,
            'status' => 'pending',
        ];
    }
}
