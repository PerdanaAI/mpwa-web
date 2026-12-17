<x-layout-dashboard title="{{ __('File manager') }}">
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
                {{ __('Oh Error :(') }}
            </h4>
            <hr>
            <p class="mb-0">
                <p>{{ __('The given data was invalid.') }}</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </p>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
	<link rel="stylesheet" href="{{ asset('vendor/file-manager/css/file-manager.css') }}?v={{config('app.version')}}">
	<link rel="stylesheet" href="{{ asset('css/file-manager-theme.css') }}?v={{ @filemtime(public_path('themes/vuexy/css/file-manager-theme.css')) }}">
	<div class="card">
		<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3 border-bottom">
			<div class="d-flex align-items-center gap-3">
				<span class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-folders icon-md"></i></span></span>
				<div>
					<h5 class="card-title mb-0">{{ __('File manager') }}</h5>
					<small class="text-body-secondary">{{ __('Upload images, videos and documents to use them in your messages.') }}</small>
				</div>
			</div>
		</div>
		<div class="card-body p-4">
			<div id="fm" style="height: 640px;"></div>
			<script src="{{ asset('vendor/file-manager/js/file-manager.js') }}?v={{config('app.version')}}"></script>
			<script>
				(function () {
					var icons = {
						'bi-skip-backward-fill': 'bi-arrow-left',
						'bi-skip-forward-fill': 'bi-arrow-right',
						'bi-arrow-repeat': 'bi-arrow-clockwise',
						'bi-file-earmark': 'bi-file-earmark-plus',
						'bi-folder': 'bi-folder-plus',
						'bi-upload': 'bi-cloud-arrow-up',
						'bi-trash': 'bi-trash3',
						'bi-clipboard': 'bi-clipboard-check',
						'bi-eye-fill': 'bi-eye',
						'bi-view-list': 'bi-list-ul',
						'bi-question-lg': 'bi-question-circle',
						'bi-info-circle-fill': 'bi-info-circle',
						'bi-hdd': 'bi-hdd-network'
					};
					var root = document.getElementById('fm');
					function refine() {
						root.querySelectorAll('.fm-navbar i.bi').forEach(function (node) {
							Object.keys(icons).forEach(function (from) {
								if (node.classList.contains(from)) { node.classList.remove(from); node.classList.add(icons[from]); }
							});
						});
					}
					new MutationObserver(refine).observe(root, { childList: true, subtree: true });
					refine();
				})();
			</script>
		</div>
	</div>
</x-layout-dashboard>
