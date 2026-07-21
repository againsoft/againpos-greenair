@php
    $staff_type_options = [];
    foreach ($transaction_types as $_stt) {
        $eff = $_stt->effect === 'debit' ? __('staff.debit') : __('staff.credit');
        $staff_type_options[$_stt->id] = $_stt->displayName() . ' (' . $eff . ')';
    }
@endphp
<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\StaffController::class, 'updateStaffTransaction'], [$staff->id, $txn->id]), 'method' => 'put', 'id' => 'edit_staff_ledger_transaction_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('messages.edit') — @lang('staff.add_transaction')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('staff_transaction_type_id', __('staff.transaction_type') . ': *') !!}
                        {!! Form::select('staff_transaction_type_id', $staff_type_options, $txn->staff_transaction_type_id, ['class' => 'form-control', 'required', 'id' => 'edit_staff_ledger_type']); !!}
                        @if(! empty($has_payment_accounts) && ! empty($payment_accounts))
                            <div class="staff-ledger-payment-account-wrap">
                                {!! Form::label('account_id', __('staff.payment_account') . ': *', ['class' => 'tw-mt-2']) !!}
                                {!! Form::select('account_id', ['' => __('messages.please_select')] + $payment_accounts, $txn->account_id, ['class' => 'form-control staff-ledger-account-select', 'id' => 'edit_staff_ledger_account', 'required']); !!}
                                <p class="help-block tw-mb-0">@lang('staff.payment_account_help')</p>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('amount', __('staff.amount') . ': *') !!}
                        {!! Form::text('amount', @num_format($txn->amount), ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('note', __('staff.note') . ':') !!}
                        {!! Form::textarea('note', $txn->note, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('staff.note')]); !!}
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
