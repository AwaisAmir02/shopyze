@extends('layouts.client')

@section('title', 'Analytics')

@php
    $money = fn ($amount) => \App\Support\Currency::format($amount);
    $percent = fn ($part, $whole) => $whole > 0 ? $part / $whole * 100 : 0;
    $totals = $report->totals();
    $days = ['from' => $report->from->format('Y-m-d'), 'to' => $report->to->format('Y-m-d')];

    $products = $report->topProducts(10);
    $categories = $report->topCategories(10);
    $split = $report->customerSplit();
    $customers = $split['new']['customers'] + $split['returning']['customers'];
    $statuses = $report->statuses();
    $orders = array_sum($statuses);
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Analytics</h1>
            <p class="mt-1 text-sm text-muted">{{ $report->from->format('M j, Y') }} – {{ $report->to->format('M j, Y') }}. Revenue is what paid orders brought in; charts compare with the {{ $report->days }} days before.</p>
        </div>
        @include('client.partials.report-period', ['route' => 'client.analytics'])
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        @include('client.partials.sales-chart', ['title' => 'Revenue', 'figure' => 'revenue', 'isMoney' => true])
        @include('client.partials.sales-chart', ['title' => 'Orders placed', 'figure' => 'orders', 'isMoney' => false])

        @include('client.partials.bar-list', [
            'title' => 'Top Products', 'hint' => 'Most sold, without cancelled orders. Amounts are product prices before discounts.', 'empty' => 'Nothing sold in these days.',
            'rows' => $products->map(fn ($row) => [
                'label' => $row->product?->name ?? 'Deleted Product', 'share' => $percent($row->qty, $products->max('qty')),
                'note' => $money($row->revenue), 'value' => number_format($row->qty) . ' sold',
            ]),
        ])
        @include('client.partials.bar-list', [
            'title' => 'Top Categories', 'hint' => 'By what their products sold for, before discounts and without cancelled orders.', 'empty' => 'Nothing sold in these days.',
            'rows' => $categories->map(fn ($row) => [
                'label' => $row->name ?? 'No category', 'share' => $percent($row->revenue, $categories->max('revenue')),
                'note' => number_format($row->qty) . ' sold', 'value' => $money($row->revenue),
            ]),
        ])
        @include('client.partials.bar-list', [
            'title' => 'New and Returning Customers', 'hint' => 'New: their first order ever was in these days. Returning: they had ordered before.', 'empty' => 'Nobody ordered in these days.',
            'rows' => $customers ? collect(['new' => 'New', 'returning' => 'Returning'])->map(fn ($name, $key) => [
                'label' => $name, 'share' => $percent($split[$key]['customers'], $customers),
                'note' => $split[$key]['orders'] . ' ' . Str::plural('order', $split[$key]['orders']) . ' · ' . $money($split[$key]['revenue']) . ' paid',
                'value' => number_format($split[$key]['customers']) . ' (' . round($percent($split[$key]['customers'], $customers)) . '%)',
            ]) : [],
        ])
        @include('client.partials.bar-list', [
            'title' => 'Orders by Status', 'hint' => 'What the orders placed in these days are now.', 'empty' => 'No orders in these days.',
            'rows' => $orders ? collect($statuses)->sortBy(fn ($count, $status) => array_search($status, \App\Models\Order::STATUSES))->map(fn ($count, $status) => [
                'label' => ucfirst($status), 'share' => $percent($count, $orders), 'href' => auth('client')->user()->mayUse('orders') ? route('client.orders.index', ['status' => $status] + $days) : null,
                'note' => $count . ' ' . Str::plural('order', $count), 'value' => round($percent($count, $orders)) . '%',
            ]) : [],
        ])
    </div>
</div>
@endsection
