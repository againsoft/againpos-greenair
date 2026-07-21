@extends('layouts.app')
@section('title', __('account.sundry_report'))

@section('content')

<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('account.sundry_report')</h1>
</section>

<section class="content">
    <div class="row no-print">
        <div class="col-sm-12">
            @component('components.filters', ['title' => __('report.filters')])
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('sr_location_id', __('purchase.business_location') . ':') !!}
                        {!! Form::select('sr_location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'sr_location_id']); !!}
                    </div>
                </div>
                <div class="col-sm-3 col-xs-6">
                    <label for="sr_end_date">@lang('messages.filter_by_date'):</label>
                    <div class="input-group">
                        <span class="input-group-addon">
                            <i class="fa fa-calendar"></i>
                        </span>
                        <input type="text" id="sr_end_date" value="{{ @format_date('now') }}" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-sm-3 col-xs-6">
                    <label>&nbsp;</label>
                    <button type="button" class="btn btn-primary btn-block" id="sr_apply_btn">@lang('report.apply_filters')</button>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="box box-solid">
        <div class="box-header print_section tw-text-center">
            <h3 class="box-title">{{ session()->get('business.name') }} — @lang('account.sundry_report')</h3>
            <p class="tw-mb-0"><strong>@lang('messages.date'):</strong> <span id="sr_report_date">{{ @format_date('now') }}</span></p>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-md-6 col-sm-12 tw-mb-4">
                    @component('components.widget', ['class' => 'box-primary', 'title' => __('account.fp_sundry_creditors')])
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="sundry_creditors_table" width="100%">
                                <thead>
                                    <tr>
                                        <th>@lang('report.contact')</th>
                                        <th class="text-right">@lang('report.total_due')</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr class="bg-gray">
                                        <th>@lang('sale.total')</th>
                                        <th class="text-right"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endcomponent
                </div>
                <div class="col-md-6 col-sm-12 tw-mb-4">
                    @component('components.widget', ['class' => 'box-primary', 'title' => __('account.fp_sundry_debtors')])
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="sundry_debtors_table" width="100%">
                                <thead>
                                    <tr>
                                        <th>@lang('report.contact')</th>
                                        <th class="text-right">@lang('report.total_due')</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr class="bg-gray">
                                        <th>@lang('sale.total')</th>
                                        <th class="text-right"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endcomponent
                </div>
            </div>
        </div>
        <div class="box-footer no-print">
            <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white pull-right" onclick="window.print();">
                <i class="fa fa-print"></i> @lang('messages.print')
            </button>
        </div>
    </div>
</section>

@stop

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        $('#sr_end_date').datepicker({
            autoclose: true,
            format: datepicker_date_format
        });

        var sundryAjaxUrl = "{{ action([\App\Http\Controllers\AccountReportsController::class, 'sundryReport']) }}";
        var contactShowBaseUrl = "{{ url('contacts') }}";
        var creditors_dt = null;
        var debtors_dt = null;

        function nameColumnRender(data, type, row) {
            if (type === 'export' || type === 'sort' || type === 'filter' || type === 'type') {
                return data;
            }
            var id = row.contact_id;
            var safe = $('<div/>').text(data == null ? '' : data).html();
            if (!id) {
                return safe;
            }
            var href = contactShowBaseUrl + '/' + encodeURIComponent(id);
            return '<a href="' + href + '">' + safe + '</a>';
        }

        function dueColumnRender(data, type) {
            if (type === 'sort' || type === 'type' || type === 'filter') {
                return data;
            }
            return '<span class="display_currency" data-currency_symbol="true">' + data + '</span>';
        }

        function footerTotal(api) {
            var total = 0;
            api.rows({ search: 'applied' }).every(function() {
                var d = this.data();
                total += parseFloat(d.due) || 0;
            });
            $(api.column(1).footer()).html(__currency_trans_from_en(total, true));
        }

        function baseTableOptions($tbl) {
            return {
                processing: true,
                serverSide: false,
                searching: true,
                ordering: true,
                order: [[1, 'desc']],
                fixedHeader: false,
                pageLength: 25,
                dom: '<"row margin-bottom-12"<"col-sm-12"B>>rtip',
                buttons: true,
                columns: [
                    { data: 'name', name: 'name', render: nameColumnRender },
                    { data: 'due', name: 'due', className: 'text-right', render: dueColumnRender }
                ],
                footerCallback: function() {
                    footerTotal(this.api());
                },
                fnDrawCallback: function() {
                    __currency_convert_recursively($tbl);
                }
            };
        }

        function loadSundryReport() {
            $.ajax({
                url: sundryAjaxUrl,
                type: 'GET',
                dataType: 'json',
                data: {
                    end_date: $('#sr_end_date').val(),
                    location_id: $('#sr_location_id').val()
                },
                success: function(r) {
                    if (!r.success) {
                        toastr.error(r.msg || '{{ __("messages.something_went_wrong") }}');
                        return;
                    }
                    $('#sr_report_date').text($('#sr_end_date').val());
                    if (creditors_dt) {
                        creditors_dt.clear().rows.add(r.creditors || []).draw();
                        debtors_dt.clear().rows.add(r.debtors || []).draw();
                    } else {
                        creditors_dt = $('#sundry_creditors_table').DataTable($.extend(
                            {},
                            baseTableOptions($('#sundry_creditors_table')),
                            { data: r.creditors || [] }
                        ));
                        debtors_dt = $('#sundry_debtors_table').DataTable($.extend(
                            {},
                            baseTableOptions($('#sundry_debtors_table')),
                            { data: r.debtors || [] }
                        ));
                    }
                },
                error: function(xhr) {
                    var msg = '{{ __("messages.something_went_wrong") }}';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        msg = xhr.responseJSON.msg;
                    }
                    toastr.error(msg);
                }
            });
        }

        $('#sr_apply_btn').on('click', function() {
            loadSundryReport();
        });
        $('#sr_end_date').on('change', function() {
            loadSundryReport();
        });
        $('#sr_location_id').on('change', function() {
            loadSundryReport();
        });

        loadSundryReport();
    });
</script>
@endsection
