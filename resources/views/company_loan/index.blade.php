@extends('layouts.app')
@section('title', __('company_loan.company_loan_management'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('company_loan.company_loan_management')</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('company_loan.company_loans')])
                @can('company_loan.create')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_company_loan_btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-plus">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                    <path d="M12 5l0 14" />
                                    <path d="M5 12l14 0" />
                                </svg> @lang('company_loan.add_company_loan')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="company_loan_list_table">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>@lang('company_loan.name')</th>
                                <th>@lang('company_loan.phone')</th>
                                <th>@lang('company_loan.total_loan_amount')</th>
                                <th>@lang('company_loan.current_balance')</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 text-center footer-total">
                                <td colspan="3"><strong>@lang('company_loan.total_company_loan'):</strong></td>
                                <td class="footer_total_loan"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

<div class="modal fade" id="add_company_loan_modal" tabindex="-1" role="dialog" aria-labelledby="add_company_loan_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\CompanyLoanController::class, 'storeCompanyLoan']), 'method' => 'post', 'id' => 'add_company_loan_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_company_loan_modal_label">@lang('company_loan.add_company_loan')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('name', __('company_loan.name') . ': *') !!}
                            {!! Form::text('name', null, ['class' => 'form-control', 'required', 'placeholder' => __('company_loan.name')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('phone', __('company_loan.phone') . ':') !!}
                            {!! Form::text('phone', null, ['class' => 'form-control', 'placeholder' => __('company_loan.phone')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('address', __('company_loan.address') . ':') !!}
                            {!! Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('company_loan.address')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('initial_loan_amount', __('company_loan.initial_loan_amount') . ':') !!}
                            {!! Form::text('initial_loan_amount', null, ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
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

<div class="modal fade" id="edit_company_loan_modal" tabindex="-1" role="dialog" aria-labelledby="edit_company_loan_modal_label"></div>

@stop

@section('javascript')
<script>
    var company_loan_list_table;
    $(document).ready(function() {
        company_loan_list_table = $('#company_loan_list_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ url("company-loans/datatable") }}',
                type: 'GET',
                dataSrc: function(json) {
                    if (!json || typeof json !== 'object') {
                        return [];
                    }
                    if (typeof json.footer_total !== 'undefined') {
                        window._company_loan_footer_total = json.footer_total;
                    }
                    return Array.isArray(json.data) ? json.data : [];
                }
            },
            columns: [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'phone', name: 'phone' },
                { data: 'total_loan_display', name: 'total_loan', orderable: true, searchable: false },
                { data: 'current_balance_display', name: 'current_balance', orderable: true, searchable: false }
            ],
            fnDrawCallback: function() {
                var total = typeof window._company_loan_footer_total !== 'undefined' ? window._company_loan_footer_total : 0;
                $('.footer_total_loan').html(__currency_trans_from_en(total));
            }
        });

        $('#add_company_loan_btn').on('click', function() {
            $('#add_company_loan_modal').modal('show');
            $('#add_company_loan_form')[0].reset();
            $('#add_company_loan_modal').find('button[type="submit"]').prop('disabled', false);
        });

        $('#add_company_loan_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var url = form.attr('action');
            var data = form.serialize();
            var submitBtn = form.find('button[type="submit"]');
            submitBtn.prop('disabled', true);
            $.ajax({
                method: 'POST',
                url: url,
                data: data,
                dataType: 'json',
                success: function(result) {
                    submitBtn.prop('disabled', false);
                    if (result.success === 1) {
                        toastr.success(result.msg);
                        $('#add_company_loan_modal').modal('hide');
                        company_loan_list_table.ajax.reload();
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
                                company_loan_list_table.ajax.reload();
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

        $(document).on('click', '.delete_company_loan', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            swal({
                title: LANG.sure,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    $.ajax({
                        method: "DELETE",
                        url: href,
                        dataType: "json",
                        success: function(result) {
                            if (result.success == true) {
                                toastr.success(result.msg);
                                company_loan_list_table.ajax.reload();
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

