<x-layout-dashboard title="{{__('Devices')}}">
	<style>
		.offcanvas-end { width: 420px; }
		.min-w-0 { min-width: 0; }
		@media (max-width: 576px){ .offcanvas-end { width: 100%; } }
	</style>
	<!--breadcrumb-->
	<nav aria-label="breadcrumb">
		<ol class="breadcrumb breadcrumb-custom-icon">
			<li class="breadcrumb-item">
				<a href="javascript:void(0);">{{__('Devices')}}</a>
				<i class="breadcrumb-icon icon-base ti tabler-chevron-right align-middle icon-xs"></i>
			</li>
			<li class="breadcrumb-item active">{{__('Whatsapp Account')}}</li>
		</ol>
	</nav>
	<!--end breadcrumb-->
	{{-- alert --}}
	@if (session()->has('alert'))
	<x-alert>
		@slot('type', session('alert')['type'])
		@slot('msg', session('alert')['msg'])
	</x-alert>
	@endif
	@if ($errors->any())
	<div class="alert alert-danger alert-dismissible" role="alert">
		<h4 class="alert-heading d-flex align-items-center">
			<span class="alert-icon rounded">
			<i class="icon-base ti tabler-face-id-error icon-md"></i>
			</span>
			{{__('Oh Error :(')}}
		</h4>
		<hr>
		<p class="mb-0">
		<p>{{__('The given data was invalid.')}}</p>
		<ul>
			@foreach ($errors->all() as $error)
			<li>{{ $error }}</li>
			@endforeach
		</ul>
		</p>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	</div>
	@endif
	<div class="row g-6">
		<div class="col-xxl-12">
			<div class="card">
				<div class="card-header">
					<div class="d-flex align-items-center">
						<h5 class="mb-0">{{__('Whatsapp Account')}}</h5>
						<form class="ms-auto position-relative">
							<button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addDevice"><i class="icon-base ti tabler-plus"></i> {{__('Add Device')}}</button>
						</form>
					</div>
				</div>
				@php
					$connectedCount = $numbers->getCollection()->where('status', 'Connected')->count();
					$sentTotal = $numbers->getCollection()->sum('message_sent');
				@endphp
				<div class="card-body pt-0">
					<div class="row g-3 mb-4">
						<div class="col-6 col-md-4">
							<div class="d-flex align-items-center gap-3 p-3 border rounded">
								<span class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-device-mobile icon-md"></i></span></span>
								<div><small class="text-body-secondary d-block">{{ __('Devices') }}</small><h5 class="mb-0">{{ $numbers->total() }}</h5></div>
							</div>
						</div>
						<div class="col-6 col-md-4">
							<div class="d-flex align-items-center gap-3 p-3 border rounded">
								<span class="avatar"><span class="avatar-initial rounded bg-label-success"><i class="icon-base ti tabler-plug-connected icon-md"></i></span></span>
								<div><small class="text-body-secondary d-block">{{ __('Connected') }}</small><h5 class="mb-0">{{ $connectedCount }}</h5></div>
							</div>
						</div>
						<div class="col-12 col-md-4">
							<div class="d-flex align-items-center gap-3 p-3 border rounded">
								<span class="avatar"><span class="avatar-initial rounded bg-label-info"><i class="icon-base ti tabler-send icon-md"></i></span></span>
								<div><small class="text-body-secondary d-block">{{ __('Sent') }}</small><h5 class="mb-0">{{ number_format($sentTotal) }}</h5></div>
							</div>
						</div>
					</div>
					@if ($numbers->total() == 0)
					<div class="mpwa-empty">
						<i class="icon-base ti tabler-device-mobile-off icon-xl d-block mx-auto mb-2"></i>
						<p class="mb-3">{{ __('No Device added yet') }}</p>
						<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addDevice"><i class="icon-base ti tabler-plus me-1"></i>{{ __('Add Device') }}</button>
					</div>
					@endif
					<div class="d-grid gap-3">
						@foreach ($numbers as $number)
						@php $online = $number['status'] == 'Connected'; @endphp
						<div class="card border shadow-none device-row">
							<div class="card-body py-3">
								<div class="row align-items-center g-3">
									<div class="col-12 col-lg-3">
										<div class="d-flex align-items-center gap-3 min-w-0">
											<div class="avatar avatar-lg {{ $online ? 'avatar-online' : 'avatar-offline' }}">
												<span class="avatar-initial rounded-circle bg-label-{{ $online ? 'success' : 'secondary' }}"><i class="icon-base ti tabler-brand-whatsapp icon-md"></i></span>
											</div>
											<div class="min-w-0">
												<h6 class="mb-1 text-truncate">+{{ $number['body'] }}</h6>
												<span class="badge bg-label-{{ $online ? 'success' : 'danger' }}">{{ $online ? __('Connected') : __('Disconnected') }}</span>
											</div>
										</div>
									</div>
									<div class="col-6 col-lg-1 text-lg-center">
										<small class="text-body-secondary d-block">{{ __('Sent') }}</small>
										<strong>{{ number_format((int) $number['message_sent']) }}</strong>
									</div>
									<div class="col-12 col-lg">
										<small class="text-body-secondary d-block mb-1">{{ __('Webhook URL') }}</small>
										<form action="" method="post" onsubmit="return false;" class="m-0">
											@csrf
											<div class="input-group input-group-merge">
												<span class="input-group-text"><i class="icon-base ti tabler-world icon-sm"></i></span>
												<input type="url" class="form-control webhook-url-form" data-id="{{ $number['body'] }}" value="{{ $number['webhook'] }}" placeholder="https://">
											</div>
										</form>
									</div>
									<div class="col-12 col-lg-auto">
										<div class="d-flex align-items-center gap-2 justify-content-lg-end">
											<a href="{{ route('scan', $number->body) }}" class="btn btn-sm {{ $online ? 'btn-label-secondary' : 'btn-primary' }}"><i class="ti tabler-qrcode me-1"></i>{{ $online ? __('Manage') : __('Connect via QR') }}</a>
											<button class="btn btn-sm btn-label-secondary" data-bs-toggle="offcanvas" data-bs-target="#opts-{{ $number['body'] }}"><i class="ti tabler-adjustments me-1"></i>{{ __('Options') }}</button>
											<div class="dropdown">
												<a href="javascript:;" class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Action') }}"><i class="icon-base ti tabler-dots-vertical icon-22px"></i></a>
												<ul class="dropdown-menu dropdown-menu-end">
													<li><a href="{{ route('scan', $number->body) }}" class="dropdown-item"><i class="ti tabler-qrcode me-2"></i>{{ __('Connect via QR') }}</a></li>
													<li><a href="{{ route('connect-via-code', $number->body) }}" class="dropdown-item"><i class="ti tabler-sort-0-9 me-2"></i>{{ __('Connect via code') }}</a></li>
													<li><hr class="dropdown-divider"></li>
													<li>
														<form action="{{ route('deleteDevice') }}" method="POST">
															@method('delete')
															@csrf
															<input name="deviceId" type="hidden" value="{{ $number['id'] }}">
															<button type="submit" name="delete" class="dropdown-item text-danger"><i class="ti tabler-trash me-2"></i>{{ __('Delete') }}</button>
														</form>
													</li>
												</ul>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						@endforeach
					</div>
				</div>
				<div class="row mx-3 justify-content-between">
					{{ $numbers->links('pagination::bootstrap-5') }}
				</div>
				@foreach ($numbers as $number)
				<div class="offcanvas offcanvas-end" tabindex="-1" id="opts-{{ $number['body'] }}" aria-labelledby="optsLabel-{{ $number['body'] }}" data-bs-scroll="true">
					<div class="offcanvas-header">
						<h5 id="optsLabel-{{ $number['body'] }}">{{ __('Options') }}</h5>
						<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
					</div>
					<div class="offcanvas-body">
						<div class="d-flex align-items-center justify-content-between mb-3">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-primary rounded-2 p-2"><i class="ti tabler-square-rounded-check"></i></span>
								<div class="fw-medium">{{ __('Full Response') }}</div>
							</div>
							<div class="form-check form-switch">
								<input data-url="{{ route('setHookFull') }}" class="form-check-input toggle-full" type="checkbox" data-id="{{ $number['body'] }}" {{ ($number['webhook_full']) ? 'checked' : '' }}>
								<span class="ms-2 small toggle-label">{{ ($number['webhook_full']) ? __('Yes') : __('No') }}</span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mb-3">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-info rounded-2 p-2"><i class="ti tabler-eye-check"></i></span>
								<div class="fw-medium">{{ __('Read') }}</div>
							</div>
							<div class="form-check form-switch">
								<input data-url="{{ route('setHookRead') }}" class="form-check-input toggle-read" type="checkbox" data-id="{{ $number['body'] }}" {{ $number['webhook_read'] ? 'checked' : '' }}>
								<span class="ms-2 small toggle-label">{{ $number['webhook_read'] ? __('Yes') : __('No') }}</span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mb-3">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-danger rounded-2 p-2"><i class="ti tabler-phone-x"></i></span>
								<div class="fw-medium">{{ __('Reject Call') }}</div>
							</div>
							<div class="form-check form-switch">
								<input data-url="{{ route('setHookReject') }}" class="form-check-input toggle-reject" type="checkbox" data-id="{{ $number['body'] }}" {{ $number['webhook_reject_call'] ? 'checked' : '' }}>
								<span class="ms-2 small toggle-label">{{ $number['webhook_reject_call'] ? __('Yes') : __('No') }}</span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mb-3">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-success rounded-2 p-2"><i class="ti tabler-user-check"></i></span>
								<div class="fw-medium">{{ __('Available') }}</div>
							</div>
							<div class="form-check form-switch">
								<input data-url="{{ route('setAvailable') }}" class="form-check-input toggle-available" type="checkbox" data-id="{{ $number['body'] }}" {{ $number['set_available'] ? 'checked' : '' }}>
								<span class="ms-2 small toggle-label">{{ $number['set_available'] ? __('Yes') : __('No') }}</span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between mb-3">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-warning rounded-2 p-2"><i class="ti tabler-keyboard"></i></span>
								<div class="fw-medium">{{ __('Typing') }}</div>
							</div>
							<div class="form-check form-switch">
								<input data-url="{{ route('setHookTyping') }}" class="form-check-input toggle-typing" type="checkbox" data-id="{{ $number['body'] }}" {{ $number['webhook_typing'] ? 'checked' : '' }}>
								<span class="ms-2 small toggle-label">{{ $number['webhook_typing'] ? __('Yes') : __('No') }}</span>
							</div>
						</div>
						<div class="d-flex align-items-center justify-content-between">
							<div class="d-flex align-items-center gap-2">
								<span class="badge bg-label-secondary rounded-2 p-2"><i class="ti tabler-clock"></i></span>
								<div class="fw-medium">{{ __('Delay') }}</div>
							</div>
							<div style="width:140px">
								<form action="" method="post">
									@csrf
									<input type="text" class="form-control form-control-solid-bordered delay-url-form" data-id="{{ $number['body'] }}" name="" value="{{ $number['delay'] }}" id="">
								</form>
							</div>
						</div>
					</div>
				</div>
				@endforeach
			</div>
		</div>
	</div>
	<div class="modal fade" id="addDevice" tabindex="-1" aria-labelledby="addDeviceLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<form action="{{ route('addDevice') }}" method="POST" class="modal-content border-0" autocomplete="off">
				@csrf
				<div class="modal-body p-5">
					<button type="button" class="btn-close position-absolute top-0 end-0 m-4" data-bs-dismiss="modal" aria-label="Close"></button>
					<div class="d-flex align-items-center gap-3 mb-4">
						<span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-device-mobile icon-lg"></i></span></span>
						<div>
							<h5 class="mb-1" id="addDeviceLabel">{{__('Add Device')}}</h5>
							<small class="text-body-secondary">{{ __('Link a WhatsApp number to start sending messages.') }}</small>
						</div>
					</div>

					<div class="mb-4">
						<label for="nomor" class="form-label fw-medium">{{__('Number')}} <span class="text-danger">*</span></label>
						<div class="input-group input-group-merge">
							<span class="input-group-text"><i class="icon-base ti tabler-phone"></i></span>
							<input type="text" inputmode="numeric" pattern="[0-9]{8,15}" maxlength="15" name="sender" class="form-control" id="nomor" placeholder="201234567890" required>
						</div>
						<div class="form-text">{{__('Use Country Code ( without + )')}}</div>
					</div>

					<div class="mb-2">
						<label for="urlwebhook" class="form-label fw-medium">{{__('Link webhook')}} <span class="text-body-secondary fw-normal">({{__('Optional')}})</span></label>
						<div class="input-group input-group-merge">
							<span class="input-group-text"><i class="icon-base ti tabler-world"></i></span>
							<input type="url" name="urlwebhook" class="form-control" id="urlwebhook" placeholder="https://example.com/webhook">
						</div>
						<div class="form-text">{{ __('Incoming messages and status events are sent to this URL.') }}</div>
					</div>
				</div>
				<div class="modal-footer border-top px-5 py-4 gap-2">
					<button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{__('Cancel')}}</button>
					<button type="submit" name="submit" class="btn btn-primary"><i class="icon-base ti tabler-plus me-1"></i>{{__('Save')}}</button>
				</div>
			</form>
		</div>
	</div>
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			let typingTimer;
			const doneTypingInterval = 1000;

			document.querySelectorAll('.table .dropdown').forEach(function (dd) {
				var menu = dd.querySelector('.dropdown-menu');
				var toggle = dd.querySelector('[data-bs-toggle="dropdown"]');
				var parent = menu.parentNode;

				function position() {
					if (!menu.classList.contains('show')) return;
					var r = toggle.getBoundingClientRect();
					var w = menu.offsetWidth;
					var h = menu.offsetHeight;
					var x = r.left;
					if (menu.classList.contains('dropdown-menu-end')) x = Math.max(0, r.right - w);
					var y = r.bottom;
					if (y + h > window.innerHeight) y = Math.max(0, r.top - h);
					menu.style.left = x + 'px';
					menu.style.top = y + 'px';
				}

				function onScroll() {
					position();
				}

				dd.addEventListener('show.bs.dropdown', function () {
					document.body.appendChild(menu);
					menu.style.position = 'fixed';
					menu.style.display = 'block';
					position();
					window.addEventListener('scroll', onScroll, true);
					window.addEventListener('resize', onScroll);
				});

				dd.addEventListener('hide.bs.dropdown', function () {
					window.removeEventListener('scroll', onScroll, true);
					window.removeEventListener('resize', onScroll);
					menu.style.position = '';
					menu.style.display = '';
					menu.style.left = '';
					menu.style.top = '';
					parent.appendChild(menu);
				});
			});

			$(document).on('change', '.form-check-input.toggle-full, .form-check-input.toggle-read, .form-check-input.toggle-reject, .form-check-input.toggle-available, .form-check-input.toggle-typing', function () {
				const $el = $(this);
				const id = $el.data('id');
				const url = $el.data('url');
				const isChecked = $el.is(':checked');
				let payload = {
					id: id
				};
				if ($el.hasClass('toggle-full')) payload.webhook_full = isChecked ? '1' : '0';
				else if ($el.hasClass('toggle-read')) payload.webhook_read = isChecked ? '1' : '0';
				else if ($el.hasClass('toggle-reject')) payload.webhook_reject_call = isChecked ? '1' : '0';
				else if ($el.hasClass('toggle-available')) payload.set_available = isChecked ? '1' : '0';
				else if ($el.hasClass('toggle-typing')) payload.webhook_typing = isChecked ? '1' : '0';

				$.ajax({
					url: url,
					type: 'POST',
					headers: {
						'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
					},
					data: payload,
					success: function (result) {
						const $label = $el.siblings('.toggle-label');
						if ($label.length) $label.text(isChecked ? "{{ __('Yes') }}" : "{{ __('No') }}");
						if (result && !result.error && result.msg) notyf.success(result.msg);
					}
				});
			});

			$(document).on('keyup', '.webhook-url-form', function () {
				clearTimeout(typingTimer);
				const $el = $(this);
				typingTimer = setTimeout(function () {
					$.ajax({
						method: 'POST',
						headers: {
							'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
						},
						url: '{{ route("setHook") }}',
						data: {
							number: $el.data('id'),
							webhook: $el.val()
						},
						dataType: 'json',
						success: function () {
							notyf.success('{{__("Webhook URL has been updated")}}');
						},
						error: function (err) {
							console.log(err.responseJSON?.msg || err);
						}
					});
				}, doneTypingInterval);
			});

			$(document).on('keyup', '.delay-url-form', function () {
				clearTimeout(typingTimer);
				const $el = $(this);
				typingTimer = setTimeout(function () {
					$.ajax({
						method: 'POST',
						headers: {
							'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
						},
						url: '{{ route("setDelay") }}',
						data: {
							number: $el.data('id'),
							delay: $el.val()
						},
						dataType: 'json',
						success: function () {
							notyf.success('{{__("Delay has been updated")}}');
						},
						error: function (err) {
							console.log(err);
						}
					});
				}, doneTypingInterval);
			});
		});
	</script>
</x-layout-dashboard>