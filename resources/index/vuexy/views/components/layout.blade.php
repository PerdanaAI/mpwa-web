<!DOCTYPE html>

<html
  lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class=""
  dir="{{ in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}"
  data-skin="default"
  data-assets-path="{{asset_index('/')}}/"
  data-template="vuexy-magd"
  data-bs-theme="light">

<head>
    <meta charset="utf-8" />
    <title>{{ config('config.site_name') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <!-- favicon -->
    <link rel="shortcut icon" href="{{ asset_index('img/favicon/favicon.ico') }}">
    <!-- css -->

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
    <!-- build:css assets/vendor/css/theme.css  -->
    <link rel="stylesheet" href="{{ asset_index('vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ asset_index('vendor/libs/pickr/pickr-themes.css') }}" />
    <link rel="stylesheet" href="{{ asset_index('vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset_index('css/demo.css') }}" />
    <!-- Vendors CSS -->

    <!-- endbuild -->
    <link rel="stylesheet" href="{{ asset_index('css/landing.css') }}?v={{ @filemtime(public_path('index/vuexy/css/landing.css')) }}" />
    <!-- Helpers -->
    <script>
      (function () {
        var color = '#262626';
        var r = 38, g = 38, b = 38;
        var style = document.createElement('style');
        style.id = 'custom-css';
        style.textContent = ':root, [data-bs-theme=light], [data-bs-theme=dark] { --bs-primary: ' + color + '; --bs-primary-rgb: ' + r + ', ' + g + ', ' + b + '; --bs-primary-bg-subtle: color-mix(in sRGB, var(--bs-paper-bg, #fff) 84%, ' + color + '); --bs-primary-border-subtle: rgba(' + r + ', ' + g + ', ' + b + ', 0.2); --bs-primary-contrast: #fff; }';
        document.head.appendChild(style);
        var dark = document.createElement('style');
        dark.id = 'mpwa-dark-primary';
        dark.textContent = '[data-bs-theme=dark] { --bs-primary: #e6e6ec; --bs-primary-rgb: 230, 230, 236; --bs-primary-bg-subtle: color-mix(in sRGB, var(--bs-paper-bg, #2f3349) 84%, #e6e6ec); --bs-primary-border-subtle: rgba(230, 230, 236, 0.2); --bs-primary-contrast: #1d1d21; }';
        document.head.appendChild(dark);
      })();
    </script>
    <script src="{{ asset_index('vendor/js/helpers.js') }}"></script>
    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->
    <!--? Template customizer: To hide customizer set displayCustomizer value false in config.js.  -->
    <script src="{{ asset_index('vendor/js/template-customizer.js') }}"></script>
    <!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->
    <script src="{{ asset_index('js/front-config.js') }}"></script>
    {{-- csrf --}}
    <meta name="csrf-token" content="{{ csrf_token() }}" />
</head>

<body>
    <x-index-header></x-index-header>


    <!-- Sections:Start -->
    <main>
        {{ $slot }}
    </main>
    <!-- / Sections:End -->

    <x-index-footer></x-index-footer>
    <!-- javascript -->
    <script src="{{ asset_index('vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset_index('vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset_index('vendor/libs/node-waves/node-waves.js') }}">
    </script>
    <script src="{{ asset_index('vendor/libs/@algolia/autocomplete-js.js') }}">
    </script>
    <script src="{{ asset_index('vendor/libs/pickr/pickr.js') }}"></script>
    <!-- endbuild -->

    <!-- Vendors JS -->
    <!-- Main JS -->
    <script src="{{ asset_index('js/front-main.js') }}?v={{ @filemtime(public_path('index/vuexy/js/front-main.js')) }}"></script>
    <script>
      (function () {
        var nav = document.querySelector('.lp-nav');
        var toggle = document.getElementById('lpMenuToggle');
        var links = document.getElementById('lpLinks');
        function onScroll() { nav.classList.toggle('is-scrolled', window.scrollY > 8); }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
        toggle.addEventListener('click', function () { links.classList.toggle('is-open'); });
        links.addEventListener('click', function (event) { if (event.target.closest('a')) links.classList.remove('is-open'); });
      })();
    </script>
</body>

</html>