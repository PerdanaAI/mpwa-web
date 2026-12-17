<x-layout-dashboard title="{{__('Settings Server')}}">
    @if (session()->has('alert'))
        <x-alert>
            @slot('type', session('alert')['type'])
            @slot('msg', session('alert')['msg'])
        </x-alert>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $serverType = env('TYPE_SERVER');
        $registrationOpen = filter_var(env('REGISTERATION', true), FILTER_VALIDATE_BOOLEAN);
        $sslReady = file_exists(base_path('cert.pem')) && file_exists(base_path('key.pem'));
    @endphp

    <style>
        .st-nav .nav-link { display: flex; align-items: center; gap: .85rem; width: 100%; padding: .75rem .9rem; border-radius: .7rem; text-align: start; color: var(--bs-body-color); }
        .st-nav .nav-link > i { font-size: 1.35rem; color: var(--bs-secondary-color); }
        .st-nav .nav-link.active > i { color: var(--bs-primary); }
        .st-nav .nav-link:hover { background: rgba(var(--bs-body-color-rgb), .05); }
        .st-nav .nav-link.active { background: rgba(var(--bs-primary-rgb), .1); color: var(--bs-primary); box-shadow: none; }
        .st-nav-text { white-space: nowrap; display: flex; flex-direction: column; flex: 1; font-weight: 600; line-height: 1.3; }
        .st-nav-text small { text-transform: none; color: var(--bs-secondary-color); font-weight: 500; font-size: .75rem; }
        .st-dot { width: .55rem; height: .55rem; border-radius: 50%; background: var(--bs-border-color); flex: none; }
        .st-dot.is-on { background: var(--bs-success); }
        .env-nav { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1.5rem; }
        .env-nav .nav-link { display: inline-flex; align-items: center; gap: .5rem; padding: .45rem .9rem; border: 1px solid var(--bs-border-color); border-radius: 2rem; color: var(--bs-body-color); font-weight: 500; }
        .env-nav .nav-link .badge { background: rgba(var(--bs-body-color-rgb), .08); color: var(--bs-secondary-color); }
        .env-nav .nav-link.active { border-color: var(--bs-primary); background: rgba(var(--bs-primary-rgb), .1); color: var(--bs-primary); }
        .env-nav .nav-link.active .badge { background: rgba(var(--bs-primary-rgb), .18); color: var(--bs-primary); }
        .env-group { display: none; }
        .env-group.is-active, .env-searching .env-group { display: flex; }
        .env-save { position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: flex-end; gap: .5rem; margin: 1rem -1.5rem -1.5rem; padding: 1rem 1.5rem; border-top: 1px solid var(--bs-border-color); border-radius: 0 0 .75rem .75rem; background: var(--bs-paper-bg, var(--bs-body-bg)); }
        .env-group-title { display: none; }
        .env-searching .env-group-title { display: block; }
    </style>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ __('Settings Server') }}</h4>
            <p class="mb-0 text-body-secondary">{{ __('Manage your Node.js server, registration, SSL and environment variables.') }}</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4 col-xl-3">
            <div class="card">
                <div class="card-body p-3">
                    <div class="nav nav-pills flex-column st-nav" role="tablist">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#set-server" type="button" role="tab">
                            <i class="ti tabler-server"></i><span class="st-nav-text">{{ __('Server Type') }}<small>{{ env('TYPE_SERVER') ? ucfirst(env('TYPE_SERVER')) : '—' }} · {{ $port }}</small></span>
                        </button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#set-registration" type="button" role="tab">
                            <i class="ti tabler-user-plus"></i><span class="st-nav-text">{{ __('User Registration') }}<small>{{ $registrationOpen ? __('Enabled') : __('Disabled') }}</small></span><span class="st-dot {{ $registrationOpen ? 'is-on' : '' }}"></span>
                        </button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#set-ssl" type="button" role="tab">
                            <i class="ti tabler-shield-lock"></i><span class="st-nav-text">SSL<small>{{ $sslReady ? __('Enabled') : __('Disabled') }}</small></span><span class="st-dot {{ $sslReady ? 'is-on' : '' }}"></span>
                        </button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#set-env" type="button" role="tab">
                            <i class="ti tabler-adjustments"></i><span class="st-nav-text">{{ __('Env file Settings') }}<small>.env</small></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-xl-9">
        <div class="card">
        <div class="card-body">
            <div class="tab-content p-0 shadow-none">

                <div class="tab-pane fade show active" id="set-server" role="tabpanel">
                    <form action="{{ route('setServer') }}" method="POST">
                        @csrf
                        <h6 class="mb-1">{{ __('Server Type') }}</h6>
                        <p class="text-body-secondary small mb-3">{{ __('Choose where your Node.js server runs.') }}</p>
                        <div class="row g-3 mb-4">
                            @foreach ([['localhost', 'tabler-plug-connected', __('Localhost')], ['hosting', 'tabler-cloud-upload', __('Hosting Shared')], ['other', 'tabler-server', __('Other')]] as [$value, $iconName, $label])
                                <div class="col-md-4">
                                    <label class="form-check custom-option custom-option-icon {{ $serverType === $value ? 'checked' : '' }}">
                                        <span class="form-check-label custom-option-content">
                                            <span class="custom-option-body">
                                                <i class="icon-base ti {{ $iconName }} icon-xl mb-2"></i>
                                                <span class="custom-option-title d-block">{{ $label }}</span>
                                            </span>
                                            <input name="typeServer" class="form-check-input" type="radio" value="{{ $value }}" {{ $serverType === $value ? 'checked' : '' }} required>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="Port" class="form-label">{{ __('Port Node JS') }}</label>
                                <input type="number" name="portnode" id="Port" class="form-control" value="{{ env('PORT_NODE') }}" required>
                            </div>
                            <div class="col-md-8 formUrlNode {{ $serverType === 'other' ? '' : 'd-none' }}">
                                <label class="form-label">{{ __('URL Node') }}</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="ti tabler-world"></i></span>
                                    <input type="text" name="urlnode" value="{{ env('WA_URL_SERVER') }}" class="form-control" placeholder="https://example.com">
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                            <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Update') }}</button>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="set-registration" role="tabpanel">
                    <form action="{{ route('settings.registration') }}" method="POST">
                        @csrf
                        <div class="d-flex align-items-center justify-content-between gap-3 p-4 border rounded">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-user-plus icon-md"></i></span></span>
                                <div>
                                    <h6 class="mb-0">{{ __('Allow New Registrations') }}</h6>
                                    <small class="text-body-secondary">{{ __('When turned off, the register page is closed for visitors.') }}</small>
                                </div>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="registrationSwitch" name="registration" value="1" {{ $registrationOpen ? 'checked' : '' }}>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                            <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="set-ssl" role="tabpanel">
                    <div class="d-flex align-items-start gap-3 p-4 border rounded mb-4 bg-label-{{ $sslReady ? 'success' : 'secondary' }}">
                        <i class="icon-base ti tabler-shield-lock icon-lg"></i>
                        <div>
                            <h6 class="mb-1">{{ __('Generate SSL For Your NodeJS') }}</h6>
                            <small>{{ $sslReady ? __('A certificate is installed. Node.js serves HTTPS automatically.') : __('Request a free certificate for your domain. Node.js starts serving HTTPS as soon as it is issued.') }}</small>
                        </div>
                    </div>
                    <form action="{{ route('generateSsl') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Domain') }}</label>
                            <input type="text" name="domain" value="{{ $host }}" class="form-control" readonly {{ $host === 'localhost' ? 'disabled' : '' }}>
                            <div class="form-text">{{ __('The certificate is issued for the domain without www. Its DNS record must point to this server and port 80 must be open.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="email" class="form-control" {{ $host === 'localhost' ? 'disabled readonly' : 'required' }}>
                        </div>
                        <div class="col-12 d-flex justify-content-end pt-3 border-top">
                            <button class="btn btn-primary" type="submit" {{ $host === 'localhost' ? 'disabled' : '' }}>
                                <i class="ti tabler-lock me-1"></i>{{ $host === 'localhost' ? __("You Can't Generate SSL For Localhost") : __('Generate SSL Certificate') }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="set-env" role="tabpanel">
                    <div class="input-group input-group-merge mb-4">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="search" class="form-control" id="envFilter" placeholder="{{ __('Search...') }}" autocomplete="off">
                    </div>
                    <form method="POST" action="{{ route('setEnvAll') }}" id="envForm">
            @csrf
                @php
                    $hidden = [
                        'APP_KEY', 'APP_URL', 'PORT_NODE', 'THEME_NAME', 'WA_URL_SERVER', 'LICENSE_KEY',
                        'APP_INSTALLED', 'TYPE_SERVER', 'DB_CONNECTION', 'LOG_DEPRECATIONS_CHANNEL', 'REDIS_PASSWORD',
                        'REDIS_HOST', 'REDIS_PORT', 'MIX_PUSHER_APP_KEY', 'MIX_PUSHER_APP_CLUSTER', 'AUTH', 'PORT',
                        'THEME_INDEX', 'ENABLE_INDEX', 'WEBHOOK', 'MEMCACHED_HOST', 'ORIGIN', 'LOG_CHANNEL',
                    ];
                    $groupOf = function ($key) {
                        return match (true) {
                            str_starts_with($key, 'APP_') || str_starts_with($key, 'LOG_') || str_starts_with($key, 'SESSION_') || in_array($key, ['BROADCAST_DRIVER', 'CACHE_DRIVER', 'FILESYSTEM_DRIVER', 'QUEUE_CONNECTION']) => 'general',
                            str_starts_with($key, 'DB_') => 'database',
                            str_starts_with($key, 'MAIL_') => 'mail',
                            str_starts_with($key, 'CHATGPT') || str_starts_with($key, 'GEMINI') || str_starts_with($key, 'CLAUDE') || str_starts_with($key, 'DALLE') || str_starts_with($key, 'BEXA') => 'ai',
                            str_starts_with($key, 'TRIAL_') => 'trial',
                            default => 'other',
                        };
                    };
                    $groupTitles = ['general' => __('General'), 'mail' => __('Mail'), 'ai' => __('AI Providers'), 'trial' => __('Trial'), 'other' => __('Other')];
                    $order = array_keys($groupTitles);
                    $keys = array_values(array_filter(array_keys($allEnv), fn ($k) => ! in_array($k, $hidden) && ! str_starts_with($k, 'DB_')));
                    usort($keys, fn ($a, $b) => [array_search($groupOf($a), $order), $a] <=> [array_search($groupOf($b), $order), $b]);
                    $counts = array_count_values(array_map($groupOf, $keys));
                    $firstGroup = null;
                    $currentGroup = null;
                @endphp
                <div class="env-nav" id="envNav">
                    @foreach ($groupTitles as $gKey => $gTitle)
                        @if (!empty($counts[$gKey]))
                            @php $firstGroup = $firstGroup ?? $gKey; @endphp
                            <button type="button" class="nav-link {{ $firstGroup === $gKey ? 'active' : '' }}" data-group="{{ $gKey }}">{{ $gTitle }}<span class="badge rounded-pill">{{ $counts[$gKey] }}</span></button>
                        @endif
                    @endforeach
                </div>
                @foreach ($keys as $key)
                    @php $value = $allEnv[$key]; @endphp
                    @if ($groupOf($key) !== $currentGroup)
                        @if ($currentGroup !== null)</div>@endif
                        @php $currentGroup = $groupOf($key); @endphp
                        <div class="row env-group {{ $currentGroup === $firstGroup ? 'is-active' : '' }}" data-group="{{ $currentGroup }}">
                            <div class="col-12 env-heading env-group-title"><h6 class="text-uppercase text-body-secondary small fw-semibold mb-3 mt-2">{{ $groupTitles[$currentGroup] }}</h6></div>
                    @endif
                    @if (true)
                        <div class="col-md-6 mb-4 env-field">
                            <label class="form-label">{{ ucfirst(strtolower(str_replace("_", " ", $key))) }}</label>
                            <input type="{{ str_contains($key, 'PASSWORD') ? 'password' : 'text' }}" autocomplete="{{ str_contains($key, 'PASSWORD') ? 'new-password' : 'off' }}" class="form-control" name="{{ $key }}" value="{{ $value }}" onkeydown="return (event.key!==' '&&event.key!=='Spacebar'&&event.keyCode!==32)" oninput="this.value=this.value.replace(/[\s\u00A0]+/g,'')">
                            <small class="form-text text-muted mt-1">
                                @switch($key)
                                    @case('APP_NAME')
                                        {{__('The name of the application, shown in page titles and notifications.')}}
                                        @break
                                    @case('APP_ENV')
                                        {{__('The environment of the application (e.g., local for development, production for live use).')}}
                                        @break
                                    @case('APP_DEBUG')
                                        {{__('Enables or disables debugging mode.')}}
                                        @break
                                    @case('BUYER_EMAIL')
                                        {{__('The email of the buyer or license holder.')}}
                                        @break
                                    @case('DB_HOST')
                                        {{__('The host address of the database.')}}
                                        @break
                                    @case('DB_PORT')
                                        {{__('The port used to connect to the database.')}}
                                        @break
                                    @case('DB_DATABASE')
                                        {{__('The name of the database.')}}
                                        @break
                                    @case('DB_USERNAME')
                                        {{__('The username for the database connection.')}}
                                        @break
                                    @case('DB_PASSWORD')
                                        {{__('The password for the database connection.')}}
                                        @break
                                    @case('LOG_CHANNEL')
                                        {{__('The channel used for logging.')}}
                                        @break
                                    @case('LOG_LEVEL')
                                        {{__('The level of logs to record (e.g., debug, error).')}}
                                        @break
                                    @case('BROADCAST_DRIVER')
                                        {{__('The driver used for broadcasting events.')}}
                                        @break
                                    @case('CACHE_DRIVER')
                                        {{__('The driver used for caching.')}}
                                        @break
                                    @case('FILESYSTEM_DRIVER')
                                        {{__('The driver used for the file system (e.g., local, s3).')}}
                                        @break
                                    @case('QUEUE_CONNECTION')
                                        {{__('The connection used for job queues.')}}
                                        @break
                                    @case('SESSION_DRIVER')
                                        {{__('The driver used for session management.')}}
                                        @break
                                    @case('SESSION_LIFETIME')
                                        {{__('The lifetime of a session, in minutes.')}}
                                        @break
                                    @case('CHATGPT_URL')
                                        {{__('The URL for the ChatGPT API.')}}
                                        @break
                                    @case('CHATGPT_MODEL')
                                        {{__('The model used in ChatGPT (e.g., gpt-3.5-turbo).')}}
                                        @break
                                    @case('GEMINI_URL')
                                        {{__('The URL for the Gemini API.')}}
                                        @break
                                    @case('CLAUDE_URL')
                                        {{__('The URL for the Claude API.')}}
                                        @break
                                    @case('CLAUDE_MODEL')
                                        {{__('The model used in Claude.')}}
                                        @break
                                    @case('DALLE_URL')
                                        {{__('The URL for the DALLE API.')}}
                                        @break
                                    @case('DALLE_SIZE')
                                        {{__('The image size for DALLE API.')}}
                                        @break
                                    @case('MAIL_MAILER')
                                        {{__('The driver used for sending emails (e.g., smtp).')}}
                                        @break
                                    @case('MAIL_HOST')
                                        {{__('The host address for the email service.')}}
                                        @break
                                    @case('MAIL_PORT')
                                        {{__('The port used for the email service.')}}
                                        @break
                                    @case('MAIL_USERNAME')
                                        {{__('The username for the email service.')}}
                                        @break
                                    @case('MAIL_PASSWORD')
                                        {{__('The password for the email service.')}}
                                        @break
                                    @case('MAIL_ENCRYPTION')
                                        {{__('The encryption type used for emails (e.g., tls).')}}
                                        @break
                                    @case('MAIL_FROM_ADDRESS')
                                        {{__('The default sender email address.')}}
                                        @break
                                    @case('MAIL_FROM_NAME')
                                        {{__('The default sender name.')}}
                                        @break
									@case('TRIAL_DEVICES_LIMIT')
                                        {{__('Number of devices limit in the trial.')}}
                                        @break
									@case('TRIAL_MESSAGE_LIMIT')
                                        {{__('Number of messages limit in the trial.')}}
                                        @break
									@case('GEMINI_MODEL')
                                        {{__('The model used in Gemini.')}}
                                        @break
                                    @default
                                        {{__('No description available for this key.')}}
                                @endswitch
                            </small>
                        </div>
                    @endif
                @endforeach
                @if ($currentGroup !== null)</div>@endif
            <div class="env-save">
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-device-floppy me-1"></i> {{__('Save')}}
                </button>
            </div>
        </form>
                </div>

            </div>
        </div>
        </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll('input[name="typeServer"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    document.querySelectorAll('.custom-option').forEach(function (option) {
                        option.classList.toggle('checked', option.querySelector('input').checked);
                    });
                    document.querySelector('.formUrlNode').classList.toggle('d-none', radio.value !== 'other');
                });
            });
            document.querySelectorAll('#envNav .nav-link').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.querySelectorAll('#envNav .nav-link').forEach(function (b) { b.classList.toggle('active', b === button); });
                    document.querySelectorAll('.env-group').forEach(function (g) { g.classList.toggle('is-active', g.dataset.group === button.dataset.group); });
                });
            });
            const filter = document.getElementById('envFilter');
            filter.addEventListener('input', function () {
                const term = filter.value.trim().toLowerCase();
                document.querySelectorAll('.env-field').forEach(function (field) {
                    field.classList.toggle('d-none', term !== '' && !field.textContent.toLowerCase().includes(term) && !field.querySelector('input').name.toLowerCase().includes(term));
                });
                document.getElementById('envForm').classList.toggle('env-searching', term !== '');
                document.getElementById('envNav').classList.toggle('d-none', term !== '');
            });
        });
    </script>
</x-layout-dashboard>
