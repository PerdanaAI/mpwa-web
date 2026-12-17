<x-layout-auth>
@slot('title', __('Installation'))

<style>
    .inst { display: grid; grid-template-columns: 24rem 1fr; min-height: 100vh; background: var(--bs-body-bg); }
    .inst-side { position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; padding: 2.5rem 2.25rem; background: #14151f; color: #e6e6ec; overflow: hidden; }
    .inst-side::before { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255, 255, 255, .07) 1px, transparent 1px); background-size: 22px 22px; -webkit-mask-image: linear-gradient(#000, transparent 75%); mask-image: linear-gradient(#000, transparent 75%); }
    .inst-side > * { position: relative; }
    .inst-logo { width: 8.5rem; margin-bottom: 3rem; }
    .inst-logo svg { width: 100%; height: auto; }
    .inst-side h2 { font-size: 1.7rem; color: #fff; font-weight: 800; letter-spacing: -.02em; margin-bottom: .6rem; }
    .inst-side p { color: rgba(230, 230, 236, .65); line-height: 1.7; }
    .inst-steps { list-style: none; margin: 2.5rem 0 0; padding: 0; display: grid; gap: .35rem; }
    .inst-steps li { display: flex; align-items: center; gap: .9rem; padding: .7rem .85rem; border-radius: .75rem; color: rgba(230, 230, 236, .55); font-weight: 500; transition: background-color .2s, color .2s; }
    .inst-steps .dot { display: grid; place-items: center; flex: none; width: 2rem; height: 2rem; border-radius: 50%; border: 1.5px solid rgba(230, 230, 236, .3); font-size: .85rem; font-weight: 700; }
    .inst-steps li.is-active { background: rgba(255, 255, 255, .08); color: #fff; }
    .inst-steps li.is-active .dot { border-color: #fff; background: #fff; color: #14151f; }
    .inst-steps li.is-done { color: rgba(230, 230, 236, .85); }
    .inst-steps li.is-done .dot { border-color: #28c76f; background: #28c76f; color: #fff; }
    .inst-version { margin-top: auto; padding-top: 2rem; font-size: .8rem; color: rgba(230, 230, 236, .45); }

    .inst-main { display: flex; align-items: center; justify-content: center; padding: 2.5rem 1.5rem; }
    .inst-panel { width: 100%; max-width: 40rem; }
    .inst-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; color: var(--bs-secondary-color); font-size: .85rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; }
    .inst-bar { height: 4px; border-radius: 4px; background: var(--bs-border-color); overflow: hidden; margin-bottom: 2.25rem; }
    .inst-bar span { display: block; height: 100%; width: 20%; border-radius: 4px; background: var(--bs-heading-color); transition: width .35s ease; }
    .inst-step { display: none; }
    .inst-step.is-active { display: block; animation: instIn .3s ease; }
    @keyframes instIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    .inst-step h3 { font-weight: 800; letter-spacing: -.02em; margin-bottom: .4rem; }
    .inst-step > .lead { color: var(--bs-secondary-color); margin-bottom: 1.75rem; }
    .inst-check { display: grid; grid-template-columns: repeat(2, 1fr); gap: .6rem; }
    .inst-check div { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem .9rem; border: 1px solid var(--bs-border-color); border-radius: .7rem; font-weight: 500; }
    .inst-check .ok i { color: #28c76f; }
    .inst-check .bad { border-color: rgba(var(--bs-danger-rgb), .5); background: rgba(var(--bs-danger-rgb), .06); }
    .inst-check .bad i { color: var(--bs-danger); }
    .inst-label { margin: 1.5rem 0 .6rem; color: var(--bs-secondary-color); font-size: .72rem; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
    .inst .form-label { font-weight: 600; }
    .inst .form-control, .inst .form-select { padding-block: .65rem; }
    .inst-pw { position: relative; }
    .inst-pw .form-control { padding-inline-end: 2.9rem; }
    .inst-pw button { position: absolute; top: 50%; inset-inline-end: .35rem; display: grid; place-items: center; width: 2.2rem; height: 2.2rem; margin: 0; padding: 0; border: 0; border-radius: .5rem; background: transparent; color: var(--bs-secondary-color); transform: translateY(-50%); }
    .inst-pw button:hover { color: var(--bs-heading-color); background: rgba(var(--bs-body-color-rgb), .06); }
    .inst-pw.has-icon > i { position: absolute; top: 50%; inset-inline-start: .9rem; transform: translateY(-50%); color: var(--bs-secondary-color); }
    .inst-pw.has-icon .form-control { padding-inline-start: 2.6rem; padding-inline-end: 1rem; }
    .inst .form-control { height: 2.9rem; border-width: 1px; box-shadow: none; }
    .inst .form-control:focus { box-shadow: none; }
    .inst-types { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; }
    .inst-type { position: relative; margin: 0; cursor: pointer; }
    .inst-type input { position: absolute; opacity: 0; }
    .inst-type span { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 1.1rem .5rem; border: 1.5px solid var(--bs-border-color); border-radius: .85rem; text-align: center; font-weight: 600; transition: border-color .15s, background-color .15s; }
    .inst-type span i { font-size: 1.6rem; color: var(--bs-secondary-color); }
    .inst-type small { font-weight: 500; color: var(--bs-secondary-color); }
    .inst-type input:checked + span { border-color: var(--bs-heading-color); background: rgba(var(--bs-body-color-rgb), .05); box-shadow: inset 0 0 0 1px var(--bs-heading-color); }
    .inst-type input:checked + span i { color: var(--bs-heading-color); }
    .inst-review { display: grid; gap: .5rem; margin-bottom: 1.5rem; }
    .inst-review div { display: flex; justify-content: space-between; gap: 1rem; padding: .75rem 1rem; border: 1px solid var(--bs-border-color); border-radius: .7rem; }
    .inst-review span { color: var(--bs-secondary-color); }
    .inst-review strong { color: var(--bs-heading-color); overflow-wrap: anywhere; text-align: end; }
    .inst .btn { white-space: nowrap; }
    .inst-nav { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--bs-border-color); }
    .inst-error { display: none; margin-top: 1rem; padding: .8rem 1rem; border-radius: .7rem; background: rgba(var(--bs-danger-rgb), .1); color: var(--bs-danger); font-size: .9rem; }
    .inst-error.is-visible { display: block; }
    .inst-running { display: none; text-align: center; padding: 3rem 0; }
    .inst-running.is-visible { display: block; }
    .inst-spin { width: 3rem; height: 3rem; margin: 0 auto 1.25rem; border: 3px solid var(--bs-border-color); border-top-color: var(--bs-heading-color); border-radius: 50%; animation: instSpin .8s linear infinite; }
    @keyframes instSpin { to { transform: rotate(360deg); } }
    @media (max-width: 991.98px) {
        .inst { grid-template-columns: 1fr; }
        .inst-side { padding: 1.5rem; }
        .inst-logo { margin-bottom: 1rem; }
        .inst-steps, .inst-side p, .inst-version { display: none; }
        .inst-side h2 { font-size: 1.25rem; margin: 0; }
    }
    @media (max-width: 575.98px) { .inst-check, .inst-types { grid-template-columns: 1fr; } }
</style>

@php
    $steps = [
        ['key' => 'requirements', 'icon' => 'checklist', 'title' => __('Requirements')],
        ['key' => 'database', 'icon' => 'database', 'title' => __('Database')],
        ['key' => 'admin', 'icon' => 'user-shield', 'title' => __('Admin')],
        ['key' => 'server', 'icon' => 'server', 'title' => __('Server')],
        ['key' => 'install', 'icon' => 'rocket', 'title' => __('Install')],
    ];
@endphp

<div class="inst">
    <aside class="inst-side">
        <div class="inst-logo"><x-logo></x-logo></div>
        <h2>{{ __('System Installation') }}</h2>
        <p>{{ __('The powerful open-source platform to send and manage WhatsApp messages.') }}</p>
        <ol class="inst-steps" id="instSteps">
            @foreach ($steps as $i => $step)
                <li data-step="{{ $i + 1 }}"><span class="dot">{{ $i + 1 }}</span>{{ $step['title'] }}</li>
            @endforeach
        </ol>
        <div class="inst-version">MPWA v{{ config('app.version') }}</div>
    </aside>

    <main class="inst-main">
        <div class="inst-panel">
            <div class="inst-top"><span id="instCounter"></span><span>{{ __('Setup') }}</span></div>
            <div class="inst-bar"><span id="instBar"></span></div>

            <form id="installForm" autocomplete="off" novalidate>
                @csrf

                <section class="inst-step" data-step="1">
                    <h3>{{ __('Checking Requirements') }}</h3>
                    <p class="lead">{{ __('Your server must meet these requirements before we continue.') }}</p>
                    <div class="inst-check">
                        <div class="{{ $requirements['php']['ok'] ? 'ok' : 'bad' }}"><span>PHP ≥ {{ $requirements['php']['required'] }}</span><span><strong>{{ $requirements['php']['current'] }}</strong> <i class="ti tabler-{{ $requirements['php']['ok'] ? 'circle-check' : 'circle-x' }}"></i></span></div>
                        @foreach ($requirements['extensions'] as $name => $enabled)
                            <div class="{{ $enabled ? 'ok' : 'bad' }}"><span>{{ $name }}</span><i class="ti tabler-{{ $enabled ? 'circle-check' : 'circle-x' }}"></i></div>
                        @endforeach
                    </div>
                    <div class="inst-label">{{ __('Writable paths') }}</div>
                    <div class="inst-check">
                        @foreach ($requirements['paths'] as $label => $writable)
                            <div class="{{ $writable ? 'ok' : 'bad' }}"><span>{{ $label }}</span><i class="ti tabler-{{ $writable ? 'circle-check' : 'circle-x' }}"></i></div>
                        @endforeach
                    </div>
                    <input type="hidden" id="requirementsOk" value="{{ $requirements['ok'] ? '1' : '0' }}">
                </section>

                <section class="inst-step" data-step="2">
                    <h3>{{ __('Database Configuration') }}</h3>
                    <p class="lead">{{ __('Use an empty MySQL or MariaDB database. It will be created if it does not exist.') }}</p>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="dbHost">{{ __('Host') }}</label>
                            <input type="text" class="form-control" id="dbHost" name="database[host]" value="127.0.0.1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="dbPort">{{ __('Port') }}</label>
                            <input type="number" class="form-control" id="dbPort" name="database[port]" value="3306">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="dbName">{{ __('Database') }}</label>
                            <input type="text" class="form-control" id="dbName" name="database[database]" placeholder="mpwa" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="dbUser">{{ __('Username') }}</label>
                            <input type="text" class="form-control" id="dbUser" name="database[username]" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="dbPass">{{ __('Password') }}</label>
                            <div class="inst-pw">
                                <input type="password" class="form-control" id="dbPass" name="database[password]" autocomplete="new-password">
                                <button type="button" data-toggle-password="#dbPass" aria-label="{{ __('Show') }}"><i class="ti tabler-eye"></i></button>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="inst-step" data-step="3">
                    <h3>{{ __('Admin Account') }}</h3>
                    <p class="lead">{{ __('This account manages the whole system.') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="adminUser">{{ __('Username') }}</label>
                            <input type="text" class="form-control" id="adminUser" name="admin[username]" minlength="4" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="adminEmail">{{ __('Email') }}</label>
                            <input type="email" class="form-control" id="adminEmail" name="admin[email]" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="adminPass">{{ __('Password') }}</label>
                            <div class="inst-pw">
                                <input type="password" class="form-control" id="adminPass" name="admin[password]" minlength="8" autocomplete="new-password" required>
                                <button type="button" data-toggle-password="#adminPass" aria-label="{{ __('Show') }}"><i class="ti tabler-eye"></i></button>
                            </div>
                            <div class="form-text">{{ __('Use at least 8 characters.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="adminPass2">{{ __('Confirm password') }}</label>
                            <input type="password" class="form-control" id="adminPass2" autocomplete="new-password" required>
                        </div>
                    </div>
                </section>

                <section class="inst-step" data-step="4">
                    <h3>{{ __('Server Configuration') }}</h3>
                    <p class="lead">{{ __('Choose where your Node.js server runs.') }}</p>
                    <div class="inst-types">
                        <label class="inst-type"><input type="radio" name="typeServer" value="localhost"><span><i class="ti tabler-plug"></i>{{ __('Localhost') }}<small>{{ __('Same machine') }}</small></span></label>
                        <label class="inst-type"><input type="radio" name="typeServer" value="hosting" checked><span><i class="ti tabler-cloud-upload"></i>{{ __('Hosting Shared') }}<small>{{ __('Through your domain') }}</small></span></label>
                        <label class="inst-type"><input type="radio" name="typeServer" value="other"><span><i class="ti tabler-server"></i>{{ __('Other') }}<small>{{ __('Custom URL') }}</small></span></label>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label" for="portnode">{{ __('Port Node JS') }}</label>
                            <input type="number" class="form-control" id="portnode" name="portnode" value="3100" required>
                        </div>
                        <div class="col-md-8 d-none" id="urlNodeWrap">
                            <label class="form-label" for="urlnode">{{ __('URL Node') }}</label>
                            <div class="inst-pw has-icon">
                                <i class="ti tabler-world"></i>
                                <input type="text" class="form-control" id="urlnode" name="urlnode" value="{{ preg_replace('/:\d+$/', '', request()->getSchemeAndHttpHost()) }}">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="inst-step" data-step="5">
                    <div id="reviewBlock">
                        <h3>{{ __('Ready to install') }}</h3>
                        <p class="lead">{{ __('Review your settings, then start the installation.') }}</p>
                        <div class="inst-review" id="reviewList"></div>
                    </div>
                    <div class="inst-running" id="runningBlock">
                        <div class="inst-spin"></div>
                        <h5 class="mb-1">{{ __('Installing...') }}</h5>
                        <p class="text-body-secondary mb-0">{{ __('Creating tables and your admin account. This can take a minute.') }}</p>
                    </div>
                </section>

                <div class="inst-error" id="instError" role="alert"></div>

                <div class="inst-nav" id="instNav">
                    <button type="button" class="btn btn-label-secondary" id="prevBtn"><i class="ti tabler-arrow-left me-1 scaleX-n1-rtl"></i>{{ __('Back') }}</button>
                    <button type="button" class="btn btn-primary px-4" id="nextBtn">{{ __('Next') }}<i class="ti tabler-arrow-right ms-1 scaleX-n1-rtl"></i></button>
                    <button type="submit" class="btn btn-success px-4 d-none" id="submitBtn"><i class="ti tabler-rocket me-1"></i>{{ __('Install') }}</button>
                </div>
            </form>
        </div>
    </main>
</div>

@php
    $installText = [
        'step' => __('Step :current of :total', ['current' => ':current', 'total' => ':total']),
        'fill' => __('Please fill all required fields'),
        'req' => __('Some server requirements are not met'),
        'match' => __('Passwords do not match'),
        'testing' => __('Testing...'),
        'ok' => __('Connection successful'),
        'created' => __('Connection successful. The database will be created.'),
        'failed' => __('Connection failed'),
        'type' => ['localhost' => __('Localhost'), 'hosting' => __('Hosting Shared'), 'other' => __('Other')],
        'labels' => ['host' => __('Host'), 'db' => __('Database'), 'user' => __('Username'), 'admin' => __('Admin'), 'email' => __('Email'), 'server' => __('Server Type'), 'port' => __('Port Node JS')],
    ];
@endphp
<script>
(function () {
    var total = 5, current = 1;
    var T = @json($installText);
    var form = document.getElementById('installForm');
    var errorBox = document.getElementById('instError');

    function showError(message) { errorBox.textContent = message; errorBox.classList.add('is-visible'); }
    function clearError() { errorBox.classList.remove('is-visible'); }

    function render() {
        document.querySelectorAll('.inst-step').forEach(function (el) { el.classList.toggle('is-active', +el.dataset.step === current); });
        document.querySelectorAll('#instSteps li').forEach(function (li) {
            var n = +li.dataset.step;
            li.classList.toggle('is-active', n === current);
            li.classList.toggle('is-done', n < current);
            li.querySelector('.dot').innerHTML = n < current ? '&#10003;' : n;
        });
        document.getElementById('instBar').style.width = (current / total * 100) + '%';
        document.getElementById('instCounter').textContent = T.step.replace(':current', current).replace(':total', total);
        document.getElementById('prevBtn').style.visibility = current === 1 ? 'hidden' : 'visible';
        document.getElementById('nextBtn').classList.toggle('d-none', current === total);
        document.getElementById('submitBtn').classList.toggle('d-none', current !== total);
        document.getElementById('nextBtn').disabled = current === 1 && document.getElementById('requirementsOk').value !== '1';
        if (current === total) buildReview();
        clearError();
    }

    function validStep() {
        var ok = true;
        document.querySelectorAll('.inst-step[data-step="' + current + '"] [required]').forEach(function (input) {
            var bad = !input.value.trim() || (input.minLength > 0 && input.value.length < input.minLength) || (input.type === 'email' && !/^\S+@\S+\.\S+$/.test(input.value));
            input.classList.toggle('is-invalid', bad);
            if (bad) ok = false;
        });
        if (!ok) { showError(T.fill); return false; }
        if (current === 3 && document.getElementById('adminPass').value !== document.getElementById('adminPass2').value) {
            document.getElementById('adminPass2').classList.add('is-invalid');
            showError(T.match);
            return false;
        }
        return true;
    }

    function value(name) { var el = form.elements[name]; return el ? el.value : ''; }

    function buildReview() {
        var type = form.querySelector('[name=typeServer]:checked').value;
        var rows = [
            [T.labels.host, value('database[host]') + ':' + (value('database[port]') || 3306)],
            [T.labels.db, value('database[database]')],
            [T.labels.user, value('database[username]')],
            [T.labels.admin, value('admin[username]')],
            [T.labels.email, value('admin[email]')],
            [T.labels.server, T.type[type]],
            [T.labels.port, value('portnode')]
        ];
        var list = document.getElementById('reviewList');
        list.innerHTML = '';
        rows.forEach(function (row) {
            var div = document.createElement('div');
            var label = document.createElement('span'); label.textContent = row[0];
            var val = document.createElement('strong'); val.textContent = row[1];
            div.appendChild(label); div.appendChild(val); list.appendChild(div);
        });
    }

    var checking = false;

    function checkDatabase() {
        var button = document.getElementById('nextBtn');
        var original = button.innerHTML;
        checking = true;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + T.testing;
        return fetch(@json(route('connectDB')), { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }, body: new FormData(form) })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.error) { showError(data.status); return false; }
                return true;
            })
            .catch(function () { showError(T.failed); return false; })
            .finally(function () { checking = false; button.disabled = false; button.innerHTML = original; });
    }

    function goNext() {
        if (checking) return;
        if (current === 1 && document.getElementById('requirementsOk').value !== '1') { showError(T.req); return; }
        if (current > 1 && !validStep()) return;
        if (current === 2) {
            checkDatabase().then(function (ok) { if (ok) { current++; render(); } });
            return;
        }
        if (current < total) { current++; render(); }
    }

    document.getElementById('nextBtn').addEventListener('click', goNext);
    document.getElementById('prevBtn').addEventListener('click', function () { if (current > 1) { current--; render(); } });

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('i').className = 'ti tabler-' + (show ? 'eye-off' : 'eye');
        });
    });

    document.querySelectorAll('[name=typeServer]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.getElementById('urlNodeWrap').classList.toggle('d-none', radio.value !== 'other');
        });
    });

    form.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'BUTTON') {
            event.preventDefault();
            if (current < total) goNext(); else form.requestSubmit();
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (current < total) { goNext(); return; }
        clearError();
        document.getElementById('reviewBlock').style.display = 'none';
        document.getElementById('runningBlock').classList.add('is-visible');
        document.getElementById('instNav').style.display = 'none';
        fetch(@json(route('settings.install_app')), { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }, body: new FormData(form) })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (result) {
                if (result.ok && !result.data.error) { window.location.href = result.data.redirect; return; }
                var message = result.data.status || (result.data.errors ? Object.values(result.data.errors)[0][0] : result.data.message) || T.failed;
                throw new Error(message);
            })
            .catch(function (error) {
                document.getElementById('runningBlock').classList.remove('is-visible');
                document.getElementById('reviewBlock').style.display = '';
                document.getElementById('instNav').style.display = '';
                showError(error.message);
            });
    });

    render();
})();
</script>
</x-layout-auth>
