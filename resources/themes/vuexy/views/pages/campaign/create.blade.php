<x-layout-dashboard title="{{__('Create Campaign')}}">
	<style>
		#message-forms > .tab-pane {
		display: none;
		}

		#message-forms > .tab-pane {
		display: none;
		}

		.bootstrap-select .dropdown-menu a.dropdown-item .text small {
			position: absolute;
			right: 1.5rem;
			top: 50%;
			transform: translateY(-50%);
			font-size: 0.8em;
			font-weight: 500;
			color: var(--bs-secondary-color);
		}
		@if(Route::has('templates.create'))
		#template-selection .bootstrap-select>.dropdown-toggle .opt-ico,
		#template-selection .bootstrap-select>.dropdown-toggle .opt-badge{display:none}
		#template-selection .bootstrap-select .dropdown-menu .inner .text{display:flex;align-items:center;justify-content:space-between;gap:.5rem;text-align:start}
		#template-selection .opt-left{display:flex;align-items:center;gap:.5rem;min-width:0}
		#template-selection .opt-title{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
		@endif
	</style>
	<link rel="stylesheet" href="{{ asset('vendor/libs/bs-stepper/bs-stepper.css')}}?v={{config('app.version')}}" />
	<link rel="stylesheet" href="{{ asset('vendor/libs/bootstrap-select/bootstrap-select.css')}}?v={{config('app.version')}}" />
	<link rel="stylesheet" href="{{ asset('vendor/libs/@form-validation/form-validation.css')}}?v={{config('app.version')}}" />
	<link rel="stylesheet" href="{{ asset('vendor/libs/nouislider/nouislider.css')}}?v={{config('app.version')}}" />
	<link rel="stylesheet" href="{{ asset('css/composer.css') }}?v={{ @filemtime(public_path('themes/vuexy/css/composer.css')) }}" />
	<script src="{{asset('vendor/laravel-filemanager/js/stand-alone-button.js')}}?v={{config('app.version')}}"></script>
	<nav aria-label="breadcrumb">
		<ol class="breadcrumb breadcrumb-custom-icon">
			<li class="breadcrumb-item">
				<a href="javascript:void(0);">{{__('Campaign')}}</a>
				<i class="breadcrumb-icon icon-base ti tabler-chevron-right align-middle icon-xs"></i>
			</li>
			<li class="breadcrumb-item active">{{__('Create')}}</li>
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
	{{-- wizard --}}
	@if (!session()->has('selectedDevice'))
		<div class="card shadow-sm border-0">
			<div class="alert alert-danger m-4">
				<div class="text-center">{{ __('Please select a device first') }}</div>
			</div>
		</div>
	@else
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
		<div>
			<h4 class="mb-1">{{ __('Create Campaign') }}</h4>
			<p class="mb-0 text-body-secondary">{{ __('Send one message to a whole phonebook, at your own pace.') }}</p>
		</div>
		<a href="{{ route('campaigns') }}" class="btn btn-label-secondary"><i class="ti tabler-arrow-left me-1"></i>{{ __('Campaigns') }}</a>
	</div>
	<div class="row g-4 align-items-start">
	<div class="col-xl-8">
	<div class="card bs-stepper wizard-numbered mpwa-wizard">
		<div class="card-body">
			<div class="bs-stepper wizard-modern mt-2">
				<div class="bs-stepper-header">
					<div class="step" data-target="#step-1">
						<button type="button" class="step-trigger">
						<span class="bs-stepper-circle"><i class="icon-base ti tabler-signature icon-md"></i></span>
						<span class="bs-stepper-label">
						<span class="bs-stepper-title">{{__('Step 1')}}</span>
						<span class="bs-stepper-subtitle">{{__('Create name')}}</span>
						</span>
						</button>
					</div>
					<div class="line"></div>
					<div class="step" data-target="#step-2">
						<button type="button" class="step-trigger">
						<span class="bs-stepper-circle"><i class="icon-base ti tabler-message icon-md"></i></span>
						<span class="bs-stepper-label">
						<span class="bs-stepper-title">{{__('Step 2')}}</span>
						<span class="bs-stepper-subtitle">{{__('Set message and destination')}}</span>
						</span>
						</button>
					</div>
					<div class="line"></div>
					<div class="step" data-target="#step-3">
						<button type="button" class="step-trigger">
						<span class="bs-stepper-circle"><i class="icon-base ti tabler-bell icon-md"></i></span>
						<span class="bs-stepper-label">
						<span class="bs-stepper-title">{{__('Step 3')}}</span>
						<span class="bs-stepper-subtitle">{{__('Delay and Campaign type')}}</span>
						</span>
						</button>
					</div>
				</div>
				<div class="bs-stepper-content pt-3">
					<form>
						<div id="step-1" class="content">
							<div class="form-group">
								<label class="form-label" for="campaignName">{{__('Sender Number / Device')}}</label>
								<div class="d-flex align-items-center gap-3 p-3 border rounded mb-1">
									<span class="avatar"><span class="avatar-initial rounded-circle bg-label-success"><i class="icon-base ti tabler-brand-whatsapp icon-md"></i></span></span>
									<div class="flex-grow-1"><strong>+{{ session('selectedDevice')['device_body'] }}</strong><small class="d-block text-body-secondary">{{ __('Messages will be sent from this device') }}</small></div>
									<span class="badge bg-label-success">{{ __('Connected') }}</span>
								</div>
								<input type="hidden" id="campaignName" name="sender" value="{{ session('selectedDevice')['device_body'] }}">
								<input type="hidden" name="device_id" id="device_id" value="{{ session('selectedDevice')['device_id'] }}">
							</div>
							<div class="form-group mt-4">
								<label class="form-label" for="campaign_name">{{__('Campaign Name')}}</label>
								<input type="text" class="form-control form-control-lg" id="campaign_name" name="campaign_name" placeholder="{{__('Enter campaign name')}}" required>
							</div>
							<div class="d-flex justify-content-between mt-4">
								<button class="btn btn-sm btn-label-secondary btn-prev" disabled>
								<i class="ti tabler-arrow-left icon-xs me-sm-2 me-0"></i>
								<span class="d-sm-inline-block d-none">{{__('Previous')}}</span>
								</button>
								<button class="btn btn-sm btn-outline-primary btn-next">
								<span class="d-sm-inline-block d-none me-sm-2">{{__('Next')}}</span>
								<i class="ti tabler-arrow-right icon-xs"></i>
								</button>
							</div>
						</div>
						<div id="step-2" class="content">
							<div class="mb-3 form-group">
								<label class="form-label mb-2">{{ __('Select PhoneBook') }}</label>
								<select id="phonebook_id" name="phonebook_id" class="form-select phonebook-option w-100" style="max-width:100%">
									@foreach ($phonebooks as $phonebook)
									<option value="{{ $phonebook->id }}" data-count="{{ $phonebook->contacts_count }}">
										{{ \Illuminate\Support\Str::limit(trim(preg_replace('/\s*\(\s*ID\s*:.*\)\s*$/u', '', $phonebook->name)) ?: $phonebook->name, 48) }} ({{ $phonebook->contacts_count }} {{ __('Numbers') }})
									</option>
									@endforeach
								</select>
							</div>
							<div class="form-group mb-4">
								<label class="form-label">{{__('Message Source')}}</label>
								<div class="row g-3">
									<div class="col-md-6">
										<label class="form-check custom-option custom-option-basic checked">
											<span class="form-check-label custom-option-content">
												<span class="custom-option-header"><span class="h6 mb-0"><i class="ti tabler-pencil me-2"></i>{{__('Create New Message')}}</span></span>
											</span>
											<input class="form-check-input" type="radio" name="message_source" id="message_source_new" value="new" checked>
										</label>
									</div>
									@if(Route::has('templates.create'))
									<div class="col-md-6">
										<label class="form-check custom-option custom-option-basic">
											<span class="form-check-label custom-option-content">
												<span class="custom-option-header"><span class="h6 mb-0"><i class="ti tabler-template me-2"></i>{{__('Use Template')}}</span></span>
											</span>
											<input class="form-check-input" type="radio" name="message_source" id="message_source_template" value="template">
										</label>
									</div>
									@endif
								</div>
							</div>
							
							@if(Route::has('templates.create'))
							<div class="form-group d-none" id="template-selection">
								<label class="form-label">{{__('Select Template')}}</label>
								<select id="template_id" class="selectpicker w-100"
										  data-live-search="true"
										  data-size="8"
										  data-style="btn-outline-primary"
										  data-dropup-auto="false"
										  title="{{__('Choose a template...')}}">
								 </select>

								<div class="mt-2 d-flex justify-content-between align-items-center">
									<small class="text-muted" id="template-count"></small>

									<a href="{{ route('templates.create') }}" target="_blank" class="btn btn-sm btn-outline-primary">
										<i class="ti tabler-plus icon-xs me-1"></i>
										{{__('Create New Template')}}
									</a>
								</div>
							</div>
							@endif
							
							<!-- Message Type Selection -->
							<div class="form-group" id="message-type-selection">
								<label for="type" class="form-label">{{__('Type Message')}}</label>
								<div class="row g-3 mb-2" id="type-cards">
									@foreach ([['text', 'message', __('Text Message')], ['media', 'photo', __('Media Message')], ['button', 'click', __('Button Message')], ['list', 'list-details', __('List Message')], ['product', 'shopping-cart', __('Product Message')], ['sticker', 'sticker', __('Sticker Message')], ['location', 'map-pin', __('Location Message')], ['vcard', 'id', __('VCard Message')]] as [$value, $glyph, $label])
										<div class="col-6 col-md-3">
											<button type="button" class="mpwa-type-card" data-type="{{ $value }}">
												<i class="icon-base ti tabler-{{ $glyph }} icon-xl"></i>
												<span>{{ $label }}</span>
											</button>
										</div>
									@endforeach
								</div>
								<select name="type" id="type" class="form-control mpwa-hidden-select" required>
									<option value="" selected disabled>{{__('Select One')}}</option>
									<option value="text">{{__('Text Message')}}</option>
									<option value="product">{{__('Product Message')}}</option>
									<option value="media">{{__('Media Message')}}</option>
									<option value="sticker">{{__('Sticker Message')}}</option>
									<option value="location">{{__('Location Message')}}</option>
									<option value="vcard">{{__('VCard Message')}}</option>
									<option value="list">{{__('List Message')}}</option>
									<option value="button">{{__('Button Message')}}</option>
								</select>
							</div>
							<div class="form-group" id="message-forms">
								@include('theme::ajax.blast.formtext')
								@include('theme::ajax.blast.formproduct')
								@include('theme::ajax.blast.formmedia')
								@include('theme::ajax.blast.formsticker')
								@include('theme::ajax.blast.formlocation')
								@include('theme::ajax.blast.formvcard')
								@include('theme::ajax.blast.formlist')
								@include('theme::ajax.blast.formbutton')
							</div>
							<div id="loadjs"></div>
							<div class="d-flex justify-content-between mt-4">
								<button class="btn btn-sm btn-label-secondary btn-prev">
								<i class="ti tabler-arrow-left icon-xs me-sm-2 me-0"></i>
								<span class="d-sm-inline-block d-none">{{__('Previous')}}</span>
								</button>
								<button class="btn btn-sm btn-outline-primary btn-next">
								<span class="d-sm-inline-block d-none me-sm-2">{{__('Next')}}</span>
								<i class="ti tabler-arrow-right icon-xs"></i>
								</button>
							</div>
						</div>
						<div id="step-3" class="content">
							<div class="form-group mt-2">
								<label class="form-label">{{__('Delay Per Message (Second)')}}</label>
								<div id="slider-tap" class="mt-9 mb-5"></div>

								<input type="hidden" name="delay" id="delay" value="10">
								<input type="hidden" name="delay_max" id="delay_max" value="50">
							</div>
							<div class="form-group">
								<label for="tipe" class="form-label">{{__('Type')}}</label>
								<div class="row g-3 mb-2" id="tipe-cards">
									<div class="col-md-6"><button type="button" class="mpwa-type-card is-wide" data-tipe="immediately"><i class="icon-base ti tabler-bolt icon-xl"></i><span>{{__('Immediately')}}</span></button></div>
									<div class="col-md-6"><button type="button" class="mpwa-type-card is-wide" data-tipe="schedule"><i class="icon-base ti tabler-calendar-time icon-xl"></i><span>{{__('Schedule')}}</span></button></div>
								</div>
								<select name="tipe" id="tipe" class="form-control mpwa-hidden-select">
									<option value="immediately">{{__('Immediately')}}</option>
									<option value="schedule">{{__('Schedule')}}</option>
								</select>
							</div>
							<div class="form-group d-none" id="datetime">
								<label for="datetime2" class="form-label">{{ __('Date Time') }}</label>
								<input type="datetime-local" id="datetime2" name="datetime" class="form-control" value="{{ old('datetime', \Carbon\Carbon::now()->setTimezone(auth()->user()->timezone ?? config('app.timezone'))->format('Y-m-d\\TH:i')) }}">
							</div>
							<div class="d-flex justify-content-between mt-4">
								<button class="btn btn-sm btn-label-secondary btn-prev">
								<i class="ti tabler-arrow-left icon-xs me-sm-2 me-0"></i>
								<span class="d-sm-inline-block d-none">{{__('Previous')}}</span>
								</button>
								<button type="button" class="btn btn-sm btn-outline-success btn-submit">{{__('Create Campaign')}}</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
	</div>
	<div class="col-xl-4">
		<div class="card mpwa-summary">
			<div class="card-body pb-3">
				<div class="d-flex align-items-center gap-3 mb-4">
					<div class="mpwa-ring" id="sum-ring" style="--p:0"><span id="sum-ring-text">0/4</span></div>
					<div>
						<h5 class="mb-1">{{ __('Summary') }}</h5>
						<small class="text-body-secondary" id="sum-status">{{ __('Complete the steps to launch') }}</small>
					</div>
				</div>
				<ul class="list-unstyled mb-0 mpwa-checklist">
					<li data-check="name"><span class="mpwa-check"><i class="ti tabler-check"></i></span><div class="min-w-0"><small>{{ __('Campaign Name') }}</small><strong id="sum-name" class="text-truncate d-block">—</strong></div></li>
					<li data-check="book"><span class="mpwa-check"><i class="ti tabler-check"></i></span><div class="min-w-0"><small>{{ __('Select PhoneBook') }}</small><strong id="sum-book" class="text-truncate d-block">—</strong></div></li>
					<li data-check="type"><span class="mpwa-check"><i class="ti tabler-check"></i></span><div class="min-w-0"><small>{{ __('Type Message') }}</small><strong id="sum-type" class="d-block">—</strong></div></li>
					<li data-check="when"><span class="mpwa-check"><i class="ti tabler-check"></i></span><div class="min-w-0"><small>{{ __('Type') }}</small><strong id="sum-when" class="d-block">{{ __('Immediately') }}</strong></div></li>
				</ul>
			</div>
			<div class="card-body border-top pt-3">
				<div class="row g-3 text-center">
					<div class="col-4"><i class="ti tabler-users text-primary"></i><h5 class="mb-0" id="sum-count">0</h5><small class="text-body-secondary">{{ __('Numbers') }}</small></div>
					<div class="col-4"><i class="ti tabler-clock text-primary"></i><h5 class="mb-0" id="sum-delay">10–50</h5><small class="text-body-secondary">{{ __('Seconds') }}</small></div>
					<div class="col-4"><i class="ti tabler-hourglass text-primary"></i><h5 class="mb-0" id="sum-eta">—</h5><small class="text-body-secondary">{{ __('Estimated time') }}</small></div>
				</div>
			</div>
			<div class="card-body border-top">
				<div class="d-flex align-items-center justify-content-between mb-2"><h6 class="mb-0"><i class="ti tabler-brand-whatsapp me-1 text-success"></i>{{ __('Preview') }}</h6><small class="text-body-secondary">{{ __('Sample data') }}</small></div>
				<div class="wa-preview"><div id="wa-preview-body" data-empty="{{ __('Select a message type to see a preview.') }}"></div></div>
			</div>
			<div class="card-footer d-flex align-items-start gap-2 text-body-secondary small border-top">
				<i class="ti tabler-shield-check mt-1 text-success"></i><span>{{ __('Use random delays to keep your sending natural and your number safe.') }}</span>
			</div>
		</div>
	</div>
	</div>
	</div>
	{{-- end wizard --}}
	<script src="{{ asset('vendor/libs/bs-stepper/bs-stepper.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('vendor/libs/bootstrap-select/bootstrap-select.js') }}?v={{config('app.version')}}" defer></script>
	<script src="{{ asset('vendor/libs/@form-validation/popular.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('vendor/libs/@form-validation/bootstrap5.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('vendor/libs/@form-validation/auto-focus.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('vendor/libs/nouislider/nouislider.js') }}?v={{config('app.version')}}"></script>
	<script src="{{ asset('js/composer.js') }}?v={{ @filemtime(public_path('themes/vuexy/js/composer.js')) }}" defer></script>
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			let currentType = null;
			let selectedTemplate = null;
			const stepperEl = document.querySelector('.bs-stepper');
			const stepper = new Stepper(stepperEl, {
				animation: true
			});
			const form = stepperEl.querySelector('form');
			form.addEventListener('submit', function(e){ e.preventDefault(); });
			const loadJsContainer = document.getElementById('loadjs');
			document.querySelectorAll('#message-forms .tab-pane input, #message-forms .tab-pane select, #message-forms .tab-pane textarea').forEach(function(el){ el.disabled = true; });
			
			@if(Route::has('templates.create'))
			loadTemplates();

			document.querySelectorAll('input[name="message_source"]').forEach(radio => {
				radio.addEventListener('change', function() {
					const templateSelection = document.getElementById('template-selection');
					const messageTypeSelection = document.getElementById('message-type-selection');
					const messageForms = document.getElementById('message-forms');

					if (this.value === 'template') {
						templateSelection.classList.remove('d-none');
						messageTypeSelection.classList.add('d-none');
						messageForms.classList.add('d-none');
					} else {
						templateSelection.classList.add('d-none');
						messageTypeSelection.classList.remove('d-none');
						messageForms.classList.remove('d-none');
					}
				});
			});

			document.getElementById('template_id').addEventListener('change', function() {
				const templateId = this.value;
				if (templateId) {
					loadTemplateData(templateId);
				} else {
					selectedTemplate = null;
				}
			});
			@endif
			
			@if(Route::has('templates.create'))
			function loadTemplates() {
				$.ajax({
					url: '{{ route("templates.for-campaign") }}',
					method: 'POST',
					headers: {
						'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
					},
					success: function(response) {
						if (!response.error) {
							const templateSelect = document.getElementById('template_id');
							templateSelect.innerHTML = '';

							const count = response.templates.length;
							const countEl = document.getElementById('template-count');
							if (countEl) {
								countEl.textContent = '{{ __("Templates") }}: ' + count;
							}

							const typeIcons = {
								text: 'ti tabler-message',
								media: 'ti tabler-photo',
								button: 'ti tabler-square-plus',
								list: 'ti tabler-list-details',
								product: 'ti tabler-apps',
								sticker: 'ti tabler-sticker',
								location: 'ti tabler-map-pin',
								vcard: 'ti tabler-id'
							};

							const groupedTemplates = response.templates.reduce((acc, template) => {
								const category = template.category || '{{__("Uncategorized")}}';
								if (!acc[category]) {
									acc[category] = [];
								}
								acc[category].push(template);
								return acc;
							}, {});

							for (const category in groupedTemplates) {
								const optgroup = document.createElement('optgroup');
								optgroup.label = category;
								
								groupedTemplates[category].forEach(template => {
								  const option = document.createElement('option');
								  option.value = template.id;
								  option.textContent = template.name;
								  const icon = typeIcons[template.type] || 'ti tabler-message-dots';
									const content =
									  '<span class="text w-100">'
									+   '<span class="opt-left">'
									+     '<span class="opt-ico"><i class="'+icon+'"></i></span>'
									+     '<span class="opt-title">'+template.name+'</span>'
									+   '</span>'
									+   '<span class="opt-badge badge bg-label-primary">'+template.type+'</span>'
									+ '</span>';
								  option.setAttribute('data-content', content);
								  optgroup.appendChild(option);
								});
								templateSelect.appendChild(optgroup);
							}

							$('#template_id').selectpicker('refresh');
						}
					},
					error: function() {
						console.error('Failed to load templates');
					}
				});
			}
			
			function loadTemplateData(templateId) {
				$.ajax({
					url: "{{ route('templates.show', ['id' => '___ID___']) }}".replace('___ID___', templateId),
					method: 'POST',
					headers: {
						'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
					},
					success: function(response) {
						if (!response.error) {
							selectedTemplate = response.template;
							populateFormWithTemplate(response.template);
						}
					},
					error: function() {
						notyf.error('{{__("Failed to load template data")}}');
					}
				});
			}
			
			function showMessageForm(type) {
				currentType = type;
				const typeSelect = document.getElementById('type');
				if (typeSelect && typeSelect.value !== type) typeSelect.value = type;

				const forms = document.querySelectorAll('#message-forms .tab-pane');
				forms.forEach(function(div) {
					div.style.display = 'none';
					div.classList.remove('show','active');
					div.querySelectorAll('input, select, textarea').forEach(function(el){ if(el.type!=='hidden') el.disabled = true; });
				});

				const target = document.getElementById(type + 'message');
				if (target) {
					target.style.display = 'block';
					target.classList.add('show','active');
					target.querySelectorAll('input, select, textarea').forEach(function(el){ if(el.type!=='hidden') el.disabled = false; });
					const first = target.querySelector('input, textarea, select');
					if (first) first.focus({preventScroll:true});
				}

				if (typeof loadJsContainer !== 'undefined') loadJsContainer.innerHTML = '';
				if (typeof loadScript === 'function' && target) {
					const src = target.getAttribute('data-script');
					if (src) loadScript(src);
				}
				if (type === 'location' && typeof initMapIfNeeded === 'function') initMapIfNeeded();
			}
			
			function populateFormWithTemplate(t) {
				if (!t || !t.type) return;
				currentType = t.type;
				showMessageForm(t.type);
				const f = document.getElementById(t.type + 'message');
				if (!f) return;

				function setByName(name, val) {
					const el = f.querySelector('[name="'+name+'"]');
					if (!el) return;
					el.value = val == null ? '' : val;
					el.dispatchEvent(new Event('input',{bubbles:true}));
					el.dispatchEvent(new Event('change',{bubbles:true}));
				}

				if (t.type === 'text') {
					setByName('message', t.message?.text ?? t.message?.message ?? '');
					setByName('footer', t.message?.footer ?? '');
				}

				else if (t.type === 'media') {
					const m = t.message || {};
					setByName('media_type', m.type ?? 'document');
					setByName('url', m.url ?? m.image?.url ?? m.video?.url ?? '');
					setByName('caption', m.caption ?? '');
					setByName('footer', m.footer ?? '');
					const vo = f.querySelector('[name="viewonce"]');
					if (vo) vo.checked = !!(m.viewonce ?? m.viewOnce ?? false);
				}

				else if (t.type === 'sticker') {
					setByName('url', t.message?.url ?? t.message?.sticker?.url ?? '');
				}

				else if (t.type === 'vcard') {
					let name = '', phone = '';
					const v = t.message?.contacts?.contacts?.[0]?.vcard;
					if (v) {
						const fn = v.match(/^\s*FN:(.*)$/m);
						const tel = v.match(/waid=(\d+)/i) || v.match(/TEL.*:(\+?\d+)/i);
						name = fn ? fn[1].trim() : '';
						phone = tel ? tel[1].replace(/\D/g,'') : '';
					} else {
						name = t.message?.contacts?.displayName ?? t.message?.name ?? '';
						phone = t.message?.phone ?? '';
					}
					setByName('name', name);
					setByName('phone', phone);
				}

				else if (t.type === 'location') {
					const loc = t.message?.location || t.message || {};
					setByName('latitude', loc.degreesLatitude ?? loc.latitude ?? '');
					setByName('longitude', loc.degreesLongitude ?? loc.longitude ?? '');
					if (typeof initMapIfNeeded === 'function') initMapIfNeeded();
				}

				else if (t.type === 'product') {
					const m = t.message || {};
					const productId = m.product?.productId ?? m.productId ?? '';
					const phone = (m.businessOwnerJid || '').replace(/@.*/,'') || m.phoneNumber || '';
					const title = m.product?.title ?? m.title ?? '';
					const company = m.product?.retailerId ?? m.companyName ?? '';
					const desc = m.product?.description ?? m.description ?? '';
					const currency = m.product?.currencyCode ?? m.currency ?? '';
					let price = '';
					let oldp = '';
					if (m.salePriceAmount1000) price = String(m.salePriceAmount1000/1000);
					if (m.priceAmount1000 && m.salePriceAmount1000) oldp = String(m.priceAmount1000/1000);
					if (!price && m.price) price = String(m.price);
					const image = m.product?.productImage?.url ?? m.productImage?.url ?? m.image ?? '';

					setByName('product_id', productId);
					setByName('phone', phone);
					setByName('product_title', title);
					setByName('company_name', company);
					setByName('description', desc);
					setByName('price', price);
					setByName('old_price', oldp);
					setByName('currency', currency);
					setByName('image', image);

					const pv = document.getElementById('productPreview');
					if (pv) {
						const titleView = document.getElementById('productTitleView');
						const compView = document.getElementById('productCompany');
						const priceEl = document.getElementById('productPrice');
						const img = document.getElementById('productImage');
						const op = f.querySelector('input[name="old_price"]')?.value || '';
						const pr = f.querySelector('input[name="price"]')?.value || '';
						const cur = f.querySelector('input[name="currency"]')?.value || '';
						if (titleView) titleView.textContent = title || '-';
						if (compView) compView.textContent = company || '-';
						if (priceEl) priceEl.innerHTML = '{{ __("Price:") }} ' + (op ? '<del class="text-muted me-2">'+op+'</del>' : '') + '<strong>' + (pr ? pr + ' ' + cur : '') + '</strong>';
						if (img) img.src = image || '';
						const pd = document.getElementById('productDesc');
						if (pd) pd.textContent = desc || '';
						pv.style.display = 'block';
					}
				}

				else if (t.type === 'list') {
					const m = t.message || {};
					setByName('message', m.text ?? m.message ?? '');
					setByName('footer', m.footer ?? '');
					setByName('buttontext', m.buttonText ?? '');
					setByName('name', m.title ?? '');
					const sections = Array.isArray(m.sections) ? m.sections : [];
					rebuildSections(sections);
				}

				else if (t.type === 'button') {
					const m = t.message || {};
					setByName('message', m.caption ?? m.message ?? '');
					setByName('footer', m.footer ?? '');
					setByName('image', m.image?.url ?? m.image ?? '');
					const btns = (m.buttons || []).map(function(b){
						const d = b?.buttonText?.displayText;
						if (typeof d === 'string') return { displayText: d, type: 'reply', url: '', phoneNumber: '', copyCode: '' };
						return {
							displayText: d?.displayText || '',
							type: d?.type || 'reply',
							url: d?.url || '',
							phoneNumber: d?.phoneNumber || '',
							copyCode: d?.copyCode || ''
						};
					});
					rebuildButtons(btns);
				}

				document.getElementById('message-forms').classList.remove('d-none');
				try { if (typeof updateLivePreview === 'function') updateLivePreview(); } catch(e){}
			}
			@endif

			function rebuildButtons(btns) {
				const area = document.querySelector('#buttonmessage #buttons-area');
				if (!area || typeof window.mpwaButtonMarkup !== 'function') return;
				area.innerHTML = '';
				const list = (Array.isArray(btns) ? btns : []).slice(0, 4);
				list.forEach(function (data, i) {
					area.insertAdjacentHTML('beforeend', window.mpwaButtonMarkup(i));
					const card = document.getElementById('button' + i);
					const typeSel = card.querySelector('.button-type');
					typeSel.value = data.type || 'reply';
					typeSel.dispatchEvent(new Event('change', { bubbles: true }));
					card.querySelector('input[name="button[' + i + '][displayText]"]').value = data.displayText || '';
					const extra = { url: 'url', call: 'phoneNumber', copy: 'copyCode' }[typeSel.value];
					if (extra) {
						const input = card.querySelector('input[name="button[' + i + '][' + extra + ']"]');
						if (input) input.value = data[extra] || '';
					}
				});
			}

			function rebuildSections(sections) {
				const area = document.querySelector('#listmessage #sections-area');
				if (!area || typeof window.mpwaSectionMarkup !== 'function') return;
				area.innerHTML = '';
				(Array.isArray(sections) ? sections : []).forEach(function (section, i) {
					area.insertAdjacentHTML('beforeend', window.mpwaSectionMarkup(i));
					document.getElementById('titlelist' + i).value = section.title || '';
					const wrapper = document.getElementById('rows-wrapper' + i);
					(Array.isArray(section.rows) ? section.rows : []).forEach(function (row, j) {
						wrapper.insertAdjacentHTML('beforeend', window.mpwaRowMarkup(i, j));
						wrapper.dataset.next = j + 1;
						const inputs = document.getElementById('row' + i + '-' + j).querySelectorAll('input');
						inputs[0].value = row.title || '';
						inputs[1].value = row.description || '';
					});
				});
			}

			const sliderTap = document.getElementById('slider-tap');

			noUiSlider.create(sliderTap, {
				start: [10, 50],
				behaviour: 'tap',
				direction: "{{ in_array(app()->getLocale(), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}",
				connect: true,
				range: { min: 1, max: 180 },
				tooltips: [true, true],
				format: {
				  to: v => Math.round(v),
				  from: v => Number(v)
				}
			});
			
			const minInput   = document.getElementById('delay');
			const maxInput   = document.getElementById('delay_max');
			
			sliderTap.noUiSlider.on('update', (values) => {
				const [min, max] = values.map(v => Math.round(v));
				minInput.value = min;
				maxInput.value = max;
			});
			
			function getActivePane() {
				if (!currentType) return null;
				return document.getElementById(`${currentType}message`);
			}
		
			function loadScript(url) {
				const script = document.createElement('script');
				script.src = url;
				script.defer = true;
				loadJsContainer.innerHTML = '';
				loadJsContainer.appendChild(script);
			}
		
			function requiredInput(name) {
				const pane = getActivePane();
				if (!pane) return false;
				const el = pane.querySelector(`[name="${name}"]`);
				return el && el.value.trim().length > 0;
			}
		
			function checkMultipleForm(type) {
				const pane = getActivePane();
				if (!pane) return false;

				if (type === 'button') {
					const buttonTypes = pane.querySelectorAll(`[name^="button["][name$="[type]"]`);
					if (buttonTypes.length === 0) {
						notyf.error(`{{ __("Please add at least one button") }}`);
						return false;
					}
					for (const select of buttonTypes) {
						const id = select.name.match(/\[(\d+)\]/)[1];
						const display = pane.querySelector(`[name="button[${id}][displayText]"]`);
						if (!select.value || !display || !display.value.trim()) {
							notyf.error(`{{ __("All button fields must be filled") }}`);
							return false;
						}
						if (select.value === 'call') {
							const phone = pane.querySelector(`[name="button[${id}][phoneNumber]"]`);
							if (!phone || !phone.value.trim()) {
								notyf.error(`{{ __("Phone number is required for Call button") }}`);
								return false;
							}
						} else if (select.value === 'url') {
							const url = pane.querySelector(`[name="button[${id}][url]"]`);
							if (!url || !url.value.trim()) {
								notyf.error(`{{ __("URL is required for URL button") }}`);
								return false;
							}
						} else if (select.value === 'copy') {
							const code = pane.querySelector(`[name="button[${id}][copyCode]"]`);
							if (!code || !code.value.trim()) {
								notyf.error(`{{ __("Copy text is required for Copy button") }}`);
								return false;
							}
						}
					}
					return true;
				}

				if (type === 'sections') {
					const sections = pane.querySelectorAll('.section');
					if (sections.length === 0) {
						notyf.error(`{{ __("Please add at least one section") }}`);
						return false;
					}

					for (const section of sections) {
						const titleInput = section.querySelector('input[name$="[title]"]');
						if (!titleInput || !titleInput.value.trim()) {
							notyf.error(`{{ __("Section title cannot be empty") }}`);
							return false;
						}
						const rows = section.querySelectorAll('.row-input');
						if (rows.length === 0) {
							notyf.error(`{{ __("Please add at least one row to each section") }}`);
							return false;
						}
						for (const row of rows) {
							const rowTitle = row.querySelector('input[name*="[rows]"][name$="[title]"]');
							if (!rowTitle || !rowTitle.value.trim()) {
								notyf.error(`{{ __("Each row must have a title") }}`);
								return false;
							}
						}
					}
					return true;
				}

				return true;
			}
			
			document.getElementById('productUrl').addEventListener('input', function () {
				const url = this.value.trim();
				if (!url.includes('wa.me/p/')) {
					notyf.error('{{ __("Make sure you are using the correct link (wa.me/p/)") }}');
					return;
				}

				const input = this;
				const loader = document.getElementById('loadingIcon');
				input.disabled = true;
				loader.style.display = 'inline-block';

				fetch(`{{ route('fetch.whatsapp.product') }}?url=${encodeURIComponent(url)}`)
					.then(res => res.json())
					.then(data => {
						document.getElementById('productId').value = data.productId || '';
						document.getElementById('phoneNumber').value = data.phoneNumber || '';
						document.getElementById('productTitle').value = data.productTitle || '';
						document.getElementById('companyName').value = data.companyName || '';
						document.getElementById('description').value = data.description || '';
						document.getElementById('price').value = data.price || '';
						document.getElementById('oldPrice').value = data.oldPrice || '';
						document.getElementById('currency').value = data.currency || '';
						document.getElementById('imageUrl').value = data.image || '';

						document.getElementById('productTitleView').textContent = data.productTitle || '-';
						document.getElementById('productCompany').textContent = data.companyName || '-';
						document.getElementById('productPrice').textContent = data.price 
							? `{{ __('Price:') }} ${data.price} ${data.currency || ''}` : '';
						document.getElementById('productDesc').textContent = data.description || '';
						document.getElementById('productImage').src = data.image || '';
						
						const oldPrice = data.oldPrice ? '<del class="text-muted me-2">'+data.oldPrice+'</del>' : '';
						const currentPrice = data.price ? (data.price + ' ' + (data.currency || '')) : '';
						document.getElementById('productPrice').innerHTML = '{{ __("Price:") }} '+oldPrice+'<strong>'+currentPrice+'</strong>';

						document.getElementById('productPreview').style.display = 'block';
					})
					.catch(() => notyf.error('{{ __("Failed to fetch product data") }}'))
					.finally(() => {
						input.disabled = false;
						loader.style.display = 'none';
					});
			});
		
			document.getElementById('tipe').addEventListener('change', function () {
				document.getElementById('datetime').classList.toggle('d-none', this.value !== 'schedule');
			});
		
			document.getElementById('type').addEventListener('change', function () {
				currentType = this.value;

				const allForms = document.querySelectorAll('#message-forms .tab-pane');
				allForms.forEach(div => {
					div.style.display = 'none';
					div.querySelectorAll('input, select, textarea').forEach(input => input.disabled = true);
				});

				const target = document.getElementById(`${currentType}message`);
				if (target) {
					target.style.display = 'block';
					target.querySelectorAll('input, select, textarea').forEach(input => input.disabled = false);
				}
			});
		
		
			const fv1 = FormValidation.formValidation(document.querySelector('#step-1'), {
				fields: {
					campaign_name: {
						validators: {
							notEmpty: {
								message: '{{ __("Campaign Name is required") }}'
							}
						}
					}
				},
				plugins: {
					trigger: new FormValidation.plugins.Trigger(),
					bootstrap5: new FormValidation.plugins.Bootstrap5({
						rowSelector: '.form-group'
					}),
					autoFocus: new FormValidation.plugins.AutoFocus()
				}
			});
		
			const fv2 = FormValidation.formValidation(document.querySelector('#step-2'), {
				fields: {
					phonebook_id: {
						validators: {
							notEmpty: {
								message: '{{ __("Please select PhoneBook") }}'
							}
						}
					},
					type: {
						validators: {
							notEmpty: {
								message: '{{ __("Please select Message Type") }}'
							}
						}
					}
				},
				plugins: {
					trigger: new FormValidation.plugins.Trigger(),
					bootstrap5: new FormValidation.plugins.Bootstrap5({
						rowSelector: '.form-group'
					}),
					autoFocus: new FormValidation.plugins.AutoFocus()
				}
			});
		
			const fv3 = FormValidation.formValidation(document.querySelector('#step-3'), {
				fields: {
					delay: {
						validators: {
							notEmpty: {
								message: '{{ __("Delay is required") }}'
							},
							between: {
								min: 1,
								max: 180,
								message: '{{ __("Delay must be between 1 and 60") }}'
							}
						}
					},
					tipe: {
						validators: {
							notEmpty: {
								message: '{{ __("Please select Campaign Type") }}'
							}
						}
					},
					datetime: {
						validators: {
							callback: {
								message: '{{ __("Please select valid datetime") }}',
								callback: function (input) {
									return document.getElementById('tipe').value !== 'schedule' || input.value !== '';
								}
							}
						}
					}
				},
				plugins: {
					trigger: new FormValidation.plugins.Trigger(),
					bootstrap5: new FormValidation.plugins.Bootstrap5({
						rowSelector: '.form-group'
					}),
					autoFocus: new FormValidation.plugins.AutoFocus()
				}
			});
		
			document.querySelectorAll('.btn-next').forEach(btn => {
				btn.addEventListener('click', e => {
					e.preventDefault();
					const i = stepper._currentIndex;
					if (i === 0) {
						fv1.validate().then(r => r === 'Valid' && stepper.next());
					} else if (i === 1) {
						fv2.validate().then(r => {
							if (r !== 'Valid') return;
							const t = document.getElementById('type').value;
							let ok = true;
							if (t === 'text') ok = requiredInput('message');
							else if (t === 'location') ok = requiredInput('latitude');
							else if (t === 'vcard') ok = requiredInput('phone');
							else if (t === 'sticker') ok = document.getElementById('thumbnail-sticker').value.length > 5;
							else if (t === 'media') ok = document.getElementById('thumbnail').value.length > 5;
							else if (t === 'button') ok = requiredInput('message') && checkMultipleForm('button');
							else if (t === 'list') {  ok = requiredInput('message') && 
								   requiredInput('buttontext') && 
								   requiredInput('name') && 
								   checkMultipleForm('sections');
							}
							if (ok) stepper.next();
							else notyf.error('{{ __("Please fill all required fields.") }}');
						});
					}
				});
			});
		
			document.querySelectorAll('.btn-prev').forEach(button => {
				button.addEventListener('click', function (e) {
					e.preventDefault();
					stepper.previous();
				});
			});
		
			document.querySelector('.btn-submit').addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				fv3.validate().then(function (result) {
					if (result !== 'Valid') return;
					const formData = new FormData();

					const visibleForm = document.querySelector('#message-forms .tab-pane[style*="display: block"]');
					const staticFields = document.querySelectorAll(
						'#step-1 input, #step-1 select, #step-1 textarea, ' +
						'#step-2 > .form-group > select, #step-3 input, #step-3 select, #step-3 textarea'
					);

					staticFields.forEach(el => {
						if (el.name) formData.append(el.name, el.value);
					});

					if (visibleForm) {
						visibleForm
						  .querySelectorAll('input, select, textarea')
						  .forEach(el => {
							if (!el.name) return;

							if (el.type === 'radio' && !el.checked) return;
							if (el.type === 'checkbox' && !el.checked) return;

							formData.append(el.name, el.value);
						  });
					}
					
					const msgSrc = document.querySelector('input[name="message_source"]:checked');
					if (msgSrc) {
					  formData.set('message_source', msgSrc.value);
					}
					
					const tidEl = document.getElementById('template_id');
					if (tidEl && tidEl.value) {
					  formData.set('template_id', tidEl.value);
					}

					$.ajax({
						url: '{{route("campaign.store")}}',
						method: 'POST',
						data: formData,
						processData: false,
						contentType: false,
						headers: {
							'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
						},
						success(res) {
							if (res.error) {
								notyf.error(res.message);
							} else {
								notyf.success(res.message);
								form.reset();
								stepper.to(1);
							}
						},
						error(err) {
							console.error(err);
							notyf.error('{{ __("An error occurred while submitting the form.") }}');
						}
					});
				});
			});
		});
	</script>
