<x-layout-dashboard title="{{ __('Edit Welcome Page') }}">
    @php $welcomeEnabled = env('ENABLE_INDEX') !== 'no'; @endphp

    @if (session()->has('alert'))
        <x-alert>
            @slot('type', session('alert')['type'])
            @slot('msg', session('alert')['msg'])
        </x-alert>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $welcomeEnabled ? 'success' : 'secondary' }}"><i class="icon-base ti tabler-home icon-lg"></i></span></span>
                <div>
                    <h5 class="mb-1">{{ __('Edit Welcome Page') }}</h5>
                    <span class="badge bg-label-{{ $welcomeEnabled ? 'success' : 'secondary' }}">{{ $welcomeEnabled ? __('Enabled') : __('Disabled') }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-label-secondary"><i class="ti tabler-external-link me-1"></i>{{ __('Preview') }}</a>
                <form method="POST" action="{{ route('admin.index.enable') }}" class="m-0">
                    @csrf
                    @if (!$welcomeEnabled)
                        <button class="btn btn-primary" name="enableindex" value="yes"><i class="ti tabler-eye-check me-1"></i>{{ __('Enable Welcome Page') }}</button>
                    @else
                        <button class="btn btn-label-danger" name="enableindex" value="no"><i class="ti tabler-eye-off me-1"></i>{{ __('Disable Welcome Page') }}</button>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="nav-align-top">
        <ul class="nav nav-pills mb-4 gap-2" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#wp-texts" type="button" role="tab"><i class="ti tabler-language me-2"></i>{{ __('Text') }}</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#wp-config" type="button" role="tab"><i class="ti tabler-adjustments me-2"></i>{{ __('Site Config') }}</button></li>
        </ul>
    </div>

    <div class="tab-content p-0 shadow-none bg-transparent">
        <div class="tab-pane fade show active" id="wp-texts" role="tabpanel">
            <form method="POST" action="{{ route('admin.index.update') }}">
                @csrf
                <div class="row g-4">
                    <div class="col-lg-4 col-xl-3">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="input-group input-group-merge mb-3">
                                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                                    <input type="search" class="form-control" id="wpFilter" placeholder="{{ __('Search...') }}" autocomplete="off">
                                </div>
                                <div class="nav nav-pills flex-column gap-1" role="tablist">
                                    @foreach($translations as $lang => $texts)
                                        <button class="nav-link text-start d-flex align-items-center {{ $loop->first ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-{{ $lang }}" type="button" role="tab">
                                            <i class="ti tabler-world me-2"></i>{{ $languages[$lang]['native'] ?? strtoupper($languages[$lang]['name'] ?? $lang) }}
                                            <span class="badge bg-label-secondary ms-auto">{{ strtoupper($lang) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-8 col-xl-9">
                        <div class="card">
                            <div class="card-body">
                                <div class="tab-content p-0 shadow-none">
                                    @foreach($translations as $lang => $texts)
                                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $lang }}" role="tabpanel">
                                            <div class="row g-4">
                                                @foreach($texts as $key => $value)
                                                    <div class="col-md-6 wp-field">
                                                        <label class="form-label small text-body-secondary">{{ $key }}</label>
                                                        <input type="text" class="form-control" name="translations[{{ $lang }}][{{ $key }}]" value="{{ $value }}" @if (in_array(strtolower($lang), ['ar', 'he', 'fa', 'ur'])) dir="rtl" @endif>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-end border-top">
                                <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="tab-pane fade" id="wp-config" role="tabpanel">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.index.config.update') }}">
                        @csrf
                        <div class="row g-4">
                            @foreach($configSettings as $key => $value)
                                <div class="col-md-6">
                                    <label class="form-label">{{ ucfirst(str_replace('_', ' ', $key)) }}</label>
                                    @if (is_bool($value))
                                        <select class="form-select" name="config[{{ $key }}]">
                                            <option value="true" {{ $value === true ? 'selected' : '' }}>true</option>
                                            <option value="false" {{ $value === false ? 'selected' : '' }}>false</option>
                                        </select>
                                    @elseif (is_string($value))
                                        <input type="text" class="form-control" name="config[{{ $key }}]" value="{{ $value }}">
                                        @if (str_contains($value, '{version}'))
                                            <small class="text-body-secondary">{{ __('Tip: {version} will be replaced with the app version') }}</small>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var filter = document.getElementById('wpFilter');
            filter.addEventListener('input', function () {
                var term = filter.value.trim().toLowerCase();
                document.querySelectorAll('.wp-field').forEach(function (field) {
                    var text = field.textContent.toLowerCase() + ' ' + field.querySelector('input').value.toLowerCase();
                    field.classList.toggle('d-none', term !== '' && text.indexOf(term) === -1);
                });
            });
        });
    </script>
</x-layout-dashboard>
