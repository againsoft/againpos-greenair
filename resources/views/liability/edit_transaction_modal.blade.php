<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\LiabilityController::class, 'updateLiabilityTransaction'], [$liability->id, $txn->id]), 'method' => 'put', 'id' => 'edit_liability_ledger_transaction_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('asset.edit_transaction')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                @if(! empty($has_payment_accounts) && ! empty($payment_accounts))
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('account_id', __('asset.payment_account') . ': *') !!}
                        {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, $txn->account_id, ['class' => 'form-control', 'required']); !!}
                    </div>
                </div>
                @endif
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('amount', __('asset.amount') . ': *') !!}
                        {!! Form::text('amount', $txn->amount, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('note', __('asset.note') . ':') !!}
                        {!! Form::textarea('note', $txn->note, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('asset.note')]); !!}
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