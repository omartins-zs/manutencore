<?php

namespace App\Support;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

class IconManifest
{
    public function __construct(
        private readonly Filesystem $files,
    ) {}

    public function cache(): int
    {
        $icons = $this->scan();
        $path = $this->path();

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, "<?php\n\nreturn ".var_export($icons, true).";\n");

        return count($icons);
    }

    public function clear(): bool
    {
        $path = $this->path();

        if (! $this->files->exists($path)) {
            return false;
        }

        $this->files->delete($path);

        return true;
    }

    /**
     * @return list<string>
     */
    public function scan(): array
    {
        $resourcePath = resource_path('js');

        if (! $this->files->isDirectory($resourcePath)) {
            return [];
        }

        $icons = [];
        $finder = Finder::create()
            ->files()
            ->in($resourcePath)
            ->name(['*.js', '*.jsx', '*.ts', '*.tsx']);

        foreach ($finder as $file) {
            $contents = $file->getContents();

            if (! preg_match_all('/import\s*\{([^}]+)\}\s*from\s*[\'"]lucide-react[\'"]/s', $contents, $matches)) {
                continue;
            }

            foreach ($matches[1] as $group) {
                foreach (explode(',', $group) as $icon) {
                    $iconName = trim($icon);

                    if ($iconName === '') {
                        continue;
                    }

                    $iconName = preg_replace('/\s+as\s+.+$/', '', $iconName) ?: $iconName;
                    $icons[$iconName] = $iconName;
                }
            }
        }

        ksort($icons);

        return array_values($icons);
    }

    public function path(): string
    {
        return \base_path('bootstrap/cache/manutencore-icons.php');
    }
}
