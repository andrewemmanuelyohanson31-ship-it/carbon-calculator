@props(['name', 'label', 'type' => 'text', 'autocomplete' => null])

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" class="text-input"
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @if ($type !== 'password') value="{{ old($name) }}" @endif
           required @error($name) aria-invalid="true" @enderror>
    @error($name) <p class="error">{{ $message }}</p> @enderror
</div>
