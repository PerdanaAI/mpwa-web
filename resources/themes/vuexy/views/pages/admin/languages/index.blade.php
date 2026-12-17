<x-layout-dashboard title="{{ __('Languages') }}">
    @if (session()->has('alert'))
        <x-alert>
            @slot('type', session('alert')['type'])
            @slot('msg', session('alert')['msg'])
        </x-alert>
    @endif
    @if (session('success') || session('error'))
        <div class="alert alert-{{ session('success') ? 'success' : 'danger' }} alert-dismissible" role="alert">{{ session('success') ?? session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    @endif

    @php
        $totalLanguages = count($languages);
        $completeLanguages = collect($languages)->filter(fn ($code) => ($progressData[$code]['percentage'] ?? 0) == 100)->count();
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ __('Languages') }}</h4>
            <p class="mb-0 text-body-secondary">{{ __('Translate the panel into any language and track progress.') }}</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="openAddLanguage()"><i class="ti tabler-plus me-1"></i>{{ __('Add New Language') }}</button>
    </div>

    <div class="row g-4 mb-4">
        @foreach ([[__('Languages'), $totalLanguages, 'language', 'primary'], [__('Completed'), $completeLanguages, 'circle-check', 'success'], [__('Remaining'), $totalLanguages - $completeLanguages, 'clock', 'warning']] as [$label, $value, $glyph, $tone])
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base ti tabler-{{ $glyph }} icon-lg"></i></span></span>
                    <div><small class="text-body-secondary d-block">{{ $label }}</small><h4 class="mb-0">{{ $value }}</h4></div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body p-0">
            @foreach ($languages as $lang)
                @php
                    $percent = (int) ($progressData[$lang]['percentage'] ?? 0);
                    $tone = $percent == 100 ? 'success' : ($percent >= 50 ? 'primary' : 'warning');
                    $isBase = strtolower($lang) == $baseLang;
                @endphp
                <div class="p-4 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-4">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }} fw-bold">{{ strtoupper($lang) }}</span></span>
                                <div>
                                    <h6 class="mb-0">{{ $supportedLocales[$lang]['name'] ?? strtoupper($lang) }} @if ($isBase)<span class="badge bg-label-primary ms-1">{{ __('Default') }}</span>@endif</h6>
                                    <small class="text-body-secondary">{{ $supportedLocales[$lang]['native'] ?? strtoupper($lang) }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-body-secondary">{{ $progressData[$lang]['translated'] }} {{ __('Translated') }} · {{ $progressData[$lang]['remaining'] }} {{ __('Remaining') }}</span>
                                <strong>{{ $percent }}%</strong>
                            </div>
                            <div class="progress" style="height:8px"><div class="progress-bar bg-{{ $tone }}" style="width: {{ $percent }}%"></div></div>
                        </div>
                        <div class="col-lg-3">
                            <div class="d-flex justify-content-lg-end gap-2">
                                @if ($isBase)
                                    <button class="btn btn-label-secondary btn-sm" disabled><i class="ti tabler-lock me-1"></i>{{ __('Default') }}</button>
                                @else
                                    <a href="{{ route('languages.edit', $lang) }}" class="btn btn-label-primary btn-sm"><i class="ti tabler-edit me-1"></i>{{ __('Edit') }}</a>
                                    <button class="btn btn-icon btn-text-danger rounded-pill btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $lang }}" aria-label="{{ __('Delete') }}"><i class="ti tabler-trash icon-22px"></i></button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @foreach ($languages as $lang)
        @if (strtolower($lang) != $baseLang)
            <div class="modal fade" id="deleteModal{{ $lang }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
                    <div class="modal-body text-center py-5">
                        <div class="d-flex justify-content-center mb-3"><span class="avatar avatar-lg"><span class="avatar-initial rounded-circle bg-label-danger"><i class="icon-base ti tabler-trash icon-lg"></i></span></span></div>
                        <h5 class="mb-2">{{ __('Confirm Delete') }}</h5>
                        <p class="text-body-secondary mb-4">{{ __('Are you sure you want to delete') }} <strong>[{{ strtoupper($lang) }}]</strong> {{ __('language file?') }}</p>
                        <form action="{{ route('languages.destroy', $lang) }}" method="POST" class="d-flex justify-content-center gap-2">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('No') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('Yes') }}</button>
                        </form>
                    </div>
                </div></div>
            </div>
        @endif
    @endforeach

    <div class="offcanvas offcanvas-end" tabindex="-1" id="addLanguageCanvas" aria-labelledby="addLanguageCanvasLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title" id="addLanguageCanvasLabel">{{ __('Add New Language') }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <form id="addLanguageForm">
                <div class="form-group mb-3">
                    <label for="languageSelect">{{ __('Select Language') }}</label>
                    <select id="languageSelect" name="language" class="form-control">
                        @foreach ($filteredLanguages as $code => $name)
                            @if (!in_array($code, $existingLanguages))
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="offcanvas-footer border-top p-3 d-flex justify-content-between">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">{{ __('Cancel') }}</button>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addNewLanguage()">{{ __('Add') }}</button>
        </div>
    </div>

    <script>
    function openAddLanguage() {
        const canvas = new bootstrap.Offcanvas(document.getElementById('addLanguageCanvas'));
        canvas.show();
    }

    function addNewLanguage() {
        const language = document.getElementById('languageSelect').value;
        fetch('{{ route("languages.add") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ language }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                notyf.success(data.message);
                location.reload();
            } else {
                notyf.error(data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>
</x-layout-dashboard>