@endif
<style>
	.mpwa-wizard .bs-stepper-header { flex-wrap: nowrap; gap: 0.5rem; border-bottom: 1px solid var(--bs-border-color); margin-bottom: 1.5rem; padding-bottom: 1rem; }
	.mpwa-wizard .bs-stepper-header .line { display: none; }
	.mpwa-wizard .bs-stepper-circle { display: grid; flex: 0 0 2.5rem; width: 2.5rem; height: 2.5rem; place-items: center; padding: 0; border-radius: .6rem; }
	.mpwa-wizard .bs-stepper-circle i { margin: 0; font-size: 1.25rem; line-height: 1; }
	#type-cards > div { display: flex; }
	#type-cards .mpwa-type-card { height: 100%; }
	.mpwa-wizard .bs-stepper-header .step { flex: 1; min-width: 0; }
	.mpwa-wizard .bs-stepper-header .step-trigger { width: 100%; padding: 0.25rem 0.5rem; }
	.mpwa-wizard .bs-stepper-label { min-width: 0; }
	.mpwa-wizard .bs-stepper-subtitle { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.mpwa-wizard .custom-option-basic { position: relative; display: flex; align-items: center; height: 100%; padding: 1rem 1.25rem; border: 1px solid var(--bs-border-color); border-radius: .75rem; cursor: pointer; transition: border-color .15s ease, background-color .15s ease; }
	.mpwa-wizard .custom-option-basic:hover { border-color: rgba(var(--bs-primary-rgb), .5); }
	.mpwa-wizard .custom-option-basic.checked { border-color: var(--bs-primary); background-color: rgba(var(--bs-primary-rgb), .08); color: var(--bs-primary); }
	.mpwa-wizard .custom-option-basic .custom-option-content { flex: 1; padding: 0; border: 0; }
	.mpwa-wizard .custom-option-basic .form-check-input { position: static; flex-shrink: 0; margin: 0 0 0 .75rem; float: none; }
	@media (max-width: 767.98px) { .mpwa-wizard .bs-stepper-label { display: none; } }
	.mpwa-hidden-select { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
	.mpwa-type-card { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; min-height: 6.5rem; padding: 1rem 0.5rem; border: 1px solid var(--bs-border-color); border-radius: 0.75rem; background: transparent; color: var(--bs-body-color); font-weight: 500; font-size: 0.875rem; text-align: center; transition: border-color .15s ease, background-color .15s ease, color .15s ease; }
	.mpwa-type-card.is-wide { flex-direction: row; min-height: 4.5rem; justify-content: flex-start; padding-inline: 1.25rem; }
	.mpwa-type-card:hover { border-color: rgba(var(--bs-primary-rgb), .5); background-color: rgba(var(--bs-primary-rgb), .05); }
	.mpwa-type-card.is-active { border-color: var(--bs-primary); background-color: rgba(var(--bs-primary-rgb), .1); color: var(--bs-primary); }
	@media (min-width: 1200px) { .mpwa-summary { position: sticky; top: 6rem; } }
	.mpwa-ring { --p: 0; display: grid; flex-shrink: 0; width: 3.75rem; height: 3.75rem; place-items: center; border-radius: 50%; background: conic-gradient(var(--bs-primary) calc(var(--p) * 1%), rgba(var(--bs-primary-rgb), .14) 0); font-weight: 700; font-size: .8rem; position: relative; }
	.mpwa-ring::before { content: ''; position: absolute; inset: .35rem; border-radius: 50%; background: var(--bs-paper-bg, var(--bs-body-bg)); }
	.mpwa-ring span { position: relative; }
	.mpwa-checklist { display: grid; gap: 1rem; }
	.mpwa-checklist li { display: flex; align-items: center; gap: .75rem; }
	.mpwa-checklist small { color: var(--bs-secondary-color); font-size: .75rem; }
	.mpwa-check { display: grid; flex-shrink: 0; width: 1.6rem; height: 1.6rem; place-items: center; border-radius: 50%; background: rgba(var(--bs-body-color-rgb), .08); color: transparent; transition: background-color .2s ease, color .2s ease; }
	.mpwa-checklist li.is-done .mpwa-check { background: var(--bs-success); color: #fff; }
</style>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		var typeSelect = document.getElementById('type');
		var tipeSelect = document.getElementById('tipe');
		var typeLabels = {};
		document.querySelectorAll('#type-cards .mpwa-type-card').forEach(function (card) { typeLabels[card.dataset.type] = card.textContent.trim(); });

		function syncCards(container, attribute, value) {
			document.querySelectorAll(container + ' .mpwa-type-card').forEach(function (card) { card.classList.toggle('is-active', card.dataset[attribute] === value); });
		}

		document.querySelectorAll('#type-cards .mpwa-type-card').forEach(function (card) {
			card.addEventListener('click', function () {
				typeSelect.value = card.dataset.type;
				typeSelect.dispatchEvent(new Event('change', { bubbles: true }));
			});
		});
		typeSelect.addEventListener('change', function () {
			syncCards('#type-cards', 'type', typeSelect.value);
			document.getElementById('sum-type').textContent = typeLabels[typeSelect.value] || '—';
			if (typeSelect.value === 'location' && typeof initMapIfNeeded === 'function') {
				var start = function () {
					initMapIfNeeded();
					setTimeout(function () { if (typeof mymap !== 'undefined' && mymap) mymap.invalidateSize(); }, 250);
				};
				if (typeof L !== 'undefined') start();
				else setTimeout(start, 600);
			}
			refresh();
		});

		document.querySelectorAll('#tipe-cards .mpwa-type-card').forEach(function (card) {
			card.addEventListener('click', function () {
				tipeSelect.value = card.dataset.tipe;
				tipeSelect.dispatchEvent(new Event('change', { bubbles: true }));
			});
		});
		tipeSelect.addEventListener('change', function () {
			syncCards('#tipe-cards', 'tipe', tipeSelect.value);
			document.getElementById('sum-when').textContent = document.querySelector('#tipe-cards [data-tipe="' + tipeSelect.value + '"] span').textContent;
			refresh();
		});
		syncCards('#tipe-cards', 'tipe', tipeSelect.value);

		document.querySelectorAll('input[name="message_source"]').forEach(function (radio) {
			radio.addEventListener('change', function () {
				document.querySelectorAll('input[name="message_source"]').forEach(function (other) { other.closest('.custom-option').classList.toggle('checked', other.checked); });
			});
		});

		var name = document.getElementById('campaign_name');
		name.addEventListener('input', function () { document.getElementById('sum-name').textContent = name.value.trim() || '—'; refresh(); });
		var book = document.getElementById('phonebook_id');
		function bookLabel() {
			var option = book.options[book.selectedIndex];
			document.getElementById('sum-book').textContent = option ? option.textContent.trim().replace(/\s+/g, ' ') : '—';
			refresh();
		}
		book.addEventListener('change', bookLabel);

		var delay = document.getElementById('delay');
		var delayMax = document.getElementById('delay_max');
		function delayLabel() { document.getElementById('sum-delay').textContent = delay.value + '–' + delayMax.value; refresh(); }
		var slider = document.getElementById('slider-tap');
		if (slider && slider.noUiSlider) slider.noUiSlider.on('update', delayLabel);

		function formatDuration(seconds) {
			if (!isFinite(seconds) || seconds <= 0) return '—';
			if (seconds < 90) return Math.round(seconds) + 's';
			if (seconds < 5400) return Math.round(seconds / 60) + 'm';
			var hours = seconds / 3600;
			return (hours < 48 ? hours.toFixed(1) + 'h' : Math.round(hours / 24) + 'd');
		}

		function refresh() {
			var option = book.options[book.selectedIndex];
			var count = option ? Number(option.dataset.count || 0) : 0;
			var average = (Number(delay.value) + Number(delayMax.value)) / 2;
			document.getElementById('sum-count').textContent = count.toLocaleString();
			document.getElementById('sum-eta').textContent = formatDuration(count * average);
			var checks = { name: name.value.trim() !== '', book: Boolean(option) && count > 0, type: typeSelect.value !== '', when: true };
			var done = 0;
			Object.keys(checks).forEach(function (key) {
				var item = document.querySelector('[data-check="' + key + '"]');
				if (item) item.classList.toggle('is-done', checks[key]);
				if (checks[key]) done += 1;
			});
			var ring = document.getElementById('sum-ring');
			ring.style.setProperty('--p', done * 25);
			document.getElementById('sum-ring-text').textContent = done + '/4';
			document.getElementById('sum-status').textContent = done === 4 ? '{{ __("Ready to launch") }}' : '{{ __("Complete the steps to launch") }}';
		}
		bookLabel();
		delayLabel();
	});
</script>
</x-layout-dashboard>