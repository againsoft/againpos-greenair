@extends('layouts.app')
@section('title', __('staff.staff_management'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('staff.staff_management')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active">
                        <a href="#staff_tab_list" data-toggle="tab" aria-expanded="true">@lang('staff.tab_staff')</a>
                    </li>
                    @can('staff.edit')
                    <li>
                        <a href="#staff_tab_transaction_types" data-toggle="tab" aria-expanded="false" id="staff_transaction_types_tab_link">@lang('staff.tab_transaction_types')</a>
                    </li>
                    @endcan
                </ul>
                <div class="tab-content">
                    <div class="tab-pane active" id="staff_tab_list">
                        @component('components.widget', ['class' => 'box-primary', 'title' => __('staff.staff')])
                            @can('staff.create')
                                @slot('tool')
                                    <div class="box-tools">
                                        <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_staff_btn">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-plus">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                <path d="M12 5l0 14" />
                                                <path d="M5 12l14 0" />
                                            </svg> @lang('staff.add_staff')
                                        </button>
                                    </div>
                                @endslot
                            @endcan
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="staff_list_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('staff.name')</th>
                                            <th>@lang('staff.phone')</th>
                                            <th>@lang('staff.position')</th>
                                            <th>@lang('staff.salary')</th>
                                            <th>@lang('staff.current_balance')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        @endcomponent
                    </div>
                    @can('staff.edit')
                    <div class="tab-pane" id="staff_tab_transaction_types">
                        <div class="box box-primary">
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h4 class="tw-font-semibold">@lang('staff.debit_types')</h4>
                                        <table class="table table-bordered table-condensed" id="st_debit_types_table">
                                            <thead><tr><th>@lang('staff.type_name')</th><th width="90"></th></tr></thead>
                                            <tbody></tbody>
                                        </table>
                                        <form id="st_add_debit_type_form" class="form-inline tw-mb-4">
                                            @csrf
                                            <input type="hidden" name="effect" value="debit">
                                            <div class="form-group" style="width:70%;">
                                                <input type="text" name="name" class="form-control" style="width:100%;" placeholder="@lang('staff.type_name')" required maxlength="191">
                                            </div>
                                            <button type="submit" class="btn btn-primary">@lang('staff.add_transaction_type')</button>
                                        </form>
                                    </div>
                                    <div class="col-md-6">
                                        <h4 class="tw-font-semibold">@lang('staff.credit_types')</h4>
                                        <table class="table table-bordered table-condensed" id="st_credit_types_table">
                                            <thead><tr><th>@lang('staff.type_name')</th><th width="90"></th></tr></thead>
                                            <tbody></tbody>
                                        </table>
                                        <form id="st_add_credit_type_form" class="form-inline tw-mb-4">
                                            @csrf
                                            <input type="hidden" name="effect" value="credit">
                                            <div class="form-group" style="width:70%;">
                                                <input type="text" name="name" class="form-control" style="width:100%;" placeholder="@lang('staff.type_name')" required maxlength="191">
                                            </div>
                                            <button type="submit" class="btn btn-primary">@lang('staff.add_transaction_type')</button>
                                        </form>
                                    </div>
                                </div>
                                <p class="text-muted help-block">@lang('staff.transaction_types_help')</p>
                            </div>
                        </div>
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Staff Modal -->
<div class="modal fade" id="add_staff_modal" tabindex="-1" role="dialog" aria-labelledby="add_staff_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\StaffController::class, 'storeStaff']), 'method' => 'post', 'id' => 'add_staff_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_staff_modal_label">@lang('staff.add_staff')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('name', __('staff.name') . ': *') !!}
                            {!! Form::text('name', null, ['class' => 'form-control', 'required', 'placeholder' => __('staff.name')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('phone', __('staff.phone') . ':') !!}
                            {!! Form::text('phone', null, ['class' => 'form-control', 'placeholder' => __('staff.phone')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('address', __('staff.address') . ':') !!}
                            {!! Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('staff.address')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('nid', __('staff.nid') . ':') !!}
                            {!! Form::text('nid', null, ['class' => 'form-control', 'placeholder' => __('staff.nid')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('position', __('staff.position') . ':') !!}
                            {!! Form::text('position', null, ['class' => 'form-control', 'placeholder' => __('staff.position')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('salary', __('staff.salary') . ':') !!}
                            {!! Form::text('salary', null, ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('joining_date', __('staff.joining_date') . ':') !!}
                            {!! Form::text('joining_date', null, ['class' => 'form-control datepicker', 'placeholder' => __('staff.joining_date')]); !!}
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

<!-- Edit Staff Modal (content loaded via AJAX) -->
<div class="modal fade" id="edit_staff_modal" tabindex="-1" role="dialog" aria-labelledby="edit_staff_modal_label"></div>

@stop

@section('javascript')
<script>
    var staff_list_table;
    var staffTransactionTypesManageUrl = '{{ action([\App\Http\Controllers\StaffController::class, 'transactionTypesManageList']) }}';
    var staffTransactionTypeStoreUrl = '{{ action([\App\Http\Controllers\StaffController::class, 'storeTransactionType']) }}';
    var staffTransactionTypeDestroyTpl = '{{ url('staff/transaction-types') }}/';

    function staffReloadTransactionTypes() {
        $.get(staffTransactionTypesManageUrl, function(res) {
            var $td = $('#st_debit_types_table tbody').empty();
            var $tc = $('#st_credit_types_table tbody').empty();
            (res.debit || []).forEach(function(row) {
                var del = '<button type="button" class="btn btn-xs btn-danger st-delete-type" data-id="' + row.id + '" title="@lang('messages.delete')"><i class="glyphicon glyphicon-trash"></i></button>';
                $td.append('<tr><td>' + $('<div/>').text(row.name).html() + '</td><td class="text-right">' + del + '</td></tr>');
            });
            (res.credit || []).forEach(function(row) {
                var del = '<button type="button" class="btn btn-xs btn-danger st-delete-type" data-id="' + row.id + '" title="@lang('messages.delete')"><i class="glyphicon glyphicon-trash"></i></button>';
                $tc.append('<tr><td>' + $('<div/>').text(row.name).html() + '</td><td class="text-right">' + del + '</td></tr>');
            });
        });
    }

    $(document).ready(function() {
        staff_list_table = $('#staff_list_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ url("staff/datatable") }}',
            columns: [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'phone', name: 'phone' },
                { data: 'position', name: 'position' },
                { data: 'salary_display', name: 'salary', orderable: true, searchable: false },
                { data: 'current_balance_display', name: 'current_balance', orderable: true, searchable: false }
            ]
        });

        $('a[data-toggle="tab"][href="#staff_tab_transaction_types"]').on('shown.bs.tab', function() {
            staffReloadTransactionTypes();
        });

        $('#st_add_debit_type_form, #st_add_credit_type_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            $.ajax({
                method: 'POST',
                url: staffTransactionTypeStoreUrl,
                data: form.serialize(),
                dataType: 'json',
                success: function(result) {
                    if (result.success === 1) {
                        toastr.success(result.msg);
                        form.find('input[name="name"]').val('');
                        staffReloadTransactionTypes();
                    } else {
                        toastr.error(result.msg || '{{ __("messages.something_went_wrong") }}');
                    }
                },
                error: function() {
                    toastr.error('{{ __("messages.something_went_wrong") }}');
                }
            });
        });

        $(document).on('click', '.st-delete-type', function() {
            var id = $(this).data('id');
            if (!id) return;
            swal({
                title: LANG.sure,
                text: LANG.confirm_delete_expense,
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function(ok) {
                if (!ok) return;
                $.ajax({
                    method: 'DELETE',
                    url: staffTransactionTypeDestroyTpl + id,
                    data: { _token: '{{ csrf_token() }}' },
                    dataType: 'json',
                    success: function(result) {
                        if (result.success === 1) {
                            toastr.success(result.msg);
                            staffReloadTransactionTypes();
                        } else {
                            toastr.error(result.msg || '{{ __("messages.something_went_wrong") }}');
                        }
                    }
                });
            });
        });

        $('#add_staff_btn').on('click', function() {
            $('#add_staff_modal').modal('show');
            $('#add_staff_form')[0].reset();
            $('#add_staff_modal').find('button[type="submit"]').prop('disabled', false);
            $('#add_staff_modal .datepicker').datepicker({
                autoclose: true,
                format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
            });
        });

        $('#add_staff_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            submitBtn.prop('disabled', true);
            $.ajax({
                method: 'POST',
                url: form.attr('action'),
                data: form.serialize(),
                dataType: 'json',
                success: function(result) {
                    submitBtn.prop('disabled', false);
                    if (result.success === 1) {
                        toastr.success(result.msg);
                        $('#add_staff_modal').modal('hide');
                        staff_list_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false);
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
                                staff_list_table.ajax.reload();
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

        $(document).on('click', 'a.delete_staff', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            swal({
                title: LANG.sure,
                text: LANG.confirm_delete_expense,
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function(willDelete) {
                if (willDelete) {
                    $.ajax({
                        method: 'DELETE',
                        url: href,
                        dataType: 'json',
                        success: function(result) {
                            if (result.success === true) {
                                toastr.success(result.msg);
                                staff_list_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
