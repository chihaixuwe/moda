<?php

namespace App\AI\Actions;

use App\AI\Agents\Consensus\ConsensusResult;
use App\AI\Agents\Negotiation\AgentNegotiation;
use App\AI\Agents\Consensus\ConsensusEngine;

class ActionIntentBuilder
{
    protected ?string $type = null;
    protected ?string $target = null;
    protected array $payload = [];
    protected string $priority = ActionPriority::MEDIUM;
    protected string $source = 'ai-system';
    protected ?string $sourceId = null;
    protected array $metadata = [];
    protected array $tags = [];
    protected ?\Carbon\Carbon $dueAt = null;
    protected bool $dryRun = false;
    protected bool $requiresApproval = false;

    public static function make(): self
    {
        return new self();
    }

    public static function fromConsensus(ConsensusResult $consensus): self
    {
        $builder = new self();
        $builder->source = 'consensus-engine';
        $builder->sourceId = $consensus->getConsensusId();
        $builder->metadata['consensus_id'] = $consensus->getConsensusId();
        $builder->metadata['confidence'] = $consensus->getConfidence();

        $finalDecision = $consensus->getFinalDecision();
        if ($finalDecision) {
            $builder->payload = $finalDecision;
        }

        if ($consensus->isUrgent()) {
            $builder->priority = ActionPriority::URGENT;
        }

        return $builder;
    }

    public static function fromNegotiation(AgentNegotiation $negotiation): self
    {
        $builder = new self();
        $builder->source = 'negotiation-engine';
        $builder->sourceId = $negotiation->getNegotiationId();
        $builder->metadata['negotiation_id'] = $negotiation->getNegotiationId();

        $balance = $negotiation->computeBalance();
        if (isset($balance['final_quantity'])) {
            $builder->payload['quantity'] = $balance['final_quantity'];
        }

        return $builder;
    }

    public function type(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function target(string $target): self
    {
        $this->target = $target;
        return $this;
    }

    public function payload(array $payload): self
    {
        $this->payload = array_merge($this->payload, $payload);
        return $this;
    }

    public function set(string $key, $value): self
    {
        $this->payload[$key] = $value;
        return $this;
    }

    public function priority(string $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function lowest(): self
    {
        return $this->priority(ActionPriority::LOWEST);
    }

    public function low(): self
    {
        return $this->priority(ActionPriority::LOW);
    }

    public function medium(): self
    {
        return $this->priority(ActionPriority::MEDIUM);
    }

    public function high(): self
    {
        return $this->priority(ActionPriority::HIGH);
    }

    public function highest(): self
    {
        return $this->priority(ActionPriority::HIGHEST);
    }

    public function urgent(): self
    {
        return $this->priority(ActionPriority::URGENT);
    }

    public function critical(): self
    {
        return $this->priority(ActionPriority::CRITICAL);
    }

    public function source(string $source): self
    {
        $this->source = $source;
        return $this;
    }

    public function sourceId(string $sourceId): self
    {
        $this->sourceId = $sourceId;
        return $this;
    }

    public function metadata(array $metadata): self
    {
        $this->metadata = array_merge($this->metadata, $metadata);
        return $this;
    }

    public function addMeta(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function tags(array $tags): self
    {
        $this->tags = array_merge($this->tags, $tags);
        return $this;
    }

    public function tag(string $tag): self
    {
        $this->tags[] = $tag;
        return $this;
    }

    public function dueAt(\Carbon\Carbon $dueAt): self
    {
        $this->dueAt = $dueAt;
        return $this;
    }

    public function dueInMinutes(int $minutes): self
    {
        $this->dueAt = \Carbon\Carbon::now()->addMinutes($minutes);
        return $this;
    }

    public function dueInHours(int $hours): self
    {
        $this->dueAt = \Carbon\Carbon::now()->addHours($hours);
        return $this;
    }

    public function dueInDays(int $days): self
    {
        $this->dueAt = \Carbon\Carbon::now()->addDays($days);
        return $this;
    }

    public function dryRun(bool $dryRun = true): self
    {
        $this->dryRun = $dryRun;
        return $this;
    }

    public function requiresApproval(bool $requires = true): self
    {
        $this->requiresApproval = $requires;
        return $this;
    }

    public function product(int $productId, string $productName = ''): self
    {
        $this->payload['product_id'] = $productId;
        if ($productName) {
            $this->payload['product_name'] = $productName;
        }
        return $this;
    }

    public function quantity(int $quantity): self
    {
        $this->payload['quantity'] = $quantity;
        return $this;
    }

    public function warehouse(int $warehouseId): self
    {
        $this->payload['warehouse_id'] = $warehouseId;
        return $this;
    }

    public function supplier(int $supplierId): self
    {
        $this->payload['supplier_id'] = $supplierId;
        return $this;
    }

    public function price(float $price): self
    {
        $this->payload['price'] = $price;
        return $this;
    }

    public function priceLimit(float $priceLimit): self
    {
        $this->payload['price_limit'] = $priceLimit;
        return $this;
    }

    public function estimatedCost(float $cost): self
    {
        $this->payload['estimated_cost'] = $cost;
        return $this;
    }

    public function budgetLimit(float $limit): self
    {
        $this->payload['budget_limit'] = $limit;
        return $this;
    }

    public function build(): ActionIntent
    {
        if (!$this->type) {
            throw new \InvalidArgumentException('Action type is required');
        }
        if (!$this->target) {
            throw new \InvalidArgumentException('Action target is required');
        }

        $intent = ActionIntent::make(
            $this->type,
            $this->target,
            $this->payload,
            $this->priority,
            $this->source
        );

        if ($this->sourceId) {
            $intent->setSourceId($this->sourceId);
        }

        if (!empty($this->metadata)) {
            $intent->setMetadata($this->metadata);
        }

        if (!empty($this->tags)) {
            $intent->setTags($this->tags);
        }

        if ($this->dueAt) {
            $intent->setDueAt($this->dueAt);
        }

        if ($this->dryRun) {
            $intent->setDryRun(true);
        }

        if ($this->requiresApproval) {
            $intent->setRequiresApproval(true);
        }

        return $intent;
    }

    public function buildPurchaseCreateOrder(): ActionIntent
    {
        return $this->type('purchase.create_order')
                    ->target('supplier_system')
                    ->build();
    }

    public function buildInventoryUpdate(): ActionIntent
    {
        return $this->type('inventory.update_stock')
                    ->target('erp_system')
                    ->build();
    }

    public function buildFinancePayment(): ActionIntent
    {
        return $this->type('finance.process_payment')
                    ->target('payment_system')
                    ->build();
    }

    public function buildSalesNotify(): ActionIntent
    {
        return $this->type('sales.notify_customer')
                    ->target('notification_system')
                    ->build();
    }
}
