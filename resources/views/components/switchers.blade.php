<div class="switchers">
    @foreach (config('commerce.locales') as $locale)
        <form method="POST" action="{{ route('locale.switch', $locale) }}">
            @csrf
            <button type="submit" @class(['sw', 'sw-active' => app()->getLocale() === $locale])>
                {{ $locale === 'en' ? 'EN' : '中文' }}
            </button>
        </form>
    @endforeach

    <form method="POST" id="currency-form" action="" onsubmit="this.action='{{ url('/currency') }}/' + this.code.value">
        @csrf
        <select name="code" aria-label="{{ __('Currency') }}" onchange="this.form.requestSubmit()">
            @foreach (array_keys(config('commerce.currencies')) as $code)
                <option value="{{ $code }}" @selected(\App\Domain\Pricing\Services\CurrentCurrency::code() === $code)>{{ $code }}</option>
            @endforeach
        </select>
    </form>
</div>
