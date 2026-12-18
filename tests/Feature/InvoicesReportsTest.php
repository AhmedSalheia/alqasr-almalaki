<?php

namespace Tests\Feature;

use App\Livewire\Admin\Finance;
use App\Livewire\Admin\Reports;
use App\Livewire\EventShow;
use App\Livewire\InvoiceForm;
use App\Livewire\InvoiceShow;
use App\Models\AppState;
use App\Models\Event;
use App\Models\Invoice;
use App\Services\DocumentNumbers;
use App\Services\FinanceReport;
use App\Services\Payments;
use App\Support\Export\ReportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class InvoicesReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        $this->signIn();
        AppState::put(DocumentNumbers::CODE_KEY, 3);
        $this->mock(\App\Services\SyncScheduler::class, fn ($m) => $m->shouldReceive('request'));
        Http::preventStrayRequests();
    }

    protected function event(array $attrs = []): Event
    {
        return Event::create($attrs + ['groom_name' => 'سامح قديح', 'date' => '2026-12-26', 'start_time' => '20:00', 'total_cost' => 4000, 'discount' => 500, 'paid_amount' => 1000]);
    }

    public function test_admin_issues_invoice_with_several_service_lines(): void
    {
        $e = $this->event();
        Livewire::test(InvoiceForm::class, ['event' => $e])
            ->assertSet('to_name', 'سامح قديح')
            ->assertSet('items.0.amount', '4000')
            ->set('items.0.description', 'تأجير الصالة')->set('items.0.amount', '3000')
            ->call('addItem')->set('items.1.description', 'الضيافة')->set('items.1.amount', '٨٠٠')
            ->call('addItem')->set('items.2.description', 'دي جي')->set('items.2.amount', '200')
            ->set('to_name', 'مديرية التربية والتعليم شرق خانيونس')
            ->call('save')->assertHasNoErrors()->assertRedirect();

        $inv = Invoice::firstOrFail();
        $this->assertSame('20300001', $inv->number);
        $this->assertCount(3, $inv->items);
        $this->assertEquals(4000, $inv->subtotal);
        $this->assertEquals(500, $inv->discount);
        $this->assertEquals(3500, $inv->total);

        app(Payments::class)->record($e, ['amount' => 1000]);
        Livewire::test(InvoiceShow::class, ['invoice' => $inv])
            ->assertSee('الضيافة')->assertSee('ثلاثة آلاف وخمسمائة شيكل فقط لا غير')->assertSee('10300001')
            ->assertSee(__('finance.save_pdf'));
    }

    public function test_reissuing_cancels_the_old_invoice_and_staff_cannot_issue(): void
    {
        $e = $this->event();
        Livewire::test(InvoiceForm::class, ['event' => $e])->call('save');
        Livewire::test(InvoiceForm::class, ['event' => $e])->call('save');

        $this->assertSame(2, Invoice::count());
        $this->assertSame(1, Invoice::active()->count());
        $this->assertSame('20300002', $e->activeInvoice()->number);
        $this->assertTrue(Invoice::where('number', '20300001')->first()->cancelled);

        $this->signIn('staff');
        $this->get(route('invoices.create', $e))->assertForbidden();
        Livewire::test(InvoiceShow::class, ['invoice' => $e->activeInvoice()])->assertDontSee(__('finance.cancel_invoice'));
        Livewire::test(EventShow::class, ['event' => $e])->assertSee('20300002')->assertDontSee(__('finance.issue_invoice'));
    }

    public function test_invoice_lines_survive_firestore_round_trip(): void
    {
        $inv = Invoice::create(['number' => '20300005', 'date' => '2026-12-20', 'to_name' => 'X', 'items' => [['description' => 'أ', 'amount' => 10.5], ['description' => 'ب', 'amount' => 20]], 'subtotal' => 30.5, 'discount' => 0, 'total' => 30.5]);
        $fields = $inv->toFirestoreFields();
        $decoded = \App\Services\Firebase\Firestore::decodeFields($fields);
        $attrs = Invoice::attributesFromFirestore($decoded);
        $this->assertSame([['description' => 'أ', 'amount' => 10.5], ['description' => 'ب', 'amount' => 20.0]], $attrs['items']);
    }

    public function test_report_collected_booked_expenses_and_net(): void
    {
        $e = $this->event();                                              // in December, opening 1000
        $this->event(['groom_name' => 'يناير', 'date' => '2027-01-10', 'total_cost' => 3000, 'discount' => 0, 'paid_amount' => 0]);
        $pay = app(Payments::class);
        $pay->record($e, ['amount' => 1500, 'date' => '2026-12-18', 'method' => 'cash']);
        $pay->record($e, ['amount' => 500, 'date' => '2026-12-19', 'method' => 'bank']);
        $cancelled = $pay->record($e, ['amount' => 300, 'date' => '2026-12-19']);
        $pay->cancelPayment($cancelled, 'x');
        $pay->addExpense(['date' => '2026-12-19', 'category' => 'salaries', 'amount' => 2200]);
        $pay->addExpense(['date' => '2026-12-21', 'category' => 'cleaning', 'amount' => 180]);
        $pay->cancelExpense($pay->addExpense(['date' => '2026-12-21', 'category' => 'other', 'amount' => 999]));

        $s = FinanceReport::forPeriod('month', '2026-12-05')->summary();
        $this->assertSame(1, $s['reservations']);
        $this->assertEquals(3500, $s['booked']);
        $this->assertEquals(1500, $s['cash']);
        $this->assertEquals(500, $s['bank']);
        $this->assertEquals(1000, $s['opening']);
        $this->assertEquals(3000, $s['collected']);
        $this->assertEquals(2380, $s['expenses']);
        $this->assertEquals(620, $s['net']);
        $this->assertEquals(500, $s['outstanding']);
        $this->assertSame(['salaries' => 2200.0, 'cleaning' => 180.0], $s['by_category']);

        $week = FinanceReport::forPeriod('week', '2026-12-20');          // Sat 19 → Fri 25
        $this->assertSame(['2026-12-19', '2026-12-25'], [$week->from->toDateString(), $week->to->toDateString()]);
        $this->assertEquals(500, $week->summary()['collected']);         // only the 19th's bank payment (opening counts with the 26th)
    }

    public function test_report_page_exports_and_pages_split(): void
    {
        $e = $this->event();
        for ($i = 0; $i < 40; $i++) {
            app(Payments::class)->addExpense(['date' => '2026-12-'.str_pad((string) (1 + $i % 28), 2, '0', STR_PAD_LEFT), 'category' => 'supplies', 'amount' => 10]);
        }
        app(Payments::class)->addExpense(['date' => '2026-12-02', 'category' => 'salaries', 'amount' => 2200]);
        app(Payments::class)->addExpense(['date' => '2026-12-02', 'category' => 'cleaning', 'amount' => 50]);
        $pages = ReportWorkbook::pages(FinanceReport::forPeriod('month', '2026-12-01'));
        $this->assertGreaterThanOrEqual(2, count($pages));
        $this->assertSame(40, collect($pages)->flatten(1)->where('cols', '!=', null)->filter(fn ($b) => str_starts_with($b['title'], __('finance.sheet_expenses')))->sum(fn ($b) => count($b['rows'])) - 2);

        Livewire::test(Reports::class)->assertSee(__('finance.collected_income'))
            ->call('setPeriod', 'year')->assertSee('2026')
            ->call('setPeriod', 'custom')->assertSet('period', 'custom');

        $res = $this->postJson(route('exports.report-xlsx', ['from' => '2026-12-01', 'to' => '2026-12-31']), ['action' => 'save'])->assertOk()->assertJson(['ok' => true]);
        $this->get($res->json('url'))->assertOk();
        $html = $this->get(route('admin.reports', ['p' => 'month', 'd' => '2026-12-01']))->getContent();
        $this->assertStringContainsString('report-page-2', $html);
        preg_match_all('/width:\s*(\d+)%/', $html, $m);
        $this->assertLessThanOrEqual(100, max(array_map('intval', $m[1])), 'category bars must fit');
    }

    public function test_finance_hub_is_admin_only(): void
    {
        Livewire::test(Finance::class)->assertSee(__('finance.reports'))->assertSee(__('finance.weekly_expenses'));
        $this->signIn('staff');
        $this->get(route('admin.finance'))->assertForbidden();
        $this->get(route('admin.reports'))->assertForbidden();
    }
}
