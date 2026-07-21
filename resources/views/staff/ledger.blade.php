@extends('layouts.app')
@section('title', __('staff.staff_ledger'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('staff.staff_ledger')</h1>
    <div class="pull-right">
        <a href="{{ action([\App\Http\Controllers\StaffController::class, 'index']) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> @lang('messages.back')</a>
        @can('staff.edit')
            <a href="#" data-href="{{ action([\App\Http\Controllers\StaffController::class, 'edit'], [$staff->id]) }}" class="btn btn-primary edit_staff_btn"><i class="glyphicon glyphicon-edit"></i> @lang('messages.edit')</a>
        @endcan
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('staff.staff_information')])
                <div class="row">
                    <div class="col-sm-4">
                        <p><strong>@lang('staff.name'):</strong> {{ $staff->name }}</p>
                        <p><strong>@lang('staff.phone'):</strong> {{ $staff->phone ?? '—' }}</p>
                        <p><strong>@lang('staff.position'):</strong> {{ $staff->position ?? '—' }}</p>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('staff.staff_ledger')])
                @can('staff.transaction')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="btn btn-primary btn-sm" id="add_transaction_btn">
                                <i class="glyphicon glyphicon-plus"></i> @lang('staff.add_transaction')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                @can('staff.transaction')
                                    <th>@lang('messages.action')</th>
                                @endcan
                                <th>@lang('staff.date')</th>
                                <th>@lang('staff.transaction_type')</th>
                                @if(! empty($has_payment_accounts))
                                    <th>@lang('staff.payment_account')</th>
                                @endif
                                <th>@lang('staff.note')</th>
                                <th>@lang('staff.debit')</th>
                                <th>@lang('staff.credit')</th>
                                <th>@lang('staff.balance')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $dateFormat = session('business.date_format', 'm/d/Y');
                                $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
                            @endphp
                            @forelse($ledger_rows as $row)
                                <tr>
                                    @can('staff.transaction')
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-info dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                    @lang('messages.actions') <span class="caret"></span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-left" role="menu">
                                                    <li>
                                                        <a href="#" class="edit_staff_ledger_transaction_btn" data-href="{{ action([\App\Http\Controllers\StaffController::class, 'editStaffTransaction'], [$staff->id, $row->id]) }}">
                                                            <i class="glyphicon glyphicon-edit"></i> @lang('messages.edit')
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="#" class="delete_staff_ledger_transaction_btn" data-href="{{ action([\App\Http\Controllers\StaffController::class, 'destroyStaffTransaction'], [$staff->id, $row->id]) }}">
                                                            <i class="glyphicon glyphicon-trash"></i> @lang('messages.delete')
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    @endcan
                                    <td>{{ $row->date->format($dateFormat . ' ' . $timeFormat) }}</td>
                                    <td>{{ $row->transaction_type_label }}</td>
                                    @if(! empty($has_payment_accounts))
                                        <td>{{ $row->payment_account }}</td>
                                    @endif
                                    <td>{{ $row->note ?? '—' }}</td>
                                    <td class="text-right">
                                        @if($row->debit > 0)
                                            <span class="display_currency" data-currency_symbol="true">{{ $row->debit }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if($row->credit > 0)
                                            <span class="display_currency" data-currency_symbol="true">{{ $row->credit }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $row->balance }}</span></td>
                                </tr>
                            @empty
                                @php
                                    $ledgerActionCol = auth()->user()->can('staff.transaction') ? 1 : 0;
                                    $ledgerPayCol = ! empty($has_payment_accounts) ? 1 : 0;
                                    $ledgerEmptyColspan = 6 + $ledgerPayCol + $ledgerActionCol;
                                @endphp
                                <tr>
                                    <td colspan="{{ $ledgerEmptyColspan }}" class="text-center">@lang('lang_v1.no_data')</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            @php
                                $ledgerActionColFt = auth()->user()->can('staff.transaction') ? 1 : 0;
                                $ledgerPayColFt = ! empty($has_payment_accounts) ? 1 : 0;
                                $ledgerFooterLabelColspan = 3 + $ledgerPayColFt + $ledgerActionColFt;
                            @endphp
                            <tr class="bg-green">
                                <th colspan="{{ $ledgerFooterLabelColspan }}" class="text-right">@lang('staff.balance'):</th>
                                <th class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $total_debit }}</span></th>
                                <th class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $total_credit }}</span></th>
                                <th class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $current_balance }}</span></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

