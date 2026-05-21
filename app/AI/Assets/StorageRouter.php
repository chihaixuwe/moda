<?php

namespace App\AI\Assets;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StorageRouter
{
    public const DRIVER_LOCAL = 'local';
    public const DRIVER_MINIO = 'minio';
    public const DRIVER_S3 = 's3';
    
    protected string $defaultDriver;
    protected array $driverConfigs;
    protected ?AIConfigCenter $configCenter;
    
    public function __construct(?AIConfigCenter $configCenter = null)
    {
        $this->configCenter = $configCenter ?? AIConfigCenter::make();
        
        $minioConfig = $this->configCenter->getProvider(AIConfigCenter::PROVIDER_MINIO);
        $s3Config = $this->configCenter->getProvider(AIConfigCenter::PROVIDER_S3);
        
        if (($minioConfig['enabled'] ?? false)) {
            $this->defaultDriver = self::DRIVER_MINIO;
        } elseif (($s3Config['enabled'] ?? false)) {
            $this->defaultDriver = self::DRIVER_S3;
        } else {
            $this->defaultDriver = self::DRIVER_LOCAL;
        }
        
        $this->driverConfigs = [
            self::DRIVER_LOCAL => ['disk' => 'local'],
            self::DRIVER_MINIO => ['disk' => 'minio'],
            self::DRIVER_S3 => ['disk' => 's3'],
        ];
        
        Log::info('[StorageRouter] Initialized', [
            'default_driver' => $this->defaultDriver,
        ]);
    }
    
    public function getDefaultDriver(): string
    {
        return $this->defaultDriver;
    }
    
    public function setDefaultDriver(string $driver): self
    {
        $this->defaultDriver = $driver;
        Log::info('[StorageRouter] Default driver changed', ['driver' => $driver]);
        return $this;
    }
    
    public function getDisk(?string $driver = null): \Illuminate\Contracts\Filesystem\Filesystem
    {
        $driver = $driver ?? $this->defaultDriver;
        $config = $this->driverConfigs[$driver] ?? $this->driverConfigs[self::DRIVER_LOCAL];
        
        return Storage::disk($config['disk']);
    }
    
    public function put(string $path, $contents, ?string $driver = null): bool
    {
        try {
            $disk = $this->getDisk($driver);
            $result = $disk->put($path, $contents);
            
            Log::debug('[StorageRouter] File stored', [
                'path' => $path,
                'driver' => $driver ?? $this->defaultDriver,
            ]);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to store file', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function putFile(string $path, \Illuminate\Http\File|\Illuminate\Http\UploadedFile $file, ?string $driver = null): string|false
    {
        try {
            $disk = $this->getDisk($driver);
            $result = $disk->putFile($path, $file);
            
            Log::debug('[StorageRouter] File uploaded', [
                'path' => $path,
                'result' => $result,
                'driver' => $driver ?? $this->defaultDriver,
            ]);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to upload file', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function get(string $path, ?string $driver = null): ?string
    {
        try {
            $disk = $this->getDisk($driver);
            return $disk->get($path);
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to get file', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    public function exists(string $path, ?string $driver = null): bool
    {
        try {
            $disk = $this->getDisk($driver);
            return $disk->exists($path);
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to check file existence', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function delete(string $path, ?string $driver = null): bool
    {
        try {
            $disk = $this->getDisk($driver);
            $result = $disk->delete($path);
            
            Log::debug('[StorageRouter] File deleted', [
                'path' => $path,
                'driver' => $driver ?? $this->defaultDriver,
            ]);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to delete file', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function url(string $path, ?string $driver = null): ?string
    {
        try {
            $disk = $this->getDisk($driver);
            return $disk->url($path);
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to get URL', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    public function temporaryUrl(string $path, \DateTimeInterface $expiration, ?string $driver = null): ?string
    {
        try {
            $disk = $this->getDisk($driver);
            
            if (method_exists($disk, 'temporaryUrl')) {
                return $disk->temporaryUrl($path, $expiration);
            }
            
            return $this->url($path, $driver);
        } catch (\Exception $e) {
            Log::error('[StorageRouter] Failed to get temporary URL', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    public function generatePath(string $type, string $subtype, string $extension): string
    {
        $datePath = Carbon::now()->format('Y/m/d');
        $filename = uniqid() . '.' . $extension;
        
        return "ai/{$type}/{$subtype}/{$datePath}/{$filename}";
    }
    
    public function getStatus(): array
    {
        return [
            'default_driver' => $this->defaultDriver,
            'available_drivers' => array_keys($this->driverConfigs),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public static function make(?AIConfigCenter $configCenter = null): self
    {
        return new self($configCenter);
    }
}
