<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()
            ->json(['version' => $this->gitVersion()])
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ]);
    }

    private function gitVersion(): string
    {
        $gitDirectory = base_path('.git');
        $headPath = $gitDirectory.DIRECTORY_SEPARATOR.'HEAD';

        if (! is_file($headPath)) {
            return (string) max(
                filemtime(public_path('sw.js')),
                filemtime(resource_path('js/app.js')),
            );
        }

        $head = trim((string) file_get_contents($headPath));

        if (! str_starts_with($head, 'ref: ')) {
            return $head;
        }

        $reference = substr($head, 5);
        $referencePath = $gitDirectory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $reference);

        if (is_file($referencePath)) {
            return trim((string) file_get_contents($referencePath));
        }

        $packedReferencesPath = $gitDirectory.DIRECTORY_SEPARATOR.'packed-refs';

        if (is_file($packedReferencesPath)) {
            foreach (file($packedReferencesPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (! str_starts_with($line, '#') && str_ends_with($line, ' '.$reference)) {
                    return strtok($line, ' ');
                }
            }
        }

        return hash('sha256', $head);
    }
}
