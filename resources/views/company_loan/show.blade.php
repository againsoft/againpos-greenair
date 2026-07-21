@extends('layouts.app')
@section('title', __('company_loan.company_loan_details'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('company_loan.company_loan_details')</h1>
    <div class="pull-right">
        <a href="{{ action([\App\Http\Controllers\CompanyLoanController::class, 'index']) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> @lang('messages.back')</a>
        @can('company_loan.edit')
            <a href="#" data-href="{{ action([\App\Http\Controllers\CompanyLoanController::class, 'edit'], [$company_loan->id]) }}" class="btn btn-primary edit_company_loan_btn"><i class="glyphicon glyphicon-edit"></i> @lang('messages.edit')</a>
        @endcan
    </div>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => $company_loan->name])
                <div class="row">
                    <div class="col-sm-4">
                        <p><strong>@lang('company_loan.name'):</strong> {{ $company_loan->name }}</p>
                        <p><strong>@lang('company_loan.phone'):</strong> {{ $company_loan->phone ?? '—' }}</p>
                        <p><strong>@lang('company_loan.address'):</strong> {{ $company_loan->address ? nl2br(e($company_loan->address)) : '—' }}</p>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('company_loan.company_loan_transaction_ledger')])
                @can('company_loan.transaction')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="btn btn-primary btn-sm" id="add_transaction_btn">
                                <i class="glyphicon glyphicon-plus"></i> @lang('company_loan.add_transaction')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>@lang('company_loan.date')</th>
                                <th>@lang('company_loan.transaction_type')</th>
                                <th>@lang('company_loan.amount')</th>
                                <th>@lang('company_loan.note')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $dateFormat = session('business.date_format', 'm/d/Y');
                                $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
                            @endphp
                            @forelse($company_loan->transactions->sortByDesc('created_at') as $txn)
                                <tr>
                                    <td>{{ $txn->created_at->format($dateFormat . ' ' . $timeFormat) }}</td>
                                    <td>{{ $txn->transaction_type === 'loan' ? __('company_loan.loan') : __('company_loan.repay') }}</td>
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
                                <th colspan="2" class="text-right">@lang('company_loan.total_loan'):</th>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $total_loan }}</span></td>
                                <td></td>
                            </tr>
                            <tr class="bg-gray">
                                <th colspan="2" class="text-right">@lang('company_loan.total_repay'):</th>
                                <td><span class="display_currency" data-currency_symbol="true">{{ $total_repay }}</span></td>
                                <td></td>
                            </tr>
                            <tr class="bg-green">
                                <th colspan="2" class="text-right">@lang('company_loan.current_balance'):</th>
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

@can('company_loan.transaction')
<div class="modal fade" id="add_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="add_transaction_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\CompanyLoanController::class, 'storeCompanyLoanTransaction']), 'method' => 'post', 'id' => 'add_transaction_form']) !!}
            {!! Form::hidden('company_loan_id', $company_loan->id) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_transaction_modal_label">@lang('company_loan.add_transaction')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('transaction_type', __('company_loan.transaction_type') . ': *') !!}
                            {!! Form::select('transaction_type', ['loan' => __('company_loan.loan'), 'repay' => __('company_loan.repay')], 'loan', ['class' => 'form-control', 'required']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('company_loan.amount') . ': *') !!}
                            {!! Form::text('amount', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00', 'min' => '0.0001']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('company_loan.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('company_loan.note')]); !!}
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

<div class="modal fade" id="edit_company_loan_modal" tabindex="-1" role="dialog" aria-labelledby="edit_company_loan_modal_label"></div>

@stop

@section('javascript')
<script>
    $(document).ready(function() {
        $('#add_transaction_btn').on('click', function() {
            $('#add_transaction_modal').modal('show');
            $('#add_transaction_form')[0].reset();
            $('#add_transaction_form input[name="company_loan_id"]').val({{ $company_loan->id }});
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

        $(document).on('click', '.edit_company_loan_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_company_loan_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_company_loan_modal form').on('submit', function(ev) {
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
                                $('#edit_company_loan_modal').modal('hide');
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

