@php($modalErrors = isset($errorBag) ? $errors->getBag($errorBag) : $errors)
@if ($modalErrors->any())
    <x-alert variant="destructive" title="Please review the form." role="alert" class="modal-errors">
        <ul>@foreach ($modalErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </x-alert>
@endif
