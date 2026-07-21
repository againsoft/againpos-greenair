@extends('layouts.app')
@section('title', __('asset.liability_ledger'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('asset.liability_ledger')</h1>
    <div class="pull-right">
        <a href="{{ action([\App\Http\Controllers\AssetController::class, 'index']) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> @lang('messages.back')</a>
    </div>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('asset.liability_information')])
                <div class="row">
                    <div class="col-sm-4">
                        <p><strong>@lang('asset.liability_title'):</strong> {{ $liability->liability_title }}</p>
                        <p><strong>@lang('asset.liability_value'):</strong> <span class="display_currency" data-currency_symbol="true">{{ $liability->liability_value }}</span></p>
                        <p><strong>@lang('asset.description'):</strong> {{ $liability->description ? nl2br(e($liability->description)) : '—' }}</p>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('asset.liability_ledger')])
                @can('asset.edit')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="btn btn-primary btn-sm" id="add_transaction_btn">
                                <i class="glyphicon glyphicon-plus"></i> @lang('asset.add_transaction')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                @can('asset.edit')
                                    <th>@lang('messages.action')</th>
                                @endcan
                                <th>@lang('asset.date')</th>
                                @if(! empty($has_payment_accounts))
                                    <th>@lang('asset.payment_account')</th>
                                @endif
                                <th>@lang('asset.note')</th>
                                <th>@lang('asset.amount')</th>
                                <th>@lang('asset.balance')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $dateFormat = session('business.date_format', 'm/d/Y');
                                $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
                            @endphp
                            @forelse($ledger_rows as $row)
                                <tr>
                                    @can('asset.edit')
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-info dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                    @lang('messages.actions') <span class="caret"></span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-left" role="menu">
                                                    <li>
                                                        <a href="#" class="edit_liability_ledger_transaction_btn" data-href="{{ action([\App\Http\Controllers\LiabilityController::class, 'editLiabilityTransaction'], [$liability->id, $row->id]) }}">
                                                            <i class="glyphicon glyphicon-edit"></i> @lang('messages.edit')
                                                        </a>
                                                    </li>
                                                    @can('asset.delete')
                                                    <li>
                                                        <a href="#" class="delete_liability_ledger_transaction_btn" data-href="{{ action([\App\Http\Controllers\LiabilityController::class, 'destroyLiabilityTransaction'], [$liability->id, $row->id]) }}">
                                                            <i class="glyphicon glyphicon-trash"></i> @lang('messages.delete')
                                                        </a>
                                                    </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </td>
                                    @endcan
                                    <td>{{ $row->date->format($dateFormat . ' ' . $timeFormat) }}</td>
                                    @if(! empty($has_payment_accounts))
                                        <td>{{ $row->payment_account }}</td>
                                    @endif
                                    <td>{{ $row->note ?? '—' }}</td>
                                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $row->amount }}</span></td>
                                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $row->balance }}</span></td>
                                </tr>
                            @empty
                                @php
                                    $ledgerActionCol = auth()->user()->can('asset.edit') ? 1 : 0;
                                    $ledgerPayCol = ! empty($has_payment_accounts) ? 1 : 0;
                                    $ledgerEmptyColspan = 4 + $ledgerPayCol + $ledgerActionCol;
                                @endphp
                                <tr>
                                    <td colspan="{{ $ledgerEmptyColspan }}" class="text-center">@lang('lang_v1.no_data')</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            @php
                                $ledgerActionColFt = auth()->user()->can('asset.edit') ? 1 : 0;
                                $ledgerPayColFt = ! empty($has_payment_accounts) ? 1 : 0;
                                $ledgerFooterLabelColspan = 2 + $ledgerPayColFt + $ledgerActionColFt;
                            @endphp
                            <tr class="bg-green">
                                <th colspan="{{ $ledgerFooterLabelColspan }}" class="text-right">@lang('asset.balance'):</th>
                                <th class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $total_amount }}</span></th>
                                <th class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $current_balance }}</span></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

@can('asset.edit')
<div class="modal fade" id="add_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="add_transaction_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\LiabilityController::class, 'storeLiabilityTransaction']), 'method' => 'post', 'id' => 'add_transaction_form']) !!}
            {!! Form::hidden('liability_id', $liability->id) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_transaction_modal_label">@lang('asset.add_transaction')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    @if(! empty($has_payment_accounts) && ! empty($payment_accounts))
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('account_id', __('asset.payment_account') . ': *') !!}
                            {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, null, ['class' => 'form-control', 'required']); !!}
                        </div>
                    </div>
                    @endif
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('asset.amount') . ': *') !!}
                            {!! Form::text('amount', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('asset.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('asset.note')]); !!}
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

<div class="modal fade" id="edit_liability_ledger_transaction_modal" tabindex="-1" role="dialog"></div>

@stop

@section('javascript')
<script>
    $(document).ready(function() {
        $('#add_transaction_btn').on('click', function() {
            $('#add_transaction_modal').modal('show');
            $('#add_transaction_form')[0].reset();
            $('#add_transaction_form input[name="liability_id"]').val({{ $liability->id }});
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

        $('#edit_liability_ledger_transaction_modal').on('hidden.bs.modal', function() {
            $(this).empty();
        });

        $(document).on('click', '.edit_liability_ledger_transaction_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_liability_ledger_transaction_modal').load(href, function() {
                $(this).modal('show');
                if (typeof __currency_convert_recursively === 'function') {
                    __currency_convert_recursively($('#edit_liability_ledger_transaction_modal'));
                }
            });
        });

        $('#edit_liability_ledger_transaction_modal').on('submit', '#edit_liability_ledger_transaction_form', function(e) {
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
                        $('#edit_liability_ledger_transaction_modal').modal('hide');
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

        $(document).on('click', '.delete_liability_ledger_transaction_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            swal({
                title: LANG.sure,
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function(willDelete) {
                if (!willDelete) return;
                $.ajax({
                    method: 'DELETE',
                    url: href,
                    data: { _token: '{{ csrf_token() }}' },
                    dataType: 'json',
                    success: function(result) {
                        if (result.success === true) {
                            toastr.success(result.msg);
                            window.location.reload();
                        } else {
                            toastr.error(result.msg || '{{ __("messages.something_went_wrong") }}');
                        }
                    },
                    error: function() {
                        toastr.error('{{ __("messages.something_went_wrong") }}');
                    }
                });
            });
        });
    });
</script>
@endsection
