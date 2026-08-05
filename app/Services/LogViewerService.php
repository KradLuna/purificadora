<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class LogViewerService
{
    /**
     * Obtiene la lista de archivos de log disponibles.
     */
    public function getAvailableLogs(): Collection
    {
        return collect(File::files(storage_path('logs')))
            ->filter(function ($file) {
                return preg_match('/^laravel-\d{4}-\d{2}-\d{2}\.log$/', $file->getFilename());
            })
            ->map(function ($file) {
                return [
                    'date' => str_replace(
                        ['laravel-', '.log'],
                        '',
                        $file->getFilename()
                    ),
                    'filename' => $file->getFilename(),
                    'size' => $this->formatBytes($file->getSize()),
                    'modified_at' => date(
                        'd/m/Y H:i:s',
                        $file->getMTime()
                    ),
                    'path' => $file->getPathname(),
                ];
            })
            ->sortByDesc('date')
            ->values();
    }

    /**
     * Convierte bytes a una unidad legible.
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        if ($bytes === 0) {
            return '0 B';
        }

        $pow = min(
            floor(log($bytes, 1024)),
            count($units) - 1
        );

        return round($bytes / (1024 ** $pow), $precision) . ' ' . $units[$pow];
    }

    public function getLogPath(string $date): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            abort(404);
        }

        $path = storage_path("logs/laravel-{$date}.log");

        if (!File::exists($path)) {
            abort(404);
        }

        return $path;
    }

    //deprecated
    // public function getLogLines(string $date): Collection
    // {
    //     $path = $this->getLogPath($date);

    //     return collect(File::lines($path));
    // }

    public function getLogLines(string $date): Collection
    {
        $path = $this->getLogPath($date);

        $entries = $this->groupEntries(
            File::lines($path)
        );

        //return collect($entries);
        return collect($entries)
            ->map(fn($entry) => $this->parseEntry($entry));
    }

    /**
     * Determina si una línea corresponde al inicio de una entrada del log.
     */
    private function isNewEntry(string $line): bool
    {
        return preg_match('/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]/', $line) === 1;
    }

    /**
     * Agrupa las líneas del archivo en entradas completas.
     */
    private function groupEntries(iterable $lines): array
    {
        $entries = [];
        $currentEntry = '';

        foreach ($lines as $line) {

            if ($this->isNewEntry($line)) {

                // Guardar la entrada anterior
                if ($currentEntry !== '') {
                    $entries[] = $currentEntry;
                }

                // Comenzar una nueva
                $currentEntry = $line;
            } else {

                // Continuar agregando líneas a la entrada actual
                $currentEntry .= PHP_EOL . $line;
            }
        }

        // Guardar la última entrada
        if ($currentEntry !== '') {
            $entries[] = $currentEntry;
        }

        return $entries;
    }

    /**
     * Convierte una entrada completa del log en un arreglo.
     */
    private function parseEntry(string $entry): array
    {
        $lines = preg_split('/\R/', $entry);

        $header = array_shift($lines);

        preg_match(
            '/^\[(.*?)\]\s+([^.]+)\.([A-Z]+):\s?(.*)$/',
            $header,
            $matches
        );

        return [
            'datetime' => $matches[1] ?? '',
            'channel'  => $matches[2] ?? '',
            'level'    => $matches[3] ?? '',
            'message'  => $matches[4] ?? '',
            'details'  => implode(PHP_EOL, $lines),
        ];
    }
}
