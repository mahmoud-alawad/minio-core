<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Minio\Http\Controllers\Controller;
use Minio\Services\Pages\PageExporter;
use Minio\Services\Pages\PageImporter;
use Minio\Services\Pages\PageImportReader;

/**
 * HTTP edge of the pages import/export: validates the request and delegates.
 */
class PageTransferController extends Controller
{
    public function __construct(
        private readonly PageExporter $exporter,
        private readonly PageImporter $importer,
        private readonly PageImportReader $reader,
    ) {}

    public function export(): Response
    {
        $json = json_encode($this->exporter->export($this->defaultLocale()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="pages-'.now()->format('Ymd-His').'.json"',
        ]);
    }

    /** Imported pages always arrive as drafts; slugs that already exist are skipped. */
    public function import(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:10240']]);

        $file = $request->file('file');
        $locale = (string) $request->input('locale', $this->defaultLocale());

        $rows = $this->reader->read((string) file_get_contents($file->getRealPath()), $file->getClientOriginalExtension(), $locale);

        if ($rows === null) {
            return response()->json(['message' => __('pages.import.invalid')], 422);
        }

        return response()->json($this->importer->import($rows, $this->defaultLocale())->toArray());
    }

    private function defaultLocale(): string
    {
        return (string) config('app.fallback_locale', 'en');
    }
}
