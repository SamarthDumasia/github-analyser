<?php
// ============================================================
//  File-Based API Cache
// ============================================================
require_once __DIR__ . '/../includes/config.php';

class Cache {
    private string $dir;
    private int    $ttl;

    public function __construct(string $dir = CACHE_DIR, int $ttl = CACHE_TTL) {
        $this->dir = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR;
        $this->ttl = $ttl;
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }
    }

    private function key(string $key): string {
        return $this->dir . md5($key) . '.json';
    }

    public function get(string $key): mixed {
        $file = $this->key($key);
        if (!file_exists($file)) return null;
        if (time() - filemtime($file) > $this->ttl) {
            @unlink($file);
            return null;
        }
        $data = @file_get_contents($file);
        if ($data === false) return null;
        return json_decode($data, true);
    }

    public function set(string $key, mixed $data): void {
        file_put_contents($this->key($key), json_encode($data), LOCK_EX);
    }

    public function forget(string $key): void {
        @unlink($this->key($key));
    }

    public function flush(): void {
        foreach (glob($this->dir . '*.json') as $f) {
            @unlink($f);
        }
    }
}
