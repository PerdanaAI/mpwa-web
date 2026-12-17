@if ($contacts->total() == 0)
    <div class="mpwa-empty py-5">
        <i class="ti tabler-users d-block mb-2" style="font-size:2.5rem"></i>
        <span>{{ __('Contacts Not Found!') }}</span>
    </div>
@else
    @foreach ($contacts as $contact)
        <div id="contact-{{ $contact->id }}" class="contact-row">
            <span class="avatar"><span class="avatar-initial rounded-circle bg-label-secondary"><i class="ti tabler-user"></i></span></span>
            <div class="contact-row-main">
                @php $hasName = $contact->name && $contact->name !== $contact->number; @endphp
                <div class="fw-medium text-heading text-truncate" dir="auto">{{ $hasName ? $contact->name : '+' . $contact->number }}</div>
                @if ($hasName)<small class="text-body-secondary">+{{ $contact->number }}</small>@endif
            </div>
            <button onclick="deleteContact({{ $contact->id }})" class="btn btn-icon btn-text-danger rounded-pill contact-row-delete" title="{{ __('Delete Contact') }}"><i class="ti tabler-trash"></i></button>
        </div>
    @endforeach
@endif
