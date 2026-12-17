<!DOCTYPE html>

<html
  lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class="layout-navbar-fixed layout-menu-fixed layout-compact"
  dir="{{ in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}"
  data-skin="default"
  data-assets-path="{{asset('/')}}"
  data-template="vuexy-magd"
  data-bs-theme="light">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{{ $title }} | {{ config('config.site_name') }}</title>
    <link rel="icon" href="{{ asset('img/favicon/favicon.ico') }}" type="image/png" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&amp;display=swap"
      rel="stylesheet" />
    @if (in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']))
    <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    @endif


    <link rel="stylesheet" href="{{ asset('vendor/fonts/iconify-icons.css') }}?v={{ @filemtime(public_path('themes/vuexy/vendor/fonts/iconify-icons.css')) }}" />

    <!-- Core CSS -->

    <link rel="stylesheet" href="{{ asset('vendor/libs/node-waves/node-waves.css') }}?v={{config('app.version')}}" />

    <link rel="stylesheet" href="{{ asset('vendor/libs/pickr/pickr-themes.css') }}?v={{config('app.version')}}" />

    <link rel="stylesheet" href="{{ asset('vendor/css/core.css') }}?v={{config('app.version')}}" />
    <link rel="stylesheet" href="{{ asset('css/default.css') }}?v={{ @filemtime(public_path('themes/vuexy/css/default.css')) }}" />

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="{{ asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}?v={{config('app.version')}}" />

    <!-- endbuild -->
	
	<link rel="stylesheet" href="{{ asset('vendor/libs/apex-charts/apex-charts.css') }}?v={{config('app.version')}}" />
    <link rel="stylesheet" href="{{ asset('vendor/libs/swiper/swiper.css') }}?v={{config('app.version')}}" />
	<link rel="stylesheet" href="{{ asset('vendor/libs/notyf/notyf.css') }}?v={{config('app.version')}}" />

    <!-- Page CSS -->
	<link rel="stylesheet" href="{{ asset('vendor/css/pages/cards-advance.css') }}?v={{config('app.version')}}" />

    <!-- Helpers -->
    <script>
      (function () {
        var color = '#262626';
        try {
          var stale = /^templateCustomizer-.*--(Color|Skin|SemiDark|LayoutCollapsed|FixedNavbarOption|HeaderType|ContentLayout|LayoutFooterFixed)$/;
          for (var j = localStorage.length - 1; j >= 0; j--) { var k = localStorage.key(j); if (stale.test(k)) localStorage.removeItem(k); }
          for (var i = 0; i < localStorage.length; i++) {
            var key = localStorage.key(i);
            if (/^templateCustomizer-.*--Color$/.test(key) && /^#[0-9a-f]{6}$/i.test(localStorage.getItem(key) || '')) color = localStorage.getItem(key);
          }
        } catch (e) {}
        var r = parseInt(color.slice(1, 3), 16), g = parseInt(color.slice(3, 5), 16), b = parseInt(color.slice(5, 7), 16);
        var contrast = (r * 299 + g * 587 + b * 114) / 1000 >= 150 ? '#000' : '#fff';
        var style = document.createElement('style');
        style.id = 'custom-css';
        style.textContent = ':root, [data-bs-theme=light], [data-bs-theme=dark] { --bs-primary: ' + color + '; --bs-primary-rgb: ' + r + ', ' + g + ', ' + b + '; --bs-primary-bg-subtle: color-mix(in sRGB, var(--bs-paper-bg, #fff) 84%, ' + color + '); --bs-primary-border-subtle: rgba(' + r + ', ' + g + ', ' + b + ', 0.2); --bs-primary-contrast: ' + contrast + '; }';
        document.head.appendChild(style);
        if (color.toLowerCase() === '#262626') {
          var dark = document.createElement('style');
          dark.id = 'mpwa-dark-primary';
          dark.textContent = '[data-bs-theme=dark] { --bs-primary: #e6e6ec; --bs-primary-rgb: 230, 230, 236; --bs-primary-bg-subtle: color-mix(in sRGB, var(--bs-paper-bg, #2f3349) 84%, #e6e6ec); --bs-primary-border-subtle: rgba(230, 230, 236, 0.2); --bs-primary-contrast: #1d1d21; }';
          document.head.appendChild(dark);
        }
      })();
    </script>
    <script src="{{ asset('vendor/js/helpers.js') }}?v={{config('app.version')}}"></script>
    <script src="{{ asset('vendor/js/template-customizer.js') }}?v={{ @filemtime(public_path('themes/vuexy/vendor/js/template-customizer.js')) }}"></script>

    <script src="{{ asset('js/config.js') }}?v={{config('app.version')}}"></script>
	
	<meta name="csrf-token" content="{{ csrf_token() }}" />
  </head>

  <body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
      <div class="layout-container">
		<x-aside></x-aside>

        <!-- Layout container -->
        <div class="layout-page">
          <!-- Header -->
		  <x-header></x-header>
		  <!-- / Header -->

          <!-- Content wrapper -->
          <div class="content-wrapper">
		  
            <!-- Content -->
            <div class="container-xxl flex-grow-1 container-p-y">
              @php
                $_updateNewVersion = null;
                $_updatePluginCount = 0;
                if (auth()->check() && auth()->user()->level === 'admin') {
                    $__status = app(\App\Services\UpdateCheckService::class)->getStatus();
                    $_updateNewVersion = $__status['new_version'];
                    $_updatePluginCount = count($__status['plugin_updates']);
                }
              @endphp
              @if ($_updateNewVersion)
                <div class="alert alert-danger d-flex align-items-center mb-4">
                  <i class="ti tabler-refresh-alert fs-4 me-2"></i>
                  {{ __('A new version is available:') }} <strong class="ms-1">v{{ $_updateNewVersion }}</strong>
                  <a href="{{ route('update') }}" class="ms-2 fw-medium">{{ __('Click Here') }}</a>
                </div>
              @endif
              @if ($_updatePluginCount > 0)
                <div class="alert alert-warning d-flex align-items-center mb-4">
                  <i class="ti tabler-puzzle fs-4 me-2"></i>
                  {{ trans_choice(':count plugin has an update available.|:count plugins have updates available.', $_updatePluginCount, ['count' => $_updatePluginCount]) }}
                  <a href="{{ route('admin.plugins.index') }}" class="ms-2 fw-medium">{{ __('View Plugins') }}</a>
                </div>
              @endif
              {{ $slot }}
            </div>
            <!-- / Content -->
			
			@php
			  $enabledPlugins = \App\Models\Plugin::where('is_enabled', true)->pluck('slug');
			@endphp
			@foreach($enabledPlugins as $pluginSlug)
			  @includeIf("{$pluginSlug}::components.layout")
			@endforeach

            <!-- Footer -->
            <footer class="content-footer footer bg-footer-theme">
              <div class="container-xxl">
                <div
                  class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
                  <div class="text-body">
                    ©
                    <script>
                      document.write(new Date().getFullYear());
                    </script>
                    , {{config('config.footer_name')}}
                  </div>
                  <div class="d-none d-lg-inline-block">
                    {!! config('config.footer_copyright') !!}
                  </div>
                </div>
              </div>
            </footer>
            <!-- / Footer -->

            <div class="content-backdrop fade"></div>
          </div>
          <!-- Content wrapper -->
        </div>
        <!-- / Layout page -->
      </div>

      <!-- Overlay -->
      <div class="layout-overlay layout-menu-toggle"></div>

      <!-- Drag Target Area To SlideIn Menu On Small Screens -->
      <div class="drag-target"></div>
    </div>
    <!-- / Layout wrapper -->

    <!-- Core JS -->

    <script src="{{ asset('vendor/libs/jquery/jquery.js') }}?v={{config('app.version')}}"></script>

    <script src="{{ asset('vendor/libs/popper/popper.js') }}?v={{config('app.version')}}"></script>
    <script src="{{ asset('vendor/js/bootstrap.js') }}?v={{config('app.version')}}"></script>
    <script src="{{ asset('vendor/libs/node-waves/node-waves.js') }}?v={{config('app.version')}}"></script>

    <script src="{{ asset('vendor/libs/@algolia/autocomplete-js.js') }}?v={{config('app.version')}}"></script>

    <script src="{{ asset('vendor/libs/pickr/pickr.js') }}?v={{config('app.version')}}"></script>

    <script src="{{ asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}?v={{config('app.version')}}"></script>

    <script src="{{ asset('vendor/libs/hammer/hammer.js') }}?v={{config('app.version')}}"></script>
	
    <script src="{{ asset('vendor/js/menu.js') }}?v={{config('app.version')}}"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
	
	<script src="{{ asset('vendor/libs/apex-charts/apexcharts.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('vendor/libs/notyf/notyf.js') }}?v={{config('app.version')}}"></script>
	<script>var notyf = new Notyf({duration: 3000,position: {x: 'right',y: 'top',}});</script>

    <!-- Main JS -->
	<script>
		let Translate = {};
		Translate.placeholder = '{{__("Search [CTRL + K]")}}';
		Translate.no_result = '{{__("No results found")}}';
	</script>
    <script src="{{ asset('js/main.js') }}?v={{config('app.version')}}"></script>

    <!-- Page JS -->
	<script src="{{ asset('js/dashboards-analytics.js') }}?v={{config('app.version')}}"></script>
	
		<script>
	if (typeof TemplateCustomizer !== 'undefined') {
		TemplateCustomizer.LANGUAGES["{{ str_replace('_', '-', app()->getLocale()) }}"] = {
			panel_header: '{{__("Template Customizer")}}',
			panel_sub_header: '{{__("Customize and preview in real time")}}',
			theming_header: '{{__("Theming")}}',
			color_label: '{{__("Primary Color")}}',
			theme_label: '{{__("Theme")}}',
			skin_label: '{{__("Skins")}}',
			semiDark_label: '{{__("Semi Dark")}}',
			layout_header: '{{__("Layout")}}',
			layout_label: '{{__("Menu (Navigation)")}}',
			layout_header_label: '{{__("Header Types")}}',
			content_label: '{{__("Content")}}',
			layout_navbar_label: '{{__("Navbar Type")}}',
			direction_label: '{{__("Direction")}}'
		};
	  window.templateCustomizer = new TemplateCustomizer({
		displayCustomizer: false,
		defaultMenuCollapsed: false,
		defaultNavbarType: 'sticky',
		defaultHeaderType: 'static',
		defaultPrimaryColor: '#262626',
		lang: '{{ str_replace('_', '-', app()->getLocale()) }}',
		controls: [
		  'color',
		  'theme',
		  'semiDark',
		  'layoutCollapsed',
		  'layoutNavbarOptions',
		  'headerType',
		]
	  });
	}
	</script>
  </body>
</html>
