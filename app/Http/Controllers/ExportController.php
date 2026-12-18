<?php

namespace App\Http\Controllers;

use App\Support\Export\Deliver;
use App\Support\Export\ImagePdf;
use App\Support\Export\Xlsx;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExportController extends Controller
{
    /** Connection check for the test page: echoes what reached PHP. */
    public function ping(Request $request): JsonResponse
    {
        $bytes = 0;
        $files = $request->allFiles();
        array_walk_recursive($files, function ($f) use (&$bytes) {
            $bytes += (int) $f->getSize();
        });

        return response()->json([
            'ok' => true,
            'via' => strtok((string) $request->header('Content-Type'), ';') ?: 'none',
            'fields' => count($request->except('_token')),
            'file_bytes' => $bytes,
            'echo' => $request->input('echo'),
        ]);
    }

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

    /** A sample financial report as Excel (proof of concept). */
    public function sampleXlsx(Request $request): JsonResponse
    {
        try {
            $result = Deliver::bytes(static::sampleWorkbook()->output(), $this->fileName($request, 'xlsx'), $this->action($request), 'تقرير مالي');

            return response()->json($result, $result['ok'] ? 200 : 500);
        } catch (Throwable $e) {
            Log::error('[export] xlsx failed: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['ok' => false, 'stage' => 'server', 'message' => $e->getMessage()], 500);
        }
    }

    public function download(string $file)
    {
        $path = storage_path('app/exports/'.Deliver::safeName($file));
        abort_unless(File::exists($path), 404);

        return response()->download($path, basename($path), ['Content-Type' => Deliver::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream']);
    }

    public static function sampleWorkbook(): Xlsx
    {
        $H = Xlsx::HEADER;
        $M = Xlsx::MONEY;
        $income = [
            ['2026-12-01', '10300021', 'مديرية التربية والتعليم شرق خانيونس', 'نقداً', 1500.0],
            ['2026-12-03', '10300022', 'سامح محمد قديح', 'نقداً', 1000.0],
            ['2026-12-05', '10100004', 'عبد الله الفرا', 'حوالة بنكية', 2500.5],
        ];
        $expenses = [
            ['2026-11-30', 'رواتب', 'رواتب الأسبوع', 2200.0],
            ['2026-11-30', 'خدمات (كهرباء، مياه...)', 'فاتورة الكهرباء', 640.0],
            ['2026-11-30', 'نظافة', 'مواد تنظيف', 180.0],
        ];
        $in = array_sum(array_column($income, 4));
        $out = array_sum(array_column($expenses, 3));

        $summary = [
            [['تقرير مالي — صالة القصر الملكي', Xlsx::TITLE]],
            ['الفترة', 'من 2026-11-30 إلى 2026-12-06'],
            [],
            [['البند', $H], ['المبلغ', $H]],
            ['الدخل المحصّل (سندات القبض)', [$in, $M]],
            ['المصروفات', [$out, $M]],
            [['الصافي', Xlsx::TOTAL_LABEL], [$in - $out, Xlsx::TOTAL_MONEY]],
        ];
        $incomeRows = [[['التاريخ', $H], ['رقم السند', $H], ['المستلم منه', $H], ['طريقة الدفع', $H], ['المبلغ', $H]]];
        foreach ($income as $r) {
            $incomeRows[] = [$r[0], $r[1], $r[2], $r[3], [$r[4], $M]];
        }
        $incomeRows[] = [['الإجمالي', Xlsx::TOTAL_LABEL], ['', Xlsx::TOTAL_LABEL], ['', Xlsx::TOTAL_LABEL], ['', Xlsx::TOTAL_LABEL], [$in, Xlsx::TOTAL_MONEY]];
        $expenseRows = [[['التاريخ', $H], ['التصنيف', $H], ['ملاحظة', $H], ['المبلغ', $H]]];
        foreach ($expenses as $r) {
            $expenseRows[] = [$r[0], $r[1], $r[2], [$r[3], $M]];
        }
        $expenseRows[] = [['الإجمالي', Xlsx::TOTAL_LABEL], ['', Xlsx::TOTAL_LABEL], ['', Xlsx::TOTAL_LABEL], [$out, Xlsx::TOTAL_MONEY]];

        return (new Xlsx)
            ->addSheet('الملخص', $summary, [34, 30])
            ->addSheet('الدخل', $incomeRows, [13, 12, 38, 14, 14], true, 1)
            ->addSheet('المصروفات', $expenseRows, [13, 24, 30, 14], true, 1);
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
