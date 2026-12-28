@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'rows' => 3,
    'placeholder' => null,
    'hint' => null,
])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="required-mark">*</span>
        @endif
    </label>
    <textarea
        name="{{ $name }}"
        id="{{ $name }}"
        rows="{{ $rows }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
        @if ($required) required @endif
    >{{ old($name, $value) }}</textarea>
    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
