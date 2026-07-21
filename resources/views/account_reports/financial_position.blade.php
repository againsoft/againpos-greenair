@extends('layouts.app')
@section('title', __('account.financial_position'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('account.current_financial_position')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row no-print">
        <div class="col-sm-12">
            @component('components.filters', ['title' => __('report.filters')])
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('fp_location_id', __('purchase.business_location') . ':') !!}
                    {!! Form::select('fp_location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                </div>
            </div>
            <div class="col-sm-3 col-xs-6">
                <label for="fp_end_date">@lang('messages.filter_by_date'):</label>
                <div class="input-group">
                    <span class="input-group-addon">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <input type="text" id="fp_end_date" value="{{ @format_date('now') }}" class="form-control" readonly>
                </div>
            </div>
            @endcomponent
        </div>
    </div>
    <br>
    <div class="box box-solid">
        <div class="box-body">
            <div id="fp_loading" class="text-center tw-py-8">
                <i class="fas fa-sync fa-spin fa-2x fa-fw"></i>
            </div>
            <div id="fp_summary_wrapper" class="tw-hidden">
                <!-- Report title and date at top -->
                <div class="print_section tw-text-center tw-mb-4">
                    <h3 class="tw-font-bold tw-text-lg tw-mb-1">{{ session()->get('business.name') }}</h3>
                    <h4 class="tw-font-semibold tw-text-base tw-mb-0">@lang('account.current_financial_position')</h4>
                    <p class="tw-text-gray-600 tw-mt-1 tw-mb-0"><strong>@lang('messages.date'):</strong> <span id="fp_report_date">{{ @format_date('now') }}</span></p>
                </div>
                <div class="row">
                    <!-- Left: Liabilities / DR -->
                    <div class="col-md-6 col-sm-12 tw-mb-4 tw-mb-md-0">
                        <div class="table-responsive">
                            <table class="table table-bordered fp-sheet-table">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>@lang('account.fp_liability_dr')</th>
                                        <th class="tw-text-right fp-amount-col">@lang('sale.amount')</th>
                                        <th class="fp-toggle-col"></th>
                                    </tr>
                                </thead>
                                <tbody id="fp_liability_body">
                                </tbody>
                                <tfoot class="bg-gray tw-font-bold">
                                    <tr>
                                        <td>@lang('account.total_liability')</td>
                                        <td class="tw-text-right" id="fp_total_liability">-</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <!-- Right: Assets / CR -->
                    <div class="col-md-6 col-sm-12">
                        <div class="table-responsive">
                            <table class="table table-bordered fp-sheet-table">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>@lang('account.fp_assets_cr')</th>
                                        <th class="tw-text-right fp-amount-col">@lang('sale.amount')</th>
                                        <th class="fp-toggle-col"></th>
                                    </tr>
                                </thead>
                                <tbody id="fp_assets_body">
                                </tbody>
                                <tfoot class="bg-gray tw-font-bold">
                                    <tr>
                                        <td>@lang('account.total_assets')</td>
                                        <td class="tw-text-right" id="fp_total_assets">-</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="box-footer no-print">
            <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white pull-right" onclick="window.print()">
                <i class="fa fa-print"></i> @lang('messages.print')
            </button>
        </div>
    </div>
</section>

<style>
.fp-sheet-table { margin-bottom: 0; }
.fp-sheet-table .fp-amount-col { min-width: 120px; }
.fp-sheet-table .fp-toggle-col { width: 44px; text-align: center; }
.fp-head-row { cursor: pointer; }
.fp-head-row:hover { background-color: #f5f5f5; }
.fp-head-row .fp-toggle { font-size: 14px; color: #333; user-select: none; }
.fp-details-row td { padding-left: 20px !important; background-color: #fafafa; font-size: 13px; }
.fp-details-row .fp-detail-label { color: #555; }
.fp-details-cell { padding: 0 !important; vertical-align: top !important; border-top: none !important; }
.fp-details-inner { overflow: hidden; padding-left: 12px; background-color: #fafafa; }
.fp-details-inner.fp-collapsed { max-height: 0; opacity: 0; padding-top: 0; padding-bottom: 0; transition: max-height 0.25s ease, opacity 0.2s ease, padding 0.2s ease; }
.fp-details-inner.fp-expanded { max-height: 400px; overflow-y: auto; opacity: 1; padding-top: 6px; padding-bottom: 6px; transition: max-height 0.3s ease, opacity 0.2s ease, padding 0.2s ease; }
@media (max-width: 767px) {
    .fp-sheet-table .fp-amount-col { min-width: 90px; }
}
</style>

@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        $('#fp_end_date').datepicker({
            autoclose: true,
            format: datepicker_date_format
        });
        update_financial_position();

        $('#fp_end_date').change(function() {
            update_financial_position();
            $('#fp_report_date').text($(this).val());
        });
        $('#fp_location_id').change(function() {
            update_financial_position();
        });

        $(document).on('click', '.fp-head-row', function() {
            var $row = $(this);
            var $wrap = $row.next('tr').find('.fp-details-inner');
            if ($wrap.length) {
                $wrap.toggleClass('fp-collapsed fp-expanded');
                $row.find('.fp-toggle').text($wrap.hasClass('fp-expanded') ? '[\u2212]' : '[+]');
            }
        });
    });

    function buildCollapsibleHead(name, total, detailsHtml, prefix) {
        var wrapId = prefix + '_wrap_' + Math.random().toString(36).substr(2, 9);
        var row = '<tr class="fp-head-row">' +
            '<td>' + name + '</td>' +
            '<td class="tw-text-right">' + __currency_trans_from_en(total, true) + '</td>' +
            '<td class="tw-text-center fp-toggle">[+]</td>' +
            '</tr>' +
            '<tr><td colspan="3" class="fp-details-cell">' +
            '<div class="fp-details-inner fp-collapsed ' + wrapId + '">' +
            '<table class="table table-condensed tw-mb-0"><tbody>' +
            detailsHtml +
            '</tbody></table></div></td></tr>';
        return row;
    }

    function buildBreakdownRows(breakdown, amountKey) {
        amountKey = amountKey || 'due';
        var key = amountKey;
        if (!breakdown || breakdown.length === 0) {
            return '<tr class="fp-details-row"><td class="fp-detail-label">-</td><td class="tw-text-right">' + __currency_trans_from_en(0, true) + '</td></tr>';
        }
        var html = '';
        breakdown.forEach(function(item) {
            var amt = item[key] !== undefined ? item[key] : (item.balance !== undefined ? item.balance : item.amount);
            html += '<tr class="fp-details-row"><td class="fp-detail-label">' + escapeHtml(item.name || '-') + '</td><td class="tw-text-right">' + __currency_trans_from_en(amt, true) + '</td></tr>';
        });
        return html;
    }

    function update_financial_position() {
        $('#fp_loading').removeClass('tw-hidden');
        $('#fp_summary_wrapper').addClass('tw-hidden');

        var end_date = $('#fp_end_date').val();
        var location_id = $('#fp_location_id').val() || '';

        $.ajax({
            url: "{{ action([\App\Http\Controllers\AccountReportsController::class, 'financialPosition']) }}",
            data: { end_date: end_date, location_id: location_id },
            dataType: 'json',
            success: function(result) {
                $('#fp_loading').addClass('tw-hidden');
                $('#fp_summary_wrapper').removeClass('tw-hidden');
                $('#fp_report_date').text(end_date);

                var totalLiability = result.total_liabilities || 0;
                var totalAssets = result.total_assets || 0;

                // --- LEFT: Liabilities / DR (Capital, Loans, Sundry Creditors, Gross Profit) ---
                var liabilityHtml = '';

                liabilityHtml += buildCollapsibleHead(
                    '{{ __("account.fp_capital") }}',
                    result.capital || 0,
                    buildBreakdownRows(result.capital_breakdown || [], 'amount'),
                    'liab'
                );
                liabilityHtml += buildCollapsibleHead(
                    '{{ __("account.fp_loans") }}',
                    result.loans || 0,
                    buildBreakdownRows(result.loans_breakdown || [], 'balance'),
                    'liab'
                );
                liabilityHtml += buildCollapsibleHead(
                    '{{ __("account.fp_sundry_creditors") }}',
                    result.sundry_creditors || 0,
                    buildBreakdownRows(result.sundry_creditors_breakdown || [], 'due'),
                    'liab'
                );
                liabilityHtml += buildCollapsibleHead(
                    '{{ __("account.fp_other_liabilities") }}',
                    result.other_liabilities || 0,
                    buildBreakdownRows(result.other_liabilities_breakdown || [], 'value'),
                    'liab'
                );
                liabilityHtml += buildCollapsibleHead(
                    '{{ __("account.fp_gross_profit") }}',
                    result.gross_profit || 0,
                    '<tr class="fp-details-row"><td class="fp-detail-label">{{ __("account.fp_gross_profit") }} ({{ __("account.total_assets") }} \u2212 {{ __("account.fp_liability_dr") }})</td><td class="tw-text-right">' + __currency_trans_from_en(result.gross_profit || 0, true) + '</td></tr>',
                    'liab'
                );
                $('#fp_liability_body').html(liabilityHtml);

                // --- RIGHT: Assets / CR ---
                var bankAndHandDetail = buildBreakdownRows(result.cash_at_bank_breakdown || [], 'balance');

                var assetsHtml = '';
                assetsHtml += buildCollapsibleHead('{{ __("account.fp_closing_stock") }}', result.closing_stock || 0, '<tr class="fp-details-row"><td class="fp-detail-label">{{ __("account.fp_closing_stock") }}</td><td class="tw-text-right">' + __currency_trans_from_en(result.closing_stock || 0, true) + '</td></tr>', 'ast');
                assetsHtml += buildCollapsibleHead('{{ __("account.fp_sundry_debtors") }}', result.sundry_debtors || 0, buildBreakdownRows(result.sundry_debtors_breakdown || [], 'due'), 'ast');
                var staffAdvancesDetail = '<tr class="fp-details-row"><td class="fp-detail-label"><strong>{{ __("staff.staff") }}</strong></td><td class="tw-text-right"><strong>{{ __("staff.current_balance") }}</strong></td></tr>' +
                    buildBreakdownRows(result.company_staff_advances_breakdown || [], 'balance');
                assetsHtml += buildCollapsibleHead('{{ __("account.fp_company_staff_advances") }}', result.company_staff_advances || 0, staffAdvancesDetail, 'ast');
                assetsHtml += buildCollapsibleHead('{{ __("account.fp_cash_at_bank") }}', result.cash_at_bank_and_hand || 0, bankAndHandDetail, 'ast');
                assetsHtml += buildCollapsibleHead('{{ __("account.fp_other_assets") }}', result.other_assets || 0, buildBreakdownRows(result.other_assets_breakdown || [], 'value'), 'ast');

                $('#fp_assets_body').html(assetsHtml);

                $('#fp_total_liability').text(__currency_trans_from_en(totalLiability, true));
                $('#fp_total_assets').text(__currency_trans_from_en(totalAssets, true));
            },
            error: function(xhr) {
                $('#fp_loading').addClass('tw-hidden');
                $('#fp_summary_wrapper').removeClass('tw-hidden');
                var msg = '{{ __("messages.something_went_wrong") }}';
                if (xhr.responseJSON && xhr.responseJSON.msg) msg = xhr.responseJSON.msg;
                $('#fp_liability_body').html('<tr><td colspan="3">' + msg + '</td></tr>');
                $('#fp_assets_body').html('<tr><td colspan="3">' + msg + '</td></tr>');
                $('#fp_total_liability').text('-');
                $('#fp_total_assets').text('-');
            }
        });
    }
</script>
@endsection
