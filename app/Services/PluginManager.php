<?php

namespace App\Services;

use App\Models\Plugin;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class PluginManager
{
    protected array $booted = [];

    public function bootEnabled(): void
	{
		if (app()->runningInConsole()) {
			return;
		}

		try {
			if (!Schema::hasTable('plugins')) {
				return;
			}
		} catch (\Throwable $e) {
			return;
		}

		$enabledPlugins = Plugin::where('is_enabled', true)->pluck('slug')->toArray();
		$sorted = $this->sortByDependencies($enabledPlugins);

		foreach ($sorted as $slug) {
			$this->bootPlugin($slug);
		}
	}

    protected function sortByDependencies(array $slugs): array
    {
        $infoMap = [];
        foreach ($slugs as $slug) {
            $infoPath = base_path("plugins/{$slug}/info.json");
            $info = file_exists($infoPath) ? (json_decode(file_get_contents($infoPath), true) ?? []) : [];
            $infoMap[$slug] = $info['requires'] ?? [];
        }

        $sorted = [];
        $visited = [];

        $visit = function (string $slug) use (&$visit, &$sorted, &$visited, $infoMap, $slugs) {
            if (isset($visited[$slug])) {
                return;
            }
            $visited[$slug] = true;
            foreach ($infoMap[$slug] ?? [] as $dep) {
                if (in_array($dep, $slugs)) {
                    $visit($dep);
                }
            }
            $sorted[] = $slug;
        };

        foreach ($slugs as $slug) {
            $visit($slug);
        }

        return $sorted;
    }

    protected function bootPlugin(string $slug): void
    {
        if (in_array($slug, $this->booted)) {
            return;
        }

        $providerPath = base_path("plugins/{$slug}/PluginServiceProvider.php");

        if (!file_exists($providerPath)) {
            return;
        }

        $infoPath = base_path("plugins/{$slug}/info.json");
        if (!file_exists($infoPath)) {
            return;
        }

        $info = json_decode(file_get_contents($infoPath), true);
        if (empty($info['entry'])) {
            return;
        }

        if (!$this->isValidSlug($slug)) {
            return;
        }

        $this->syncAssets($slug, (string) ($info['version'] ?? '0'));

        $studlySlug = $this->studlySlug($slug);
        $namespace = "Plugins\\{$studlySlug}\\{$info['entry']}";

        $srcPath = base_path("plugins/{$slug}/src");
        if (is_dir($srcPath)) {
            $loader = require base_path('vendor/autoload.php');
            $loader->addPsr4("Plugins\\{$studlySlug}\\", $srcPath . DIRECTORY_SEPARATOR);
        }

        if (!class_exists($namespace)) {
            require_once $providerPath;
        }

        if (!class_exists($namespace)) {
            return;
        }

        $provider = new $namespace(app());
        app()->register($provider);

        $navRegistry = app(PluginNavRegistry::class);
        foreach ($provider->getNavItems() as $item) {
            $navRegistry->add($item);
        }

        $this->booted[] = $slug;
    }

    public function all(): array
	{
		if (app()->runningInConsole()) {
			return [];
		}

		try {
			if (!Schema::hasTable('plugins')) {
				return [];
			}
		} catch (\Throwable $e) {
			return [];
		}

		$records = Plugin::all()->keyBy('slug');
        $plugins = [];

        $pluginsDir = base_path('plugins');
        if (!is_dir($pluginsDir)) {
            return [];
        }

        $installedSlugs = $records->filter(fn($r) => $r->is_enabled)->keys()->toArray();

        foreach (File::directories($pluginsDir) as $dir) {
            $slug = basename($dir);
            $infoPath = $dir . '/info.json';

            if (!file_exists($infoPath)) {
                continue;
            }

            $info = json_decode(file_get_contents($infoPath), true);
            if (!$info) {
                continue;
            }

            $record = $records->get($slug);

            $screenshotUrl = null;
            foreach (['screenshot.jpg', 'screenshot.png', 'screenshot.webp'] as $ext) {
                $screenshotPath = public_path('plugins/' . $slug . '/' . $ext);
                if (file_exists($screenshotPath)) {
                    $screenshotUrl = url('plugins/' . $slug . '/' . $ext);
                    break;
                }
            }

            $requires = $info['requires'] ?? [];
            $missingDependencies = [];
            foreach ($requires as $dep) {
                $depRecord = $records->get($dep);
                if (!$depRecord || !$depRecord->is_enabled) {
                    $missingDependencies[] = $dep;
                }
            }

            $plugins[] = array_merge($info, [
                'slug' => $slug,
                'is_enabled' => $record ? (bool) $record->is_enabled : false,
                'installed_at' => $record ? $record->installed_at : null,
                'in_database' => (bool) $record,
                'screenshot' => $screenshotUrl,
                'requires' => $requires,
                'missing_dependencies' => $missingDependencies,
                'has_readme' => file_exists($dir . '/README.md'),
                'has_changelog' => file_exists($dir . '/CHANGELOG.md'),
            ]);
        }

        return $plugins;
    }

    public function enabled(): array
    {
        return array_filter($this->all(), fn($p) => $p['is_enabled']);
    }

    public function getInfo(string $slug): ?array
    {
        $infoPath = base_path("plugins/{$slug}/info.json");
        if (!file_exists($infoPath)) {
            return null;
        }
        return json_decode(file_get_contents($infoPath), true);
    }

    public function checkDependencies(string $slug): array
    {
        $info = $this->getInfo($slug);
        $requires = $info['requires'] ?? [];
        $missing = [];
        foreach ($requires as $dep) {
            $record = Plugin::where('slug', $dep)->where('is_enabled', true)->first();
            if (!$record) {
                $missing[] = $dep;
            }
        }
        return $missing;
    }

    public function getDependents(string $slug): array
    {
        $dependents = [];
        $pluginsDir = base_path('plugins');
        if (!is_dir($pluginsDir)) {
            return [];
        }

        $installedSlugs = Plugin::where('is_enabled', true)->pluck('slug')->toArray();

        foreach ($installedSlugs as $installedSlug) {
            $info = $this->getInfo($installedSlug);
            if ($info && in_array($slug, $info['requires'] ?? [])) {
                $dependents[] = $installedSlug;
            }
        }
        return $dependents;
    }

    public function checkInstallDependencies(array $info): array
    {
        $requires = $info['requires'] ?? [];
        $missing = [];
        foreach ($requires as $dep) {
            $record = Plugin::where('slug', $dep)->first();
            if (!$record) {
                $depInfoPath = base_path("plugins/{$dep}/info.json");
                if (file_exists($depInfoPath)) {
                    $depInfo = json_decode(file_get_contents($depInfoPath), true);
                    $missing[] = $depInfo['name'] ?? $dep;
                } else {
                    $missing[] = $dep;
                }
            }
        }
        return $missing;
    }

    public function install(string $slug): void
    {
        if (!$this->isValidSlug($slug)) {
            throw new \RuntimeException('Invalid plugin slug.');
        }

        $infoPath = base_path("plugins/{$slug}/info.json");

        if (!file_exists($infoPath)) {
            throw new \RuntimeException("Plugin info.json not found for slug: {$slug}");
        }

        $record = Plugin::firstOrNew(['slug' => $slug]);
        $record->is_enabled = (bool) $record->is_enabled;
        $record->installed_at = $record->installed_at ?? now();
        $record->save();

        $migrationsPath = base_path("plugins/{$slug}/database/migrations");
        if (is_dir($migrationsPath)) {
            $migrator = app(Migrator::class);
            $migrator->run([$migrationsPath]);
        }

        $this->publishAssets($slug);
        $this->stampAssets($slug);

        if ($record->is_enabled) {
            $this->notifyNodeReload();
        }
    }

    protected function stampAssets(string $slug): void
    {
        $info = $this->getInfo($slug) ?? [];
        $assetsDir = base_path("plugins/{$slug}/assets");
        if (!is_dir($assetsDir)) {
            return;
        }

        $signature = ($info['version'] ?? '0') . ':' . md5(implode(',', array_map(fn ($file) => $file->getPathname() . $file->getMTime(), File::allFiles($assetsDir))));
        @file_put_contents(public_path("plugins/{$slug}/.version"), $signature);
    }

    protected function syncAssets(string $slug, string $version): void
    {
        $assetsDir = base_path("plugins/{$slug}/assets");
        if (!is_dir($assetsDir)) {
            return;
        }

        $stamp = public_path("plugins/{$slug}/.version");
        $signature = $version . ':' . md5(implode(',', array_map(fn ($file) => $file->getPathname() . $file->getMTime(), File::allFiles($assetsDir))));

        if (is_file($stamp) && trim((string) @file_get_contents($stamp)) === $signature) {
            return;
        }

        try {
            $this->publishAssets($slug);
            @file_put_contents($stamp, $signature);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function publishAssets(string $slug): void
    {
        $pluginDir = base_path("plugins/{$slug}");
        $publicDir = public_path("plugins/{$slug}");

        if (!is_dir($publicDir)) {
            File::makeDirectory($publicDir, 0755, true);
        }

        foreach (['screenshot.jpg', 'screenshot.png', 'screenshot.webp'] as $file) {
            $src = $pluginDir . '/' . $file;
            if (file_exists($src)) {
                File::copy($src, $publicDir . '/' . $file);
            }
        }

        $assetsDir = $pluginDir . '/assets';
        if (is_dir($assetsDir)) {
            $publicAssetsDir = $publicDir . '/assets';
            if (is_dir($publicAssetsDir)) {
                File::deleteDirectory($publicAssetsDir);
            }
            File::copyDirectory($assetsDir, $publicAssetsDir);
        }
    }

    public function uninstall(string $slug): void
    {
        if (!$this->isValidSlug($slug)) {
            throw new \RuntimeException('Invalid plugin slug.');
        }

        $dependents = $this->getDependents($slug);
        if (!empty($dependents)) {
            throw new \RuntimeException(__('Cannot uninstall: the following plugins depend on this one: :plugins', ['plugins' => implode(', ', $dependents)]));
        }

        $migrationsPath = base_path("plugins/{$slug}/database/migrations");
        if (is_dir($migrationsPath)) {
            $migrator = app(Migrator::class);
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                $migrator->reset([$migrationsPath]);
            } finally {
                \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        Plugin::where('slug', $slug)->delete();

        $pluginDir = base_path("plugins/{$slug}");
        if (is_dir($pluginDir)) {
            File::deleteDirectory($pluginDir);
        }

        $publicDir = public_path("plugins/{$slug}");
        if (is_dir($publicDir)) {
            File::deleteDirectory($publicDir);
        }

        $this->notifyNodeReload();
    }

    public function enable(string $slug): bool
    {
        $missing = $this->checkDependencies($slug);
        if (!empty($missing)) {
            throw new \RuntimeException(__('Cannot enable: required plugins are not installed/enabled: :plugins', ['plugins' => implode(', ', $missing)]));
        }
        Plugin::where('slug', $slug)->update(['is_enabled' => true]);

        return $this->notifyNodeReload();
    }

    public function disable(string $slug): bool
    {
        $dependents = $this->getDependents($slug);
        if (!empty($dependents)) {
            throw new \RuntimeException(__('Cannot disable: the following plugins depend on this one: :plugins', ['plugins' => implode(', ', $dependents)]));
        }
        Plugin::where('slug', $slug)->update(['is_enabled' => false]);

        return $this->notifyNodeReload();
    }

    public function notifyNodeReload(): bool
    {
        $targets = array_unique([
            'http://127.0.0.1:' . env('PORT_NODE'),
            node_url(),
        ]);

        foreach ($targets as $target) {
            try {
                if (node_http(15)->post($target . '/backend-reload-plugins')->successful()) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    public function validateInfoJson(array $info): bool
    {
        $required = ['name', 'slug', 'version', 'author', 'compatibility', 'entry'];
        foreach ($required as $field) {
            if (empty($info[$field]) || !is_string($info[$field])) {
                return false;
            }
        }

        return $this->isValidSlug($info['slug']) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $info['entry']) === 1;
    }

    public function isValidSlug(string $slug): bool
    {
        return preg_match('/^(?!.*\.\.)[A-Za-z0-9][A-Za-z0-9._-]{0,62}$/', $slug) === 1;
    }

    public function inspectArchive(\ZipArchive $zip, int $maxFiles = 5000, int $maxBytes = 209715200): bool
    {
        if ($zip->numFiles < 1 || $zip->numFiles > $maxFiles) {
            return false;
        }

        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                return false;
            }
            $name = str_replace('\\', '/', $stat['name']);
            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || preg_match('#^[A-Za-z]:#', $name)) {
                return false;
            }
            $total += $stat['size'];
            if ($total > $maxBytes) {
                return false;
            }
        }

        return true;
    }

    protected function studlySlug(string $slug): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }
}
