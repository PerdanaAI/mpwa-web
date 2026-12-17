<x-layout-dashboard title="API Docs">
<style>
	.api-hero { background: var(--bs-paper-bg, var(--bs-body-bg)); }
	.api-chip { display: flex; align-items: center; gap: .6rem; min-width: 0; padding: .55rem .75rem; border: 1px solid var(--bs-border-color); border-radius: .6rem; background: var(--bs-paper-bg, var(--bs-body-bg)); }
	.api-chip small { flex-shrink: 0; color: var(--bs-secondary-color); font-weight: 600; letter-spacing: .04em; text-transform: uppercase; font-size: .68rem; }
	.api-chip code { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--bs-body-color); background: transparent; }
	.api-chip button { border: 0; background: transparent; color: var(--bs-secondary-color); }
	.api-chip button:hover { color: var(--bs-primary); }
	.api-nav { position: static; }
	.api-nav-title { margin: 1rem 0 .35rem; padding-inline: .75rem; color: var(--bs-secondary-color); font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
	.api-nav-group:first-child .api-nav-title { margin-top: 0; }
	.api-nav .nav-link { display: flex; align-items: center; justify-content: flex-start; gap: .6rem; width: 100%; padding: .5rem .75rem; border-radius: .5rem; color: var(--bs-body-color); font-size: .875rem; text-align: start; }
	.api-nav .nav-link i { font-size: 1.1rem; }
	.api-nav .nav-link:hover { background: rgba(var(--bs-primary-rgb), .08); color: var(--bs-primary); }
	.api-nav .nav-link.active { background: rgba(var(--bs-primary-rgb), .14); color: var(--bs-primary); font-weight: 600; box-shadow: none; }
	.api-docs-content .tab-pane > .d-flex.mb-3 { padding-bottom: 1rem; margin-bottom: 1.25rem !important; border-bottom: 1px solid var(--bs-border-color); }
	.api-docs-content .badge.bg-label-primary.rounded-2 { display: grid; width: 3rem; height: 3rem; place-items: center; padding: 0 !important; border-radius: .75rem !important; }
	.api-docs-content .card { box-shadow: none; border: 1px solid var(--bs-border-color); }
	.api-endpoint { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: 1rem; padding: .6rem .75rem; border-radius: .6rem; background: rgba(var(--bs-body-color-rgb), .04); }
	.api-endpoint code { flex: 1; min-width: 0; overflow-wrap: anywhere; color: var(--bs-body-color); background: transparent; font-size: .85rem; }
	.api-method { padding: .15rem .55rem; border-radius: .4rem; font-size: .7rem; font-weight: 700; letter-spacing: .04em; }
	.api-method.is-post { background: rgba(var(--bs-success-rgb), .16); color: var(--bs-success); }
	.api-method.is-get { background: rgba(var(--bs-info-rgb), .16); color: var(--bs-info); }
	.api-docs-content table.table { font-size: .875rem; }
	.api-docs-content table.table thead th { color: var(--bs-secondary-color); font-size: .7rem; letter-spacing: .06em; text-transform: uppercase; }
	.api-docs-content table.table td:first-child { font-family: var(--bs-font-monospace); color: var(--bs-primary); white-space: nowrap; }
	.api-docs-content table.table td:nth-child(2) { color: var(--bs-secondary-color); }
	.api-code { position: relative; margin-bottom: 1.25rem; }
	.api-code pre { margin: 0 !important; padding: 2.4rem 1rem 1rem !important; border-radius: .75rem !important; overflow-x: auto; font-size: .82rem; }
	.api-code-bar { position: absolute; inset-inline: 0; top: 0; display: flex; align-items: center; justify-content: space-between; padding: .35rem .6rem .35rem .9rem; color: rgba(255,255,255,.55); font-size: .68rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; }
	.api-code-bar button { border: 0; border-radius: .4rem; background: rgba(255,255,255,.1); color: #fff; padding: .15rem .55rem; font-size: .72rem; }
	.api-code-bar button:hover { background: rgba(255,255,255,.2); }
	.api-docs-content h6 { margin-top: 1.25rem; }
</style>

<div class="card api-hero mb-4">
	<div class="card-body p-4">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
			<div class="d-flex align-items-center gap-3">
				<span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-secondary"><i class="icon-base ti tabler-api-app icon-lg"></i></span></span>
				<div>
					<h4 class="mb-1">{{ __('API Documentation') }}</h4>
					<p class="mb-0 text-body-secondary">{{ __('Send messages and manage devices from your own applications.') }}</p>
				</div>
			</div>
		</div>
		<div class="row g-3">
			<div class="col-lg-6"><div class="api-chip"><small>{{ __('Base URL') }}</small><code id="apiBase">{{ rtrim(url('/'), '/') }}</code><button type="button" data-copy="#apiBase" aria-label="{{ __('Copy') }}"><i class="icon-base ti tabler-copy"></i></button></div></div>
			<div class="col-lg-6"><div class="api-chip"><small>{{ __('API Key') }}</small><code id="apiKey" data-secret="{{ auth()->user()->api_key }}">••••••••••••••••••••</code><button type="button" id="apiKeyShow" aria-label="{{ __('Show') }}"><i class="icon-base ti tabler-eye"></i></button><button type="button" data-copy="#apiKey" aria-label="{{ __('Copy') }}"><i class="icon-base ti tabler-copy"></i></button></div></div>
		</div>
	</div>
</div>

<div class="row g-4">
	<div class="col-lg-3">
		<div class="card api-nav"><div class="card-body p-3">
			<div class="input-group input-group-merge mb-3"><span class="input-group-text"><i class="icon-base ti tabler-search"></i></span><input type="search" class="form-control" id="apiSearch" placeholder="{{ __('Search endpoints...') }}" autocomplete="off"></div>
			<div class="nav nav-pills flex-column" role="tablist" id="apiNav">
				<div class="api-nav-group"><div class="api-nav-title">{{ __('Messages') }}</div><a class="nav-link active" data-bs-toggle="tab" href="#sendmessage" role="tab"><i class="icon-base ti tabler-message"></i><span>Send Message</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendproduct" role="tab"><i class="icon-base ti tabler-apps"></i><span>Send Product</span></a><a class="nav-link" data-bs-toggle="tab" href="#textchannel" role="tab"><i class="icon-base ti tabler-speakerphone"></i><span>Send Text To Channel</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendmedia" role="tab"><i class="icon-base ti tabler-photo"></i><span>Send Media</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendsticker" role="tab"><i class="icon-base ti tabler-sticker"></i><span>Send Sticker</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendpoll" role="tab"><i class="icon-base ti tabler-chart-pie"></i><span>Send Poll Message</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendbutton" role="tab"><i class="icon-base ti tabler-click"></i><span>Send Button</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendlist" role="tab"><i class="icon-base ti tabler-list-details"></i><span>Send List Message</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendlocation" role="tab"><i class="icon-base ti tabler-map-pin"></i><span>Send Location</span></a><a class="nav-link" data-bs-toggle="tab" href="#sendvcard" role="tab"><i class="icon-base ti tabler-id"></i><span>Send Vcard</span></a></div>
				<div class="api-nav-group"><div class="api-nav-title">{{ __('Devices') }}</div><a class="nav-link" data-bs-toggle="tab" href="#generateqr" role="tab"><i class="icon-base ti tabler-qrcode"></i><span>Generate QR Code</span></a><a class="nav-link" data-bs-toggle="tab" href="#disconnectdevice" role="tab"><i class="icon-base ti tabler-plug-connected"></i><span>Disconnect Device</span></a><a class="nav-link" data-bs-toggle="tab" href="#deletedevice" role="tab"><i class="icon-base ti tabler-trash"></i><span>Delete Device</span></a><a class="nav-link" data-bs-toggle="tab" href="#deviceinfo" role="tab"><i class="icon-base ti tabler-device-mobile"></i><span>Device Info</span></a><a class="nav-link" data-bs-toggle="tab" href="#checknumber" role="tab"><i class="icon-base ti tabler-phone"></i><span>Check Number</span></a></div>
				<div class="api-nav-group"><div class="api-nav-title">{{ __('Account') }}</div><a class="nav-link" data-bs-toggle="tab" href="#createuser" role="tab"><i class="icon-base ti tabler-user-plus"></i><span>Create User</span></a><a class="nav-link" data-bs-toggle="tab" href="#userinfo" role="tab"><i class="icon-base ti tabler-user"></i><span>User Info</span></a></div>
				<div class="api-nav-group"><div class="api-nav-title">{{ __('Webhook') }}</div><a class="nav-link" data-bs-toggle="tab" href="#examplewebhook" role="tab"><i class="icon-base ti tabler-api-app"></i><span>Example Webhook</span></a></div>
			</div>
		</div></div>
	</div>
	<div class="col-lg-9">
		<div class="tab-content py-0 mt-0 p-0 shadow-none bg-transparent api-docs-content">
			@include('theme::pages.api-docs.send-message')
			@include('theme::pages.api-docs.send-product')
			@include('theme::pages.api-docs.send-text-channel')
			@include('theme::pages.api-docs.send-media')
			@include('theme::pages.api-docs.send-sticker')
			@include('theme::pages.api-docs.send-poll')
			@include('theme::pages.api-docs.send-button')
			@include('theme::pages.api-docs.send-list')
			@include('theme::pages.api-docs.send-location')
			@include('theme::pages.api-docs.send-vcard')
			@include('theme::pages.api-docs.generateqr')
			@include('theme::pages.api-docs.disconnectdevice')
			@include('theme::pages.api-docs.deletedevice')
			@include('theme::pages.api-docs.createuser')
			@include('theme::pages.api-docs.user-info')
			@include('theme::pages.api-docs.device-info')
			@include('theme::pages.api-docs.check-number')
			@include('theme::pages.api-docs.examplewebhook')
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var secret = document.getElementById('apiKey');
	var shown = false;
	document.getElementById('apiKeyShow').addEventListener('click', function () {
		shown = !shown;
		secret.textContent = shown ? secret.dataset.secret : '••••••••••••••••••••';
		this.querySelector('i').className = 'icon-base ti tabler-' + (shown ? 'eye-off' : 'eye');
	});

	function copy(text) { return navigator.clipboard.writeText(text).then(function () { notyf.success(@json(__('Copied!'))); }); }

	document.querySelectorAll('[data-copy]').forEach(function (button) {
		button.addEventListener('click', function () {
			var target = document.querySelector(button.dataset.copy);
			copy(target.id === 'apiKey' ? target.dataset.secret : target.textContent.trim());
		});
	});

	document.querySelectorAll('.api-docs-content .tab-pane').forEach(function (pane) {
		var card = pane.querySelector('.card-body');
		if (card) {
			var paragraphs = card.querySelectorAll(':scope > p');
			var methodLine = null, endpointLine = null;
			paragraphs.forEach(function (p) {
				if (/^Method\s*:/i.test(p.textContent.trim())) methodLine = p;
				if (/^Endpoint\s*:/i.test(p.textContent.trim())) endpointLine = p;
			});
			if (methodLine && endpointLine) {
				var bar = document.createElement('div');
				bar.className = 'api-endpoint';
				methodLine.querySelectorAll('code').forEach(function (code) {
					var span = document.createElement('span');
					span.className = 'api-method is-' + code.textContent.trim().toLowerCase();
					span.textContent = code.textContent.trim();
					bar.appendChild(span);
				});
				var endpoint = endpointLine.querySelector('code');
				var url = document.createElement('code');
				url.textContent = endpoint ? endpoint.textContent : '';
				bar.appendChild(url);
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'btn btn-icon btn-sm btn-text-secondary rounded-pill';
				button.innerHTML = '<i class="icon-base ti tabler-copy"></i>';
				button.addEventListener('click', function () { copy(url.textContent); });
				bar.appendChild(button);
				methodLine.replaceWith(bar);
				endpointLine.remove();
			}
		}

		pane.querySelectorAll('table').forEach(function (table) {
			table.classList.add('table-hover', 'align-middle');
			table.querySelectorAll('tbody tr').forEach(function (row) {
				var cell = row.children[2];
				if (cell && /^(yes|no)$/i.test(cell.textContent.trim())) {
					var yes = /^yes$/i.test(cell.textContent.trim());
					cell.innerHTML = '<span class="badge bg-label-' + (yes ? 'danger' : 'secondary') + '">' + (yes ? @json(__('Required')) : @json(__('Optional'))) + '</span>';
				}
			});
		});

		pane.querySelectorAll('pre').forEach(function (pre) {
			var holder = document.createElement('div');
			holder.className = 'api-code';
			pre.parentNode.insertBefore(holder, pre);
			holder.appendChild(pre);
			var text = pre.textContent;
			var language = /^\s*[\[{]/.test(text) ? 'json' : (/^\s*(curl|http)/i.test(text) ? 'curl' : 'request');
			var bar = document.createElement('div');
			bar.className = 'api-code-bar';
			bar.innerHTML = '<span>' + language + '</span>';
			var button = document.createElement('button');
			button.type = 'button';
			button.textContent = @json(__('Copy'));
			button.addEventListener('click', function () { copy(text.trim()); });
			bar.appendChild(button);
			holder.appendChild(bar);
		});
	});

	var search = document.getElementById('apiSearch');
	search.addEventListener('input', function () {
		var term = search.value.trim().toLowerCase();
		document.querySelectorAll('#apiNav .nav-link').forEach(function (link) {
			link.classList.toggle('d-none', term !== '' && link.textContent.toLowerCase().indexOf(term) === -1);
		});
		document.querySelectorAll('#apiNav .api-nav-group').forEach(function (group) {
			var visible = group.querySelectorAll('.nav-link:not(.d-none)').length > 0;
			group.classList.toggle('d-none', !visible);
		});
	});
});
</script>
</x-layout-dashboard>
