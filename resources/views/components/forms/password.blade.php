@props(['name', 'id' => null, 'invalid' => false, 'disabled' => false])

<div data-sipanda-password class="relative">
    <x-forms.input :name="$name" :id="$id" type="password"
        :invalid="$invalid" :disabled="$disabled"
        {{ $attributes->except('value')->class('pr-12')->merge(['autocomplete' => 'current-password']) }} />
    <button type="button" data-sipanda-password-toggle
        aria-label="Tampilkan kata sandi" @disabled($disabled)
        class="absolute right-1 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-control text-text-secondary hover:bg-sidebar">
        <span data-sipanda-password-show><x-ui.icon name="eye" /></span>
        <span data-sipanda-password-hide hidden><x-ui.icon name="eye-off" /></span>
    </button>
</div>
