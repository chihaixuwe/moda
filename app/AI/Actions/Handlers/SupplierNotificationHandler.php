<?php

namespace App\AI\Actions\Handlers;

use App\AI\Actions\BaseActionHandler;
use App\AI\Actions\ActionIntent;
use Illuminate\Support\Facades\Log;

class SupplierNotificationHandler extends BaseActionHandler
{
    public const TYPE = 'supplier.notify';

    public const CHANNEL_WECHAT = 'wechat';
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_SMS = 'sms';

    protected array $sentNotifications = [];

    public function __construct()
    {
        parent::__construct(self::TYPE, 'Supplier Notification Handler');
    }

    public function handle(ActionIntent $intent): array
    {
        $supplierId = $intent->get('supplier_id');
        $supplierName = $intent->get('supplier_name', '供应商');
        $productId = $intent->get('product_id');
        $productName = $intent->get('product_name', '商品');
        $quantity = $intent->get('quantity', 0);
        $price = $intent->get('price', 0);
        $channels = $intent->get('channels', [self::CHANNEL_WECHAT]);
        $message = $intent->get('message');

        $this->log('info', "Sending supplier notification", [
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'product_id' => $productId,
            'product_name' => $productName,
            'quantity' => $quantity,
            'channels' => $channels,
        ]);

        if (!$supplierId && !$supplierName) {
            throw new \InvalidArgumentException('Supplier ID or name is required');
        }

        if ($message === null) {
            $message = $this->formatPurchaseMessage($supplierName, $productName, $quantity, $price);
        }

        $results = [];

        foreach ($channels as $channel) {
            try {
                $result = $this->sendNotification($channel, $supplierId, $supplierName, $message, $intent);
                $results[$channel] = $result;

                $this->sentNotifications[] = [
                    'channel' => $channel,
                    'supplier_id' => $supplierId,
                    'message' => $message,
                    'timestamp' => now()->toDateTimeString(),
                ];

            } catch (\Throwable $e) {
                $this->log('error', "Failed to send notification via {$channel}", [
                    'error' => $e->getMessage(),
                ]);
                $results[$channel] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $allSuccess = !in_array(false, array_column($results, 'success'), true);

        $this->log('info', "Supplier notification completed", [
            'supplier_id' => $supplierId,
            'all_success' => $allSuccess,
            'channels' => $channels,
        ]);

        return [
            'success' => $allSuccess,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'product_id' => $productId,
            'product_name' => $productName,
            'quantity' => $quantity,
            'channels' => $channels,
            'channel_results' => $results,
            'message' => $message,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    public function dryRun(ActionIntent $intent): array
    {
        $supplierId = $intent->get('supplier_id');
        $supplierName = $intent->get('supplier_name', '供应商');
        $productId = $intent->get('product_id');
        $productName = $intent->get('product_name', '商品');
        $quantity = $intent->get('quantity', 0);
        $channels = $intent->get('channels', [self::CHANNEL_WECHAT]);

        $this->log('info', "Dry run: Supplier notification", [
            'supplier_id' => $supplierId,
            'product_name' => $productName,
            'quantity' => $quantity,
        ]);

        $message = $this->formatPurchaseMessage($supplierName, $productName, $quantity);

        return [
            'handler' => $this->getName(),
            'type' => $this->getType(),
            'dry_run' => true,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'product_id' => $productId,
            'product_name' => $productName,
            'quantity' => $quantity,
            'channels' => $channels,
            'formatted_message' => $message,
            'would_send' => true,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    public function rollback(ActionIntent $intent): void
    {
        $this->log('info', "Rollback: Sending cancellation to supplier", [
            'intent_id' => $intent->getIntentId(),
        ]);

        $supplierId = $intent->get('supplier_id');
        $supplierName = $intent->get('supplier_name', '供应商');

        $cancellationMessage = "【通知取消】尊敬的{$supplierName}，之前的采购通知已取消，请忽略。";

        foreach ($this->sentNotifications as $notification) {
            if ($notification['supplier_id'] == $supplierId) {
                try {
                    $this->sendNotification(
                        $notification['channel'],
                        $supplierId,
                        $supplierName,
                        $cancellationMessage,
                        $intent
                    );
                } catch (\Throwable $e) {
                    $this->log('error', "Failed to send cancellation", [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function formatPurchaseMessage(
        string $supplierName,
        string $productName,
        int $quantity,
        float $price = 0
    ): string {
        $message = "【采购通知】尊敬的{$supplierName}，\n\n";
        $message .= "我们需要采购以下商品：\n";
        $message .= "• 商品：{$productName}\n";
        $message .= "• 数量：{$quantity}件\n";

        if ($price > 0) {
            $total = $quantity * $price;
            $message .= "• 单价：¥{$price}\n";
            $message .= "• 总金额：¥{$total}\n";
        }

        $message .= "\n请确认是否可以发货，谢谢！\n";
        $message .= "\n-- 系统自动发送 --";

        return $message;
    }

    protected function sendNotification(
        string $channel,
        $supplierId,
        string $supplierName,
        string $message,
        ActionIntent $intent
    ): array {
        switch ($channel) {
            case self::CHANNEL_WECHAT:
                return $this->sendWeChatNotification($supplierId, $supplierName, $message, $intent);
            case self::CHANNEL_EMAIL:
                return $this->sendEmailNotification($supplierId, $supplierName, $message, $intent);
            case self::CHANNEL_WHATSAPP:
                return $this->sendWhatsAppNotification($supplierId, $supplierName, $message, $intent);
            case self::CHANNEL_SMS:
                return $this->sendSmsNotification($supplierId, $supplierName, $message, $intent);
            default:
                throw new \InvalidArgumentException("Unknown channel: {$channel}");
        }
    }

    protected function sendWeChatNotification(
        $supplierId,
        string $supplierName,
        string $message,
        ActionIntent $intent
    ): array {
        $this->log('info', "Sending WeChat notification (simulated)", [
            'supplier_id' => $supplierId,
        ]);

        return [
            'success' => true,
            'channel' => self::CHANNEL_WECHAT,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'message_preview' => mb_substr($message, 0, 50) . '...',
            'simulated' => true,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    protected function sendEmailNotification(
        $supplierId,
        string $supplierName,
        string $message,
        ActionIntent $intent
    ): array {
        $this->log('info', "Sending Email notification (simulated)", [
            'supplier_id' => $supplierId,
        ]);

        return [
            'success' => true,
            'channel' => self::CHANNEL_EMAIL,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'message_preview' => mb_substr($message, 0, 50) . '...',
            'simulated' => true,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    protected function sendWhatsAppNotification(
        $supplierId,
        string $supplierName,
        string $message,
        ActionIntent $intent
    ): array {
        $this->log('info', "Sending WhatsApp notification (simulated)", [
            'supplier_id' => $supplierId,
        ]);

        return [
            'success' => true,
            'channel' => self::CHANNEL_WHATSAPP,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'message_preview' => mb_substr($message, 0, 50) . '...',
            'simulated' => true,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    protected function sendSmsNotification(
        $supplierId,
        string $supplierName,
        string $message,
        ActionIntent $intent
    ): array {
        $this->log('info', "Sending SMS notification (simulated)", [
            'supplier_id' => $supplierId,
        ]);

        return [
            'success' => true,
            'channel' => self::CHANNEL_SMS,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'message_preview' => mb_substr($message, 0, 50) . '...',
            'simulated' => true,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
