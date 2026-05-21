<?php

namespace App\AI\MetaCivilization\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HumanOverrideProtocol
{
    protected string $protocolId;
    protected array $overrides;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->protocolId = uniqid('human_override_protocol_', true);
        $this->config = array_merge([
            'authorization_required' => true,
            'override_window' => 300,
        ], $config);
        $this->overrides = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function requestOverride(array $request): array
    {
        $override = [
            'override_id' => uniqid('override_', true),
            'requester' => $request['requester'] ?? 'unknown',
            'reason' => $request['reason'] ?? 'unspecified',
            'requested_at' => Carbon::now()->toDateTimeString(),
            'status' => 'pending',
        ];

        if ($this->config['authorization_required'] && empty($request['authorized_by'])) {
            $override['status'] = 'denied';
            $override['reason'] = 'missing authorization';
        } else {
            $override['status'] = 'approved';
            $override['authorized_by'] = $request['authorized_by'] ?? 'system';
            $override['expires_at'] = Carbon::now()->addSeconds($this->config['override_window'])->toDateTimeString();
        }

        $this->overrides[] = $override;
        $this->updatedAt = Carbon::now();

        Log::info('[HumanOverrideProtocol] Override request', $override);

        return $override;
    }

    public function getOverrides(): array
    {
        return $this->overrides;
    }

    public function toArray(): array
    {
        return [
            'protocol_id' => $this->protocolId,
            'config' => $this->config,
            'override_count' => count($this->overrides),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Human Override Protocol】\n";
        $text .= "Protocol ID: {$this->protocolId}\n";
        $text .= "Override Requests: " . count($this->overrides) . "\n";
        $text .= "🙋 Purpose: 人类干预协议 - 处理安全级手动覆盖与权限校验\n";

        return $text;
    }
}
