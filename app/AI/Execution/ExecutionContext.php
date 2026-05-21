<?php

namespace App\AI\Execution;

class ExecutionContext
{
    protected string $contextId;
    protected array $context;
    protected array $environment;
    protected array $userProfile;

    public function __construct(array $context = [], array $environment = [], array $userProfile = [])
    {
        $this->contextId = uniqid('execution_ctx_', true);
        $this->context = $context;
        $this->environment = $environment;
        $this->userProfile = $userProfile;
    }

    public function getContext(): array
    {
        return array_merge($this->context, [
            'environment' => $this->environment,
            'user_profile' => $this->userProfile,
        ]);
    }

    public function setContext(array $context): self
    {
        $this->context = $context;
        return $this;
    }

    public function mergeContext(array $data): self
    {
        $this->context = array_merge($this->context, $data);
        return $this;
    }

    public function getEnvironment(): array
    {
        return $this->environment;
    }

    public function setEnvironment(array $environment): self
    {
        $this->environment = $environment;
        return $this;
    }

    public function getUserProfile(): array
    {
        return $this->userProfile;
    }

    public function setUserProfile(array $userProfile): self
    {
        $this->userProfile = $userProfile;
        return $this;
    }

    public function getId(): string
    {
        return $this->contextId;
    }
}
