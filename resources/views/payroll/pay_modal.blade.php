<div class="modal-dialog" role="document">
    <div class="modal-content">
        @if($payroll->payment_status === 'paid')
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">@lang('payroll.pay_salary')</h4>
            </div>
            <div class="modal-body">
                <p class="text-success">@lang('payroll.paid')</p>
            </div>
        @else
            {!! Form::open(['url' => action([\App\Http\Controllers\PayrollController::class, 'paySalary']), 'method' => 'post', 'id' => 'pay_salary_form']) !!}
            {!! Form::hidden('payroll_id', $payroll->id) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">@lang('payroll.pay_salary') - {{ $payroll->staff->name }}</h4>
            </div>
            <div class="modal-body">
                <p><strong>@lang('payroll.net_salary'):</strong> <span class="display_currency" data-currency_symbol="true">{{ $payroll->net_salary }}</span></p>
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('amount', __('payroll.amount') . ': *') !!}
                            {!! Form::text('amount', $payroll->net_salary, ['class' => 'form-control input_number', 'required', 'placeholder' => '0.00']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('payment_method', __('payroll.payment_method') . ': *') !!}
                            {!! Form::select('payment_method', ['cash' => __('payroll.cash'), 'bank' => __('payroll.bank')], 'cash', ['class' => 'form-control', 'required']); !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('payroll.note') . ':') !!}
                            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('payroll.note')]); !!}
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
            </div>
            {!! Form::close() !!}
        @endif
    </div>
</div>
