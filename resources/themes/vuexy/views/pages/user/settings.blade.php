<x-layout-dashboard title="{{__('Setting')}}">
	@php
		$account = auth()->user();
		$twoFactor = (bool) $account->two_factor_enabled;
		$recoveryCodes = $twoFactor ? (json_decode($account->recovery_codes, true) ?: []) : [];
		$tab = $errors->has('current') || $errors->has('password') ? 'security' : 'account';
	@endphp

	@if (session()->has('alert'))
		<x-alert>
			@slot('type', session('alert')['type'])
			@slot('msg', session('alert')['msg'])
		</x-alert>
	@endif

	<div class="card mb-4">
		<div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-4">
			<div class="d-flex align-items-center gap-4">
				<span class="avatar avatar-xl"><span class="avatar-initial rounded-circle bg-label-primary fs-3">{{ strtoupper(mb_substr($account->username, 0, 2)) }}</span></span>
				<div>
					<h4 class="mb-1">{{ $account->username }}</h4>
					<div class="d-flex flex-wrap align-items-center gap-2 text-body-secondary">
						<span><i class="ti tabler-mail me-1"></i>{{ $account->email }}</span>
						<span class="badge bg-label-{{ $account->level === 'admin' ? 'danger' : 'primary' }}">{{ $account->level === 'admin' ? __('Administrator') : ($account->plan_name ?? __('No Plan')) }}</span>
						<span class="badge bg-label-{{ $twoFactor ? 'success' : 'secondary' }}"><i class="ti tabler-shield-lock me-1"></i>2FA</span>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row g-4">
		<div class="col-lg-4 col-xl-3">
			<div class="card">
				<div class="card-body p-3">
					<div class="nav nav-pills flex-column gap-1" role="tablist">
						<button class="nav-link text-start d-flex align-items-center justify-content-start w-100 {{ $tab === 'account' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#us-account" type="button" role="tab"><i class="ti tabler-key me-2"></i>{{ __('API Key') }}</button>
						<button class="nav-link text-start d-flex align-items-center justify-content-start w-100 {{ $tab === 'security' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#us-security" type="button" role="tab"><i class="ti tabler-shield-lock me-2"></i>{{ __("Security") }}</button>
						<button class="nav-link text-start d-flex align-items-center justify-content-start w-100" data-bs-toggle="pill" data-bs-target="#us-preferences" type="button" role="tab"><i class="ti tabler-adjustments me-2"></i>{{ __('Timezone') }}</button>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-8 col-xl-9">
			<div class="tab-content p-0 shadow-none bg-transparent">

				<div class="tab-pane fade {{ $tab === 'account' ? 'show active' : '' }}" id="us-account" role="tabpanel">
					<div class="card">
						<div class="card-header border-bottom">
							<h5 class="mb-1">{{ __('API Key') }}</h5>
							<small class="text-body-secondary">{{ __('Use this key to send messages from your own applications.') }}</small>
						</div>
						<div class="card-body pt-4">
							<form action="{{ route('generateNewApiKey') }}" method="POST">
								@csrf
								<label class="form-label">{{ __('API Key') }}</label>
								<div class="input-group input-group-merge mb-3">
									<span class="input-group-text"><i class="ti tabler-key"></i></span>
									<input type="text" class="form-control font-monospace" style="-webkit-text-security:disc;" id="apiKeyField" value="{{ $account->api_key }}" readonly>
									<button type="button" class="btn btn-label-secondary" id="apiKeyToggle" aria-label="{{ __('Show') }}"><i class="ti tabler-eye"></i></button>
									<button type="button" class="btn btn-label-secondary" id="apiKeyCopy" aria-label="{{ __('Copy') }}"><i class="ti tabler-copy"></i></button>
								</div>
								<div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
									<i class="ti tabler-alert-triangle"></i>
									<span class="small">{{ __('Generating a new key immediately stops the old one from working.') }}</span>
								</div>
								<button type="submit" name="api_key" class="btn btn-primary"><i class="ti tabler-refresh me-1"></i>{{ __('Generate New') }}</button>
							</form>
						</div>
					</div>
				</div>

				<div class="tab-pane fade {{ $tab === 'security' ? 'show active' : '' }}" id="us-security" role="tabpanel">
					<div class="card mb-4">
						<div class="card-header border-bottom">
							<h5 class="mb-1">{{ __('Change Password') }}</h5>
							<small class="text-body-secondary">{{ __('Use at least 8 characters.') }}</small>
						</div>
						<div class="card-body pt-4">
							<form action="{{ route('changePassword') }}" method="POST">
								@csrf
								<div class="row g-4">
									<div class="col-12">
										<label for="settingsCurrentPassword" class="form-label">{{ __('Current Password') }}</label>
										<div class="input-group input-group-merge">
											<input type="password" name="current" class="form-control {{ $errors->has('current') ? 'is-invalid' : '' }}" id="settingsCurrentPassword" autocomplete="current-password">
											<span class="input-group-text cursor-pointer" data-toggle-password><i class="ti tabler-eye"></i></span>
										</div>
										@if ($errors->has('current'))<div class="text-danger small mt-1">{{ $errors->first('current') }}</div>@endif
									</div>
									<div class="col-md-6">
										<label for="password" class="form-label">{{ __('New Password') }}</label>
										<div class="input-group input-group-merge">
											<input type="password" name="password" class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}" id="password" autocomplete="new-password">
											<span class="input-group-text cursor-pointer" data-toggle-password><i class="ti tabler-eye"></i></span>
										</div>
										@if ($errors->has('password'))<div class="text-danger small mt-1">{{ $errors->first('password') }}</div>@endif
									</div>
									<div class="col-md-6">
										<label for="settingsConfirmPassword" class="form-label">{{ __('Confirm Password') }}</label>
										<div class="input-group input-group-merge">
											<input type="password" name="password_confirmation" class="form-control" id="settingsConfirmPassword" autocomplete="new-password">
											<span class="input-group-text cursor-pointer" data-toggle-password><i class="ti tabler-eye"></i></span>
										</div>
									</div>
								</div>
								<div class="d-flex justify-content-end mt-4 pt-3 border-top">
									<button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Change Password') }}</button>
								</div>
							</form>
						</div>
					</div>

					<div class="card">
						<div class="card-header border-bottom d-flex align-items-center justify-content-between">
							<div>
								<h5 class="mb-1">{{ __('Two-Factor Authentication') }}</h5>
								<small class="text-body-secondary">{{ __('Protect your account with an authenticator app.') }}</small>
							</div>
							<span class="badge bg-label-{{ $twoFactor ? 'success' : 'secondary' }}">{{ $twoFactor ? __('Enabled') : __('Disabled') }}</span>
						</div>
						<div class="card-body pt-4">
							<form method="POST" action="{{ route('user.settings.2fa') }}" class="mb-0">
								@csrf
								@if ($twoFactor)
									<button type="submit" name="action" class="btn btn-label-danger" value="disable"><i class="ti tabler-lock-open me-1"></i>{{ __('Disable Authenticator 2FA?') }}</button>
								@else
									<button type="submit" name="action" class="btn btn-primary" value="enable"><i class="ti tabler-shield-check me-1"></i>{{ __('Enable Authenticator 2FA?') }}</button>
								@endif
							</form>

							@if ($twoFactor && count($recoveryCodes))
								<div class="border rounded p-4 mt-4">
									<h6 class="mb-1">{{ __('Recovery Codes') }}</h6>
									<p class="small text-body-secondary mb-3">{{ __('You can use Recovery Codes if you accidentally delete the Google Authenticator app or lose your phone. Use these codes when logging in instead of the app') }}</p>
									<div class="row g-2">
										@foreach ($recoveryCodes as $code)
											<div class="col-6 col-md-3"><div class="badge bg-label-secondary w-100 p-2 font-monospace">{{ $code }}</div></div>
										@endforeach
									</div>
								</div>
							@endif
						</div>
					</div>
				</div>

				<div class="tab-pane fade" id="us-preferences" role="tabpanel">
					<div class="row g-4">
						<div class="col-12">
							<div class="card">
								<div class="card-header border-bottom">
									<h5 class="mb-1">{{ __('Select Timezone:') }}</h5>
									<small class="text-body-secondary">{{ __('Dates and schedules are shown in this timezone.') }}</small>
								</div>
								<div class="card-body pt-4">
									<form method="POST" action="{{ route('user.settings.timezone') }}">
										@csrf
										<label for="timezone" class="form-label">{{ __('Timezone') }}</label>
										<select name="timezone" id="timezone" class="form-select mb-4">
											@foreach (timezone_identifiers_list() as $timezone)
												<option value="{{ $timezone }}" @if ($account->timezone == $timezone) selected @endif>{{ $timezone }}</option>
											@endforeach
										</select>
										<div class="d-flex justify-content-end pt-3 border-top">
											<button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save Timezone') }}</button>
										</div>
									</form>
								</div>
							</div>
						</div>
						<div class="col-12">
							<div class="card">
								<div class="card-header border-bottom">
									<h5 class="mb-1">{{ __('Automatically delete message history:') }}</h5>
									<small class="text-body-secondary">{{ __('Keep your history clean by removing old messages automatically.') }}</small>
								</div>
								<div class="card-body pt-4">
									<form method="POST" action="{{ route('deleteHistory') }}">
										@csrf
										<label for="delete_history" class="form-label">{{ __('Delete After') }}</label>
										<select name="delete_history" id="delete_history" class="form-select mb-4">
											<option value="0" @if ($account->delete_history == 0) selected @endif>{{ __("Don't Delete") }}</option>
											@foreach (range(1, 30) as $number)
												<option value="{{ $number }}" @if ($number == $account->delete_history) selected @endif>{{ $number }} {{ __('In Days') }}</option>
											@endforeach
										</select>
										<div class="d-flex justify-content-end pt-3 border-top">
											<button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save') }}</button>
										</div>
									</form>
								</div>
							</div>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

	<script>
		document.addEventListener('DOMContentLoaded', function () {
			var field = document.getElementById('apiKeyField');
			document.getElementById('apiKeyToggle').addEventListener('click', function () {
				var hidden = field.style.webkitTextSecurity !== 'none';
				field.style.webkitTextSecurity = hidden ? 'none' : 'disc';
				this.querySelector('i').className = 'ti ' + (hidden ? 'tabler-eye-off' : 'tabler-eye');
			});
			document.getElementById('apiKeyCopy').addEventListener('click', function () {
				navigator.clipboard.writeText(field.value).then(function () { notyf.success('{{ __('Copied!') }}'); });
			});
			document.querySelectorAll('[data-toggle-password]').forEach(function (toggle) {
				toggle.addEventListener('click', function () {
					var input = toggle.parentElement.querySelector('input');
					var hidden = input.type === 'password';
					input.type = hidden ? 'text' : 'password';
					toggle.querySelector('i').className = 'ti ' + (hidden ? 'tabler-eye-off' : 'tabler-eye');
				});
			});
		});
	</script>
</x-layout-dashboard>
