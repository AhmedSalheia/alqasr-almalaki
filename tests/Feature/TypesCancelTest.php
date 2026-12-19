<?php

namespace Tests\Feature;

use App\Livewire\EventForm;
use App\Livewire\EventShow;
use App\Livewire\InvoiceShow;
use App\Models\Event;
use App\Services\Invoices;
use App\Services\Payments;
use App\Services\SyncScheduler;
use App\Models\AppState;
use App\Services\DocumentNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TypesCancelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        Http::preventStrayRequests();
        $this->mock(SyncScheduler::class, fn ($m) => $m->shouldReceive('request'));
        AppState::put(DocumentNumbers::CODE_KEY, 7);
    }

    public function test_event_type_saves_without_dj_and_round_trips_firestore(): void
    {
        $this->signIn();
        Livewire::test(EventForm::class)
            ->call('setType', 'event')
            ->set('groom_name', 'جمعية الأمل')
            ->set('date', '2026-12-30')
            ->set('start_time', '10:00')
            ->set('total_cost', 1000)
            ->call('save')
            ->assertHasNoErrors();

        $e = Event::firstOrFail();
        $this->assertSame('event', $e->type);
        $this->assertNull($e->dj_name);
        $this->assertNull($e->dj_phone);

        $fields = $e->toFirestoreFields();
        $this->assertSame('event', $fields['type']['stringValue']);
        $this->assertSame('wedding', Event::attributesFromFirestore([])['type']);   // old docs → wedding
    }

    public function test_event_type_card_and_page_wording(): void
    {
        $this->signIn();
        $e = Event::create(['type' => 'event', 'groom_name' => 'جمعية الأمل', 'date' => '2026-12-30', 'start_time' => '18:00', 'total_cost' => 0, 'paid_amount' => 0]);

        $this->get(route('events.show', $e))->assertOk()
            ->assertSee(__('event.card_title_event'))
            ->assertDontSee(__('event.dj_name'));
    }

    public function test_cancel_reservation_cancels_vouchers_and_invoice(): void
    {
        $this->signIn();
        $e = Event::create(['groom_name' => 'محمد', 'date' => '2026-12-30', 'start_time' => '18:00', 'total_cost' => 3000, 'paid_amount' => 0]);
        $p = app(Payments::class)->record($e, ['amount' => 500, 'date' => '2026-12-19']);
        $inv = app(Invoices::class)->issue($e, ['date' => '2026-12-19', 'to_name' => 'محمد', 'items' => [['description' => 'x', 'amount' => 3000]]]);

        Livewire::test(EventShow::class, ['event' => $e])->call('delete')->assertRedirect();

        $this->assertTrue($e->fresh()->deleted);
        $this->assertTrue($p->fresh()->cancelled);
        $this->assertTrue($inv->fresh()->cancelled);
    }

    public function test_staff_cannot_cancel_reservation_with_payments(): void
    {
        $this->signIn();
        $e = Event::create(['groom_name' => 'محمد', 'date' => '2026-12-30', 'start_time' => '18:00', 'total_cost' => 3000, 'paid_amount' => 0]);
        app(Payments::class)->record($e, ['amount' => 500, 'date' => '2026-12-19']);
        $this->signIn('staff', 'u2');

        Livewire::test(EventShow::class, ['event' => $e])->call('delete')->assertForbidden();
        $this->assertFalse((bool) $e->fresh()->deleted);
    }

    public function test_cancelled_invoice_is_hidden(): void
    {
        $this->signIn();
        $e = Event::create(['groom_name' => 'محمد', 'date' => '2026-12-30', 'start_time' => '18:00', 'total_cost' => 3000, 'paid_amount' => 0]);
        $inv = app(Invoices::class)->issue($e, ['date' => '2026-12-19', 'to_name' => 'محمد', 'items' => [['description' => 'x', 'amount' => 3000]]]);

        Livewire::test(InvoiceShow::class, ['invoice' => $inv])
            ->set('cancelReason', 'خطأ')->call('cancel')
            ->assertRedirect(route('events.show', $e));

        $this->get(route('invoices.show', $inv))->assertNotFound();
        $this->get(route('admin.finance'))->assertDontSee($inv->number);
    }

    public function test_report_breaks_booked_income_down_by_type(): void
    {
        Event::create(['groom_name' => 'زفاف', 'date' => '2026-12-26', 'start_time' => '20:00', 'total_cost' => 4000, 'paid_amount' => 0]);
        Event::create(['type' => 'event', 'groom_name' => 'جمعية', 'date' => '2026-12-27', 'start_time' => '10:00', 'total_cost' => 1500, 'paid_amount' => 0]);

        $s = \App\Services\FinanceReport::forPeriod('month', '2026-12-01')->summary();
        $this->assertSame(['wedding' => ['count' => 1, 'booked' => 4000.0], 'event' => ['count' => 1, 'booked' => 1500.0]], $s['by_type']);
    }
}
