@extends('layouts.app')
@section('title', __('purchase.add_payment'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('purchase.add_payment')</h1>
</section>
<section class="content">
    <div class="box box-primary">
        <div class="box-body">
            <p class="text-muted">
                <a href="{{ action([\App\Http\Controllers\ContactController::class, 'show'], [$contact_details->contact_id]) }}" class="tw-dw-btn tw-dw-btn-sm tw-dw-btn-ghost">
                    <i class="fas fa-arrow-left"></i> @lang('messages.go_back')
                </a>
            </p>
            <div class="pay_contact_due_modal">
                @include('transaction_payment.pay_supplier_due_modal')
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        __currency_convert_recursively($('.pay_contact_due_modal'));
        $('#paid_on').datetimepicker({
            format: moment_date_format + ' ' + moment_time_format,
            ignoreReadonly: true,
        });
        $('form#pay_contact_due_form').validate();
    });
</script>
@endsection
