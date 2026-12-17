<!doctype html>

<html
  lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class="layout-wide customizer-hide"
  dir="{{ in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}"
  data-skin="default"
  data-assets-path="{{asset('/')}}"
  data-template="vuexy-magd"
  data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{config('config.site_name')}} ,Whatsapp gateway Multi device Beta version">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="keywords" content="waapi,wa gateway, whatsapp blast, wamp, mpwa, m pedia wa gateway, wa gateway m pedia, ">

    <title>{{ $title }} | {{config('config.site_name')}}</title>
	
	<link rel="icon" href="{{ asset('img/favicon/favicon.ico') }}" type="image/png" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&amp;display=swap" rel="stylesheet" />
    @if (in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']))
    <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    @endif


    <link rel="stylesheet" href="{{asset('vendor/fonts/iconify-icons.css')}}?v={{ @filemtime(public_path('themes/vuexy/vendor/fonts/iconify-icons.css')) }}" />

    <!-- Core CSS -->

    <link rel="stylesheet" href="{{asset('vendor/libs/node-waves/node-waves.css')}}?v={{config('app.version')}}" />

    <link rel="stylesheet" href="{{asset('vendor/libs/pickr/pickr-themes.css')}}?v={{config('app.version')}}" />

    <link rel="stylesheet" href="{{asset('vendor/css/core.css')}}?v={{config('app.version')}}" />
    <link rel="stylesheet" href="{{asset('css/default.css')}}?v={{config('app.version')}}" />

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="{{asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.css')}}?v={{config('app.version')}}" />

    <!-- endbuild -->

    <!-- Vendor -->
    <link rel="stylesheet" href="{{asset('vendor/libs/@form-validation/form-validation.css')}}?v={{config('app.version')}}" />

    <!-- Page CSS -->
    <!-- Page -->
    <link rel="stylesheet" href="{{asset('vendor/css/pages/page-auth.css')}}?v={{config('app.version')}}" />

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
    <script src="{{asset('vendor/js/helpers.js')}}?v={{config('app.version')}}"></script>
    <script src="{{asset('vendor/js/template-customizer.js')}}?v={{ @filemtime(public_path('themes/vuexy/vendor/js/template-customizer.js')) }}"></script>

    <script src="{{asset('js/config.js')}}?v={{config('app.version')}}"></script>
  </head>

  <body>
    <!-- Content -->

    {{ $slot }}

    <!-- / Content -->

    <!-- Core JS -->

    <script src="{{asset('vendor/libs/jquery/jquery.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/libs/popper/popper.js')}}?v={{config('app.version')}}"></script>
    <script src="{{asset('vendor/js/bootstrap.js')}}?v={{config('app.version')}}"></script>
    <script src="{{asset('vendor/libs/node-waves/node-waves.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/libs/@algolia/autocomplete-js.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/libs/pickr/pickr.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/libs/hammer/hammer.js')}}?v={{config('app.version')}}"></script>

    <script src="{{asset('vendor/js/menu.js')}}?v={{config('app.version')}}"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="{{asset('vendor/libs/@form-validation/popular.js')}}?v={{config('app.version')}}"></script>
    <script src="{{asset('vendor/libs/@form-validation/bootstrap5.js')}}?v={{config('app.version')}}"></script>
    <script src="{{asset('vendor/libs/@form-validation/auto-focus.js')}}?v={{config('app.version')}}"></script>

    <!-- Main JS -->
	<script>
		let Translate = {};
		Translate.placeholder = '{{__("Search [CTRL + K]")}}';
		Translate.no_result = '{{__("No results found")}}';
	</script>
    <script src="{{asset('js/main.js')}}?v={{config('app.version')}}"></script>
	
	<script>
	if (typeof TemplateCustomizer !== 'undefined') {
		TemplateCustomizer.LANGUAGES.{{ str_replace('_', '-', app()->getLocale()) }} = {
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
