@extends('layouts.app')
@section('title', __('payroll.payroll_management'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('payroll.payroll_management')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('payroll.payroll')])
                @can('payroll.create')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="generate_payroll_btn">
                                <i class="glyphicon glyphicon-plus"></i> @lang('payroll.generate_payroll')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="payroll_list_table">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>@lang('payroll.staff')</th>
                                <th>@lang('payroll.payroll_month')</th>
                                <th>@lang('payroll.basic_salary')</th>
                                <th>@lang('payroll.allowance')</th>
                                <th>@lang('payroll.deduction')</th>
                                <th>@lang('payroll.advance_adjustment')</th>
                                <th>@lang('payroll.net_salary')</th>
                                <th>@lang('payroll.payment_status')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

<!-- Generate Payroll Modal -->
@can('payroll.create')
<div class="modal fade" id="generate_payroll_modal" tabindex="-1" role="dialog" aria-labelledby="generate_payroll_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\PayrollController::class, 'storePayroll']), 'method' => 'post', 'id' => 'generate_payroll_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="generate_payroll_modal_label">@lang('payroll.generate_payroll')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('staff_id', __('payroll.staff') . ': *') !!}
                            <select name="staff_id" id="payroll_staff_id" class="form-control" required>
                                <option value="">@lang('messages.please_select')</option>
                                @foreach($staff_list as $s)
                                    <option value="{{ $s->id }}" data-salary="{{ $s->salary ?? 0 }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('payroll_month', __('payroll.payroll_month') . ': *') !!}
                            {!! Form::text('payroll_month', null, ['class' => 'form-control datepicker', 'required', 'placeholder' => __('payroll.payroll_month')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('basic_salary', __('payroll.basic_salary') . ': *') !!}
                            {!! Form::text('basic_salary', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('allowance', __('payroll.allowance') . ':') !!}
                            {!! Form::text('allowance', '0', ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('deduction', __('payroll.deduction') . ':') !!}
                            {!! Form::text('deduction', '0', ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('advance_adjustment_display', __('payroll.advance_adjustment') . ':') !!}
                            <p class="form-control-static" id="advance_adjustment_display">0.00</p>
                            {!! Form::hidden('advance_adjustment', '0', ['id' => 'advance_adjustment']) !!}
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

<!-- Pay Salary Modal (content loaded via AJAX) -->
<div class="modal fade" id="pay_salary_modal" tabindex="-1" role="dialog" aria-labelledby="pay_salary_modal_label"></div>

@stop

@section('javascript')
<script>
    var payroll_list_table;
    $(document).ready(function() {
        payroll_list_table = $('#payroll_list_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ url("payroll/datatable") }}',
            columns: [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'staff_name', name: 'staff_name' },
                { data: 'payroll_month_display', name: 'payroll_month' },
                { data: 'basic_salary_display', name: 'basic_salary', orderable: true, searchable: false },
                { data: 'allowance_display', name: 'allowance', orderable: true, searchable: false },
                { data: 'deduction_display', name: 'deduction', orderable: true, searchable: false },
                { data: 'advance_adjustment_display', name: 'advance_adjustment', orderable: true, searchable: false },
                { data: 'net_salary_display', name: 'net_salary', orderable: true, searchable: false },
                { data: 'payment_status_display', name: 'payment_status', orderable: true, searchable: false }
            ]
        });

        $('#generate_payroll_btn').on('click', function() {
            $('#generate_payroll_modal').modal('show');
            $('#generate_payroll_form')[0].reset();
            $('#advance_adjustment').val('0');
            $('#advance_adjustment_display').text('0.00');
            $('#generate_payroll_modal .datepicker').datepicker({
                autoclose: true,
                format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
            });
        });

        $('#payroll_staff_id').on('change', function() {
            var staff_id = $(this).val();
            if (!staff_id) {
                $('#basic_salary').val('');
                $('#advance_adjustment').val('0');
                $('#advance_adjustment_display').text('0.00');
                return;
            }
            $.get('{{ url("payroll/get-staff-info") }}/' + staff_id, function(data) {
                $('#basic_salary').val(data.salary);
                $('#advance_adjustment').val(data.advance_balance);
                $('#advance_adjustment_display').text(parseFloat(data.advance_balance).toFixed(2));
            }).fail(function() {
                toastr.error('{{ __("messages.something_went_wrong") }}');
            });
        });

        $('#generate_payroll_form').on('submit', function(e) {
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
                        $('#generate_payroll_modal').modal('hide');
                        payroll_list_table.ajax.reload();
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

        $(document).on('click', '.pay_salary_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#pay_salary_modal').load(href, function() {
                $(this).modal('show');
                $('#pay_salary_modal form').on('submit', function(ev) {
                    ev.preventDefault();
                    var form = $(this);
                    $.ajax({
                        method: 'POST',
                        url: form.attr('action'),
                        data: form.serialize(),
                        dataType: 'json',
                        success: function(result) {
                            if (result.success === 1) {
                                toastr.success(result.msg);
                                $('#pay_salary_modal').modal('hide');
                                payroll_list_table.ajax.reload();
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

        $(document).on('click', 'a.delete_payroll', function(e) {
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
                                payroll_list_table.ajax.reload();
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
