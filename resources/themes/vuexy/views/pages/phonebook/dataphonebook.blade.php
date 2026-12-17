@foreach ($phonebooks as $phonebook)
    @php $label = trim(preg_replace('/\s*\(\s*ID\s*:.*\)\s*$/u', '', $phonebook->name)) ?: $phonebook->name; $isGroup = str_contains($phonebook->name, '( ID :'); $groupId = $isGroup && preg_match('/\(\s*ID\s*:\s*(.+?)\s*\)\s*$/u', $phonebook->name, $m) ? $m[1] : null; @endphp
    <div class="single-phonebook" data-phonebook-id="{{ $phonebook->id }}" data-name="{{ $label }}">
        <a href="javascript:;" onclick="clickPhoneBook({{ $phonebook->id }}, this)" class="single-phonebook-link">
            <span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-primary">{{ strtoupper(mb_substr($label, 0, 1)) }}</span></span>
            <span class="single-phonebook-text">
                <span class="single-phonebook-name" dir="auto" title="{{ $label }}">{{ $label }}</span>
                <small class="text-body-secondary">{{ number_format($phonebook->contacts_count ?? 0) }} {{ __('Contact') }}</small>
                @if ($groupId)<small class="single-phonebook-id" dir="ltr" title="{{ __('Group ID') }}">{{ $groupId }}</small>@endif
            </span>
        </a>
        <div class="single-phonebook-actions">
            <button type="button" class="btn btn-icon btn-sm btn-text-secondary rounded-pill js-copy-name" data-name="{{ $label }}" title="{{ __('Copy Group Name') }}"><i class="ti tabler-copy"></i></button>
            <form action="{{ route('tag.delete') }}" method="POST" onsubmit="return confirm(@js(__('do you sure want to delete this tag? ( All contacts in this tag also will delete! )')))" class="m-0">
                @csrf
                @method('delete')
                <input type="hidden" name="id" value="{{ $phonebook->id }}">
                <button type="submit" class="btn btn-icon btn-sm btn-text-danger rounded-pill" title="{{ __('Delete') }}"><i class="ti tabler-trash"></i></button>
            </form>
        </div>
    </div>
@endforeach
