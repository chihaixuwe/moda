<?php

namespace App\AI\Assets;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AssetManager
{
    protected StorageRouter $storageRouter;
    protected ImagePipeline $imagePipeline;
    protected Model3DPipeline $model3DPipeline;
    protected ThumbnailGenerator $thumbnailGenerator;
    
    public function __construct(
        ?StorageRouter $storageRouter = null,
        ?ImagePipeline $imagePipeline = null,
        ?Model3DPipeline $model3DPipeline = null,
        ?ThumbnailGenerator $thumbnailGenerator = null
    ) {
        $this->storageRouter = $storageRouter ?? StorageRouter::make();
        $this->imagePipeline = $imagePipeline ?? ImagePipeline::make();
        $this->model3DPipeline = $model3DPipeline ?? Model3DPipeline::make();
        $this->thumbnailGenerator = $thumbnailGenerator ?? ThumbnailGenerator::make();
        
        Log::info('[AssetManager] Initialized');
    }
    
    public function storeImage($file, string $type = ImagePipeline::TYPE_USER_UPLOAD, array $options = []): array
    {
        return $this->imagePipeline->processUpload($file, $type, $options);
    }
    
    public function storeImageFromUrl(string $url, string $type = ImagePipeline::TYPE_USER_UPLOAD, array $options = []): array
    {
        return $this->imagePipeline->processFromUrl($url, $type, $options);
    }
    
    public function store3DModel($file, string $type = Model3DPipeline::TYPE_GARMENT, array $options = []): array
    {
        return $this->model3DPipeline->processUpload($file, $type, $options);
    }
    
    public function storeGenerated3DModel(
        string $modelData,
        string $type = Model3DPipeline::TYPE_GARMENT,
        string $format = Model3DPipeline::FORMAT_GLB,
        array $options = []
    ): array {
        return $this->model3DPipeline->saveGeneratedModel($modelData, $type, $format, $options);
    }
    
    public function getAsset(string $path): ?string
    {
        return $this->storageRouter->get($path);
    }
    
    public function getAssetUrl(string $path): ?string
    {
        return $this->storageRouter->url($path);
    }
    
    public function getTemporaryUrl(string $path, int $minutes = 60): ?string
    {
        $expiration = now()->addMinutes($minutes);
        return $this->storageRouter->temporaryUrl($path, $expiration);
    }
    
    public function deleteAsset(string $path, array $options = []): array
    {
        $options = array_merge([
            'delete_thumbnails' => true,
        ], $options);
        
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        
        if (in_array(strtolower($extension), $imageExtensions)) {
            return $this->imagePipeline->deleteImage($path, $options['delete_thumbnails']);
        }
        
        $modelExtensions = ['glb', 'gltf', 'obj', 'fbx', 'stl'];
        if (in_array(strtolower($extension), $modelExtensions)) {
            return $this->model3DPipeline->deleteModel($path);
        }
        
        return [
            'success' => $this->storageRouter->delete($path),
            'path' => $path,
        ];
    }
    
    public function generateThumbnails(string $imagePath, array $sizes = []): array
    {
        return $this->thumbnailGenerator->generateMultiple($imagePath, $sizes);
    }
    
    public function batchStoreImages(array $files, string $type = ImagePipeline::TYPE_USER_UPLOAD): array
    {
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'total' => count($files),
            'success' => 0,
            'failed' => 0,
            'assets' => [],
        ];
        
        foreach ($files as $file) {
            $result = $this->storeImage($file, $type);
            
            if ($result['success']) {
                $results['assets'][] = $result;
                $results['success']++;
            } else {
                $results['assets'][] = $result;
                $results['failed']++;
            }
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        Log::info('[AssetManager] Batch image store completed', [
            'total' => $results['total'],
            'success' => $results['success'],
            'failed' => $results['failed'],
        ]);
        
        return $results;
    }
    
    public function getStatus(): array
    {
        return [
            'storage' => $this->storageRouter->getStatus(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public function getStorageRouter(): StorageRouter
    {
        return $this->storageRouter;
    }
    
    public function getImagePipeline(): ImagePipeline
    {
        return $this->imagePipeline;
    }
    
    public function getModel3DPipeline(): Model3DPipeline
    {
        return $this->model3DPipeline;
    }
    
    public function getThumbnailGenerator(): ThumbnailGenerator
    {
        return $this->thumbnailGenerator;
    }
    
    public static function make(
        ?StorageRouter $storageRouter = null,
        ?ImagePipeline $imagePipeline = null,
        ?Model3DPipeline $model3DPipeline = null,
        ?ThumbnailGenerator $thumbnailGenerator = null
    ): self {
        return new self($storageRouter, $imagePipeline, $model3DPipeline, $thumbnailGenerator);
    }
}
