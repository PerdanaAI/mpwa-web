<x-layout-dashboard title="{{__('Update Version')}}">
	@if (session()->has('alert'))
		<x-alert>
			@slot('type', session('alert')['type'])
			@slot('msg', session('alert')['msg'])
		</x-alert>
	@endif
	@if (session('status'))
		<div class="alert alert-success alert-dismissible" role="alert">{{ session('status') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
	@endif
	@if (session('error'))
		<div class="alert alert-danger alert-dismissible" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
	@endif

	@php
		$available = (bool) ($updateAvailable ?? false);
		$notes = $whatsNew ?? null;
	@endphp

	<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
		<div>
			<h4 class="mb-1">{{ __('Update Version') }}</h4>
			<p class="mb-0 text-body-secondary">{{ __('Keep your installation current with the latest features and fixes.') }}</p>
		</div>
	</div>

	<div class="row g-4">
		<div class="col-lg-4">
			<div class="card h-100">
				<div class="card-body text-center py-5">
					<div class="d-flex justify-content-center mb-3"><span class="avatar avatar-lg"><span class="avatar-initial rounded-circle bg-label-{{ $available ? 'warning' : 'success' }}"><i class="icon-base ti tabler-{{ $available ? 'cloud-upload' : 'circle-check' }} icon-lg"></i></span></span></div>
					<h5 class="mb-1">{{ $available ? __('A new version is available:') : __('You are using the latest version.') }}</h5>
					<div class="d-flex justify-content-center align-items-center gap-3 mt-3">
						<div><small class="text-body-secondary d-block">{{ __('Current') }}</small><span class="badge bg-label-secondary fs-6">v{{ config('app.version') }}</span></div>
						@if ($available)
							<i class="ti tabler-arrow-right text-body-secondary"></i>
							<div><small class="text-body-secondary d-block">{{ __('New') }}</small><span class="badge bg-label-success fs-6">v{{ $newVersion }}</span></div>
						@endif
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-8">
			<div class="card h-100">
				@if ($available)
					<div class="card-header border-bottom"><h5 class="mb-0"><i class="ti tabler-info-circle me-2"></i>{{ __("What's new") }}</h5></div>
					<div class="card-body">
						@if ($notes)
							<div class="mpwa-notes">{!! safe_html($notes) !!}</div>
						@else
							<p class="text-body-secondary mb-0">{{ __('No release notes were provided.') }}</p>
						@endif
						<div class="alert alert-warning d-flex align-items-start gap-2 mt-4 mb-0">
							<i class="ti tabler-alert-triangle mt-1"></i>
							<div>{!! __('<span class="text-danger">Note: Turn off <span class="text-primary">Nodejs</span> before continuing with the update, after the update is complete you can turn it back on</span>') !!}</div>
						</div>
					</div>
					<div class="card-footer border-top">
						<form method="POST" action="{{ route('update.install') }}" id="updateForm" class="d-flex justify-content-end">
							@csrf
							@if (($serverProtocol ?? '') == 'https' && ($updateSSL ?? false))
								<input type="hidden" name="ssl" value="ssl" />
							@endif
							@if ($before ?? false)<input type="hidden" name="before" value="1" />@endif
							@if ($after ?? false)<input type="hidden" name="after" value="1" />@endif
							<input type="hidden" name="version" value="{{ $newVersion }}" />
							<button type="submit" class="btn btn-primary" id="updateButton"><i class="ti tabler-cloud-upload me-1"></i>{{ __('Update') }}</button>
						</form>
					</div>
				@else
					<div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-5">
						<i class="ti tabler-shield-lock text-success mb-3" style="font-size:3.5rem"></i>
						<h5>{{ __('You are using the latest version.') }}</h5>
						<p class="text-body-secondary mb-0">{{ __('We check for updates automatically. Come back later for new releases.') }}</p>
					</div>
				@endif
			</div>
		</div>
	</div>

	<script>
		var form = document.getElementById('updateForm');
		if (form) form.addEventListener('submit', function () {
			var button = document.getElementById('updateButton');
			button.disabled = true;
			button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>{{ __("Updating...") }}';
		});
	</script>
</x-layout-dashboard>
