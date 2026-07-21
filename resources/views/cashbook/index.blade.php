@extends('layouts.app')
@section('title', __('cashbook.cash_book'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('cashbook.cash_book')</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active">
                        <a href="#cashbook_tab_transactions" data-toggle="tab" aria-expanded="true">@lang('cashbook.tab_transactions')</a>
                    </li>
                    @can('cashbook.create')
                    <li>
                        <a href="#cashbook_tab_categories" data-toggle="tab" aria-expanded="false" id="cashbook_categories_tab_link">@lang('cashbook.tab_categories')</a>
                    </li>
                    @endcan
                </ul>
                <div class="tab-content">
                    <div class="tab-pane active" id="cashbook_tab_transactions">
                        @component('components.widget', ['class' => 'box-primary', 'title' => __('cashbook.cash_book')])
                            @can('cashbook.create')
                                @slot('tool')
                                    <div class="box-tools">
                                        <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_transaction_btn">
                                            <i class="glyphicon glyphicon-plus"></i> @lang('cashbook.add_transaction')
                                        </button>
                                    </div>
                                @endslot
                            @endcan
                            <div class="row" style="margin-bottom: 15px;">
                                <div class="col-sm-3">
                                    <label>@lang('cashbook.date_range')</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="filter_start_date" placeholder="@lang('cashbook.date_range')">
                                        <span class="input-group-addon">-</span>
                                        <input type="text" class="form-control" id="filter_end_date" placeholder="@lang('cashbook.date_range')">
                                    </div>
                                </div>
                                <div class="col-sm-2">
                                    <label>@lang('cashbook.transaction_type')</label>
                                    <select id="filter_transaction_type" class="form-control">
                                        <option value="">@lang('messages.all')</option>
                                        <option value="income">@lang('cashbook.income')</option>
                                        <option value="expense">@lang('cashbook.expense')</option>
                                    </select>
                                </div>
                                <div class="col-sm-2">
                                    <label>@lang('cashbook.category')</label>
                                    <select id="filter_category" class="form-control">
                                        <option value="">@lang('messages.all')</option>
                                        @foreach(\App\CashBook::allFilterCategoryOptions(session()->get('user.business_id')) as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-2">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn btn-primary btn-block" id="apply_filter_btn">@lang('cashbook.filter')</button>
                                </div>
                            </div>
                            <p>
                                <strong>@lang('cashbook.opening_balance'):</strong> <span id="opening_balance_display">0.00</span>
                                <span class="tw-ml-4"><strong>@lang('cashbook.running_balance_total_label'):</strong> <span id="running_balance_total_display">0.00</span></span>
                            </p>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="cashbook_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('cashbook.date')</th>
                                            <th>@lang('cashbook.category')</th>
                                            <th>@lang('cashbook.payment_account')</th>
                                            <th>@lang('cashbook.note')</th>
                                            <th>@lang('cashbook.income')</th>
                                            <th>@lang('cashbook.expense')</th>
                                            <th>@lang('cashbook.running_balance')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        @endcomponent
                    </div>
                    @can('cashbook.create')
                    <div class="tab-pane" id="cashbook_tab_categories">
                        <div class="box box-primary">
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h4 class="tw-font-semibold">@lang('cashbook.income_categories')</h4>
                                        <table class="table table-bordered table-condensed" id="cb_income_categories_table">
                                            <thead><tr><th>@lang('cashbook.category_name')</th><th width="90"></th></tr></thead>
                                            <tbody></tbody>
                                        </table>
                                        <form id="cb_add_income_category_form" class="form-inline tw-mb-4">
                                            @csrf
                                            <input type="hidden" name="transaction_type" value="income">
                                            <div class="form-group" style="width:70%;">
                                                <input type="text" name="name" class="form-control" style="width:100%;" placeholder="@lang('cashbook.category_name')" required maxlength="191">
                                            </div>
                                            <button type="submit" class="btn btn-primary">@lang('cashbook.add_category')</button>
                                        </form>
                                    </div>
                                    <div class="col-md-6">
                                        <h4 class="tw-font-semibold">@lang('cashbook.expense_categories')</h4>
                                        <table class="table table-bordered table-condensed" id="cb_expense_categories_table">
                                            <thead><tr><th>@lang('cashbook.category_name')</th><th width="90"></th></tr></thead>
                                            <tbody></tbody>
                                        </table>
                                        <form id="cb_add_expense_category_form" class="form-inline tw-mb-4">
                                            @csrf
                                            <input type="hidden" name="transaction_type" value="expense">
                                            <div class="form-group" style="width:70%;">
                                                <input type="text" name="name" class="form-control" style="width:100%;" placeholder="@lang('cashbook.category_name')" required maxlength="191">
                                            </div>
                                            <button type="submit" class="btn btn-primary">@lang('cashbook.add_category')</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</section>

@can('cashbook.create')
<div class="modal fade" id="add_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="add_transaction_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\CashBookController::class, 'storeTransaction']), 'method' => 'post', 'id' => 'add_transaction_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_transaction_modal_label">@lang('cashbook.add_transaction')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('transaction_date', __('cashbook.transaction_date') . ': *') !!}
                            {!! Form::text('transaction_date', date('m/d/Y'), ['class' => 'form-control datepicker', 'required']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('transaction_type', __('cashbook.transaction_type') . ': *') !!}
                            {!! Form::select('transaction_type', ['income' => __('cashbook.income'), 'expense' => __('cashbook.expense')], 'income', ['class' => 'form-control', 'required', 'id' => 'add_transaction_type']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('category', __('cashbook.category') . ': *') !!}
                            <select name="category" id="transaction_category" class="form-control" required></select>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('account_id', __('cashbook.payment_account') . ': *') !!}
                            {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, null, ['class' => 'form-control', 'required', 'id' => 'add_transaction_account_id']); !!}
                            <p class="help-block tw-mb-0">@lang('cashbook.payment_account_help')</p>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('cashbook.amount') . ': *') !!}
                            {!! Form::text('amount', null, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('cashbook.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2]); !!}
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

<div class="modal fade" id="edit_transaction_modal" tabindex="-1" role="dialog" aria-labelledby="edit_transaction_modal_label"></div>

@stop

@section('javascript')
<script>
    var cashbook_table;
    var cashbookCategoriesUrl = '{{ action([\App\Http\Controllers\CashBookController::class, 'categoriesForType']) }}';
    var cashbookCategoriesManageUrl = '{{ action([\App\Http\Controllers\CashBookController::class, 'categoriesManageList']) }}';
    var cashbookCategoryStoreUrl = '{{ action([\App\Http\Controllers\CashBookController::class, 'storeCategory']) }}';
    var cashbookCategoryDestroyTpl = '{{ url('cashbook/categories') }}/';

    function cashbookFillCategorySelect($typeSelect, $categorySelect, selectedKey, selectedLabelFallback) {
        var type = $typeSelect.val();
        $.ajax({
            url: cashbookCategoriesUrl,
            data: { transaction_type: type },
            dataType: 'json',
            success: function(res) {
                $categorySelect.empty();
                var list = (res && res.categories) ? res.categories : [];
                list.forEach(function(c) {
                    $categorySelect.append($('<option></option>').attr('value', c.key).text(c.name));
                });
                var sk = selectedKey || $categorySelect.data('current-key');
                var sl = selectedLabelFallback || $categorySelect.data('current-label');
                if (sk) {
                    var exists = $categorySelect.find('option').filter(function() { return $(this).val() === String(sk); }).length;
                    if (!exists) {
                        $categorySelect.append($('<option></option>').attr('value', sk).text(sl || sk));
                    }
                    $categorySelect.val(sk);
                }
            }
        });
    }

    function cashbookReloadManageCategories() {
        $.get(cashbookCategoriesManageUrl, function(res) {
            var $ti = $('#cb_income_categories_table tbody').empty();
            var $te = $('#cb_expense_categories_table tbody').empty();
            (res.income || []).forEach(function(row) {
                $ti.append(
                    '<tr><td>' + $('<div/>').text(row.name).html() + '</td><td><button type="button" class="btn btn-xs btn-danger cb-delete-category" data-id="' + row.id + '"><i class="glyphicon glyphicon-trash"></i></button></td></tr>'
                );
            });
            (res.expense || []).forEach(function(row) {
                $te.append(
                    '<tr><td>' + $('<div/>').text(row.name).html() + '</td><td><button type="button" class="btn btn-xs btn-danger cb-delete-category" data-id="' + row.id + '"><i class="glyphicon glyphicon-trash"></i></button></td></tr>'
                );
            });
        });
    }

    $(document).ready(function() {
        function getFilterParams() {
            return {
                start_date: $('#filter_start_date').val(),
                end_date: $('#filter_end_date').val(),
                transaction_type: $('#filter_transaction_type').val(),
                category: $('#filter_category').val()
            };
        }

        cashbook_table = $('#cashbook_table').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '{{ url("cashbook/datatable") }}',
                type: 'GET',
                data: getFilterParams,
                dataSrc: function(json) {
                    if (json && typeof json.opening_balance !== 'undefined') {
                        $('#opening_balance_display').html(__currency_trans_from_en(json.opening_balance));
                    }
                    if (json && typeof json.running_balance_total !== 'undefined') {
                        $('#running_balance_total_display').html(__currency_trans_from_en(json.running_balance_total));
                    }
                    return json && json.data ? json.data : [];
                }
            },
            ordering: false,
            columns: [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'date', name: 'date' },
                { data: 'category', name: 'category' },
                { data: 'payment_account', name: 'payment_account' },
                { data: 'note', name: 'note' },
                { data: 'income_display', name: 'income', orderable: false, searchable: false },
                { data: 'expense_display', name: 'expense', orderable: false, searchable: false },
                { data: 'running_balance_display', name: 'running_balance', orderable: false, searchable: false }
            ],
            order: []
        });

        $('#add_transaction_btn').on('click', function() {
            $('#add_transaction_modal').modal('show');
            $('#add_transaction_form')[0].reset();
            $('#transaction_date').val('{{ date("m/d/Y") }}');
            $('#add_transaction_type').val('income');
            cashbookFillCategorySelect($('#add_transaction_type'), $('#transaction_category'), null, null);
            $('#add_transaction_modal .datepicker').datepicker({
                autoclose: true,
                format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
            });
        });

        $('#add_transaction_type').on('change', function() {
            cashbookFillCategorySelect($('#add_transaction_type'), $('#transaction_category'), null, null);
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
                        cashbook_table.ajax.reload();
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

        $('#apply_filter_btn').on('click', function() {
            cashbook_table.ajax.reload();
        });

        $('#filter_start_date, #filter_end_date').datepicker({
            autoclose: true,
            format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
        });

        $('a[data-toggle="tab"][href="#cashbook_tab_categories"]').on('shown.bs.tab', function() {
            cashbookReloadManageCategories();
        });

        $('#cb_add_income_category_form, #cb_add_expense_category_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            $.ajax({
                method: 'POST',
                url: cashbookCategoryStoreUrl,
                data: form.serialize(),
                dataType: 'json',
                success: function(result) {
                    if (result.success === 1) {
                        toastr.success(result.msg);
                        form.find('input[name="name"]').val('');
                        if (result.category && result.category.key) {
                            var $f = $('#filter_category');
                            var exists = $f.find('option').filter(function() { return $(this).val() === result.category.key; }).length;
                            if (!exists) {
                                $f.append($('<option></option>').attr('value', result.category.key).text(result.category.name));
                            }
                        }
                        cashbookReloadManageCategories();
                    } else {
                        toastr.error(result.msg || '{{ __("messages.something_went_wrong") }}');
                    }
                },
                error: function() {
                    toastr.error('{{ __("messages.something_went_wrong") }}');
                }
            });
        });

        $(document).on('click', '.cb-delete-category', function() {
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
                    url: cashbookCategoryDestroyTpl + id,
                    data: { _token: '{{ csrf_token() }}' },
                    dataType: 'json',
                    success: function(result) {
                        if (result.success === 1) {
                            toastr.success(result.msg);
                            cashbookReloadManageCategories();
                        } else {
                            toastr.error(result.msg || '{{ __("messages.something_went_wrong") }}');
                        }
                    }
                });
            });
        });

        $(document).on('click', '.delete_cashbook_btn_menu', function(e) {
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
                                cashbook_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });

        $(document).on('click', '.edit_cashbook_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_transaction_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_transaction_modal .datepicker').datepicker({
                    autoclose: true,
                    format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'mm/dd/yyyy'
                });
                var $cat = $('#edit_transaction_category');
                cashbookFillCategorySelect($('#edit_transaction_type'), $cat, $cat.data('current-key'), $cat.data('current-label'));
                $('#edit_transaction_modal').off('change.cb', '#edit_transaction_type').on('change.cb', '#edit_transaction_type', function() {
                    cashbookFillCategorySelect($('#edit_transaction_type'), $('#edit_transaction_category'), null, null);
                });
                $('#edit_transaction_modal').off('submit', '#edit_cashbook_form').on('submit', '#edit_cashbook_form', function(ev) {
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
                                $('#edit_transaction_modal').modal('hide');
                                cashbook_table.ajax.reload();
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
