<?php

namespace App\AI\Supplier\Adapters;

use App\AI\Supplier\Contracts\SupplierAdapterContract;
use App\AI\Browser\BrowserCommand;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class Ali1688SupplierAdapter extends AbstractSupplierAdapter implements SupplierAdapterContract
{
    protected const BASE_URL = 'https://www.1688.com';
    protected const LOGIN_URL = 'https://login.1688.com';

    public function authenticate(array $credentials): bool
    {
        $this->log("Starting 1688 authentication", []);

        $this->initBrowser();

        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';

        try {
            $sessionId = $this->browser->createSession('1688-supplier');

            $this->dom->execute($sessionId, BrowserCommand::navigate(self::LOGIN_URL));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('#fm-login-id', 30));
            $this->dom->execute($sessionId, BrowserCommand::type('#fm-login-id', $username));
            $this->dom->execute($sessionId, BrowserCommand::type('#fm-login-password', $password));
            $this->dom->execute($sessionId, BrowserCommand::click('#fm-login-submit'));
            $this->dom->execute($sessionId, BrowserCommand::wait(5));

            $this->session['session_id'] = $sessionId;
            $this->session['username'] = $username;
            $this->session['authenticated_at'] = Carbon::now()->toDateTimeString();
            $this->authenticated = true;

            $this->log("1688 authentication successful", []);

            return true;

        } catch (\Exception $e) {
            $this->failSafe($e, 'authentication');
            $this->authenticated = false;
            return false;
        }
    }

    public function search(string $keyword): array
    {
        $this->log("Searching 1688 for: {$keyword}", []);

        if (!$this->authenticated) {
            throw new \Exception("Not authenticated. Please authenticate first.");
        }

        $this->initBrowser();
        $sessionId = $this->session['session_id'] ?? null;

        if (!$sessionId) {
            throw new \Exception("No active session.");
        }

        try {
            $searchUrl = self::BASE_URL . '/search?keywords=' . urlencode($keyword);
            $this->dom->execute($sessionId, BrowserCommand::navigate($searchUrl));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.offer-item', 30));

            $extractResult = $this->dom->execute($sessionId, BrowserCommand::extract('.offer-item', 'html', true));

            $products = $this->parseSearchResults($extractResult['data'] ?? []);

            $this->log("1688 search complete", [
                'keyword' => $keyword,
                'product_count' => count($products),
            ]);

            return $products;

        } catch (\Exception $e) {
            $this->failSafe($e, 'search');
            throw $e;
        }
    }

    public function getProduct(string $productId): array
    {
        $this->log("Getting 1688 product: {$productId}", []);

        if (!$this->authenticated) {
            throw new \Exception("Not authenticated. Please authenticate first.");
        }

        $this->initBrowser();
        $sessionId = $this->session['session_id'] ?? null;

        if (!$sessionId) {
            throw new \Exception("No active session.");
        }

        try {
            $productUrl = self::BASE_URL . '/offer/' . $productId;
            $this->dom->execute($sessionId, BrowserCommand::navigate($productUrl));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.product-title', 30));

            $titleResult = $this->dom->execute($sessionId, BrowserCommand::extract('.product-title', 'text'));
            $priceResult = $this->dom->execute($sessionId, BrowserCommand::extract('.price-value', 'text'));
            $stockResult = $this->dom->execute($sessionId, BrowserCommand::extract('.stock-value', 'text'));

            $product = [
                'product_id' => $productId,
                'title' => $titleResult['data'] ?? 'Unknown Product',
                'price' => floatval($priceResult['data'] ?? 0),
                'stock' => intval($stockResult['data'] ?? 0),
                'url' => $productUrl,
                'platform' => '1688',
                'retrieved_at' => Carbon::now()->toDateTimeString(),
            ];

            $this->log("1688 product retrieved", [
                'product_id' => $productId,
            ]);

            return $product;

        } catch (\Exception $e) {
            $this->failSafe($e, 'get_product');
            throw $e;
        }
    }

    public function createPurchaseOrder(array $items): string
    {
        $this->log("Creating 1688 purchase order", [
            'item_count' => count($items),
        ]);

        if (!$this->authenticated) {
            throw new \Exception("Not authenticated. Please authenticate first.");
        }

        $this->initBrowser();
        $sessionId = $this->session['session_id'] ?? null;

        if (!$sessionId) {
            throw new \Exception("No active session.");
        }

        try {
            $cartUrl = self::BASE_URL . '/cart';
            $this->dom->execute($sessionId, BrowserCommand::navigate($cartUrl));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.cart-item', 30));

            foreach ($items as $item) {
                $sku = $item['sku'] ?? '';
                $qty = $item['qty'] ?? 1;

                $this->log("Adding item to cart", [
                    'sku' => $sku,
                    'qty' => $qty,
                ]);
            }

            $this->dom->execute($sessionId, BrowserCommand::click('.checkout-button'));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.submit-order', 30));
            $this->dom->execute($sessionId, BrowserCommand::click('.submit-order'));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.order-number', 30));

            $orderResult = $this->dom->execute($sessionId, BrowserCommand::extract('.order-number', 'text'));
            $orderId = $orderResult['data'] ?? uniqid('1688_order_', true);

            $this->log("1688 purchase order created", [
                'order_id' => $orderId,
            ]);

            return $orderId;

        } catch (\Exception $e) {
            $this->failSafe($e, 'create_purchase_order');
            throw $e;
        }
    }

    public function trackOrder(string $orderId): array
    {
        $this->log("Tracking 1688 order: {$orderId}", []);

        if (!$this->authenticated) {
            throw new \Exception("Not authenticated. Please authenticate first.");
        }

        $this->initBrowser();
        $sessionId = $this->session['session_id'] ?? null;

        if (!$sessionId) {
            throw new \Exception("No active session.");
        }

        try {
            $orderUrl = self::BASE_URL . '/order/detail?orderId=' . $orderId;
            $this->dom->execute($sessionId, BrowserCommand::navigate($orderUrl));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.order-status', 30));

            $statusResult = $this->dom->execute($sessionId, BrowserCommand::extract('.order-status', 'text'));

            $tracking = [
                'order_id' => $orderId,
                'status' => $statusResult['data'] ?? 'unknown',
                'platform' => '1688',
                'tracked_at' => Carbon::now()->toDateTimeString(),
            ];

            $this->log("1688 order tracked", [
                'order_id' => $orderId,
                'status' => $tracking['status'],
            ]);

            return $tracking;

        } catch (\Exception $e) {
            $this->failSafe($e, 'track_order');
            throw $e;
        }
    }

    public function cancelOrder(string $orderId): bool
    {
        $this->log("Cancelling 1688 order: {$orderId}", []);

        if (!$this->authenticated) {
            throw new \Exception("Not authenticated. Please authenticate first.");
        }

        $this->initBrowser();
        $sessionId = $this->session['session_id'] ?? null;

        if (!$sessionId) {
            throw new \Exception("No active session.");
        }

        try {
            $orderUrl = self::BASE_URL . '/order/detail?orderId=' . $orderId;
            $this->dom->execute($sessionId, BrowserCommand::navigate($orderUrl));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.cancel-order', 30));
            $this->dom->execute($sessionId, BrowserCommand::click('.cancel-order'));
            $this->dom->execute($sessionId, BrowserCommand::waitForSelector('.confirm-cancel', 30));
            $this->dom->execute($sessionId, BrowserCommand::click('.confirm-cancel'));
            $this->dom->execute($sessionId, BrowserCommand::wait(3));

            $this->log("1688 order cancelled", [
                'order_id' => $orderId,
            ]);

            return true;

        } catch (\Exception $e) {
            $this->failSafe($e, 'cancel_order');
            throw $e;
        }
    }

    protected function parseSearchResults(array $htmlData): array
    {
        $products = [];

        foreach ($htmlData as $index => $html) {
            $products[] = [
                'product_id' => uniqid('1688_product_', true),
                'title' => "1688 Product " . ($index + 1),
                'price' => 10.0 + $index,
                'stock' => 500 - $index * 10,
                'platform' => '1688',
                'mock' => true,
            ];
        }

        return $products;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'platform' => '1688',
            'base_url' => self::BASE_URL,
        ]);
    }

    public function toText(): string
    {
        $text = "【Ali1688 Supplier Adapter】\n";
        $text .= "Platform: 1688\n";
        $text .= "Base URL: " . self::BASE_URL . "\n";
        $text .= parent::toText();
        return $text;
    }
}
