<x-layout-dashboard title="{{__('Scan')}} {{ $number->body }}">
@php
$translations = [
    "You have made too many requests. Please wait a while before trying again." => __("You have made too many requests. Please wait a while before trying again."),
    "Failed to generate pairing code. Please try again." => __("Failed to generate pairing code. Please try again."),
    "Connection closed. You are logged out." => __("Connection closed. You are logged out."),
    "Requesting pairing code." => __("Requesting pairing code."),
    "Pairing code received." => __("Pairing code received."),
    "Device connected." => __("Device connected."),
    "Unauthorized access." => __("Unauthorized access."),
    "Logout initiated." => __("Logout initiated."),
    "Use this code to pair your device" => __("Use this code to pair your device"),
    "Scan this QR code with your WhatsApp" => __("Scan this QR code with your WhatsApp"),
    "No phone number available for pairing" => __("No phone number available for pairing"),
    "Rate limit exceeded." => __("Rate limit exceeded."),
];
@endphp

@include('theme::connect-shell', ['mode' => 'code', 'number' => $number])
</x-layout-dashboard>

<script src="{{ asset('js/socket.io/socket.io.min.js') }}" crossorigin="anonymous"></script>
<script>
    window.translations = @json($translations);

    function __(text) {
        return window.translations[text] || text;
    }

    const isExpired = '{{ Auth::user()->is_expired_subscription }}';
    if (!isExpired) {
        let socket;
        const device = '{{ $number->body }}';
        const serverType = '{{ env("TYPE_SERVER") }}';
        const waUrlServer = '{{ env("WA_URL_SERVER") }}';

        if (serverType === 'hosting') {
            socket = io({ auth: { token: '{{ node_socket_token() }}' } });
        } else {
            socket = io(waUrlServer, { transports: ['websocket', 'polling'],
                auth: { token: '{{ node_socket_token() }}' } });
        }

        const pairingCodeContainer = document.getElementById('pairing-code-container');
        const connectionStatus = document.getElementById('connection-status');
        const statusBadgeContainer = document.getElementById('status-badge-container');
        const logoutButtonContainer = document.getElementById('logout-button-container');
        const infoName = document.getElementById('info-name');
        const infoNumber = document.getElementById('info-number');
        const profilePicture = document.getElementById('profile-picture');
        const logOutput = document.getElementById('log-output');
        let logsInitialized = false;

        function setState(kind, icon, text) {
            const el = document.createElement('span');
            el.className = 'cn-state ' + kind;
            const i = document.createElement('i');
            i.className = 'ti ' + icon + (icon === 'tabler-loader-2' ? ' spin' : '');
            el.appendChild(i);
            el.appendChild(document.createTextNode(text));
            connectionStatus.replaceChildren(el);
        }

        function frame(icon, tone) {
            return '<div class="cn-frame"><i class="ti ' + icon + '" style="color:' + tone + '"></i></div>';
        }

        function appendLog(text) {
            const timestamp = new Date().toLocaleTimeString();
            const logEntry = timestamp + ' - ' + text + '\n';
            if (!logsInitialized) {
                logOutput.textContent = logEntry;
                logsInitialized = true;
            } else {
                logOutput.textContent += logEntry;
            }
            logOutput.scrollTop = logOutput.scrollHeight;
        }

        if(socket.emit('ConnectViaCode', device)) {
            appendLog(__('Requesting pairing code.'));
        }

        socket.on('code', function(response) {
            if (response.token === device) {
                const code = response.data;
                const group = function (part) { return '<div class="cn-code-group">' + part.split('').map(function (ch) { return '<span class="cn-code-char">' + ch.replace(/[^A-Za-z0-9]/g, '') + '</span>'; }).join('') + '</div>'; };
                pairingCodeContainer.innerHTML = '<div class="cn-code" dir="ltr">' + group(code.substring(0, 4)) + '<span class="cn-code-dash"></span>' + group(code.substring(4)) + '</div>';
                setState('is-warning', 'tabler-key', __('Use this code to pair your device'));
                appendLog(__('Pairing code received.'));
            }
        });
        
        socket.on('rate-limit', function(response) {
            if (response.token === device) {
                pairingCodeContainer.innerHTML = frame('tabler-alarm-snooze', '#ff9f43');
                setState('is-warning', 'tabler-hourglass', __(response.message));
                appendLog(__('Rate limit exceeded.'));
            }
        });

        socket.on('connection-open', function(response) {
            if (response.token === device) {
                infoName.textContent = response.user.name;
                infoNumber.textContent = response.user.id.split(':')[0];
                profilePicture.src = response.ppUrl;
                pairingCodeContainer.innerHTML = frame('tabler-circle-check', '#28c76f');
                statusBadgeContainer.innerHTML = '<span class="badge bg-label-success fs-6 px-3 py-2"><i class="ti tabler-plug-connected me-1"></i>{{__("Connected")}}</span>';
                setState('is-success', 'tabler-circle-check', '{{__("Connected")}}');
                logoutButtonContainer.innerHTML = '<button class="btn btn-label-danger" onclick="logout(\'' + device + '\')"><i class="ti tabler-logout me-1"></i>{{__("Logout")}}</button>';
                appendLog(__('Device connected.'));
            }
        });

        socket.on('Unauthorized', function(response) {
            if (response.token === device) {
                pairingCodeContainer.innerHTML = frame('tabler-ban', '#ea5455');
                setState('is-danger', 'tabler-ban', __('Unauthorized access.'));
                appendLog(__('Unauthorized access.'));
            }
        });

        socket.on('message', function(response) {
            if (response.token === device) {
                const message = __(response.message);
                appendLog(message);
                if (message === __('Connection closed. You are logged out.')) {
                    let count = 5;
                    const interval = setInterval(function() {
                        if (count === 0) {
                            clearInterval(interval);
                            location.reload();
                        }
                        setState('is-danger', 'tabler-refresh', message + ' {{ __("Reloading in") }} ' + count + '...');
                        count--;
                    }, 1000);
                } else {
                     setState('is-info', 'tabler-info-circle', message);
                }
            }
        });

        window.logout = function(device) {
            logoutButtonContainer.innerHTML = '<button class="btn btn-label-danger" disabled><i class="ti tabler-loader-2 spin me-1"></i>{{__("Logging out...")}}</button>';
            socket.emit('LogoutDevice', device);
            appendLog(__('Logout initiated.'));
        }
    }
</script>