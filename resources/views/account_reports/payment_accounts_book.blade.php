@extends('layouts.app')
@section('title', __('account.payment_accounts_book'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('account.payment_accounts_book')</h1>
</section>

<section class="content">
    @if(empty($payment_account_ids))
        <div class="alert alert-warning">
            @lang('account.payment_accounts_book_no_accounts')
        </div>
    @else
        <div class="row no-print">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('pab_filter_account_id', __('cashbook.payment_account') . ':') !!}
                            {!! Form::select('pab_filter_account_id', $payment_accounts, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'pab_filter_account_id']) !!}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('pab_transaction_date_range', __('report.date_range') . ':') !!}
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                                {!! Form::text('pab_transaction_date_range', null, ['class' => 'form-control', 'readonly', 'placeholder' => __('report.date_range'), 'id' => 'pab_transaction_date_range']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('pab_transaction_type', __('account.transaction_type') . ':') !!}
                            {!! Form::select('pab_transaction_type', ['' => __('messages.all'), 'credit' => __('account.credit'), 'debit' => __('account.debit')], '', ['class' => 'form-control', 'id' => 'pab_transaction_type']) !!}
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>

        <div class="alert alert-warning tw-mb-3 no-print">
            <span>@lang('account.unlinked_payments_line_prefix')</span>
            <strong><span id="pab_unlinked_count">—</span></strong>
            <span>@lang('account.unlinked_payments_line_suffix')</span>
            <a href="{{ $payment_account_report_unlinked_url }}" class="btn btn-sm btn-primary tw-ml-2">@lang('account.view_details')</a>
        </div>

        <div class="row no-print tw-mb-3">
            <div class="col-md-6">
                <div class="box box-solid">
                    <div class="box-body">
                        <p class="tw-mb-1"><strong>@lang('account.pab_balance_filtered')</strong></p>
                        <p class="tw-text-lg tw-mb-0"><span id="pab_total_scope">—</span></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box box-solid">
                    <div class="box-body">
                        <p class="tw-mb-1"><strong>@lang('account.pab_total_all_payment_accounts')</strong></p>
                        <p class="tw-text-lg tw-mb-0"><span id="pab_total_all">—</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="box">
                    <div class="box-body">
                        @can('account.access')
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="payment_accounts_book_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('cashbook.payment_account')</th>
                                            <th>@lang('messages.date')</th>
                                            <th>@lang('lang_v1.description')</th>
                                            <th>@lang('lang_v1.payment_method')</th>
                                            <th>@lang('lang_v1.payment_details')</th>
                                            <th>@lang('brand.note')</th>
                                            <th>@lang('lang_v1.added_by')</th>
                                            <th>@lang('account.debit')</th>
                                            <th>@lang('account.credit')</th>
                                            <th>@lang('lang_v1.balance')</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr class="bg-gray font-17 footer-total text-center">
                                            <td colspan="7"><strong>@lang('sale.total'):</strong></td>
                                            <td class="pab_footer_total_debit"></td>
                                            <td class="pab_footer_total_credit"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>

@endsection

@section('javascript')
@if(!empty($payment_account_ids))
<script>
    $(document).ready(function() {
        var pabUrl = "{{ action([\App\Http\Controllers\AccountReportsController::class, 'paymentAccountsBook']) }}";

        dateRangeSettings.startDate = moment().subtract(6, 'days');
        dateRangeSettings.endDate = moment();
        $('#pab_transaction_date_range').daterangepicker(
            dateRangeSettings,
            function (start, end) {
                $('#pab_transaction_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                payment_accounts_book_table.ajax.reload();
            }
        );
        $('#pab_transaction_date_range').on('cancel.daterangepicker', function() {
            $(this).val('');
            payment_accounts_book_table.ajax.reload();
        });

        payment_accounts_book_table = $('#payment_accounts_book_table').DataTable({
            processing: true,
            serverSide: true,
            fixedHeader: false,
            ordering: false,
            ajax: {
                url: pabUrl,
                data: function(d) {
                    d.filter_account_id = $('#pab_filter_account_id').val();
                    var start = '';
                    var end = '';
                    if ($('#pab_transaction_date_range').val()) {
                        start = $('#pab_transaction_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
                        end = $('#pab_transaction_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
                    }
                    d.start_date = start;
                    d.end_date = end;
                    d.type = $('#pab_transaction_type').val();
                },
                dataFilter: function(data) {
                    try {
                        var json = JSON.parse(data);
                        if (typeof json.unlinked_payments_count !== 'undefined') {
                            $('#pab_unlinked_count').text(json.unlinked_payments_count);
                        }
                        if (typeof json.total_balance_selected_scope !== 'undefined') {
                            $('#pab_total_scope').html(__currency_trans_from_en(json.total_balance_selected_scope, true));
                        }
                        if (typeof json.total_balance_all_payment_accounts !== 'undefined') {
                            $('#pab_total_all').html(__currency_trans_from_en(json.total_balance_all_payment_accounts, true));
                        }
                    } catch (e) {}
                    return data;
                }
            },
            columns: [
                { data: 'payment_account_name', name: 'A.name' },
                { data: 'operation_date', name: 'operation_date' },
                { data: 'sub_type', name: 'sub_type' },
                { data: 'method', name: 'tp.method' },
                { data: 'payment_details', name: 'tp.payment_ref_no', searchable: false },
                { data: 'note', name: 'note' },
                { data: 'added_by', name: 'added_by' },
                { data: 'debit', name: 'debit', searchable: false },
                { data: 'credit', name: 'credit', searchable: false },
                { data: 'balance', name: 'balance', searchable: false }
            ],
            fnDrawCallback: function() {
                __currency_convert_recursively($('#payment_accounts_book_table'));
            },
            footerCallback: function(row, data) {
                var td = 0, tc = 0;
                for (var r in data) {
                    td += $(data[r].debit).data('orig-value') ? parseFloat($(data[r].debit).data('orig-value')) : 0;
                    tc += $(data[r].credit).data('orig-value') ? parseFloat($(data[r].credit).data('orig-value')) : 0;
                }
                $('.pab_footer_total_debit').html(__currency_trans_from_en(td));
                $('.pab_footer_total_credit').html(__currency_trans_from_en(tc));
            }
        });

        $('#pab_filter_account_id, #pab_transaction_type').change(function() {
            payment_accounts_book_table.ajax.reload();
        });
    });
</script>
@endif
@endsection
