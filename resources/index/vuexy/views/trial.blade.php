<x-index-layout>
    <section class="lp-page">
        <div class="lp-container">
            <a href="{{ url('/') }}#pricing" class="lp-back"><i class="icon-base ti tabler-arrow-left scaleX-n1-rtl"></i>{{ __index('CHANGE_PLAN') }}</a>
            <div class="lp-panel lp-trial">
                @if ($errors->any())
                    <div class="alert alert-danger text-start" role="alert">
                        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li class="text-break">{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <span class="lp-feature-icon mx-auto"><i class="icon-base ti tabler-rocket"></i></span>
                <h4>{{ $plan->title }}</h4>
                <p class="text-body-secondary mb-0">{{ __index('TRIAL_DAYS', ['trial_days' => $plan->trial_days]) }}</p>
                <ul>
                    <li><span>{{ __index('MESSAGES_LIMIT') }}</span><strong>{{ number_format((int) env('TRIAL_MESSAGE_LIMIT')) }}</strong></li>
                    <li><span>{{ __index('DEVICE_LIMIT') }}</span><strong>{{ env('TRIAL_DEVICES_LIMIT') }}</strong></li>
                </ul>
                <form action="{{ route('payments.trial.process', ['planId' => $plan->id]) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Proceed') }}<i class="icon-base ti tabler-arrow-right ms-2 scaleX-n1-rtl"></i></button>
                </form>
            </div>
        </div>
    </section>
</x-index-layout>
