<x-layout-dashboard title="{{__('Campaign')}}">
    @if (session()->has('alert'))
        <x-alert>
            @slot('type', session('alert')['type'])
            @slot('msg', session('alert')['msg'])
        </x-alert>
    @endif

    @if (!session()->has('selectedDevice'))
        <div class="card"><div class="alert alert-danger m-4 text-center">{{ __('Please select a device first') }}</div></div>
    @else
    @php
        $items = $campaigns->getCollection();
        $tones = ['completed' => 'success', 'paused' => 'secondary', 'waiting' => 'warning', 'processing' => 'info'];
        $glyphs = ['completed' => 'circle-check', 'paused' => 'player-pause', 'waiting' => 'clock', 'processing' => 'loader-2'];
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ __('Campaigns') }}</h4>
            <p class="mb-0 text-body-secondary">{{ __('Track, pause and resume your bulk messages.') }}</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-label-danger" data-bs-toggle="modal" data-bs-target="#deleteAllModal"><i class="ti tabler-trash me-1"></i>{{ __('Clear Campaign') }}</button>
            <a href="{{ route('campaign.create') }}" class="btn btn-primary"><i class="ti tabler-plus me-1"></i>{{ __('Create Campaign') }}</a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        @foreach ([
            [__('Campaigns'), $campaigns->total(), 'speakerphone', 'primary'],
            [__('Success'), $items->sum('blasts_success'), 'circle-check', 'success'],
            [__('Waiting'), $items->sum('blasts_pending'), 'clock', 'warning'],
            [__('Failed'), $items->sum('blasts_failed'), 'alert-triangle', 'danger'],
        ] as [$label, $value, $glyph, $tone])
            <div class="col-6 col-xl-3">
                <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base ti tabler-{{ $glyph }} icon-lg"></i></span></span>
                    <div><small class="text-body-secondary d-block">{{ $label }}</small><h4 class="mb-0">{{ number_format($value) }}</h4></div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header border-bottom">
            <form class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small text-body-secondary">{{ __('Device') }}</label>
                    <input type="number" name="device" class="form-control" value="{{ request()->device ?? '' }}" placeholder="{{ __('Device ID') }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small text-body-secondary">{{ __('Status') }}</label>
                    <select name="status" class="form-select">
                        @foreach (['all' => __('All'), 'completed' => __('Completed'), 'processing' => __('Processing'), 'waiting' => __('Waiting'), 'paused' => __('Paused')] as $value => $label)
                            <option value="{{ $value }}" {{ request()->status == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button class="btn btn-label-primary w-100" type="submit"><i class="ti tabler-filter me-1"></i>{{ __('Filter Campaign') }}</button>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            @if ($campaigns->total() == 0)
                <div class="mpwa-empty">
                    <i class="ti tabler-speakerphone d-block mx-auto mb-2" style="font-size:3rem"></i>
                    <p class="mb-3">{{ __('No Campaigns added yet') }}</p>
                    <a href="{{ route('campaign.create') }}" class="btn btn-primary btn-sm"><i class="ti tabler-plus me-1"></i>{{ __('Create Campaign') }}</a>
                </div>
            @endif

            @foreach ($campaigns as $campaign)
                @php
                    $tone = $tones[$campaign->status] ?? 'danger';
                    $total = max((int) $campaign->blasts_count, 0);
                    $done = (int) $campaign->blasts_success + (int) $campaign->blasts_failed;
                    $percent = $total > 0 ? round($done / $total * 100) : 0;
                    $pct = fn ($value) => $total > 0 ? round($value / $total * 100, 2) : 0;
                @endphp
                <div class="p-4 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-4">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base ti tabler-{{ $glyphs[$campaign->status] ?? 'alert-circle' }} icon-lg"></i></span></span>
                                <div class="min-w-0">
                                    <h6 class="mb-1 text-truncate">{{ $campaign->name }}</h6>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge bg-label-{{ $tone }} text-capitalize">{{ __($campaign->status) }}</span>
                                        <span class="badge bg-label-secondary text-capitalize">{{ $campaign->type }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <small class="text-body-secondary d-block">{{ __('Device') }}</small>
                            <span class="fw-medium">+{{ $campaign->device->body ?? '' }}</span>
                            <small class="text-body-secondary d-block mt-1"><i class="ti tabler-calendar me-1"></i>{{ \App\Traits\ConvertsDates::convertToUserTimezone($campaign->schedule) }}</small>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-body-secondary">{{ $done }} / {{ $total }}</span>
                                <strong>{{ $percent }}%</strong>
                            </div>
                            <div class="progress mb-2" style="height:8px">
                                <div class="progress-bar bg-success" style="width: {{ $pct($campaign->blasts_success) }}%"></div>
                                <div class="progress-bar bg-danger" style="width: {{ $pct($campaign->blasts_failed) }}%"></div>
                            </div>
                            <div class="d-flex gap-3 small">
                                <span class="text-success"><i class="ti tabler-check me-1"></i>{{ $campaign->blasts_success }}</span>
                                <span class="text-danger"><i class="ti tabler-x me-1"></i>{{ $campaign->blasts_failed }}</span>
                                <span class="text-warning"><i class="ti tabler-clock me-1"></i>{{ $campaign->blasts_pending }}</span>
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <div class="d-flex justify-content-lg-end gap-1">
                                <a href="{{ route('campaign.blasts', $campaign->id) }}" class="btn btn-icon btn-text-secondary rounded-pill" title="{{ __('Data Campaign') }}"><i class="ti tabler-list-details icon-22px"></i></a>
                                <button type="button" onclick="viewMessage('{{ $campaign->id }}')" class="btn btn-icon btn-text-secondary rounded-pill" title="{{ __('View Message') }}"><i class="ti tabler-eye icon-22px"></i></button>
                                @if (in_array($campaign->status, ['processing', 'waiting']))
                                    <button type="button" onclick="pauseCampaign('{{ $campaign->id }}')" class="btn btn-icon btn-text-warning rounded-pill" title="{{ __('Paused') }}"><i class="ti tabler-player-pause icon-22px"></i></button>
                                @endif
                                @if ($campaign->status == 'paused')
                                    <button type="button" onclick="resumeCampaign('{{ $campaign->id }}')" class="btn btn-icon btn-text-success rounded-pill" title="{{ __('Resume') }}"><i class="ti tabler-player-play icon-22px"></i></button>
                                @endif
                                <button type="button" onclick="openDeleteModal('{{ $campaign->id }}')" class="btn btn-icon btn-text-danger rounded-pill" title="{{ __('Delete') }}"><i class="ti tabler-trash icon-22px"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($campaigns->hasPages())
            <div class="card-footer border-top">{{ $campaigns->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    <div class="modal fade" id="previewMessage" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{__('Campaign Message Preview')}}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body preview-message-area"></div>
        </div></div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <div class="modal-body text-center py-5">
                <span class="avatar avatar-xl mb-3"><span class="avatar-initial rounded-circle bg-label-danger"><i class="icon-base ti tabler-trash icon-xl"></i></span></span>
                <h5 class="mb-2">{{ __('Confirm Deletion') }}</h5>
                <p class="text-body-secondary mb-4">{{ __('Are you sure you want to delete this campaign? This action cannot be undone.') }}</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" id="confirmDeleteBtn" class="btn btn-danger">{{ __('Delete') }}</button>
                </div>
            </div>
        </div></div>
    </div>

    <div class="modal fade" id="deleteAllModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <div class="modal-body text-center py-5">
                <span class="avatar avatar-xl mb-3"><span class="avatar-initial rounded-circle bg-label-danger"><i class="icon-base ti tabler-trash icon-xl"></i></span></span>
                <h5 class="mb-2">{{ __('Confirm Deletion') }}</h5>
                <p class="text-body-secondary mb-4">{{ __('Are you sure you want to clear all campaigns? This cannot be undone.') }}</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-danger" onclick="clearCampaign()">{{ __('Clear All') }}</button>
                </div>
            </div>
        </div></div>
    </div>
    @endif
</x-layout-dashboard>

<script>
(function () {
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var deleteId = null;

    function call(url, method, data) {
        return fetch(url, { method: method, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' }, body: data ? new URLSearchParams(data) : undefined });
    }

    window.openDeleteModal = function (id) {
        deleteId = id;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).show();
    };

    window.pauseCampaign = function (id) {
        call("{{ route('campaign.pause', ['id' => '___ID___']) }}".replace('___ID___', id), 'POST').then(function () { location.reload(); }).catch(function () { notyf.error('{{ __("Something went wrong") }}'); });
    };

    window.resumeCampaign = function (id) {
        call("{{ route('campaign.resume', ['id' => '___ID___']) }}".replace('___ID___', id), 'POST').then(function () { location.reload(); }).catch(function () { notyf.error('{{ __("Something went wrong") }}'); });
    };

    window.viewMessage = function (id) {
        call("{{ route('previewMessage') }}", 'POST', { id: id, table: 'campaigns', column: 'message' })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                document.querySelector('.preview-message-area').innerHTML = html;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('previewMessage')).show();
            });
    };

    window.clearCampaign = function () {
        call("{{ route('campaigns.delete.all') }}", 'DELETE').then(function () { location.reload(); }).catch(function () { notyf.error('{{ __("something went wrong when clearing campaign") }}'); });
    };

    var confirmButton = document.getElementById('confirmDeleteBtn');
    if (confirmButton) {
        confirmButton.addEventListener('click', function () {
            if (!deleteId) return;
            call("{{ route('campaign.delete', ['id' => '___ID___']) }}".replace('___ID___', deleteId), 'DELETE').then(function () { location.reload(); }).catch(function () { notyf.error('{{ __("something went wrong when deleting campaign") }}'); });
        });
    }
})();
</script>
