@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'id' => null, 'help' => null])
@php
    $fieldId = $id ?? $name;
    $fieldErrors = $errors->getBag($bag);
@endphp
<div class="mb-3">
    <label for="{{ $fieldId }}" class="form-label">{{ $label }}</label>
    @if ($type === 'password')<div class="input-group">@endif
    <input
        type="{{ $type }}" id="{{ $fieldId }}" name="{{ $name }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $fieldErrors->has($name)]) }}
        @if ($fieldErrors->has($name)) aria-invalid="true" @endif
        @if ($help || $fieldErrors->has($name)) aria-describedby="{{ $fieldId }}-help" @endif
    >
    @if ($type === 'password')
        <button class="btn btn-outline-secondary" type="button" data-password-target="{{ $fieldId }}" aria-controls="{{ $fieldId }}" aria-pressed="false" aria-label="Show {{ strtolower($label) }}">Show</button>
        </div>
    @endif
    <div id="{{ $fieldId }}-help">
        @if ($help)<div class="form-text">{{ $help }}</div>@endif
        @foreach ($fieldErrors->get($name) as $message)<div class="text-danger small mt-1">{{ $message }}</div>@endforeach
    </div>
</div>
