<x-layout-dashboard title="{{__('Edit Language')}}">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('languages.index') }}" class="btn btn-icon btn-label-secondary rounded-pill" aria-label="{{ __('Back') }}"><i class="ti tabler-arrow-left"></i></a>
        <div>
            <h4 class="mb-1">{{ __('Edit') }} {{ $getName }}</h4>
            <p class="mb-0 text-body-secondary">{{ $paginatedTranslations->total() }} {{ __('Keys') }} · {{ strtoupper($lang) }}</p>
        </div>
    </div>
    <button type="button" class="btn btn-primary" onclick="updateTranslations('{{ $lang }}')"><i class="ti tabler-device-floppy me-1"></i>{{ __('Save') }}</button>
</div>
<div class="card">
<form id="form-{{ $lang }}">
    <div class="card-header border-bottom">
        <div class="input-group input-group-merge" style="max-width:24rem"><span class="input-group-text"><i class="ti tabler-search"></i></span><input type="search" class="form-control" id="keyFilter" placeholder="{{ __('Search...') }}" autocomplete="off"></div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0" id="translationsTable">
            <thead>
                <tr>
                    <th style="width:34%">{{ __('Key') }}</th>
                    <th>{{ __('Value') }}</th>
                    <th class="text-center" style="width:8rem">{{ __('Translated') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($paginatedTranslations->items() as $translation)
                    <tr>
                        <td class="text-break text-body-secondary small">{{ $translation['key'] }}</td>
                        <td>
                            @if (strlen($translation['value']) > 100)
                                <textarea class="form-control" rows="3" name="translations[{{ $translation['key'] }}]" @if (in_array(strtolower($lang), ['ar', 'he', 'fa', 'ur'])) dir="rtl" @endif>{{ $translation['value'] }}</textarea>
                            @else
                                <input type="text" class="form-control" name="translations[{{ $translation['key'] }}]" @if (in_array(strtolower($lang), ['ar', 'he', 'fa', 'ur'])) dir="rtl" @endif value="{{ $translation['value'] }}">
                            @endif
                        </td>
                        <td class="text-center"><span class="badge bg-label-{{ $translation['is_translated'] ? 'success' : 'danger' }}">{{ $translation['is_translated'] ? __('Yes') : __('No') }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($paginatedTranslations->hasPages())
        <div class="card-footer border-top">{{ $paginatedTranslations->links('pagination::bootstrap-5') }}</div>
    @endif
</form>
</div>

<script>
function updateTranslations(lang) {
    const form = document.getElementById(`form-${lang}`);
    const formData = new FormData(form);

    fetch('{{ route('languages.update', $lang) }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: formData
    })
    .then(response => response.json())
    .then(data => notyf.success(data.message));
}
document.getElementById('keyFilter').addEventListener('input', function () {
    var term = this.value.trim().toLowerCase();
    document.querySelectorAll('#translationsTable tbody tr').forEach(function (row) {
        var input = row.querySelector('input, textarea');
        row.classList.toggle('d-none', term !== '' && (row.children[0].textContent.toLowerCase().indexOf(term) === -1) && (!input || input.value.toLowerCase().indexOf(term) === -1));
    });
});
</script>

</x-layout-dashboard>
