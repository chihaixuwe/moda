<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ImmichService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    protected ImmichService $immichService;

    public function __construct(ImmichService $immichService)
    {
        $this->immichService = $immichService;
    }

    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 24);
        $page = $request->input('page', 1);

        $assets = $this->immichService->getAssets([
            'page' => $page,
            'size' => $perPage,
        ]);

        if (!$assets) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
            ]);
        }

        $formattedAssets = collect($assets['assets'] ?? $assets)->map(function ($asset) {
            return [
                'id' => $asset['id'] ?? null,
                'title' => $asset['originalFileName'] ?? '未命名',
                'url' => $this->immichService->getAssetUrl($asset['id'] ?? ''),
                'thumbnail_url' => $this->immichService->getThumbnailUrl($asset['id'] ?? ''),
                'date' => isset($asset['fileCreatedAt']) ? date('Y-m-d', strtotime($asset['fileCreatedAt'])) : null,
                'type' => $asset['type'] ?? 'image',
                'width' => $asset['exifInfo']['exifImageWidth'] ?? null,
                'height' => $asset['exifInfo']['exifImageHeight'] ?? null,
            ];
        });

        return response()->json([
            'data' => $formattedAssets,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $assets['total'] ?? count($formattedAssets),
            ],
        ]);
    }

    public function show(string $id)
    {
        $asset = $this->immichService->getAssetById($id);

        if (!$asset) {
            return response()->json(['error' => 'Asset not found'], 404);
        }

        return response()->json([
            'id' => $asset['id'],
            'title' => $asset['originalFileName'] ?? '未命名',
            'url' => $this->immichService->getAssetUrl($asset['id']),
            'thumbnail_url' => $this->immichService->getThumbnailUrl($asset['id']),
            'date' => isset($asset['fileCreatedAt']) ? date('Y-m-d', strtotime($asset['fileCreatedAt'])) : null,
            'type' => $asset['type'] ?? 'image',
            'description' => $asset['description'] ?? null,
            'exif' => $asset['exifInfo'] ?? null,
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,gif,mp4,mov|max:102400',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $file = $request->file('file');

        $metadata = [
            'deviceAssetId' => uniqid('deepay_', true),
            'deviceId' => 'deepay-web',
            'fileCreatedAt' => now()->toIso8601String(),
            'fileModifiedAt' => now()->toIso8601String(),
        ];

        if ($request->has('title')) {
            $metadata['title'] = $request->input('title');
        }

        if ($request->has('description')) {
            $metadata['description'] = $request->input('description');
        }

        $result = $this->immichService->uploadAsset($file, $metadata);

        if (!$result) {
            return response()->json(['error' => 'Upload failed'], 500);
        }

        $assetId = $result['id'] ?? $result[0]['id'] ?? null;

        return response()->json([
            'id' => $assetId,
            'title' => $request->input('title') ?? $file->getClientOriginalName(),
            'url' => $assetId ? $this->immichService->getAssetUrl($assetId) : null,
            'thumbnail_url' => $assetId ? $this->immichService->getThumbnailUrl($assetId) : null,
            'date' => now()->format('Y-m-d'),
        ], 201);
    }

    public function destroy(string $id)
    {
        $success = $this->immichService->deleteAsset($id);

        if (!$success) {
            return response()->json(['error' => 'Delete failed'], 500);
        }

        return response()->json(null, 204);
    }

    public function albums()
    {
        $albums = $this->immichService->getAlbums();

        if (!$albums) {
            return response()->json(['data' => []]);
        }

        $formattedAlbums = collect($albums)->map(function ($album) {
            return [
                'id' => $album['id'],
                'name' => $album['albumName'] ?? '未命名相册',
                'thumbnail_url' => isset($album['albumThumbnailAssetId']) 
                    ? $this->immichService->getThumbnailUrl($album['albumThumbnailAssetId'])
                    : null,
                'asset_count' => $album['assetCount'] ?? 0,
                'created_at' => $album['createdAt'] ?? null,
            ];
        });

        return response()->json(['data' => $formattedAlbums]);
    }

    public function showAlbum(string $id)
    {
        $album = $this->immichService->getAlbumById($id);

        if (!$album) {
            return response()->json(['error' => 'Album not found'], 404);
        }

        $assets = collect($album['assets'] ?? [])->map(function ($asset) {
            return [
                'id' => $asset['id'],
                'title' => $asset['originalFileName'] ?? '未命名',
                'url' => $this->immichService->getAssetUrl($asset['id']),
                'thumbnail_url' => $this->immichService->getThumbnailUrl($asset['id']),
                'date' => isset($asset['fileCreatedAt']) ? date('Y-m-d', strtotime($asset['fileCreatedAt'])) : null,
            ];
        });

        return response()->json([
            'id' => $album['id'],
            'name' => $album['albumName'] ?? '未命名相册',
            'assets' => $assets,
            'asset_count' => count($assets),
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->input('q', '');

        if (empty($query)) {
            return response()->json(['data' => []]);
        }

        $results = $this->immichService->searchAssets($query);

        if (!$results) {
            return response()->json(['data' => []]);
        }

        $formattedResults = collect($results['assets']['items'] ?? $results)->map(function ($asset) {
            return [
                'id' => $asset['id'],
                'title' => $asset['originalFileName'] ?? '未命名',
                'url' => $this->immichService->getAssetUrl($asset['id']),
                'thumbnail_url' => $this->immichService->getThumbnailUrl($asset['id']),
            ];
        });

        return response()->json(['data' => $formattedResults]);
    }
}
