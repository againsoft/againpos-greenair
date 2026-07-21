@extends('layouts.app')
@section('title', __('asset.asset_and_liabilities'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('asset.asset_and_liabilities')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active">
                        <a href="#assets_tab" data-toggle="tab" aria-expanded="true">@lang('asset.tab_assets')</a>
                    </li>
                    <li>
                        <a href="#liabilities_tab" data-toggle="tab" aria-expanded="false">@lang('asset.tab_liabilities')</a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane active" id="assets_tab">
                        @component('components.widget', ['class' => 'box-primary', 'title' => __('asset.tab_assets')])
                            @can('asset.create')
                                @slot('tool')
                                    <div class="box-tools">
                                        <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_asset_btn">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-plus">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                <path d="M12 5l0 14" />
                                                <path d="M5 12l14 0" />
                                            </svg> @lang('asset.add_asset')
                                        </button>
                                    </div>
                                @endslot
                            @endcan
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="ga_asset_list_table" width="100%">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('asset.asset_title')</th>
                                            <th>@lang('asset.asset_value')</th>
                                            <th>@lang('asset.created_date')</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr class="bg-gray font-17 text-center footer-total">
                                            <td colspan="2"><strong>@lang('asset.total_asset_value'):</strong></td>
                                            <td class="footer_total_asset_value"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endcomponent
                    </div>

                    <div class="tab-pane" id="liabilities_tab">
                        @component('components.widget', ['class' => 'box-primary', 'title' => __('asset.tab_liabilities')])
                            @can('asset.create')
                                @slot('tool')
                                    <div class="box-tools">
                                        <button type="button" class="tw-dw-btn tw-bg-gradient-to-r tw-from-indigo-600 tw-to-blue-500 tw-font-bold tw-text-white tw-border-none tw-rounded-full pull-right tw-m-2" id="add_liability_btn">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-plus">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                <path d="M12 5l0 14" />
                                                <path d="M5 12l14 0" />
                                            </svg> @lang('asset.add_liability')
                                        </button>
                                    </div>
                                @endslot
                            @endcan
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="liability_list_table" width="100%">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('asset.liability_title')</th>
                                            <th>@lang('asset.liability_value')</th>
                                            <th>@lang('asset.created_date')</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr class="bg-gray font-17 text-center footer-total">
                                            <td colspan="2"><strong>@lang('asset.total_liability_value'):</strong></td>
                                            <td class="footer_total_liability_value"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endcomponent
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Asset Modal -->
<div class="modal fade" id="add_asset_modal" tabindex="-1" role="dialog" aria-labelledby="add_asset_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\AssetController::class, 'store']), 'method' => 'post', 'id' => 'add_asset_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_asset_modal_label">@lang('asset.add_asset')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('asset_title', __('asset.asset_title') . ': *') !!}
                            {!! Form::text('asset_title', null, ['class' => 'form-control', 'required', 'placeholder' => __('asset.asset_title')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('description', __('asset.description') . ':') !!}
                            {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('asset.description')]); !!}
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

<!-- Add Liability Modal -->
<div class="modal fade" id="add_liability_modal" tabindex="-1" role="dialog" aria-labelledby="add_liability_modal_label">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\LiabilityController::class, 'store']), 'method' => 'post', 'id' => 'add_liability_form']) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="add_liability_modal_label">@lang('asset.add_liability')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('liability_title', __('asset.liability_title') . ': *') !!}
                            {!! Form::text('liability_title', null, ['class' => 'form-control', 'required', 'placeholder' => __('asset.liability_title')]); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('description', __('asset.description') . ':') !!}
                            {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('asset.description')]); !!}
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

<!-- Edit Asset Modal (content loaded via AJAX) -->
<div class="modal fade" id="edit_asset_modal" tabindex="-1" role="dialog" aria-labelledby="edit_asset_modal_label"></div>

<!-- Edit Liability Modal (content loaded via AJAX) -->
<div class="modal fade" id="edit_liability_modal" tabindex="-1" role="dialog" aria-labelledby="edit_liability_modal_label"></div>

