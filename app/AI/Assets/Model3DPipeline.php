<?php

namespace App\AI\Assets;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class Model3DPipeline
{
    public const TYPE_GARMENT = 'garment';
    public const TYPE_AVATAR = 'avatar';
    public const TYPE_SCENE = 'scene';
    public const TYPE_ACCESSORY = 'accessory';
    
    public const FORMAT_GLB = 'glb';
    public const FORMAT_GLTF = 'gltf';
    public const FORMAT_OBJ = 'obj';
    public const FORMAT_FBX = 'fbx';
    public const FORMAT_STL = 'stl';
    
    protected StorageRouter $storageRouter;
    
    public function __construct(?StorageRouter $storageRouter = null)
    {
        $this->storageRouter = $storageRouter ?? StorageRouter::make();
        
        Log::info('[Model3DPipeline] Initialized');
    }
    
    public function processUpload(
        $file,
        string $type = self::TYPE_GARMENT,
        array $options = []
    ): array {
        try {
            $extension = $file->getClientOriginalExtension() ?: 'glb';
            $path = $this->storageRouter->generatePath('3d', $type, $extension);
            
            Log::info('[Model3DPipeline] Processing 3D model upload', [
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
                'format' => $extension,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            
            Log::info('[Model3DPipeline] 3D model uploaded', $result);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[Model3DPipeline] Failed to process 3D model upload', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function saveGeneratedModel(
        string $modelData,
        string $type = self::TYPE_GARMENT,
        string $format = self::FORMAT_GLB,
        array $options = []
    ): array {
        try {
            $path = $this->storageRouter->generatePath('3d', $type, $format);
            
            Log::info('[Model3DPipeline] Saving generated 3D model', [
                'type' => $type,
                'format' => $format,
                'path' => $path,
            ]);
            
            $this->storageRouter->put($path, $modelData);
            
            $result = [
                'success' => true,
                'type' => $type,
                'format' => $format,
                'path' => $path,
                'url' => $this->storageRouter->url($path),
                'size' => strlen($modelData),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            
            Log::info('[Model3DPipeline] Generated 3D model saved', $result);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[Model3DPipeline] Failed to save generated 3D model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getModel(string $path): ?string
    {
        try {
            return $this->storageRouter->get($path);
        } catch (\Exception $e) {
            Log::error('[Model3DPipeline] Failed to get 3D model', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    public function deleteModel(string $path): array
    {
        try {
            Log::info('[Model3DPipeline] Deleting 3D model', ['path' => $path]);
            
            $results = [
                'success' => true,
                'path' => $path,
            ];
            
            if ($this->storageRouter->exists($path)) {
                $this->storageRouter->delete($path);
                $results['deleted'] = true;
            }
            
            Log::info('[Model3DPipeline] 3D model deleted', $results);
            
            return $results;
        } catch (\Exception $e) {
            Log::error('[Model3DPipeline] Failed to delete 3D model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public static function make(?StorageRouter $storageRouter = null): self
    {
        return new self($storageRouter);
    }
}
