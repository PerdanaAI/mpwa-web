<x-layout-dashboard title="{{__('Home')}}">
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
		@php
			$isAdmin = $user->level === 'admin';
			$planName = $isAdmin ? __('Administrator') : ($user->plan_name ?? __('No Plan'));
			$planExpire = $isAdmin ? null : ($user->subscription_expired ?? null);
			$sentTotal = (int) $user->message_histories_count;
			$remaining = $isAdmin ? null : (int) ($user->plan_data['messages_limit'] ?? 0);
			$deviceLimit = (int) ($user->limit_device ?? 0);
			$devicesUsed = (int) ($user->devices_count ?? 0);
			$devicePercent = $deviceLimit > 0 ? min(100, round($devicesUsed / $deviceLimit * 100)) : 0;
			$blastTotal = $user->blasts_success + $user->blasts_failed + $user->blasts_pending;
			$successRate = $blastTotal > 0 ? round(($user->blasts_success / $blastTotal) * 100, 1) : 0;
			$share = fn ($value) => $blastTotal > 0 ? round($value / $blastTotal * 100, 2) : 0;
			$hour = (int) now(auth()->user()->timezone ?? config('app.timezone'))->format('G');
			$greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
		@endphp

		<div class="col-12">
			<div class="card border-0 text-white mpwa-hero" style="background:#1d1d21">
				<div class="card-body py-4">
					<div class="row align-items-center g-4">
						<div class="col-lg-7">
							<div class="d-flex align-items-center gap-3">
								<span class="avatar avatar-xl"><span class="avatar-initial rounded-circle bg-white text-dark fs-4">{{ strtoupper(mb_substr($user->username, 0, 2)) }}</span></span>
								<div class="min-w-0">
									<small class="d-block opacity-75">{{ $greeting }}</small>
									<h4 class="mb-2 text-truncate text-white">{{ $user->username }}</h4>
									<div class="d-flex flex-wrap align-items-center gap-2">
										<span class="badge bg-white text-dark"><i class="ti tabler-crown me-1"></i>{{ $planName }}</span>
										<span class="badge" style="background:rgba(255,255,255,.14);color:#fff"><i class="ti tabler-calendar me-1"></i>{{ $isAdmin ? __('Unlimited') : ($planExpire ? \Carbon\Carbon::parse($planExpire)->format('Y-m-d') : '—') }}</span>
										<span class="badge " style="background:rgba(255,255,255,.14);color:#fff"><i class="ti tabler-device-mobile me-1"></i>{{ $devicesUsed }} / {{ $deviceLimit }} {{ __('Devices') }}</span>
									</div>
								</div>
							</div>
						</div>
						<div class="col-lg-5">
							<div class="d-flex flex-wrap gap-2 justify-content-lg-end">
								<a href="{{ route('messagetest') }}" class="btn btn-white"><i class="ti tabler-send me-1"></i>{{ __('Single Message') }}</a>
								<a href="{{ route('campaign.create') }}" class="btn btn-hero-outline"><i class="ti tabler-speakerphone me-1"></i>{{ __('Create Campaign') }}</a>
								<a href="{{ route('devices') }}" class="btn btn-hero-outline"><i class="ti tabler-device-mobile me-1"></i>{{ __('Devices') }}</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xl-3 col-sm-6">
			<div class="card h-100"><div class="card-body">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<span class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-send icon-md"></i></span></span>
					<small class="text-body-secondary">{{ __('All Messages Sent') }}</small>
				</div>
				<h3 class="mb-1">{{ number_format($sentTotal) }}</h3>
				<small class="text-body-secondary">{{ __('Overview of your usage') }}</small>
			</div></div>
		</div>
		<div class="col-xl-3 col-sm-6">
			<div class="card h-100"><div class="card-body">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<span class="avatar"><span class="avatar-initial rounded bg-label-success"><i class="icon-base ti tabler-message-circle icon-md"></i></span></span>
					<small class="text-body-secondary">{{ __('Remaining') }}</small>
				</div>
				<h3 class="mb-1">{{ $isAdmin ? '∞' : number_format($remaining) }}</h3>
				<small class="text-body-secondary">{{ __('Messages') }}</small>
			</div></div>
		</div>
		<div class="col-xl-3 col-sm-6">
			<div class="card h-100"><div class="card-body">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<span class="avatar"><span class="avatar-initial rounded bg-label-info"><i class="icon-base ti tabler-devices icon-md"></i></span></span>
					<small class="text-body-secondary">{{ __('Devices Overview') }}</small>
				</div>
				<h3 class="mb-2">{{ $devicesUsed }} <small class="text-body-secondary fs-6">/ {{ $deviceLimit }}</small></h3>
				<div class="progress" style="height:6px"><div class="progress-bar bg-info" style="width: {{ $devicePercent }}%"></div></div>
			</div></div>
		</div>
		<div class="col-xl-3 col-sm-6">
			<div class="card h-100"><div class="card-body">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<span class="avatar"><span class="avatar-initial rounded bg-label-warning"><i class="icon-base ti tabler-speakerphone icon-md"></i></span></span>
					<small class="text-body-secondary">{{ __('Campaigns') }}</small>
				</div>
				<h3 class="mb-1">{{ number_format($user->campaigns_count) }}</h3>
				<small class="text-body-secondary">{{ __('Blast/Bulk') }}</small>
			</div></div>
		</div>

		<div class="col-xl-8">
			<div class="card h-100">
				<div class="card-header d-flex align-items-start justify-content-between">
					<div>
						<h5 class="mb-1">{{ __('Blast/Bulk') }}</h5>
						<small class="text-body-secondary">{{ __('Total :successRate% successful message rate', ['successRate' => $successRate]) }}</small>
					</div>
					<span class="badge bg-label-primary fs-6">{{ number_format($blastTotal) }}</span>
				</div>
				<div class="card-body">
					<div class="progress mb-4" style="height:12px">
						<div class="progress-bar bg-success" style="width: {{ $share($user->blasts_success) }}%"></div>
						<div class="progress-bar bg-warning" style="width: {{ $share($user->blasts_pending) }}%"></div>
						<div class="progress-bar bg-danger" style="width: {{ $share($user->blasts_failed) }}%"></div>
					</div>
					<div class="row g-3">
						@foreach ([[__('Sent'), $user->blasts_success, 'success'], [__('Wait'), $user->blasts_pending, 'warning'], [__('Fail'), $user->blasts_failed, 'danger']] as [$label, $count, $tone])
							<div class="col-sm-4">
								<div class="d-flex align-items-center gap-3 p-3 border rounded">
									<span class="badge badge-dot bg-{{ $tone }}"></span>
									<div><small class="text-body-secondary d-block">{{ $label }}</small><h5 class="mb-0">{{ number_format($count) }}</h5></div>
								</div>
							</div>
						@endforeach
					</div>
				</div>
			</div>
		</div>
		<div class="col-xl-4">
			<div class="card h-100">
				<div class="card-header"><h5 class="mb-0">{{ __('Plan') }}</h5></div>
				<div class="card-body d-flex flex-column gap-3">
					<div class="d-flex align-items-center justify-content-between"><span class="text-body-secondary"><i class="ti tabler-package me-2"></i>{{ __('Plan') }}</span><strong>{{ $planName }}</strong></div>
					<div class="d-flex align-items-center justify-content-between"><span class="text-body-secondary"><i class="ti tabler-calendar me-2"></i>{{ __('Expiry') }}</span><strong>{{ $isAdmin ? __('Unlimited') : ($planExpire ? \Carbon\Carbon::parse($planExpire)->format('Y-m-d') : __('N/A')) }}</strong></div>
					<div class="d-flex align-items-center justify-content-between"><span class="text-body-secondary"><i class="ti tabler-circle-check me-2"></i>{{ __('Available') }}</span><strong>{{ max($deviceLimit - $devicesUsed, 0) }}</strong></div>
					<div class="d-flex align-items-center justify-content-between"><span class="text-body-secondary"><i class="ti tabler-shield-check me-2"></i>{{ __('status') }}</span><span class="badge bg-label-{{ ($user->subscription_status ?? '') === 'Expired' ? 'danger' : 'success' }}">{{ $user->subscription_status }}</span></div>
				</div>
			</div>
		</div>

