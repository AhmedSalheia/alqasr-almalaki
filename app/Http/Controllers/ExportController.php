<?php

namespace App\Http\Controllers;

use App\Support\Export\Deliver;
use App\Support\Export\ImagePdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExportController extends Controller
{
    /**
     * Builds a PDF from page pictures drawn by the web view.
     * Body: name, action (save|share), title, sizes[] (A4|A5-landscape|…) and page files pages[] (JPEG),
     * sent as multipart like the event card; base64 JSON (pages: [{size, jpeg}]) is accepted too.
     */
    public function pdf(Request $request): JsonResponse
    {
        try {
            $pages = $this->pages($request);
            if ($pages === [] || count($pages) > 60) {
                return response()->json(['ok' => false, 'stage' => 'upload', 'message' => 'no pages received'], 422);
            }

            $pdf = new ImagePdf((string) $request->input('title', ''), 'صالة القصر الملكي');
            foreach ($pages as [$jpeg, $size]) {
                if ($jpeg === null || strlen($jpeg) > 15 * 1024 * 1024) {
                    return response()->json(['ok' => false, 'stage' => 'upload', 'message' => 'bad page image'], 422);
                }
                $pdf->addJpeg($jpeg, $size);
            }

            $result = Deliver::bytes($pdf->output(), $this->fileName($request, 'pdf'), $this->action($request), (string) $request->input('title', ''));

            return response()->json($result, $result['ok'] ? 200 : 500);
        } catch (Throwable $e) {
            Log::error('[export] pdf failed: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['ok' => false, 'stage' => 'server', 'message' => $e->getMessage()], 500);
        }
    }

    /** The financial report for a period as Excel (admins). Query: from, to (Y-m-d). */
    public function reportXlsx(Request $request): JsonResponse
    {
        $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d']]);
        try {
            $report = \App\Services\FinanceReport::between($request->query('from'), $request->query('to'));
            $result = Deliver::bytes(\App\Support\Export\ReportWorkbook::build($report)->output(), $this->fileName($request, 'xlsx'), $this->action($request), __('finance.report'));

            return response()->json($result, $result['ok'] ? 200 : 500);
        } catch (Throwable $e) {
            Log::error('[export] report xlsx failed: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['ok' => false, 'stage' => 'server', 'message' => $e->getMessage()], 500);
        }
    }

    public function download(string $file)
    {
        $path = storage_path('app/exports/'.Deliver::safeName($file));
        abort_unless(File::exists($path), 404);

        return response()->download($path, basename($path), ['Content-Type' => Deliver::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream']);
    }

    /** @return array<int, array{0:?string, 1:string}> [jpeg bytes, page size] */
    protected function pages(Request $request): array
    {
        $sizes = array_values((array) $request->input('sizes', []));
        $files = $request->file('pages');
        if (is_array($files) && $files !== []) {
            $out = [];
            foreach (array_values($files) as $i => $file) {
                $out[] = [$file && $file->isValid() ? (string) file_get_contents($file->getPathname()) : null, (string) ($sizes[$i] ?? 'A4')];
            }

            return $out;
        }

        return array_map(function ($p) {
            $b64 = preg_replace('#^data:image/\w+;base64,#', '', (string) ($p['jpeg'] ?? ''));
            $jpeg = base64_decode($b64, true);

            return [$jpeg === false ? null : $jpeg, (string) ($p['size'] ?? 'A4')];
        }, (array) $request->input('pages', []));
    }

    protected function action(Request $request): string
    {
        return $request->input('action') === 'share' ? 'share' : 'save';
    }

    protected function fileName(Request $request, string $ext): string
    {
        $base = Deliver::safeName((string) $request->input('name', 'alqasr-export')) ?: 'alqasr-export';

        return $base.'-'.now()->format('Ymd-His').'.'.$ext;
    }
}
