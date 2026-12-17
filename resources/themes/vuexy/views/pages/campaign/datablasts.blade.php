<x-layout-dashboard title="{{__('Data Campaign')}}">
    @if (session()->has('alert'))
        <x-alert>
            @slot('type', session('alert')['type'])
            @slot('msg', session('alert')['msg'])
        </x-alert>
    @endif

    @if (!session()->has('selectedDevice'))
        <div class="card"><div class="alert alert-danger m-4 text-center">{{ __('Please select a device first') }}</div></div>
    @else
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('campaigns') }}" class="btn btn-icon btn-label-secondary rounded-pill" aria-label="{{ __('Campaigns') }}"><i class="ti tabler-arrow-left"></i></a>
            <div>
                <h4 class="mb-1">{{ $campaign_name }}</h4>
                <p class="mb-0 text-body-secondary">{{ __('Blast History') }} · {{ __('Total:') }} {{ number_format($blasts->total()) }}</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Receiver') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Last Updated') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($blasts as $blast)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="avatar avatar-sm"><span class="avatar-initial rounded-circle bg-label-primary"><i class="ti tabler-user"></i></span></span>
                                    <span class="fw-medium">+{{ $blast->receiver }}</span>
                                </div>
                            </td>
                            <td>
                                @if ($blast->status == 'success')
                                    <span class="badge bg-label-success"><i class="ti tabler-checks me-1"></i>{{ __('Sent') }}</span>
                                @elseif ($blast->status == 'pending')
                                    <span class="badge bg-label-warning"><i class="ti tabler-clock me-1"></i>{{ __('Pending') }}</span>
                                @else
                                    <span class="badge bg-label-danger"><i class="ti tabler-alert-triangle me-1"></i>{{ $blast->status }}</span>
                                @endif
                            </td>
                            <td class="text-body-secondary small">{{ \App\Traits\ConvertsDates::convertToUserTimezone($blast->updated_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="mpwa-empty"><i class="ti tabler-info-circle d-block mx-auto mb-2" style="font-size:2.5rem"></i>{{ __('No records found') }}</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($blasts->hasPages())
            <div class="card-footer border-top">{{ $blasts->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
    @endif
</x-layout-dashboard>