@if($user->level == 'admin')
@php
  $diskTotal = null;
  $diskFree = null;
  try {
    $diskTotal = disk_total_space('/');
    $diskFree      = disk_free_space('/');
  } catch (Throwable $e) {
    $diskTotal = disk_total_space(__DIR__);
    $diskFree      = disk_free_space(__DIR__);
  }
  $diskUsed      = $diskTotal - $diskFree;
  $diskTotalGB   = number_format($diskTotal/1024/1024/1024,1);
  $diskUsedGB    = number_format($diskUsed/1024/1024/1024,1);
  $diskPercent   = round($diskUsed / $diskTotal * 100);
  $phpVersion    = phpversion();
  $mysqlVersion  = DB::selectOne('SELECT VERSION() AS version')->version;
  $laravelVersion = Illuminate\Foundation\Application::VERSION;
@endphp

  <!-- System Resources -->
  <div class="col-md-6">
    <div class="row gx-4 gy-4">
      <!-- System Resources -->
      <div class="col-12">
        <div class="card h-100">
          <div class="card-header pb-0">
            <h5 class="mb-1">{{__('System Resources')}}</h5>
            <small class="text-muted">{{__('Live Memory & Disk')}}</small>
          </div>
          <div class="card-body">
            <div class="row g-4">
              <!-- RAM -->
              <div class="col-12 col-sm-6">
                <div class="d-flex align-items-center mb-2">
                  <div class="bg-label-primary rounded p-2 me-3">
                    <i class="icon-base ti tabler-device-sd-card fs-3"></i>
                  </div>
                  <div class="w-100">
                    <h5 class="mb-1">
                      <span id="ramUsed">--</span> / <span id="ramTotal">--</span> {{__('MB')}}
                    </h5>
                    <div class="d-flex justify-content-between small text-muted mb-1">
                      <span>{{__('RAM Usage')}}</span>
                      <span><span id="ramPercent">--</span>%</span>
                    </div>
                    <div class="progress" style="height:6px">
                      <div id="ramProgressBar" class="progress-bar bg-primary" style="width:0%"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mt-2">
                      <span>{{__('Free RAM')}}</span>
                      <span><span id="ramFree">--</span> {{__('MB')}}</span>
                    </div>
                  </div>
                </div>
              </div>
              <!-- Disk -->
              <div class="col-12 col-sm-6">
                <div class="d-flex align-items-center">
                  <div class="bg-label-info rounded p-2 me-3">
                    <i class="icon-base ti tabler-stack-2 fs-3"></i>
                  </div>
                  <div class="w-100">
                    <h5 class="mb-1">{{ $diskUsedGB }} / {{ $diskTotalGB }} {{__('GB')}}</h5>
                    <div class="d-flex justify-content-between small text-muted mb-1">
                      <span>{{__('Disk Usage')}}</span>
                      <span>{{ $diskPercent }}%</span>
                    </div>
                    <div class="progress" style="height:6px">
                      <div class="progress-bar bg-info" style="width:{{ $diskPercent }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mt-2">
                      <span>{{__('Free Disk')}}</span>
                      <span>{{ number_format($diskFree/1024/1024/1024,1) }} {{__('GB')}}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Server Info -->
      <div class="col-12">
        <div class="card h-100">
          <div class="card-header pb-0">
            <h5 class="mb-1">{{__('Server Info')}}</h5>
            <small class="text-muted">{{__('Environment Versions')}}</small>
          </div>
          <div class="card-body">
            <div class="row gy-3">
              <div class="col-12 col-sm-4 d-flex align-items-center">
                <div class="bg-label-warning rounded p-2 me-3">
                  <i class="icon-base ti tabler-brand-php fs-3"></i>
                </div>
                <div>
                  <h6 class="mb-1">{{__('PHP')}}</h6>
                  <small class="text-muted">{{ $phpVersion }}</small>
                </div>
              </div>
              <div class="col-12 col-sm-4 d-flex align-items-center">
                <div class="bg-label-success rounded p-2 me-3">
                  <i class="icon-base ti tabler-server fs-3"></i>
                </div>
                <div>
                  <h6 class="mb-1">{{__('Laravel')}}</h6>
                  <small class="text-muted">{{ $laravelVersion }}</small>
                </div>
              </div>
              <div class="col-12 col-sm-4 d-flex align-items-center">
                <div class="bg-label-danger rounded p-2 me-3">
                  <i class="icon-base ti tabler-database fs-3"></i>
                </div>
                <div>
                  <h6 class="mb-1">{{__('MySQL')}}</h6>
                  <small class="text-muted">{{ $mysqlVersion }}</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>        
  </div>

  <!-- CPU Usage (unchanged) -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header pb-0">
        <h5 class="mb-1">{{__('CPU Usage')}}</h5>
        <small class="text-muted">{{__('Real-time Processor Load')}}</small>
      </div>
      <div class="card-body d-flex flex-column align-items-center">
		  <div id="cpuusage"></div>
		  <div class="mt-3 text-center">
			<small id="cpuInfo" class="text-muted">--</small>
		  </div>
	  </div>
    </div>
  </div>


