<?php

namespace App\AI\Assets;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ThumbnailGenerator
{
    public const SIZE_SMALL = 'small';
    public const SIZE_MEDIUM = 'medium';
    public const SIZE_LARGE = 'large';
    
    public const SIZES = [
        self::SIZE_SMALL => [150, 150],
        self::SIZE_MEDIUM => [400, 400],
        self::SIZE_LARGE => [800, 800],
    ];
    
    protected StorageRouter $storageRouter;
    protected ImageManager $imageManager;
    
    public function __construct(?StorageRouter $storageRouter = null)
    {
        $this->storageRouter = $storageRouter ?? StorageRouter::make();
        $this->imageManager = new ImageManager(new Driver());
        
        Log::info('[ThumbnailGenerator] Initialized');
    }
    
    public function generate(string $sourcePath, string $size = self::SIZE_MEDIUM, array $options = []): ?array
    {
        try {
            $options = array_merge([
                'crop' => true,
                'quality' => 85,
                'format' => 'webp',
            ], $options);
            
            if (!isset(self::SIZES[$size])) {
                throw new \InvalidArgumentException("Invalid size: {$size}");
            }
            
            [$width, $height] = self::SIZES[$size];
            
            Log::info('[ThumbnailGenerator] Generating thumbnail', [
                'source' => $sourcePath,
                'size' => $size,
                'width' => $width,
                'height' => $height,
            ]);
            
            $sourceContent = $this->storageRouter->get($sourcePath);
            
            if (!$sourceContent) {
                throw new \RuntimeException("Source file not found: {$sourcePath}");
            }
            
            $image = $this->imageManager->read($sourceContent);
            
            if ($options['crop']) {
                $image->cover($width, $height);
            } else {
                $image->scale($width, $height);
            }
            
            $extension = $options['format'];
            $thumbnailPath = $this->generateThumbnailPath($sourcePath, $size, $extension);
            
            $encoded = $image->encodeByExtension($extension, quality: $options['quality']);
            $this->storageRouter->put($thumbnailPath, $encoded);
            
            $result = [
                'success' => true,
                'source_path' => $sourcePath,
                'thumbnail_path' => $thumbnailPath,
                'size' => $size,
                'width' => $width,
                'height' => $height,
                'format' => $extension,
                'url' => $this->storageRouter->url($thumbnailPath),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            
            Log::info('[ThumbnailGenerator] Thumbnail generated', $result);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[ThumbnailGenerator] Failed to generate thumbnail', [
                'source' => $sourcePath,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function generateMultiple(string $sourcePath, array $sizes = [], array $options = []): array
    {
        $sizes = $sizes ?: [self::SIZE_SMALL, self::SIZE_MEDIUM, self::SIZE_LARGE];
        $results = [
            'source_path' => $sourcePath,
            'thumbnails' => [],
            'success' => 0,
            'failed' => 0,
        ];
        
        foreach ($sizes as $size) {
            $result = $this->generate($sourcePath, $size, $options);
            
            if ($result['success']) {
                $results['thumbnails'][$size] = $result;
                $results['success']++;
            } else {
                $results['thumbnails'][$size] = $result;
                $results['failed']++;
            }
        }
        
        return $results;
    }
    
    public function getThumbnailPath(string $sourcePath, string $size = self::SIZE_MEDIUM): ?string
    {
        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'webp';
        return $this->generateThumbnailPath($sourcePath, $size, $extension);
    }
    
    protected function generateThumbnailPath(string $sourcePath, string $size, string $extension): string
    {
        $dirname = dirname($sourcePath);
        $filename = pathinfo($sourcePath, PATHINFO_FILENAME);
        
        return "{$dirname}/thumbnails/{$filename}_{$size}.{$extension}";
    }
    
    public function deleteThumbnails(string $sourcePath, array $sizes = []): array
    {
        $sizes = $sizes ?: [self::SIZE_SMALL, self::SIZE_MEDIUM, self::SIZE_LARGE];
        $results = [
            'source_path' => $sourcePath,
            'deleted' => [],
            'failed' => [],
        ];
        
        foreach ($sizes as $size) {
            $thumbnailPath = $this->getThumbnailPath($sourcePath, $size);
            
            if ($this->storageRouter->exists($thumbnailPath)) {
                if ($this->storageRouter->delete($thumbnailPath)) {
                    $results['deleted'][] = $thumbnailPath;
                } else {
                    $results['failed'][] = $thumbnailPath;
                }
            }
        }
        
        return $results;
    }
    
    public static function make(?StorageRouter $storageRouter = null): self
    {
        return new self($storageRouter);
    }
}
