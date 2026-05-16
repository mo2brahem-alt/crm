<?php

namespace App\Services;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WordDocumentExporter
{
    public function __construct(
        private readonly ViewFactory $viewFactory,
    ) {
    }

    public function download(string $view, array $data, string $filename): Response
    {
        $html = "\xEF\xBB\xBF".$this->viewFactory->make($view, $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->sanitizeFilename($filename).'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function companyData(array $company): array
    {
        $logoPath = public_path($company['logo'] ?? '');

        if (($company['logo'] ?? null) && is_file($logoPath)) {
            $company['logo_data_uri'] = $this->toDataUri($logoPath);
        }

        return $company;
    }

    private function sanitizeFilename(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'doc';

        $normalized = trim(Str::of($name)->ascii()->replaceMatches('/[^A-Za-z0-9._-]+/', '-')->trim('-')->value());

        return ($normalized !== '' ? $normalized : 'document').'.'.$extension;
    }

    private function toDataUri(string $absolutePath): string
    {
        $contents = file_get_contents($absolutePath);
        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mimeType.';base64,'.base64_encode($contents ?: '');
    }
}
