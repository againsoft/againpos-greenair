<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\StaffController::class, 'updateStaff'], [$staff->id]), 'method' => 'PUT', 'id' => 'edit_staff_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('staff.edit_staff')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('name', __('staff.name') . ': *') !!}
                        {!! Form::text('name', $staff->name, ['class' => 'form-control', 'required', 'placeholder' => __('staff.name')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('phone', __('staff.phone') . ':') !!}
                        {!! Form::text('phone', $staff->phone, ['class' => 'form-control', 'placeholder' => __('staff.phone')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('address', __('staff.address') . ':') !!}
                        {!! Form::textarea('address', $staff->address, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('staff.address')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('nid', __('staff.nid') . ':') !!}
                        {!! Form::text('nid', $staff->nid, ['class' => 'form-control', 'placeholder' => __('staff.nid')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('position', __('staff.position') . ':') !!}
                        {!! Form::text('position', $staff->position, ['class' => 'form-control', 'placeholder' => __('staff.position')]); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('salary', __('staff.salary') . ':') !!}
                        {!! Form::text('salary', $staff->salary !== null ? $staff->salary : '', ['class' => 'form-control input_number', 'placeholder' => '0.00']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('joining_date', __('staff.joining_date') . ':') !!}
                        {!! Form::text('joining_date', $staff->joining_date ? $staff->joining_date->format('m/d/Y') : '', ['class' => 'form-control datepicker', 'placeholder' => __('staff.joining_date')]); !!}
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
