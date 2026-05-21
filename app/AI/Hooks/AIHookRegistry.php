<?php

namespace App\AI\Hooks;

use App\AI\Runtime\AIRuntimeManager;
use App\AI\Runtime\AIEventBus;

class AIHookRegistry
{
    protected AIRuntimeManager $runtimeManager;
    protected AIEventBus $eventBus;

    public function __construct(AIRuntimeManager $runtimeManager, AIEventBus $eventBus)
    {
        $this->runtimeManager = $runtimeManager;
        $this->eventBus = $eventBus;
    }

    public function register(): void
    {
        $this->eventBus->subscribe('fashion.behavior', function (array $payload) {
            if (isset($payload['event'])) {
                $this->runtimeManager->dispatchEvent($payload['event']);
            }
        });

        $this->eventBus->subscribe('fashion.try_on', function (array $payload) {
            if (isset($payload['event'])) {
                $this->runtimeManager->dispatchEvent($payload['event']);
            }
        });

        $this->eventBus->subscribe('fashion.purchase', function (array $payload) {
            if (isset($payload['event'])) {
                $this->runtimeManager->dispatchEvent($payload['event']);
            }
        });

        $this->eventBus->subscribe('fashion.conversation', function (array $payload) {
            if (isset($payload['event'])) {
                $this->runtimeManager->dispatchEvent($payload['event']);
            }
        });

        $this->eventBus->subscribe('fashion.trend_capture', function (array $payload) {
            if (isset($payload['event'])) {
                $this->runtimeManager->dispatchEvent($payload['event']);
            }
        });
    }
}
