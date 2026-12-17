<style>
@keyframes mpwa-spin { to { transform: rotate(360deg); } }
.spin { animation: mpwa-spin 1s linear infinite; }
.cn-seg { display: inline-flex; padding: .3rem; gap: .25rem; border: 1px solid var(--bs-border-color); border-radius: .75rem; background: rgba(var(--bs-body-color-rgb), .03); }
.cn-seg a { display: inline-flex; align-items: center; gap: .5rem; padding: .5rem 1rem; border-radius: .55rem; color: var(--bs-body-color); font-weight: 500; text-decoration: none; }
.cn-seg a:hover { background: rgba(var(--bs-body-color-rgb), .06); }
.cn-seg a.active { background: var(--bs-primary); color: var(--bs-primary-contrast, #fff); }
.cn-stage { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 26rem; padding: 2rem 1.5rem; text-align: center; }
.cn-frame { display: grid; place-items: center; width: 19rem; height: 19rem; max-width: 100%; padding: 1rem; border: 1px solid var(--bs-border-color); border-radius: 1.25rem; background: #fff; }
.cn-frame img { width: 100%; height: 100%; display: block; }
.cn-frame .ti { font-size: 3rem; color: #6b7280; }
.cn-code { display: flex; align-items: center; justify-content: center; gap: 1rem; flex-wrap: wrap; }
.cn-code-group { display: flex; gap: .5rem; }
.cn-code-char { display: grid; place-items: center; width: 3.1rem; height: 4rem; border: 1px solid var(--bs-border-color); border-radius: .75rem; background: rgba(var(--bs-body-color-rgb), .04); font-family: var(--bs-font-monospace); font-size: 1.9rem; font-weight: 700; color: var(--bs-heading-color); }
.cn-code-dash { width: .9rem; height: 3px; border-radius: 2px; background: var(--bs-border-color); }
.cn-state { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1.5rem; padding: .5rem 1rem; border-radius: 2rem; font-size: .9rem; font-weight: 500; background: rgba(var(--bs-body-color-rgb), .06); color: var(--bs-body-color); }
.cn-state.is-warning { background: rgba(var(--bs-warning-rgb), .16); color: var(--bs-warning); }
.cn-state.is-success { background: rgba(var(--bs-success-rgb), .16); color: var(--bs-success); }
.cn-state.is-danger { background: rgba(var(--bs-danger-rgb), .16); color: var(--bs-danger); }
.cn-state.is-info { background: rgba(var(--bs-info-rgb), .16); color: var(--bs-info); }
.cn-hint { margin-top: .75rem; color: var(--bs-secondary-color); font-size: .85rem; }
.cn-steps { list-style: none; margin: 0; padding: 0; counter-reset: step; }
.cn-steps li { position: relative; display: flex; gap: .9rem; padding: .85rem 0; counter-increment: step; }
.cn-steps li + li { border-top: 1px dashed var(--bs-border-color); }
.cn-steps li::before { content: counter(step); flex: 0 0 1.9rem; height: 1.9rem; display: grid; place-items: center; border-radius: 50%; background: rgba(var(--bs-primary-rgb), .12); color: var(--bs-primary); font-weight: 700; font-size: .85rem; }
.cn-steps strong { color: var(--bs-heading-color); }
.cn-logs summary { cursor: pointer; color: var(--bs-secondary-color); font-size: .85rem; font-weight: 600; list-style: none; }
.cn-logs summary::-webkit-details-marker { display: none; }
.cn-logs pre { max-height: 9rem; overflow: auto; margin: .75rem 0 0; padding: .85rem 1rem; border-radius: .6rem; background: #14141a; color: #d6d6de; font-size: .78rem; line-height: 1.7; white-space: pre-wrap; }
.cn-account { display: flex; align-items: center; gap: 1rem; }
.cn-account img { width: 3.5rem; height: 3.5rem; object-fit: cover; }
</style>

@php($isCode = $mode === 'code')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('devices') }}" class="btn btn-icon btn-label-secondary rounded-pill" aria-label="{{ __('Back') }}"><i class="ti tabler-arrow-left"></i></a>
        <div>
            <h4 class="mb-1">{{ __('Link device') }}</h4>
            <div class="d-flex align-items-center gap-2 text-body-secondary">
                <i class="ti tabler-brand-whatsapp"></i><span dir="ltr">+{{ $number->body }}</span>
            </div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div id="status-badge-container">
            @if ($number->status != 'Connected')
                <span class="badge bg-label-danger fs-6 px-3 py-2"><i class="ti tabler-plug-x me-1"></i>{{ __('Disconnected') }}</span>
            @else
                <span class="badge bg-label-success fs-6 px-3 py-2"><i class="ti tabler-plug-connected me-1"></i>{{ __('Connected') }}</span>
            @endif
        </div>
        <div id="logout-button-container"></div>
    </div>
</div>

<div class="cn-seg mb-4">
    <a href="{{ route('scan', $number->body) }}" class="{{ $isCode ? '' : 'active' }}"><i class="ti tabler-qrcode"></i>{{ __('QR Code') }}</a>
    <a href="{{ route('connect-via-code', $number->body) }}" class="{{ $isCode ? 'active' : '' }}"><i class="ti tabler-key"></i>{{ __('Pairing Code') }}</a>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-body cn-stage">
                @if (Auth::user()->is_expired_subscription)
                    <i class="ti tabler-ban text-danger mb-3" style="font-size:4rem"></i>
                    <span class="badge bg-danger fs-6 px-3 py-2">{{ __('Your subscription is expired. Please renew your subscription.') }}</span>
                @else
                    <div id="{{ $isCode ? 'pairing-code-container' : 'qr-code-container' }}">
                        <div class="cn-frame"><i class="ti tabler-loader-2 spin"></i></div>
                    </div>
                    <div id="connection-status">
                        <span class="cn-state"><i class="ti tabler-loader-2 spin"></i>{{ __('Witing For node server..') }}</span>
                    </div>
                    <div class="cn-hint"><i class="ti tabler-shield-lock me-1"></i>{{ __('Dont leave your phone before connencted') }}</div>
                @endif
            </div>
            <div class="card-footer border-top">
                <details class="cn-logs">
                    <summary><i class="ti tabler-chevron-down me-1"></i>{{ __('Logs') }}</summary>
                    <pre id="log-output">{{ __('Waiting for logs...') }}</pre>
                </details>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header border-bottom"><h6 class="mb-0">{{ __('How to link') }}</h6></div>
            <div class="card-body">
                <ol class="cn-steps">
                    <li><span>{{ __('Open WhatsApp on your phone.') }}</span></li>
                    <li><span>{!! __('Tap Menu or Settings, then :item.', ['item' => '<strong>' . e(__('Linked devices')) . '</strong>']) !!}</span></li>
                    <li><span>{!! __('Tap :item.', ['item' => '<strong>' . e(__('Link a device')) . '</strong>']) !!}</span></li>
                    @if ($isCode)
                        <li><span>{!! __('Choose :item and enter the code shown here.', ['item' => '<strong>' . e(__('Link with phone number instead')) . '</strong>']) !!}</span></li>
                    @else
                        <li><span>{{ __('Point your phone at this screen to scan the QR code.') }}</span></li>
                    @endif
                </ol>
            </div>
        </div>
        <div class="card">
            <div class="card-header border-bottom"><h6 class="mb-0">{{ __('Whatsapp Info') }}</h6></div>
            <div class="card-body">
                <div class="cn-account">
                    <span class="avatar avatar-xl"><img src="{{ asset('img/avatars/empty.png') }}" alt="Avatar" class="rounded-circle" id="profile-picture"></span>
                    <div class="min-w-0">
                        <div class="fw-semibold text-heading" id="info-name">N/A</div>
                        <div class="text-body-secondary" dir="ltr" id="info-number">N/A</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
