<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImmichService
{
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.immich.base_url', 'http://immich-server:2283');
        $this->apiKey = config('services.immich.api_key', '');
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if ($this->apiKey) {
            $headers['x-api-key'] = $this->apiKey;
        }

        return $headers;
    }

    public function get(string $endpoint, array $params = [])
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get($this->baseUrl . $endpoint, $params);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Immich API Error', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Immich API Exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function post(string $endpoint, array $data = [])
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->post($this->baseUrl . $endpoint, $data);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Immich API Error (POST)', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Immich API Exception (POST)', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function getAssets(array $params = [])
    {
        return $this->get('/api/assets', $params);
    }

    public function getAssetById(string $id)
    {
        return $this->get('/api/assets/' . $id);
    }

    public function getAlbums()
    {
        return $this->get('/api/albums');
    }

    public function getAlbumById(string $id)
    {
        return $this->get('/api/albums/' . $id);
    }

    public function uploadAsset(\Illuminate\Http\UploadedFile $file, array $metadata = [])
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->attach('assetData', file_get_contents($file->getPathname()), $file->getClientOriginalName())
                ->post($this->baseUrl . '/api/assets', $metadata);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Immich Upload Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Immich Upload Exception', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function deleteAsset(string $id)
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->delete($this->baseUrl . '/api/assets/' . $id);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Immich Delete Exception', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getThumbnailUrl(string $assetId, string $type = 'thumbnail'): string
    {
        return $this->baseUrl . '/api/assets/' . $assetId . '/thumbnail/' . $type;
    }

    public function getAssetUrl(string $assetId): string
    {
        return $this->baseUrl . '/api/assets/' . $assetId . '/original';
    }

    public function searchAssets(string $query, array $params = [])
    {
        return $this->get('/api/search', array_merge([
            'q' => $query,
        ], $params));
    }
}
