@props(['bag' => 'default'])
@if ($errors->getBag($bag)->any())
    <div class="alert alert-danger" role="alert">
        <p class="mb-1 fw-semibold">Please check the following:</p>
        <ul class="mb-0">@foreach ($errors->getBag($bag)->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