<script src="{{ asset('js/socket.io/socket.io.min.js') }}" crossorigin="anonymous"></script>
<script>
  if ('{{ env('TYPE_SERVER') }}' === 'hosting') {
	socket = io({ auth: { token: '{{ node_socket_token() }}' } });
  } else {
	socket = io('{{ env("WA_URL_SERVER") }}', {
        transports: ['websocket', 'polling'],
                auth: { token: '{{ node_socket_token() }}' }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
	socket.emit('specs', {});
    const cpuEl = document.getElementById('cpuusage');
    const cpuChart = new ApexCharts(cpuEl, {
      series: [0],
	  labels: ['CPU'],
      chart: { type: 'radialBar', height: 300 },
      plotOptions: {
        radialBar: {
          hollow: { size: '65%' },
          startAngle: -140,
          endAngle: 140,
          track: { background: '#f0f0f0', strokeWidth: '100%' },
          dataLabels: {
            name: {
              offsetY: -20,
              color: config.colors.textMuted,
              fontSize: '13px',
              fontWeight: '400'
            },
            value: {
              offsetY: 10,
              color: config.colors.headingColor,
              fontSize: '38px',
              fontWeight: '400'
            }
          }
        }
      },
      colors: [config.colors.primary]
    });
    cpuChart.render();

    socket.on('serverStats', data => {
      const used = parseInt(data.ram_used);
       const total = parseInt(data.ram_total);
			const free  = data.ram_free;
            const pct   = Math.round(used / total * 100);
			const model = data.cpu_model;
		  const cores = data.cpu_name;
		  document.getElementById('ramUsed').innerText  = used.toLocaleString();
		  document.getElementById('ramTotal').innerText = total.toLocaleString();
		  document.getElementById('ramFree').innerText   = free.toLocaleString();
		  document.getElementById('ramPercent').innerText = pct;
		  document.getElementById('ramProgressBar').style.width = pct + '%';
		  document.getElementById('cpuInfo').innerText = `${model} ${cores} Core`;

      cpuChart.updateSeries([parseFloat(data.cpu)]);
    });
  });
</script>
@endif

@php
  $enabledPlugins = \App\Models\Plugin::where('is_enabled', true)->pluck('slug');
@endphp
@foreach($enabledPlugins as $pluginSlug)
  @includeIf("{$pluginSlug}::components.home")
@endforeach
</div>
</x-layout-dashboard>