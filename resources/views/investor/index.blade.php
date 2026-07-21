@extends('layouts.app')
@section('title', __('investor.investor_management'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('investor.investor_management')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('investor.investors')])
                @can('investor.create')
                    @slot('tool')
                        <div class="box-tools">
                            <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_investor_btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-plus">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                    <path d="M12 5l0 14" />
                                    <path d="M5 12l14 0" />
                                </svg> @lang('investor.add_investor')
                            </button>
                        </div>
                    @endslot
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="investor_list_table">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>@lang('investor.investor_name')</th>
                                <th>@lang('investor.phone')</th>
                                <th>@lang('investor.total_invested_amount')</th>
                                <th>@lang('investor.current_balance')</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 text-center footer-total">
                                <td colspan="3"><strong>@lang('investor.total_investor_investment'):</strong></td>
                                <td class="footer_total_investment"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>

<!-- Add Investor Modal -->
<div class="modal fade" id="add_investor_modal" tabindex="-1" role="dialog" aria-labelledby="add_investor_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\InvestorController::class, 'storeInvestor']), 'method' => 'post', 'id' => 'add_investor_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_investor_modal_label">@lang('investor.add_investor')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('name', __('investor.investor_name') . ': *') !!}
                            {!! Form::text('name', null, ['class' => 'form-control', 'required', 'placeholder' => __('investor.investor_name')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('phone', __('investor.phone') . ':') !!}
                            {!! Form::text('phone', null, ['class' => 'form-control', 'placeholder' => __('investor.phone')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('address', __('investor.address') . ':') !!}
                            {!! Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('investor.address')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('initial_investment_amount', __('investor.initial_investment_amount') . ':') !!}
                            {!! Form::text('initial_investment_amount', null, ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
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

<!-- Edit Investor Modal (content loaded via AJAX) -->
<div class="modal fade" id="edit_investor_modal" tabindex="-1" role="dialog" aria-labelledby="edit_investor_modal_label"></div>

@stop

@section('javascript')
<script>
    var investor_list_table;
    $(document).ready(function() {
        investor_list_table = $('#investor_list_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ url("investors/datatable") }}',
                type: 'GET',
                dataSrc: function(json) {
                    if (!json || typeof json !== 'object') {
                        return [];
                    }
                    if (typeof json.footer_total !== 'undefined') {
                        window._investor_footer_total = json.footer_total;
                    }
                    return Array.isArray(json.data) ? json.data : [];
                }
            },
            columns: [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'phone', name: 'phone' },
                { data: 'total_invested_amount', name: 'total_invested', orderable: true, searchable: false },
                { data: 'current_balance_display', name: 'current_balance', orderable: true, searchable: false }
            ],
            fnDrawCallback: function() {
                var total = typeof window._investor_footer_total !== 'undefined' ? window._investor_footer_total : 0;
                $('.footer_total_investment').html(__currency_trans_from_en(total));
            }
        });

        $('#add_investor_btn').on('click', function() {
            $('#add_investor_modal').modal('show');
            $('#add_investor_form')[0].reset();
            $('#add_investor_modal').find('button[type="submit"]').prop('disabled', false);
        });

        $('#add_investor_form').on('submit', function(e) {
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
                        $('#add_investor_modal').modal('hide');
                        investor_list_table.ajax.reload();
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
                                investor_list_table.ajax.reload();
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

        $(document).on('click', 'a.delete_investor', function(e) {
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
                                investor_list_table.ajax.reload();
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
