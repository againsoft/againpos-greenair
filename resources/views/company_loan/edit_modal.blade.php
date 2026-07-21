<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\CompanyLoanController::class, 'updateCompanyLoan'], [$company_loan->id]), 'method' => 'PUT', 'id' => 'edit_company_loan_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('company_loan.edit_company_loan')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('name', __('company_loan.name') . ': *') !!}
                        {!! Form::text('name', $company_loan->name, ['class' => 'form-control', 'required', 'placeholder' => __('company_loan.name')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('phone', __('company_loan.phone') . ':') !!}
                        {!! Form::text('phone', $company_loan->phone, ['class' => 'form-control', 'placeholder' => __('company_loan.phone')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('address', __('company_loan.address') . ':') !!}
                        {!! Form::textarea('address', $company_loan->address, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('company_loan.address')]); !!}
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

