<x-index-layout>
    <section class="lp-hero" id="home">
        <div class="lp-container">
            <span class="lp-pill"><i class="icon-base ti tabler-brand-whatsapp"></i>{{ __index('USEFUL_FEATURES') }}</span>
            <h1 class="lp-title">{{ __index('BOOST_MPWA') }}</h1>
            <p class="lp-lead">{{ __index('BOOST_MPWA_MSG') }}</p>
            <div class="lp-cta">
                <a href="#pricing" class="btn btn-primary btn-lg">{{ __index('CHOOSE_PLAN') }}<i class="icon-base ti tabler-arrow-right ms-2 scaleX-n1-rtl"></i></a>
                <a href="#features" class="btn btn-label-secondary btn-lg">{{ __index('FEATURES') }}</a>
            </div>
            <div class="lp-chips">
                <span><i class="icon-base ti tabler-check"></i>{{ __index('API_READY') }}</span>
                <span><i class="icon-base ti tabler-check"></i>{{ __index('AUTO_REPLY') }}</span>
                <span><i class="icon-base ti tabler-check"></i>{{ __index('AI_REPLY') }}</span>
                <span><i class="icon-base ti tabler-check"></i>{{ __index('ACTIONS_BUTTONS') }}</span>
            </div>

            <div class="lp-shot" aria-hidden="true">
                <div class="lp-shot-bar"><i></i><i></i><i></i><span>{{ parse_url(url('/'), PHP_URL_HOST) }}</span></div>
                <div class="lp-shot-body">
                    <div class="lp-shot-side"><b></b><span></span><span></span><span></span><span></span><span></span></div>
                    <div class="lp-shot-main">
                        <div class="lp-kpis">
                            <div class="lp-kpi"><small>{{ __('Messages') }}</small><strong>12,480</strong></div>
                            <div class="lp-kpi"><small>{{ __('Devices') }}</small><strong>8</strong></div>
                            <div class="lp-kpi"><small>{{ __('Campaigns') }}</small><strong>34</strong></div>
                            <div class="lp-kpi"><small>{{ __('Delivered') }}</small><strong>99.2%</strong></div>
                        </div>
                        <div class="lp-chart"><i style="height:38%"></i><i style="height:62%"></i><i style="height:48%"></i><i style="height:80%"></i><i style="height:56%"></i><i style="height:92%"></i><i style="height:70%"></i><i style="height:84%"></i><i style="height:60%"></i><i style="height:96%"></i><i style="height:74%"></i><i style="height:88%"></i></div>
                        <div class="lp-rows"><span></span><span></span><span></span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="lp-section">
        <div class="lp-container">
            <div class="lp-head">
                <span class="lp-eyebrow">{{ __index('USEFUL_FEATURES') }}</span>
                <h2 class="lp-h2">{{ __index('EVERYTHING_YOU_NEED') }} {{ __index('TO_LAUNCH_YOUR_WHATSAPP_GATEWAY') }}</h2>
                <p class="lp-sub">{{ __index('MPWA_IS_NOT_JUST') }}</p>
            </div>
            <div class="lp-grid">
                @foreach ([
                    ['robot', 'AI_REPLY', 'AI_REPLY_MSG'],
                    ['template', 'TEMPLATE_MESSAGING', 'TEMPLATE_MESSAGING_MSG'],
                    ['message-2', 'AUTO_REPLY', 'AUTO_REPLY_MSG'],
                    ['api-app', 'API_READY', 'CONNECT_INSTANTLY'],
                    ['click', 'ACTIONS_BUTTONS', 'ACTIONS_BUTTONS_MSG'],
                    ['file-text', 'WELL_DOCUMENTED', 'COMPREHENSIVE_DEVELOPER_FRIENDLY'],
                ] as [$icon, $title, $text])
                    <article class="lp-feature">
                        <span class="lp-feature-icon"><i class="icon-base ti tabler-{{ $icon }}"></i></span>
                        <h5>{{ __index($title) }}</h5>
                        <p>{{ __index($text) }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lp-section is-alt">
        <div class="lp-container">
            <div class="lp-head">
                <span class="lp-eyebrow">{{ __('How it works') }}</span>
                <h2 class="lp-h2">{{ __('Up and running in minutes') }}</h2>
            </div>
            <div class="lp-steps">
                <div class="lp-step"><h5>{{ __('Connect your number') }}</h5><p>{{ __('Link a WhatsApp account with a QR code or a pairing code. No extra apps required.') }}</p></div>
                <div class="lp-step"><h5>{{ __('Compose your message') }}</h5><p>{{ __('Text, media, buttons, lists, polls and more, with variables to personalise every message.') }}</p></div>
                <div class="lp-step"><h5>{{ __('Send and automate') }}</h5><p>{{ __('Launch campaigns, set auto replies or call the API from your own application.') }}</p></div>
            </div>
        </div>
    </section>

    <section id="pricing" class="lp-section">
        <div class="lp-container">
            <div class="lp-head">
                <span class="lp-eyebrow">{{ __index('CHOOSE_PLAN') }}</span>
                <h2 class="lp-h2">{{ __index('GATEWAY_PRICING') }} {{ __index('DESIGNED_FOR_YOU') }}</h2>
                <p class="lp-sub">{{ __index('CHOOSE_PLAN_MSG') }}</p>
            </div>
            @if (count($plans ?? []))
                <div class="lp-plans">
                    @foreach ($plans as $plan)
                        <div class="lp-plan {{ $plan->is_recommended == 1 ? 'is-featured' : '' }}">
                            @if ($plan->is_recommended == 1)<span class="lp-plan-tag">{{ __('Recommended') }}</span>@endif
                            <h4>{{ $plan->title }}</h4>
                            <div class="lp-price"><sup>{{ $plan->symbol }}</sup>{{ number_format($plan->price) }}</div>
                            <div class="lp-plan-days">{{ $plan->days }} {{ __index('DAYS') }}</div>
                            <ul>
                                @foreach ($plan->data ?? [] as $key => $data)
                                    <li class="{{ $data == false ? 'is-off' : '' }}">
                                        <i class="icon-base ti {{ $data == false ? 'tabler-x' : 'tabler-check' }}"></i>
                                        <span>{{ __index(strtoupper($key)) }}@if ($key == 'messages_limit' || $key == 'device_limit') ({{ number_format($data) }})@endif</span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="d-grid gap-2">
                                <a href="{{ route('payments.checkout', $plan->id) }}" class="btn btn-primary">{{ __index('BUY_NOW') }}</a>
                                @if ($plan->is_trial == 1)
                                    <a href="{{ route('payments.trial', $plan->id) }}" class="btn btn-label-secondary">{{ __index('TRIAL_DAYS', ['trial_days' => $plan->trial_days]) }}</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="lp-empty"><i class="icon-base ti tabler-package"></i>{{ __('Plans will be available here soon.') }}</div>
            @endif
        </div>
    </section>

    <section class="lp-section pt-0">
        <div class="lp-band">
            <div class="lp-band-inner">
                <h3>{{ __index('GET_STARTED') }}</h3>
                <p>{{ __index('START_YOUR_PLANS') }}</p>
                <a href="#pricing" class="btn btn-lg">{{ __index('BUY_NOW') }}</a>
            </div>
        </div>
    </section>

    <section id="contact" class="lp-section is-alt">
        <div class="lp-container">
            <div class="lp-head">
                <span class="lp-eyebrow">{{ __index('CONTACT_US') }}</span>
                <h2 class="lp-h2">{{ __index('SEND_A_MESSAGE') }}</h2>
                <p class="lp-sub">{{ __index('CONTACT_US_MSG') }}</p>
            </div>
            <div class="lp-contact">
                <div class="lp-info">
                    <div class="lp-info-item"><span class="lp-feature-icon"><i class="icon-base ti tabler-mail"></i></span><div><small>{{ __index('EMAIL') }}</small><a href="mailto:{{ __index('FOOTER_EMAIL') }}">{{ __index('FOOTER_EMAIL') }}</a></div></div>
                    <div class="lp-info-item"><span class="lp-feature-icon"><i class="icon-base ti tabler-phone-call"></i></span><div><small>{{ __index('PHONE') }}</small><a href="tel:{{ __index('FOOTER_PHONE') }}" dir="ltr">{{ __index('FOOTER_PHONE') }}</a></div></div>
                    <div class="lp-info-item"><span class="lp-feature-icon"><i class="icon-base ti tabler-clock"></i></span><div><small>{{ __index('HOURS') }}</small><strong>{{ __index('FOOTER_CLOCK') }}</strong></div></div>
                    <div class="lp-info-item"><span class="lp-feature-icon"><i class="icon-base ti tabler-map-pin"></i></span><div><small>{{ __index('ADDRESS') }}</small><strong>{{ __index('FOOTER_MAP') }}</strong></div></div>
                </div>
                <form class="lp-form" id="contactForm" data-mail="{{ __index('FOOTER_EMAIL') }}" novalidate>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="contact-form-fullname">{{ __index('NAME') }}</label>
                            <input name="name" id="contact-form-fullname" type="text" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contact-form-email">{{ __index('EMAIL') }}</label>
                            <input name="email" id="contact-form-email" type="email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="contact-form-message">{{ __index('MESSAGE') }}</label>
                            <textarea name="comments" id="contact-form-message" rows="6" class="form-control" required></textarea>
                        </div>
                        <div class="col-12">
                            <div id="contactError" class="text-danger small mb-2" hidden></div>
                            <button type="submit" class="btn btn-primary"><i class="icon-base ti tabler-send me-2"></i>{{ __index('SEND_MESSAGE') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <script>
        document.getElementById('contactForm').addEventListener('submit', function (event) {
            event.preventDefault();
            var form = event.target;
            var error = document.getElementById('contactError');
            var name = form.name.value.trim(), email = form.email.value.trim(), message = form.comments.value.trim();
            if (!name || !/^\S+@\S+\.\S+$/.test(email) || !message) {
                error.textContent = @json(__('Please fill in all fields with a valid email address.'));
                error.hidden = false;
                return;
            }
            error.hidden = true;
            var body = message + '\n\n' + name + ' <' + email + '>';
            window.location.href = 'mailto:' + form.dataset.mail + '?subject=' + encodeURIComponent(name) + '&body=' + encodeURIComponent(body);
        });
    </script>
</x-index-layout>
