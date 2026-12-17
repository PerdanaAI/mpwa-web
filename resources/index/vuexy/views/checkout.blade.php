<x-index-layout>
    <section class="lp-page">
        <div class="lp-container">
            <a href="{{ url('/') }}#pricing" class="lp-back"><i class="icon-base ti tabler-arrow-left scaleX-n1-rtl"></i>{{ __index('CHANGE_PLAN') }}</a>
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible" role="alert">
                    <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li class="text-break">{{ $error }}</li>@endforeach</ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <form action="{{ route('payments.process', ['planId' => $plan->id]) }}" method="POST" class="lp-checkout">
                @csrf
                <div class="lp-panel">
                    <h4>{{ __index('CHECKOUT') }}</h4>
                    <p class="text-body-secondary mb-0">{!! __index('ALL_PLANS_INCLUDE') !!}</p>
                    @php $enabled = collect($gateways)->filter(fn ($gateway) => ($gateway['status'] ?? '') == 'enable'); @endphp
                    @if ($enabled->isEmpty())
                        <div class="lp-empty mt-4"><i class="icon-base ti tabler-credit-card"></i>{{ __('No payment method is available right now.') }}</div>
                    @else
                        <div class="lp-gateways">
                            @foreach ($enabled as $key => $gateway)
                                @php
                                    $label = $key == 'custom' ? ($gateway['title'] ?? $key) : $key;
                                    $logo = public_path('index/' . env('THEME_INDEX') . '/img/icons/payments/' . $key . '.png');
                                @endphp
                                <label class="lp-gateway" for="gateway-{{ $key }}">
                                    <input type="radio" name="payment_gateway" value="{{ $key }}" id="gateway-{{ $key }}" {{ $loop->first ? 'checked' : '' }}>
                                    <span class="lp-gateway-card">
                                        <span class="lp-gateway-logo">
                                            @if (file_exists($logo))
                                                <img src="{{ asset_index('img/icons/payments/' . $key . '.png') }}" alt="{{ $label }}">
                                            @else
                                                <b>{{ strtoupper(mb_substr($label, 0, 1)) }}</b>
                                            @endif
                                        </span>
                                        <span class="lp-gateway-name">{{ ucfirst($label) }}</span>
                                        <span class="lp-gateway-check"><i class="icon-base ti tabler-check"></i></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="lp-panel lp-summary">
                    <h4>{{ __index('ORDER_SUMMARY') }}</h4>
                    <p class="text-body-secondary mb-0">{!! __index('IT_CAN_HELP') !!}</p>
                    <div class="lp-plan-box">
                        <span class="text-body-secondary">{{ $plan->title }}</span>
                        <h2>{{ $plan->symbol }} {{ number_format($plan->price) }}</h2>
                        <small class="text-body-secondary">{{ $plan->days }} {{ __index('DAYS') }}</small>
                    </div>
                    <div class="lp-line"><span>{{ __index('SUBTOTAL') }}</span><strong>{{ $plan->symbol }} {{ number_format($plan->price) }}</strong></div>
                    <div class="lp-line"><span>{{ __index('TAX') }}</span><strong>{{ $plan->symbol }} 0.00</strong></div>
                    <div class="lp-line is-total"><span>{{ __index('TOTAL') }}</span><strong>{{ $plan->symbol }} {{ number_format($plan->price) }}</strong></div>
                    <button class="btn btn-primary w-100 mt-4 py-2" @disabled($enabled->isEmpty())>
                        {{ __('Proceed to Payment') }}<i class="icon-base ti tabler-arrow-right ms-2 scaleX-n1-rtl"></i>
                    </button>
                    <div class="lp-secure"><i class="icon-base ti tabler-shield-lock"></i>{{ __('Secure payment') }}</div>
                    <p class="text-body-secondary small mt-3 mb-0">{{ __index('BY_CONTINUING') }}</p>
                </aside>
            </form>
        </div>
    </section>
</x-index-layout>
