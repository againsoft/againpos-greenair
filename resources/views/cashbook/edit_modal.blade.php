@php
    $biz = session()->get('user.business_id');
    $current_category_label = \App\CashBook::labelForCategory($biz, $entry->category);
@endphp
<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\CashBookController::class, 'updateTransaction'], [$entry->id]), 'method' => 'PUT', 'id' => 'edit_cashbook_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('messages.edit')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('transaction_date', __('cashbook.transaction_date') . ': *') !!}
                        {!! Form::text('transaction_date', optional($entry->transaction_date)->format('m/d/Y'), ['class' => 'form-control datepicker', 'required', 'id' => 'edit_transaction_date']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('transaction_type', __('cashbook.transaction_type') . ': *') !!}
                        {!! Form::select('transaction_type', ['income' => __('cashbook.income'), 'expense' => __('cashbook.expense')], $entry->transaction_type, ['class' => 'form-control', 'required', 'id' => 'edit_transaction_type']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('category', __('cashbook.category') . ': *') !!}
                        <select name="category" id="edit_transaction_category" class="form-control" required
                            data-current-key="{{ e($entry->category) }}"
                            data-current-label="{{ e($current_category_label) }}"></select>
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('account_id', __('cashbook.payment_account') . ': *') !!}
                        {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, $entry->account_id, ['class' => 'form-control', 'required', 'id' => 'edit_transaction_account_id']); !!}
                        <p class="help-block tw-mb-0">@lang('cashbook.payment_account_help')</p>
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('amount', __('cashbook.amount') . ': *') !!}
                        {!! Form::text('amount', $entry->amount, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('note', __('cashbook.note') . ':') !!}
                        {!! Form::textarea('note', $entry->note, ['class' => 'form-control', 'rows' => 2]); !!}
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            <button type="submit" class="btn btn-primary">@lang('messages.update')</button>
        </div>
        {!! Form::close() !!}
    </div>
</div>
