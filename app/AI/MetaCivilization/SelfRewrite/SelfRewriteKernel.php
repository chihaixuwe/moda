<?php

namespace App\AI\MetaCivilization\SelfRewrite;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SelfRewriteKernel
{
    protected string $kernelId;
    protected array $config;
    protected array $transformations;
    protected Carbon $createdAt;

    public function __construct(array $config = [])
    {
        $this->kernelId = uniqid('self_rewrite_kernel_', true);
        $this->config = array_merge([
            'max_transform_depth' => 5,
        ], $config);
        $this->transformations = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerTransformation(array $transformation): void
    {
        $id = uniqid('transformation_', true);
        $this->transformations[$id] = array_merge(['id' => $id, 'registered_at' => Carbon::now()->toDateTimeString()], $transformation);
        Log::info('[SelfRewriteKernel] Transformation registered', ['id' => $id]);
    }

    public function listTransformations(): array
    {
        return array_values($this->transformations);
    }
}
