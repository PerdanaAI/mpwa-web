<header class="lp-nav">
	<div class="lp-container">
		<div class="lp-nav-inner">
			<a href="{{ url('') }}" class="lp-brand" aria-label="{{ config('config.site_name') }}"><x-index-logo></x-index-logo></a>
			<ul class="lp-links" id="lpLinks">
				<li><a href="{{ url('') }}#features">{{ __index('FEATURES') }}</a></li>
				<li><a href="{{ url('') }}#pricing">{{ __index('PRICING') }}</a></li>
				<li><a href="{{ url('') }}#contact">{{ __index('CONTACT_US') }}</a></li>
			</ul>
			<div class="lp-actions">
				<div class="dropdown">
					<button class="lp-icon-btn lp-lang" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}">
						<i class="icon-base ti tabler-world icon-md"></i><span class="d-none d-md-inline">{{ strtoupper(app()->getLocale()) }}</span>
					</button>
					<ul class="dropdown-menu dropdown-menu-end">
						@foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
						<li><a class="dropdown-item" rel="alternate" hreflang="{{ $localeCode }}" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}">{{ $properties['native'] }}</a></li>
						@endforeach
					</ul>
				</div>
				<div class="dropdown dropdown-style-switcher">
					<button class="lp-icon-btn" id="nav-theme" type="button" data-bs-toggle="dropdown" aria-label="Theme">
						<i class="icon-base ti tabler-sun icon-md theme-icon-active"></i>
						<span class="d-none" id="nav-theme-text">Toggle theme</span>
					</button>
					<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="nav-theme-text">
						<li><button type="button" class="dropdown-item align-items-center active" data-bs-theme-value="light" aria-pressed="false"><span><i class="icon-base ti tabler-sun icon-md me-3" data-icon="sun"></i>{{ __('Light') }}</span></button></li>
						<li><button type="button" class="dropdown-item align-items-center" data-bs-theme-value="dark" aria-pressed="true"><span><i class="icon-base ti tabler-moon-stars icon-md me-3" data-icon="moon-stars"></i>{{ __('Dark') }}</span></button></li>
						<li><button type="button" class="dropdown-item align-items-center" data-bs-theme-value="system" aria-pressed="false"><span><i class="icon-base ti tabler-device-desktop-analytics icon-md me-3" data-icon="device-desktop-analytics"></i>{{ __('System') }}</span></button></li>
					</ul>
				</div>
				@if (auth()->check())
					<a href="{{ route('home') }}" class="btn btn-primary"><i class="icon-base ti tabler-smart-home me-md-1"></i><span class="d-none d-md-inline">{{ __('Dashboard') }}</span></a>
				@else
					<a href="{{ route('login') }}" class="btn btn-primary"><i class="icon-base ti tabler-login-2 me-md-1"></i><span class="d-none d-md-inline">{{ __index('SIGN_IN') }}</span></a>
				@endif
				<button class="lp-icon-btn lp-menu-toggle" id="lpMenuToggle" type="button" aria-label="Menu"><i class="icon-base ti tabler-menu-2 icon-md"></i></button>
			</div>
		</div>
	</div>
</header>
