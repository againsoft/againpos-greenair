@extends('layouts.app')
@section('title', __('payroll.payroll_details'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('payroll.payroll_details')</h1>
    <div class="pull-right">
        <a href="{{ action([\App\Http\Controllers\PayrollController::class, 'index']) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> @lang('messages.back')</a>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('payroll.staff_information')])
                <div class="row">
                    <div class="col-sm-4">
                        <p><strong>@lang('staff.name'):</strong> {{ $payroll->staff->name }}</p>
                        <p><strong>@lang('staff.phone'):</strong> {{ $payroll->staff->phone ?? '—' }}</p>
                        <p><strong>@lang('staff.position'):</strong> {{ $payroll->staff->position ?? '—' }}</p>
                        <p><strong>@lang('payroll.payroll_month'):</strong> {{ $payroll->payroll_month->format(session('business.date_format', 'm/d/Y')) }}</p>
                        <p><strong>@lang('payroll.payment_status'):</strong>
                            @if($payroll->payment_status === 'paid')
                                <span class="label label-success">@lang('payroll.paid')</span>
                            @else
                                <span class="label label-warning">@lang('payroll.unpaid')</span>
                            @endif
                        </p>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('payroll.salary_breakdown')])
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th width="30%">@lang('payroll.basic_salary')</th>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $payroll->basic_salary }}</span></td>
                        </tr>
                        <tr>
                            <th>@lang('payroll.allowance')</th>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $payroll->allowance }}</span></td>
                        </tr>
                        <tr>
                            <th>@lang('payroll.deduction')</th>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $payroll->deduction }}</span></td>
                        </tr>
                        <tr>
                            <th>@lang('payroll.advance_adjustment')</th>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $payroll->advance_adjustment }}</span></td>
                        </tr>
                        <tr class="bg-green">
                            <th>@lang('payroll.net_salary')</th>
                            <td><strong><span class="display_currency" data-currency_symbol="true">{{ $payroll->net_salary }}</span></strong></td>
                        </tr>
                    </tbody>
                </table>
            @endcomponent
        </div>
    </div>

    @if($payroll->payments->count() > 0)
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('payroll.payments')])
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('payroll.date')</th>
                            <th>@lang('payroll.amount')</th>
                            <th>@lang('payroll.payment_method')</th>
                            <th>@lang('payroll.note')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payroll->payments as $payment)
                            <tr>
                                <td>{{ $payment->created_at->format(session('business.date_format', 'm/d/Y') . ' H:i') }}</td>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $payment->amount }}</span></td>
                                <td>{{ $payment->payment_method === 'cash' ? __('payroll.cash') : __('payroll.bank') }}</td>
                                <td>{{ $payment->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endcomponent
        </div>
    </div>
    @endif
</section>

@stop
