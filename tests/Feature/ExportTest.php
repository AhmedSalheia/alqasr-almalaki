<?php

namespace Tests\Feature;

use App\Http\Controllers\ExportController;
use App\Support\Export\ImagePdf;
use App\Support\Export\Xlsx;
use App\Support\Tafqeet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function jpeg(int $w = 40, int $h = 20): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 12, 26, 45));
        ob_start();
        imagejpeg($im, null, 80);

        return (string) ob_get_clean();
    }

    public function test_amounts_in_arabic_words(): void
    {
        $this->assertSame('ألف وخمسمائة شيكل فقط لا غير', Tafqeet::shekels(1500));
        $this->assertSame('شيكل واحد فقط لا غير', Tafqeet::shekels(1));
        $this->assertSame('شيكلان فقط لا غير', Tafqeet::shekels(2));
        $this->assertSame('خمسة وعشرون شيكل فقط لا غير', Tafqeet::shekels(25));
        $this->assertSame('ألفان وخمسمائة شيكل وخمسون أغورة فقط لا غير', Tafqeet::shekels(2500.5));
        $this->assertSame('ثلاثة عشر ألف ومائتان وخمسون شيكل فقط لا غير', Tafqeet::shekels(13250));
        $this->assertSame('ثلاثة آلاف شيكل فقط لا غير', Tafqeet::shekels(3000));
        $this->assertSame('مليون شيكل فقط لا غير', Tafqeet::shekels(1000000));
    }

    public function test_image_pdf_is_a_valid_multi_page_pdf(): void
    {
        $pdf = (new ImagePdf('سند قبض'))->addJpeg($this->jpeg(), 'A5-landscape')->addJpeg($this->jpeg(), 'A4')->output();

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertStringContainsString('/Count 2', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595.28 419.53]', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595.28 841.89]', $pdf);
        // xref offsets point at the objects
        preg_match('/startxref\n(\d+)/', $pdf, $m);
        $this->assertSame('xref', substr($pdf, (int) $m[1], 4));
    }

    public function test_image_pdf_rejects_non_jpeg(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ImagePdf)->addJpeg('not an image');
    }

    public function test_xlsx_is_a_readable_workbook(): void
    {
        $bytes = ExportController::sampleWorkbook()->output();
        $file = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($file, $bytes);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file) === true);
        $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
        $sheet = $zip->getFromName('xl/worksheets/sheet2.xml');
        $this->assertStringContainsString('rightToLeft="1"', $sheet);
        $this->assertStringContainsString('مديرية التربية والتعليم شرق خانيونس', $sheet);
        $this->assertNotFalse(simplexml_load_string($zip->getFromName('xl/workbook.xml')));
        $this->assertNotFalse(simplexml_load_string($sheet));
        $zip->close();
    }

    public function test_pdf_endpoint_builds_and_offers_download_in_browser(): void
    {
        $this->signIn();
        $res = $this->postJson(route('exports.pdf'), [
            'action' => 'save', 'name' => 'receipt voucher', 'title' => 'سند قبض',
            'pages' => [['size' => 'A5-landscape', 'jpeg' => 'data:image/jpeg;base64,'.base64_encode($this->jpeg())]],
        ])->assertOk()->assertJson(['ok' => true, 'mode' => 'browser']);

        $this->get($res->json('url'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_endpoint_accepts_multipart_pages_like_the_card(): void
    {
        $this->signIn();
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('page.jpg', $this->jpeg());
        $this->post(route('exports.pdf'), ['action' => 'share', 'name' => 'invoice', 'sizes' => ['A4'], 'pages' => [$file]], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->post(route('exports.ping'), ['echo' => 'x'], ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true, 'echo' => 'x']);
    }

    public function test_duplicated_content_length_from_jump_is_not_post_too_large(): void
    {
        $this->signIn();
        // "95, 95" > "8388608" as text — Laravel would throw PostTooLargeException without the fix.
        $this->call('POST', route('exports.ping'), ['echo' => 'x'], [], [], ['CONTENT_LENGTH' => '95, 95', 'HTTP_ACCEPT' => 'application/json'])
            ->assertOk()->assertJson(['ok' => true]);
    }

    public function test_fonts_url_has_no_file_extension(): void
    {
        // The phone serves any URL ending in .css from the bundle instead of PHP.
        $this->assertDoesNotMatchRegularExpression('/\.(css|js|json|woff2?)$/', parse_url(route('card.fonts'), PHP_URL_PATH));
    }

    public function test_export_lab_is_admin_only_and_renders(): void
    {
        $this->signIn('staff');
        $this->get(route('admin.export-lab'))->assertForbidden();

        $this->signIn();
        $this->get(route('admin.export-lab'))->assertOk()
            ->assertSee('سند قبض')->assertSee('فاتورة')->assertSee('ألف وخمسمائة شيكل فقط لا غير');
        $this->postJson(route('exports.sample-xlsx'), ['action' => 'save'])->assertOk()->assertJson(['ok' => true]);
    }
}
