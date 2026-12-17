<x-layout-dashboard title="{{__('Test Messages')}}">

    <!--breadcrumb-->
	<nav aria-label="breadcrumb">
		<ol class="breadcrumb breadcrumb-custom-icon">
			<li class="breadcrumb-item">
				<a href="javascript:void(0);">{{__('Message')}}</a>
				<i class="breadcrumb-icon icon-base ti tabler-chevron-right align-middle icon-xs"></i>
			</li>
			<li class="breadcrumb-item active">{{__('Test')}}</li>
		</ol>
	</nav>
    <!--end breadcrumb-->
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
    {{-- form --}}
	@if (!session()->has('selectedDevice'))
		<div class="card shadow-sm border-0">
			<div class="alert alert-danger m-4">
				<div class="text-center">{{ __('Please select a device first') }}</div>
			</div>
		</div>
	@else
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<div>
		<h4 class="mb-1">{{ __('Test Message') }}</h4>
		<p class="mb-0 text-body-secondary">{{ __('Send a single message right now and see how it looks on WhatsApp.') }}</p>
	</div>
</div>
<link rel="stylesheet" href="{{ asset('css/composer.css') }}?v={{ @filemtime(public_path('themes/vuexy/css/composer.css')) }}" />
<div class="card mb-4"><div class="card-body p-3">
	<div class="nav nav-pills mpwa-type-grid" role="tablist">
						<a class="nav-link active" data-bs-toggle="tab" href="#textmessage" role="tab" aria-selected="true"><i class="icon-base ti tabler-message-2 me-2"></i><span>{{ __('Text Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#mediamessage" role="tab"><i class="icon-base ti tabler-photo me-2"></i><span>{{ __('Media Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#productmessage" role="tab"><i class="icon-base ti tabler-shopping-cart me-2"></i><span>{{ __('Product Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#channelmessage" role="tab"><i class="icon-base ti tabler-speakerphone me-2"></i><span>{{ __('Channel Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#stickermessage" role="tab"><i class="icon-base ti tabler-sticker me-2"></i><span>{{ __('Sticker Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#pollmessage" role="tab"><i class="icon-base ti tabler-chart-pie me-2"></i><span>{{ __('Poll Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#listmessage" role="tab"><i class="icon-base ti tabler-list-details me-2"></i><span>{{ __('List Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#locationmessage" role="tab"><i class="icon-base ti tabler-map-pin me-2"></i><span>{{ __('Location Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#vcardmessage" role="tab"><i class="icon-base ti tabler-id me-2"></i><span>{{ __('VCard Message') }}</span></a>
						<a class="nav-link " data-bs-toggle="tab" href="#buttonmessage" role="tab"><i class="icon-base ti tabler-click me-2"></i><span>{{ __('Button Message') }}</span></a>
	</div>
</div></div>
<div class="row g-4 align-items-start">
	<div class="col-xl-8">
		<div class="card"><div class="card-body">
			<div class="tab-content p-0 shadow-none" id="message-forms">
				@include('theme::ajax.test.formtext')
				@include('theme::ajax.test.formmedia')
				@include('theme::ajax.test.formproduct')
				@include('theme::ajax.test.formchannel')
				@include('theme::ajax.test.formsticker')
				@include('theme::ajax.test.formpoll')
				@include('theme::ajax.test.formlist')
				@include('theme::ajax.test.formlocation')
				@include('theme::ajax.test.formvcard')
				@include('theme::ajax.test.formbutton')
			</div>
		</div></div>
	</div>
	<div class="col-xl-4">
		<div class="card" style="position:sticky;top:6rem">
			<div class="card-header d-flex align-items-center justify-content-between border-bottom"><h5 class="mb-0"><i class="icon-base ti tabler-brand-whatsapp me-2 text-success"></i>{{ __('Preview') }}</h5><small class="text-body-secondary">{{ __('Sample data') }}</small></div>
			<div class="card-body"><div class="wa-preview"><div id="wa-preview-body" data-empty="{{ __('Select a message type to see a preview.') }}"></div></div></div>
		</div>
	</div>
</div>
<script src="{{ asset('js/composer.js') }}?v={{ @filemtime(public_path('themes/vuexy/js/composer.js')) }}" defer></script>
@endif

    {{-- end form --}}

</x-layout-dashboard>
