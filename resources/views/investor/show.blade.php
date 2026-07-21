@extends('layouts.app')
@section('title', __('investor.investor_details'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('investor.investor_details')</h1>
    <div class="pull-right">
        <a href="{{ action([\App\Http\Controllers\InvestorController::class, 'index']) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> @lang('messages.back')</a>
        @can('investor.edit')
            <a href="#" data-href="{{ action([\App\Http\Controllers\InvestorController::class, 'edit'], [$investor->id]) }}" class="btn btn-primary edit_investor_btn"><i class="glyphicon glyphicon-edit"></i> @lang('messages.edit')</a>
        @endcan
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => $investor->name])
                <div class="row">
                    <div class="col-sm-4">
                        <p><strong>@lang('investor.investor_name'):</strong> {{ $investor->name }}</p>
                        <p><strong>@lang('investor.phone'):</strong> {{ $investor->phone ?? '—' }}</p>
                        <p><strong>@lang('investor.address'):</strong> {{ $investor->address ? nl2br(e($investor->address)) : '—' }}</p>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('investor.investor_transaction_ledger')])
                @can('investor.transaction')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="btn btn-primary btn-sm" id="add_transaction_btn">
                                <i class="glyphicon glyphicon-plus"></i> @lang('investor.add_transaction')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>@lang('investor.date')</th>
                                <th>@lang('investor.transaction_type')</th>
                                <th>@lang('investor.amount')</th>
                                <th>@lang('investor.note')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $dateFormat = session('business.date_format', 'm/d/Y');
                                $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
                            @endphp
                            @forelse($investor->transactions->sortByDesc('created_at') as $txn)
                                <tr>
                                    <td>{{ $txn->created_at->format($dateFormat . ' ' . $timeFormat) }}</td>
                                    <td>{{ $txn->transaction_type === 'invest' ? __('investor.invest') : __('investor.withdraw') }}</td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $txn->amount }}</span></td>
                                    <td>{{ $txn->note ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center">@lang('lang_v1.no_data')</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray">
                                <th colspan="2" class="text-right">@lang('investor.total_invest'):</th>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $total_invest }}</span></td>
                                <td></td>
                            </tr>
                            <tr class="bg-gray">
                                <th colspan="2" class="text-right">@lang('investor.total_withdraw'):</th>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $total_withdraw }}</span></td>
                                <td></td>
                            </tr>
                            <tr class="bg-green">
                                <th colspan="2" class="text-right">@lang('investor.current_balance'):</th>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $current_balance }}</span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

<!-- Add Transaction Modal -->
@can('investor.transaction')
<div class="modal fade" id="add_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="add_transaction_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\InvestorController::class, 'storeInvestorTransaction']), 'method' => 'post', 'id' => 'add_transaction_form']) !!}
            {!! Form::hidden('investor_id', $investor->id) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_transaction_modal_label">@lang('investor.add_transaction')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('transaction_type', __('investor.transaction_type') . ': *') !!}
                            {!! Form::select('transaction_type', ['invest' => __('investor.invest'), 'withdraw' => __('investor.withdraw')], 'invest', ['class' => 'form-control', 'required']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('investor.amount') . ': *') !!}
                            {!! Form::text('amount', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00', 'min' => '0.0001']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('investor.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('investor.note')]); !!}
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
            </div>
            {!! Form::close() !!}
        </div>
    </div>
</div>
@endcan

<!-- Edit Investor Modal (loaded via AJAX) -->
<div class="modal fade" id="edit_investor_modal" tabindex="-1" role="dialog" aria-labelledby="edit_investor_modal_label"></div>

@stop

@section('javascript')
<script>
    $(document).ready(function() {
        $('#add_transaction_btn').on('click', function() {
            $('#add_transaction_modal').modal('show');
            $('#add_transaction_form')[0].reset();
            $('#add_transaction_form input[name="investor_id"]').val({{ $investor->id }});
        });

        $('#add_transaction_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            $.ajax({
                method: 'POST',
                url: form.attr('action'),
                data: form.serialize(),
                dataType: 'json',
                success: function(result) {
                    if (result.success === 1) {
                        toastr.success(result.msg);
                        $('#add_transaction_modal').modal('hide');
                        window.location.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        var errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, val) {
                            toastr.error(val[0]);
                        });
                    } else {
                        toastr.error('{{ __("messages.something_went_wrong") }}');
                    }
                }
            });
        });

        $(document).on('click', '.edit_investor_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_investor_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_investor_modal form').on('submit', function(ev) {
                    ev.preventDefault();
                    var form = $(this);
                    $.ajax({
                        method: 'PUT',
                        url: form.attr('action'),
                        data: form.serialize(),
                        dataType: 'json',
                        success: function(result) {
                            if (result.success === 1) {
                                toastr.success(result.msg);
                                $('#edit_investor_modal').modal('hide');
                                window.location.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function(xhr) {
                            if (xhr.status === 422) {
                                var errors = xhr.responseJSON.errors;
                                $.each(errors, function(key, val) {
                                    toastr.error(val[0]);
                                });
                            } else {
                                toastr.error('{{ __("messages.something_went_wrong") }}');
                            }
                        }
                    });
                });
            });
        });
    });
</script>
@endsection
