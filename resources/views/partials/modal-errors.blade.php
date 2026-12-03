@php($modalErrors = isset($errorBag) ? $errors->getBag($errorBag) : $errors)
@if ($modalErrors->any())
    <div class="modal-errors" role="alert">
        <strong>Please review the form.</strong>
        <ul>@foreach ($modalErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