@stop

@section('javascript')
<script>
    var ga_asset_list_table;
    var liability_list_table;
    var liability_table_initialized = false;

    function styleAssetListExportButtons(tableApi) {
        var $wrapper = $(tableApi.table().container());
        $wrapper.find('.dt-buttons.btn-group a.btn').removeClass('btn-default btn');
    }

    function assetListTableOptions(ajaxUrl, columns, footerTotalKey, footerSelector) {
        return {
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: ajaxUrl,
                type: 'GET',
                dataSrc: function(json) {
                    if (!json || typeof json !== 'object') {
                        return [];
                    }
                    if (typeof json.footer_total !== 'undefined') {
                        window[footerTotalKey] = json.footer_total;
                    }
                    return Array.isArray(json.data) ? json.data : [];
                }
            },
            columns: columns,
            initComplete: function() {
                styleAssetListExportButtons(this.api());
            },
            fnDrawCallback: function() {
                var total = typeof window[footerTotalKey] !== 'undefined' ? window[footerTotalKey] : 0;
                $(footerSelector).html(__currency_trans_from_en(total));
            }
        };
    }

    function initAssetTable() {
        ga_asset_list_table = $('#ga_asset_list_table').DataTable(assetListTableOptions(
            '{{ url("assets/datatable") }}',
            [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'asset_title', name: 'asset_title' },
                { data: 'asset_value', name: 'asset_value' },
                { data: 'created_at', name: 'created_at' }
            ],
            '_asset_footer_total',
            '.footer_total_asset_value'
        ));
        styleAssetListExportButtons(ga_asset_list_table);
    }

    function initLiabilityTable() {
        if (liability_table_initialized) {
            liability_list_table.columns.adjust().draw(false);
            return;
        }

        liability_list_table = $('#liability_list_table').DataTable(assetListTableOptions(
            '{{ url("liabilities/datatable") }}',
            [
                { data: 'action', name: 'action', orderable: false, searchable: false },
                { data: 'liability_title', name: 'liability_title' },
                { data: 'liability_value', name: 'liability_value' },
                { data: 'created_at', name: 'created_at' }
            ],
            '_liability_footer_total',
            '.footer_total_liability_value'
        ));
        styleAssetListExportButtons(liability_list_table);
        liability_table_initialized = true;
    }

    $(document).ready(function() {
        initAssetTable();

        $('a[data-toggle="tab"][href="#liabilities_tab"]').on('shown.bs.tab', function() {
            initLiabilityTable();
        });

        $('#add_asset_btn').on('click', function() {
            $('#add_asset_modal').modal('show');
            $('#add_asset_form')[0].reset();
        });

        $('#add_liability_btn').on('click', function() {
            $('#add_liability_modal').modal('show');
            $('#add_liability_form')[0].reset();
        });

        $('#add_asset_form').on('submit', function(e) {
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
                        $('#add_asset_modal').modal('hide');
                        ga_asset_list_table.ajax.reload();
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

        $('#add_liability_form').on('submit', function(e) {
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
                        $('#add_liability_modal').modal('hide');
                        liability_list_table.ajax.reload();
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

        $(document).on('click', '.edit_asset_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_asset_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_asset_modal form').on('submit', function(ev) {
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
                                $('#edit_asset_modal').modal('hide');
                                ga_asset_list_table.ajax.reload();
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

        $(document).on('click', '.edit_liability_btn', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $('#edit_liability_modal').load(href, function() {
                $(this).modal('show');
                $('#edit_liability_modal form').on('submit', function(ev) {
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
                                $('#edit_liability_modal').modal('hide');
                                liability_list_table.ajax.reload();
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

        $(document).on('click', 'a.delete_asset', function(e) {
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
                                ga_asset_list_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });

        $(document).on('click', 'a.delete_liability', function(e) {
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
                                liability_list_table.ajax.reload();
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
