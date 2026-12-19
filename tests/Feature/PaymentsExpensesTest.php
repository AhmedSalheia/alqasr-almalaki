<?php

namespace Tests\Feature;

use App\Livewire\Admin\Expenses;
use App\Livewire\EventForm;
use App\Livewire\EventShow;
use App\Livewire\PaymentForm;
use App\Livewire\VoucherShow;
use App\Models\AppState;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\DocumentNumbers;
use App\Services\SyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentsExpensesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        $this->signIn();
        AppState::put(DocumentNumbers::CODE_KEY, 3);
        // Saving asks for a sync; keep tests off the network (each test fakes what it needs).
        $this->mock(\App\Services\SyncScheduler::class, fn ($m) => $m->shouldReceive('request'));
        Http::preventStrayRequests();
    }

    protected function event(array $attrs = []): Event
    {
        return Event::create($attrs + ['groom_name' => 'سامح قديح', 'date' => '2026-12-26', 'start_time' => '20:00', 'total_cost' => 4000, 'discount' => 500, 'paid_amount' => 1000]);
    }

    public function test_numbers_are_type_phone_and_counter(): void
    {
        $this->assertSame('10300001', DocumentNumbers::next(DocumentNumbers::VOUCHER));
        $this->assertSame('10300002', DocumentNumbers::next(DocumentNumbers::VOUCHER));
        $this->assertSame('30300001', DocumentNumbers::next(DocumentNumbers::EXPENSE));

        AppState::forget(DocumentNumbers::CODE_KEY);
        $this->assertNull(DocumentNumbers::next(DocumentNumbers::VOUCHER));
    }

    public function test_phone_code_comes_from_firebase_and_waiting_documents_get_numbers(): void
    {
        AppState::forget(DocumentNumbers::CODE_KEY);
        $e = $this->event();
        $p = app(\App\Services\Payments::class)->record($e, ['amount' => 500]);
        $this->assertNull($p->number);

        Http::fake([self::DOCS.':commit' => Http::response(['writeResults' => [['transformResults' => [['integerValue' => '7']]]]])]);
        $this->assertSame(7, app(DocumentNumbers::class)->ensureDeviceCode('token'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), ':commit')
            && $r['writes'][0]['updateTransforms'][0]['increment']['integerValue'] === '1'
            && str_ends_with($r['writes'][0]['update']['name'], 'meta/deviceCodes'));

        $this->assertSame('10700001', $p->fresh()->number);
        $this->assertSame(7, app(DocumentNumbers::class)->ensureDeviceCode('token')); // asked once only
        Http::assertSentCount(1);
    }

    public function test_paid_is_opening_balance_plus_vouchers(): void
    {
        $e = $this->event();
        $this->assertEquals(2500, $e->remaining());   // 4000 - 500 discount - 1000 opening

        Livewire::test(PaymentForm::class, ['event' => $e])
            ->assertSet('amount', '2500')
            ->set('amount', '3000')->call('save')->assertHasErrors(['amount'])
            ->set('amount', '١٠٠٠')->call('setMethod', 'bank')->call('save')->assertHasNoErrors()
            ->assertRedirect();

        $p = Payment::firstOrFail();
        $this->assertSame('10300001', $p->number);
        $this->assertSame('bank', $p->method);
        $this->assertSame('سامح قديح', $p->payer);
        $this->assertEquals(2000, $e->fresh()->totalPaid());
        $this->assertEquals(1500, $e->fresh()->remaining());
    }

    public function test_staff_record_but_only_admins_cancel(): void
    {
        $e = $this->event();
        $this->signIn('staff');
        Livewire::test(PaymentForm::class, ['event' => $e])->set('amount', '500')->call('save')->assertHasNoErrors();
        $p = Payment::firstOrFail();

        Livewire::test(VoucherShow::class, ['payment' => $p])->assertDontSee(__('finance.cancel_voucher'))
            ->set('cancelReason', 'x')->call('cancel')->assertForbidden();

        $this->signIn();
        Livewire::test(VoucherShow::class, ['payment' => $p])
            ->assertSee('خمسمائة شيكل فقط لا غير')->assertSee(__('finance.save_pdf'))
            ->call('cancel')->assertHasErrors(['cancelReason'])
            ->set('cancelReason', 'خطأ في المبلغ')->call('cancel')->assertHasNoErrors();

        $p->refresh();
        $this->assertTrue($p->cancelled);
        $this->assertSame(Payment::PENDING, $p->sync_status);
        $this->assertEquals(2500, $e->fresh()->remaining()); // cancelled vouchers don't count
        $this->assertSame(1, Payment::count());              // never deleted
    }

    public function test_voucher_waiting_for_its_number_cannot_be_exported(): void
    {
        AppState::forget(DocumentNumbers::CODE_KEY);
        $p = app(\App\Services\Payments::class)->record($this->event(), ['amount' => 200]);

        Livewire::test(VoucherShow::class, ['payment' => $p])
            ->assertSee(__('finance.number_pending_hint'))->assertDontSee(__('finance.save_pdf'));
    }

    public function test_event_page_lists_payments_and_new_reservation_deposit_becomes_a_voucher(): void
    {
        Livewire::test(EventForm::class)
            ->set('groom_name', 'عريس جديد')->set('date', '2026-12-30')->set('start_time', '19:00')
            ->set('total_cost', '5000')->set('paid_amount', '1500')->call('setDepositMethod', 'bank')
            ->call('save')->assertHasNoErrors();

        $e = Event::where('groom_name', 'عريس جديد')->firstOrFail();
        $this->assertEquals(0, $e->paid_amount);
        $this->assertEquals(1500, $e->totalPaid());
        $this->assertSame('bank', $e->payments()->first()->method);

        Livewire::test(EventShow::class, ['event' => $e])
            ->assertSee(__('finance.payments'))->assertSee('10300001')->assertSee(__('finance.record_payment'));
    }

    public function test_discount_cannot_push_total_below_what_was_paid(): void
    {
        $e = $this->event(['discount' => 0]);   // 4000 total, 1000 paid
        Livewire::test(EventForm::class, ['event' => $e])->set('discount', '3500')->call('save')->assertHasErrors(['discount']);
        Livewire::test(EventForm::class, ['event' => $e])->set('discount', '3000')->call('save')->assertHasNoErrors();
    }

    public function test_weekly_expenses_admin_only(): void
    {
        $this->signIn('staff');
        $this->get(route('admin.expenses'))->assertForbidden();

        $this->signIn();
        $c = Livewire::test(Expenses::class, ['week' => '2026-12-20'])
            ->assertSet('week', '2026-12-18')   // weeks run Friday → Thursday
            ->call('startAdding')->call('setCategory', 'salaries')->set('amount', '2200')->set('date', '2026-12-20')->set('note', 'رواتب الأسبوع')
            ->call('save')->assertHasNoErrors()
            ->call('startAdding')->call('setCategory', 'cleaning')->set('amount', '180')->set('date', '2026-12-21')->call('save');

        $this->assertSame(['30300001', '30300002'], Expense::orderBy('number')->pluck('number')->all());
        $c->assertSee('2,380');

        $id = Expense::where('category', 'cleaning')->value('id');
        $c->call('cancel', $id)->assertSee('2,200');
        $this->assertSame(2, Expense::count());
        $this->assertTrue(Expense::find($id)->cancelled);
    }

    public function test_sync_pushes_vouchers_and_staff_never_touch_expenses(): void
    {
        $e = $this->event(['sync_status' => Event::SYNCED]);
        app(\App\Services\Payments::class)->record($e, ['amount' => 100]);
        AppState::forget(DocumentNumbers::CODE_KEY); // a second one waits for its number
        app(\App\Services\Payments::class)->record($e, ['amount' => 50]);
        AppState::put(DocumentNumbers::CODE_KEY, 3);

        $this->signIn('staff');
        Http::fake([
            self::DOCS.'/users/u1' => Http::response($this->doc('users/u1', ['name' => 'Staff', 'role' => 'staff', 'active' => true, 'devices' => [['id' => 'device-A']]])),
            self::DOCS.':commit' => Http::response(['writeResults' => [['transformResults' => [['timestampValue' => '2026-12-20T10:00:00.1Z']]]]]),
            self::DOCS.':runQuery' => $this->queryByCollection([]),
            '*' => Http::response([]),
        ]);

        $this->assertSame('ok', app(SyncService::class)->sync()['status']);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), ':commit') && str_contains($r['writes'][0]['update']['name'] ?? '', '/payments/')
            && count($r['writes']) === 1 && $r['writes'][0]['update']['fields']['number']['stringValue'] === '10300001');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), ':runQuery') && ($r['structuredQuery']['from'][0]['collectionId'] ?? '') === 'expenses');
        $this->assertSame(1, Payment::where('sync_status', 'pending')->count()); // the unnumbered one waits
    }
}
