<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\InvestorController::class, 'updateInvestor'], [$investor->id]), 'method' => 'PUT', 'id' => 'edit_investor_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('investor.edit_investor')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('name', __('investor.investor_name') . ': *') !!}
                        {!! Form::text('name', $investor->name, ['class' => 'form-control', 'required', 'placeholder' => __('investor.investor_name')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('phone', __('investor.phone') . ':') !!}
                        {!! Form::text('phone', $investor->phone, ['class' => 'form-control', 'placeholder' => __('investor.phone')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('address', __('investor.address') . ':') !!}
                        {!! Form::textarea('address', $investor->address, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('investor.address')]); !!}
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
