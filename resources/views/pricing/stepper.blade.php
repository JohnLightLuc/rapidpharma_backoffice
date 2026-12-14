{{-- Champ numérique avec boutons − et +. $name, $value, $min, $max, $step, $unit --}}
<span class="stepper" data-stepper>
    <span class="stepper-box">
        <button type="button" data-step="-1" aria-label="Diminuer" @disabled(! $canWrite)>−</button>
        <input type="number" name="{{ $name }}" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" required inputmode="numeric" @disabled(! $canWrite)>
        <button type="button" data-step="1" aria-label="Augmenter" @disabled(! $canWrite)>+</button>
    </span>
    <span class="unit">{{ $unit }}</span>
</span>