<!-- Add Transaction Modal -->
@can('staff.transaction')
<div class="modal fade" id="add_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="add_transaction_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\StaffController::class, 'storeStaffTransaction']), 'method' => 'post', 'id' => 'add_transaction_form']) !!}
            {!! Form::hidden('staff_id', $staff->id) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_transaction_modal_label">@lang('staff.add_transaction')</h4>
            </div>
            <div class="modal-body">
                @php
                    $staff_type_options = [];
                    foreach ($transaction_types as $_stt) {
                        $eff = $_stt->effect === 'debit' ? __('staff.debit') : __('staff.credit');
                        $staff_type_options[$_stt->id] = $_stt->displayName() . ' (' . $eff . ')';
                    }
                    $default_staff_type_id = optional($transaction_types->first())->id;
                @endphp
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('staff_transaction_type_id', __('staff.transaction_type') . ': *') !!}
                            {!! Form::select('staff_transaction_type_id', $staff_type_options, $default_staff_type_id, ['class' => 'form-control staff-ledger-type-select', 'required']); !!}
                            @if(! empty($has_payment_accounts) && ! empty($payment_accounts))
                                <div class="staff-ledger-payment-account-wrap">
                                    {!! Form::label('account_id', __('staff.payment_account') . ': *', ['class' => 'tw-mt-2']) !!}
                                    {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, null, ['class' => 'form-control staff-ledger-account-select', 'id' => 'staff_ledger_payment_account', 'required']); !!}
                                    <p class="help-block tw-mb-0">@lang('staff.payment_account_help')</p>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('staff.amount') . ': *') !!}
                            {!! Form::text('amount', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00', 'min' => '0.0001']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('staff.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('staff.note')]); !!}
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

<div class="modal fade" id="edit_staff_ledger_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="edit_staff_ledger_transaction_modal_label"></div>

<!-- Edit Staff Modal (loaded via AJAX) -->
<div class="modal fade" id="edit_staff_modal" tabindex="-1" role="dialog" aria-labelledby="edit_staff_modal_label"></div>

@stop

@section('javascript')
<script>
    $(document).ready(function() {
        $('#add_transaction_btn').on('click', function() {
            $('#add_transaction_modal').modal('show');
            $('#add_transaction_form')[0].reset();
            $('#add_transaction_form input[name="staff_id"]').val({{ $staff->id }});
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

        $(document).on('click', '.edit_staff_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_staff_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_staff_modal .datepicker').datepicker({
                    autoclose: true,
                    format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
                });
                $('#edit_staff_modal form').on('submit', function(ev) {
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
                                $('#edit_staff_modal').modal('hide');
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

        $('#edit_staff_ledger_transaction_modal').on('hidden.bs.modal', function() {
            $(this).empty();
        });

        $(document).on('click', '.edit_staff_ledger_transaction_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_staff_ledger_transaction_modal').load(href, function() {
                $(this).modal('show');
                if (typeof __currency_convert_recursively === 'function') {
                    __currency_convert_recursively($('#edit_staff_ledger_transaction_modal'));
                }
            });
        });

        $('#edit_staff_ledger_transaction_modal').on('submit', '#edit_staff_ledger_transaction_form', function(e) {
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
                        $('#edit_staff_ledger_transaction_modal').modal('hide');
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

        $(document).on('click', '.delete_staff_ledger_transaction_btn', function(e) {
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
