@props([
    'name',
    'label',
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
])

<div class="form-group">

    <label for="{{ $name }}">
        {{ $label }}
    </label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->class([
            'is-invalid' => $errors->has($name)
        ]) }}
    >

    @error($name)
        <p class="form-error">
            {{ $message }}
        </p>
    @enderror

</div>
