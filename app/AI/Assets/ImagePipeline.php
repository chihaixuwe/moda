<?php

namespace App\AI\Assets;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ImagePipeline
{
    public const TYPE_FASHION_ITEM = 'fashion_item';
    public const TYPE_RUNWAY = 'runway';
    public const TYPE_LOOKBOOK = 'lookbook';
    public const TYPE_USER_UPLOAD = 'user_upload';
    public const TYPE_DESIGN = 'design';
    public const TYPE_TEXTURE = 'texture';
    
    protected StorageRouter $storageRouter;
    protected ThumbnailGenerator $thumbnailGenerator;
    
    public function __construct(
        ?StorageRouter $storageRouter = null,
        ?ThumbnailGenerator $thumbnailGenerator = null
    ) {
        $this->storageRouter = $storageRouter ?? StorageRouter::make();
        $this->thumbnailGenerator = $thumbnailGenerator ?? ThumbnailGenerator::make();
        
        Log::info('[ImagePipeline] Initialized');
    }
    
    public function processUpload(
        $file,
        string $type = self::TYPE_USER_UPLOAD,
        array $options = []
    ): array {
        $options = array_merge([
            'generate_thumbnails' => true,
            'thumbnails' => [
                ThumbnailGenerator::SIZE_SMALL,
                ThumbnailGenerator::SIZE_MEDIUM,
                ThumbnailGenerator::SIZE_LARGE,
            ],
        ], $options);
        
        try {
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $path = $this->storageRouter->generatePath('images', $type, $extension);
            
            Log::info('[ImagePipeline] Processing upload', [
                'type' => $type,
                'path' => $path,
            ]);
            
            $storedPath = $this->storageRouter->putFile(dirname($path), $file);
            
            if (!$storedPath) {
                throw new \RuntimeException('Failed to store file');
            }
            
            $result = [
                'success' => true,
                'type' => $type,
                'path' => $storedPath,
                'url' => $this->storageRouter->url($storedPath),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            
            if ($options['generate_thumbnails']) {
                $thumbnailResult = $this->thumbnailGenerator->generateMultiple(
                    $storedPath,
                    $options['thumbnails']
                );
                $result['thumbnails'] = $thumbnailResult;
            }
            
            Log::info('[ImagePipeline] Upload processed', $result);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[ImagePipeline] Failed to process upload', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function processFromUrl(
        string $url,
        string $type = self::TYPE_USER_UPLOAD,
        array $options = []
    ): array {
        try {
            Log::info('[ImagePipeline] Processing from URL', [
                'url' => $url,
                'type' => $type,
            ]);
            
            $contents = file_get_contents($url);
            
            if ($contents === false) {
                throw new \RuntimeException('Failed to download image');
            }
            
            $extension = $this->getExtensionFromUrl($url) ?: 'jpg';
            $path = $this->storageRouter->generatePath('images', $type, $extension);
            
            $this->storageRouter->put($path, $contents);
            
            $result = [
                'success' => true,
                'type' => $type,
                'path' => $path,
                'url' => $this->storageRouter->url($path),
                'source_url' => $url,
                'size' => strlen($contents),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            
            if ($options['generate_thumbnails'] ?? true) {
                $thumbnailResult = $this->thumbnailGenerator->generateMultiple($path);
                $result['thumbnails'] = $thumbnailResult;
            }
            
            Log::info('[ImagePipeline] URL processed', $result);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[ImagePipeline] Failed to process from URL', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function deleteImage(string $path, bool $deleteThumbnails = true): array
    {
        try {
            Log::info('[ImagePipeline] Deleting image', ['path' => $path]);
            
            $results = [
                'success' => true,
                'path' => $path,
            ];
            
            if ($deleteThumbnails) {
                $thumbnailResult = $this->thumbnailGenerator->deleteThumbnails($path);
                $results['thumbnails'] = $thumbnailResult;
            }
            
            if ($this->storageRouter->exists($path)) {
                $this->storageRouter->delete($path);
                $results['image_deleted'] = true;
            }
            
            Log::info('[ImagePipeline] Image deleted', $results);
            
            return $results;
        } catch (\Exception $e) {
            Log::error('[ImagePipeline] Failed to delete image', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    protected function getExtensionFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        
        if ($extension && in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            return strtolower($extension);
        }
        
        return null;
    }
    
    public static function make(
        ?StorageRouter $storageRouter = null,
        ?ThumbnailGenerator $thumbnailGenerator = null
    ): self {
        return new self($storageRouter, $thumbnailGenerator);
    }
}
