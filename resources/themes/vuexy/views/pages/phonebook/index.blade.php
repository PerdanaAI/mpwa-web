<x-layout-dashboard title="{{__('Phone book')}}">
<style>
	.pb-groups { position: static; }
	.phone-book-list { max-height: 34rem; overflow-y: auto; padding: .25rem 1rem .75rem; }
	.single-phonebook { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .5rem .6rem; margin-bottom: .25rem; border: 1px solid transparent; border-radius: .6rem; transition: background-color .15s, border-color .15s; }
	.single-phonebook:hover { background: rgba(var(--bs-primary-rgb), .05); }
	.single-phonebook.active { border-color: rgba(var(--bs-primary-rgb), .35); background: rgba(var(--bs-primary-rgb), .09); }
	.single-phonebook-link { display: flex; align-items: center; gap: .75rem; flex: 1; min-width: 0; color: inherit; text-decoration: none; }
	.single-phonebook-text { display: flex; flex-direction: column; align-items: flex-start; min-width: 0; line-height: 1.25; }
	.single-phonebook-name { text-align: start; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; color: var(--bs-heading-color); }
	.single-phonebook-id { font-family: var(--bs-font-monospace); font-size: .7rem; color: var(--bs-secondary-color); background: rgba(var(--bs-body-color-rgb), .06); padding: .05rem .4rem; border-radius: .3rem; margin-top: .2rem; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.single-phonebook-actions { display: flex; opacity: 0; transition: opacity .15s; }
	.single-phonebook:hover .single-phonebook-actions, .single-phonebook.active .single-phonebook-actions { opacity: 1; }
	.contact-row { display: flex; align-items: center; gap: .9rem; padding: .7rem 1.25rem; border-bottom: 1px solid var(--bs-border-color); }
	.contact-row:last-child { border-bottom: 0; }
	.contact-row:hover { background: rgba(var(--bs-body-color-rgb), .03); }
	.contact-row-main { flex: 1; min-width: 0; }
	.contact-row-delete { opacity: 0; transition: opacity .15s; }
	.contact-row:hover .contact-row-delete { opacity: 1; }
	.contacts-list { min-height: 18rem; }
	.mpwa-empty { text-align: center; color: var(--bs-secondary-color); }
</style>

@if (session()->has('alert'))
	<x-alert>
		@slot('type', session('alert')['type'])
		@slot('msg', session('alert')['msg'])
	</x-alert>
@endif
@if ($errors->any())
	<div class="alert alert-danger alert-dismissible" role="alert">
		<ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	</div>
@endif

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<div>
		<h4 class="mb-1">{{ __('Phonebook') }}</h4>
		<p class="mb-0 text-body-secondary">{{ __('Please select phonebook to show contact') }}</p>
	</div>
	<div class="d-flex flex-wrap gap-2">
		<form action="{{ route('fetch.groups') }}" method="post" class="m-0">
			@csrf
			<input type="hidden" name="device" value="{{ Session::get('selectedDevice.device_id') }}">
			<button type="submit" class="btn btn-label-primary"><i class="ti tabler-device-mobile-message me-1"></i>{{ __('Fetch From Selected Device') }}</button>
		</form>
		<button onclick="clearPhonebook()" class="btn btn-label-danger"><i class="ti tabler-trash me-1"></i>{{ __('Clear Phonebook') }}</button>
	</div>
</div>

<div class="row g-4">
	<div class="col-lg-5 col-xl-5">
		<div class="card pb-groups">
			<div class="card-header border-bottom d-flex align-items-center justify-content-between">
				<h6 class="mb-0">{{ __('Phonebook') }}</h6>
				<button class="btn btn-icon btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTag" aria-label="{{ __('Add Tag') }}"><i class="ti tabler-plus"></i></button>
			</div>
			<div class="p-3 pb-2">
				<div class="input-group input-group-merge">
					<span class="input-group-text"><i class="ti tabler-search"></i></span>
					<input type="text" class="form-control search-phonebook" placeholder="{{ __('Search phonebook') }}" autocomplete="off">
				</div>
			</div>
			<div class="phone-book-list" data-empty="{{ __('No phonebook yet. Add a tag or fetch from your device.') }}">
				<div class="text-center load-phonebook py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>
			</div>
			<div class="pb-3 text-center">
				<button class="btn btn-label-secondary btn-sm load-more" data-page="1" style="display:none"><i class="ti tabler-refresh me-1"></i>{{ __('Load More') }}</button>
			</div>
		</div>
	</div>

	<div class="col-lg-7 col-xl-7">
		<div class="card">
			<div class="card-header border-bottom">
				<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
					<div class="d-flex align-items-center gap-2 min-w-0">
						<h5 class="mb-0 text-truncate" id="activePhonebookName" dir="auto">{{ __('Contact') }}</h5>
						<span class="badge bg-label-primary d-none" id="contactTotal">0</span>
					</div>
					<div class="d-flex flex-wrap gap-2 contact-actions">
						<button class="btn btn-sm btn-primary" onclick="addContact()"><i class="ti tabler-user-plus me-1"></i>{{ __('Add') }}</button>
						<button class="btn btn-sm btn-label-secondary" onclick="importContact()"><i class="ti tabler-upload me-1"></i>{{ __('Import') }}</button>
						<button class="btn btn-sm btn-label-secondary" onclick="exportContact()"><i class="ti tabler-download me-1"></i>{{ __('Export') }}</button>
						<button class="btn btn-sm btn-label-danger" onclick="deleteAllContact()"><i class="ti tabler-trash me-1"></i>{{ __('Delete All') }}</button>
					</div>
				</div>
				<div class="input-group input-group-merge">
					<span class="input-group-text"><i class="ti tabler-search"></i></span>
					<input type="text" class="form-control search-contact" placeholder="{{ __('Search contacts') }}" autocomplete="off">
				</div>
			</div>
			<div class="contacts-list-wrapper">
				<div class="contacts-list"></div>
				<div class="process-get-contact py-5">
					<div class="mpwa-empty">
						<i class="ti tabler-notebook d-block mb-3" style="font-size:3.5rem"></i>
						<h5 class="mb-1">{{__('No Phonebook Selected')}}</h5>
						<p class="small mb-0">{{ __('Please select phonebook to show contact') }}</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

    <div class="modal fade" id="addTag" tabindex="-1" aria-labelledby="addTagLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-sm">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTagLabel">{{__('Add Tag')}}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{__('Cancel')}}"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('tag.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <label for="tag_name" class="form-label">{{__('Name')}}</label>
                        <input type="text" name="name" class="form-control" id="tag_name" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{__('Cancel')}}</button>
                    <button type="submit" name="submit" class="btn btn-sm btn-primary">{{__('Add')}}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="addContact" aria-labelledby="addContactLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="addContactLabel">{{__('Add Contact')}}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{__('Cancel')}}"></button>
        </div>
        <div class="offcanvas-body">
            <form class="add-contact-form" method="POST" enctype="multipart/form-data">
                @csrf
                <label for="contact_name" class="form-label">{{__('Name')}}</label>
                <input type="text" name="name" class="form-control contact-name" id="contact_name" required>
                <label for="contact_number" class="form-label mt-2">{{__('Number')}}</label>
                <input type="number" name="number" class="form-control contact-number" id="contact_number" required>
                <input type="hidden" class="input_phonebookid" name="tag_id" value=" ">
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-sm btn-secondary me-2" data-bs-dismiss="offcanvas">{{__('Cancel')}}</button>
                    <button type="submit" name="submit" class="btn btn-sm btn-primary add-contact">{{__('Add')}}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="importContacts" aria-labelledby="importContactsLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="importContactsLabel">{{__('Import Contacts')}}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{__('Cancel')}}"></button>
        </div>
        <div class="offcanvas-body">
            <form id="import-contact-form" method="POST" enctype="multipart/form-data">
                @csrf
                <label for="fileContacts" class="form-label">{{__('File (xlsx )')}}</label>
                <input accept=".xlsx" type="file" name="fileContacts" class="form-control file-import" id="fileContacts" required>
                <input type="hidden" name="tag_id" value="" class="import_phonebookid">
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-sm btn-secondary me-2" data-bs-dismiss="offcanvas">{{__('Cancel')}}</button>
                    <button type="submit" name="submit" class="btn btn-sm btn-primary">{{__('Import')}}</button>
                </div>
            </form>
        </div>
    </div>

    @php
    $pbText = ['Please select phonebook' => __('Please select phonebook'), 'Loading...' => __('Loading...'), 'Load More' => __('Load More'), 'Are you sure?' => __('Are you sure?'), 'Are you sure you want to delete all contacts?' => __('Are you sure you want to delete all contacts?'), 'Copied!' => __('Copied!'), 'No phonebook yet. Add a tag or fetch from your device.' => __('No phonebook yet. Add a tag or fetch from your device.')];
@endphp
<script>window.PB_TEXT = @json($pbText);</script>
    <script src="{{ asset('js/phonebook.js') }}?v={{ @filemtime(public_path('themes/vuexy/js/phonebook.js')) }}"></script>
</x-layout-dashboard>
