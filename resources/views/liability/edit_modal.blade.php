<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\LiabilityController::class, 'update'], [$liability->id]), 'method' => 'PUT', 'id' => 'edit_liability_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('asset.edit_liability')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('liability_title', __('asset.liability_title') . ': *') !!}
                        {!! Form::text('liability_title', $liability->liability_title, ['class' => 'form-control', 'required', 'placeholder' => __('asset.liability_title')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('description', __('asset.description') . ':') !!}
                        {!! Form::textarea('description', $liability->description, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('asset.description')]); !!}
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
