<?php

namespace App\Support\Export;

use App\Models\Event;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\FinanceReport;

/** The financial report as an Excel workbook: summary, collected income, reservations, expenses. */
class ReportWorkbook
{
    public static function build(FinanceReport $report): Xlsx
    {
        $H = Xlsx::HEADER;
        $M = Xlsx::MONEY;
        $TL = Xlsx::TOTAL_LABEL;
        $TM = Xlsx::TOTAL_MONEY;
        $s = $report->summary();
        $t = fn (string $k) => __('finance.'.$k);
        $period = $report->from->format('d/m/Y').' — '.$report->to->format('d/m/Y');

        $summary = [
            [[$t('report').' — صالة القصر الملكي', Xlsx::TITLE]],
            [$t('period'), $period],
            [__('finance.generated_at', ['date' => now()->format('d/m/Y H:i')])],
            [],
            [[$t('report_lists'), $H], [$t('col_amount'), $H]],
            [$t('booked_income').' ('.$s['reservations'].')', [$s['booked'], $M]],
            [$t('method_cash'), [$s['cash'], $M]],
            [$t('method_bank'), [$s['bank'], $M]],
            [$t('opening_in_period'), [$s['opening'], $M]],
            [[$t('collected_income'), $TL], [$s['collected'], $TM]],
            [$t('expenses'), [$s['expenses'], $M]],
            [[$t('net'), $TL], [$s['net'], $TM]],
            [$t('outstanding'), [$s['outstanding'], $M]],
            [__('event.type_wedding').' ('.$s['by_type']['wedding']['count'].')', [$s['by_type']['wedding']['booked'], $M]],
            [__('event.type_event').' ('.$s['by_type']['event']['count'].')', [$s['by_type']['event']['booked'], $M]],
            [],
            [[$t('expenses_by_category'), $H], [$t('col_amount'), $H]],
        ];
        foreach ($s['by_category'] as $cat => $sum) {
            $summary[] = [__('finance.categories.'.$cat), [$sum, $M]];
        }

        $collected = [[[$t('col_date'), $H], [$t('col_number'), $H], [$t('col_payer'), $H], [$t('col_groom'), $H], [$t('col_method'), $H], [$t('col_amount'), $H]]];
        foreach ($report->vouchers() as $p) {
            /** @var Payment $p */
            $collected[] = [$p->date->format('Y-m-d'), (string) $p->number, $p->payer, $p->event?->groom_name ?? '', $p->method === 'bank' ? $t('method_bank') : $t('method_cash'), [(float) $p->amount, $M]];
        }
        foreach ($report->reservations()->filter(fn (Event $e) => $e->openingPaid() > 0) as $e) {
            $collected[] = [$e->date->format('Y-m-d'), '', $t('opening_balance'), $e->groom_name, '', [$e->openingPaid(), $M]];
        }
        $collected[] = [[$t('collected_income'), $TL], ['', $TL], ['', $TL], ['', $TL], ['', $TL], [$s['collected'], $TM]];

        $reservations = [[[$t('col_date'), $H], [$t('col_groom'), $H], [$t('col_total'), $H], [$t('col_paid'), $H], [$t('col_remaining'), $H]]];
        foreach ($report->reservations() as $e) {
            $reservations[] = [$e->date->format('Y-m-d'), $e->groom_name.($e->isEventType() ? ' ('.__('event.event_tag').')' : ''), [$e->netCost(), $M], [$e->totalPaid(), $M], [$e->remaining(), $M]];
        }
        $reservations[] = [[$t('booked_income'), $TL], ['', $TL], [$s['booked'], $TM], ['', $TL], [$s['outstanding'], $TM]];

        $expenses = [[[$t('col_date'), $H], [$t('col_number'), $H], [$t('col_category'), $H], [$t('col_note'), $H], [$t('col_amount'), $H]]];
        foreach ($report->expenses() as $x) {
            /** @var Expense $x */
            $expenses[] = [$x->date->format('Y-m-d'), (string) $x->number, __('finance.categories.'.$x->category), (string) $x->note, [(float) $x->amount, $M]];
        }
        $expenses[] = [[$t('expenses'), $TL], ['', $TL], ['', $TL], ['', $TL], [$s['expenses'], $TM]];

        return (new Xlsx)
            ->addSheet($t('sheet_summary'), $summary, [38, 18])
            ->addSheet($t('sheet_collected'), $collected, [12, 11, 30, 26, 13, 14], true, 1)
            ->addSheet($t('sheet_reservations'), $reservations, [12, 30, 18, 14, 14], true, 1)
            ->addSheet($t('sheet_expenses'), $expenses, [12, 11, 24, 34, 14], true, 1);
    }

    /**
     * The same data cut into A4 pages for the PDF: the first page is the summary, the next pages
     * carry the three lists (a section continues on the next page when it doesn't fit).
     *
     * @return array<int, array<int, array{title:string, cols:array, rows:array, total?:array}>>
     */
    public static function pages(FinanceReport $report, int $perPage = 24): array
    {
        $t = fn (string $k) => __('finance.'.$k);
        $money = fn ($v) => number_format((float) $v, 2);
        $sections = [];

        $rows = [];
        foreach ($report->vouchers() as $p) {
            $rows[] = [$p->date->format('d/m/Y'), (string) $p->number, $p->payer, $p->method === 'bank' ? $t('method_bank') : $t('method_cash'), $money($p->amount)];
        }
        foreach ($report->reservations()->filter(fn (Event $e) => $e->openingPaid() > 0) as $e) {
            $rows[] = [$e->date->format('d/m/Y'), '—', $t('opening_balance').' · '.$e->groom_name, '', $money($e->openingPaid())];
        }
        $sections[] = ['title' => $t('collected_income'), 'cols' => [$t('col_date'), $t('col_number'), $t('col_payer'), $t('col_method'), $t('col_amount')], 'rows' => $rows];

        $rows = [];
        foreach ($report->reservations() as $e) {
            $rows[] = [$e->date->format('d/m/Y'), $e->groom_name.($e->isEventType() ? ' ('.__('event.event_tag').')' : ''), $money($e->netCost()), $money($e->totalPaid()), $money($e->remaining())];
        }
        $sections[] = ['title' => $t('sheet_reservations'), 'cols' => [$t('col_date'), $t('col_groom'), $t('col_total'), $t('col_paid'), $t('col_remaining')], 'rows' => $rows];

        $rows = [];
        foreach ($report->expenses() as $x) {
            $rows[] = [$x->date->format('d/m/Y'), (string) $x->number, __('finance.categories.'.$x->category), (string) $x->note, $money($x->amount)];
        }
        $sections[] = ['title' => $t('sheet_expenses'), 'cols' => [$t('col_date'), $t('col_number'), $t('col_category'), $t('col_note'), $t('col_amount')], 'rows' => $rows];

        // Pack sections into pages: a section title costs 2 rows; empty sections show one "nothing" row.
        $pages = [[]];
        $left = $perPage;
        foreach ($sections as $section) {
            $queue = $section['rows'] === [] ? [] : $section['rows'];
            $first = true;
            do {
                if ($left < 4) {
                    $pages[] = [];
                    $left = $perPage;
                }
                $take = max(0, $left - 2);
                $part = array_splice($queue, 0, $take);
                $pages[array_key_last($pages)][] = ['title' => $section['title'].($first ? '' : ' ('.__('finance.continued').')'), 'cols' => $section['cols'], 'rows' => $part];
                $left -= 2 + max(1, count($part));
                $first = false;
            } while ($queue !== []);
        }

        return $pages;
    }
}
