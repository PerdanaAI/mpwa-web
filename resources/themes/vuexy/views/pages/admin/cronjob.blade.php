<x-layout-dashboard title="{{__('Cronjob')}}">
	@if (session()->has('alert'))
		<x-alert>
			@slot('type', session('alert')['type'])
			@slot('msg', session('alert')['msg'])
		</x-alert>
	@endif

	@php
		$jobs = [
			['key' => 'blast', 'title' => __('Execute Start Blast'), 'route' => route('blast-start'), 'every' => '* * * * *', 'label' => __('Every 1 Min'), 'icon' => 'rocket', 'tone' => 'primary', 'window' => 180],
			['key' => 'userandhistory', 'title' => __('Execute User Subscribe, History, Order'), 'route' => route('subscription-check'), 'every' => '*/10 * * * *', 'label' => __('Every 10 Min'), 'icon' => 'user-check', 'tone' => 'danger', 'window' => 1200],
		];
		$lastRun = function (string $key) {
			$file = storage_path('app/cronjob/' . $key . '.txt');
			return is_file($file) ? (int) trim((string) file_get_contents($file)) : null;
		};
	@endphp

	<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
		<div>
			<h4 class="mb-1">{{ __('Cronjob') }}</h4>
			<p class="mb-0 text-body-secondary">{{ __('Add these two commands to your server scheduler so campaigns and subscriptions keep running.') }}</p>
		</div>
	</div>

	<div class="row g-5">
		@foreach ($jobs as $job)
			@php
				$ran = $lastRun($job['key']);
				$healthy = $ran && (time() - $ran) <= $job['window'];
				$command = $cron_path . ' -s "' . $job['route'] . '" >/dev/null 2>&1';
			@endphp
			<div class="col-12">
				<div class="card">
					<div class="card-body p-5">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-4 mb-5">
							<div class="d-flex align-items-center gap-4">
								<span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $job['tone'] }}"><i class="icon-base ti tabler-{{ $job['icon'] }} icon-lg"></i></span></span>
								<div>
									<h5 class="mb-1">{{ $job['title'] }}</h5>
									<span class="text-body-secondary">{{ $job['label'] }}</span>
								</div>
							</div>
							<span class="badge bg-label-{{ $healthy ? 'success' : ($ran ? 'warning' : 'secondary') }} fs-6 px-3 py-2">{{ $healthy ? __('Running') : ($ran ? __('Delayed') : __('Never ran')) }}</span>
						</div>

						<div class="row g-4 mb-5">
							<div class="col-md-4">
								<small class="text-body-secondary d-block mb-2">{{ __('Schedule') }}</small>
								<code class="px-3 py-2 bg-dark text-white rounded fs-6">{{ $job['every'] }}</code>
							</div>
							<div class="col-md-4">
								<small class="text-body-secondary d-block mb-2">{{ __('Last run') }}</small>
								<span class="fw-medium">{{ $ran ? \Carbon\Carbon::createFromTimestamp($ran)->timezone(auth()->user()->timezone ?? config('app.timezone'))->format('Y-m-d H:i:s') : '—' }}</span>
							</div>
							<div class="col-md-4">
								<small class="text-body-secondary d-block mb-2">{{ __('Interval') }}</small>
								<span class="fw-medium">{{ $job['label'] }}</span>
							</div>
						</div>

						<small class="text-body-secondary d-block mb-2">{{ __('Command') }}</small>
						<div class="position-relative">
							<pre class="bg-dark text-white rounded-3 mb-0" style="padding:1.5rem 4.5rem 1.5rem 1.5rem;white-space:pre-wrap;word-break:break-all;line-height:1.9;font-size:.9rem"><code class="text-white" id="cmd-{{ $job['key'] }}">{{ $command }}</code></pre>
							<button type="button" class="btn btn-icon btn-dark position-absolute top-0 end-0 m-3" data-copy="#cmd-{{ $job['key'] }}" aria-label="{{ __('Copy') }}"><i class="ti tabler-copy"></i></button>
						</div>
					</div>
				</div>
			</div>
		@endforeach
	</div>

	<div class="card mt-4">
		<div class="card-body d-flex align-items-start gap-3">
			<i class="ti tabler-info-circle text-info fs-3"></i>
			<div class="small text-body-secondary">
				{!! __('On cPanel open Cron Jobs, paste the schedule and the command. On a VPS run :edit and add each line as :format.', ['edit' => '<code>crontab -e</code>', 'format' => '<code>schedule command</code>']) !!}
			</div>
		</div>
	</div>

	<script>
		document.addEventListener('DOMContentLoaded', function () {
			document.querySelectorAll('[data-copy]').forEach(function (button) {
				button.addEventListener('click', function () {
					navigator.clipboard.writeText(document.querySelector(button.dataset.copy).textContent.trim()).then(function () { notyf.success('{{ __("Copied!") }}'); });
				});
			});
		});
	</script>
</x-layout-dashboard>
