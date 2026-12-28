@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'placeholder' => null,
    'icon' => null,
])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="required-mark">*</span>
        @endif
    </label>
    @if ($icon)
        <div class="input-icon"><x-icon :name="$icon" />
    @endif
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $name }}"
        value="{{ old($name, $value) }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
        @if ($required) required @endif
    >
    @if ($icon)
        </div>
    @endif
    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
    @error($name)
        <div @class(['invalid-feedback', 'd-block' => $icon])>{{ $message }}</div>
    @enderror
</div>
