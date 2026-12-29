<div>
    <label class="field-label" for="{{ $section }}-{{ $field }}">{{ $label }}</label>
    <input id="{{ $section }}-{{ $field }}" class="input" type="{{ $type }}" x-model="account.{{ $field }}" autocomplete="{{ $autocomplete }}" @input="account.errors.{{ $field }} = ''" :aria-invalid="!!account.errors.{{ $field }}">
    <p class="field-error" :hidden="!account.errors.{{ $field }}" x-text="account.errors.{{ $field }}"></p>
</div>
