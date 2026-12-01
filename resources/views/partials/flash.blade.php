{{-- success / error / status messages are shown as toasts by layouts/app. Validation errors stay inline. --}}
@if($errors->any())
    <div class="alert alert-danger d-flex gap-3 align-items-start">
        <i class="bi bi-exclamation-octagon fs-4"></i>
        <div><strong>Please fix the following:</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    </div>
@endif
