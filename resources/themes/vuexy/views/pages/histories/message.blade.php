<x-layout-dashboard title="{{__('Messages History')}}">
	<nav aria-label="breadcrumb">
		<ol class="breadcrumb breadcrumb-custom-icon">
			<li class="breadcrumb-item">
				<a href="javascript:void(0);">{{__('Reports')}}</a>
				<i class="breadcrumb-icon icon-base ti tabler-chevron-right align-middle icon-xs"></i>
			</li>
			<li class="breadcrumb-item active">{{__('Messages History')}}</li>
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
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
		<div>
			<h4 class="mb-1">{{ __('Messages History') }}</h4>
			<p class="mb-0 text-body-secondary">{{ __('Every message sent from the panel or the API.') }}</p>
		</div>
		@if ($stats['total'] > 0)
			<button type="button" onclick="deleteAll({{ $userId }})" class="btn btn-label-danger"><i class="ti tabler-trash me-1"></i>{{ __('Delete All history?') }}</button>
		@endif
	</div>

	<div class="row g-4 mb-4">
		@foreach ([[__('Messages'), $stats['total'], 'messages', 'primary'], [__('Sent'), $stats['success'], 'circle-check', 'success'], [__('Failed'), $stats['failed'], 'alert-triangle', 'danger']] as [$label, $value, $glyph, $tone])
			<div class="col-md-4">
				<div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
					<span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base ti tabler-{{ $glyph }} icon-lg"></i></span></span>
					<div><small class="text-body-secondary d-block">{{ $label }}</small><h4 class="mb-0">{{ number_format($value) }}</h4></div>
				</div></div>
			</div>
		@endforeach
	</div>

	<div class="card">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0 w-100">
				<thead>
					<tr>
						<th class="text-nowrap">{{ __('Sender') }}</th>
						<th class="text-nowrap">{{ __('Number') }}</th>
						<th class="text-nowrap">{{ __('Message') }}</th>
						<th class="text-nowrap">{{ __('Status') }}</th>
						<th class="text-nowrap">{{ __('Via') }}</th>
						<th class="text-nowrap">{{ __('Last Updated') }}</th>
						<th class="text-nowrap text-end">{{ __('Action') }}</th>
					</tr>
				</thead>
				<tbody>
					@forelse ($messages as $msg)
						<tr>
							<td><span class="fw-medium">+{{ $msg->device->body ?? '' }}</span></td>
							<td>
								<div class="d-flex align-items-center gap-2">
									<span class="avatar avatar-xs"><span class="avatar-initial rounded-circle bg-label-secondary"><i class="ti tabler-user icon-xs"></i></span></span>
									<span>{{ \Illuminate\Support\Str::limit(strip_tags($msg->number), 18) }}</span>
								</div>
							</td>
							<td style="max-width:320px">
								<div class="d-flex align-items-center gap-2 min-w-0">
									<span class="badge bg-label-info text-capitalize">{{ $msg->type }}</span>
									<span class="text-truncate">{{ \Illuminate\Support\Str::limit(strip_tags($msg->message), 60) }}</span>
								</div>
							</td>
							<td>
								<span class="badge bg-label-{{ $msg->status === 'success' ? 'success' : 'danger' }}">{{ $msg->status === 'success' ? __('Sent') : __('Failed') }}</span>
							</td>
							<td>
								<span class="badge bg-label-{{ $msg->send_by === 'web' ? 'primary' : 'warning' }}">{{ $msg->send_by === 'web' ? __('Web') : __('API') }}</span>
							</td>
							<td class="text-body-secondary small text-nowrap">{{ \App\Traits\ConvertsDates::convertToUserTimezone($msg->updated_at) }}</td>
							<td class="text-end">
								@if ($msg->status !== 'success')
									<button type="button" onclick="resend({{ $msg->id }}, '{{ $msg->status }}')" class="btn btn-sm btn-label-primary"><i class="ti tabler-refresh me-1"></i>{{ __('Resend') }}</button>
								@else
									<i class="ti tabler-checks text-success"></i>
								@endif
							</td>
						</tr>
					@empty
						<tr><td colspan="7"><div class="mpwa-empty"><i class="ti tabler-messages-off d-block mx-auto mb-2" style="font-size:3rem"></i>{{ __('No Messages History') }}</div></td></tr>
					@endforelse
				</tbody>
			</table>
		</div>
		@if ($messages->hasPages())
			<div class="card-footer border-top">{{ $messages->links('pagination::bootstrap-5') }}</div>
		@endif
	</div>
	<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content border-0 shadow">
				<div class="modal-body text-center py-4">
					<i class="ti tabler-alert-circle text-danger mb-3" style="font-size:48px;"></i>
					<h5 class="mb-2">{{ __('Confirm Deletion') }}</h5>
					<p class="text-muted mb-4">{{__('Are you sure you want to delete all message history?')}}</p>
					<div class="d-flex justify-content-center gap-2">
						<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
						<button type="button" id="confirmDeleteButton" class="btn btn-outline-danger btn-sm">{{ __('Delete') }}</button>
					</div>
				</div>
			</div>
		</div>
	</div>
<script>
function resend(id, status) {
	if (status == 'success') {
		notyf.open({type:"info",message: '{{__("Message already sent")}}',background:config.colors.info,className:"notyf__info",icon:{className:"icon-base ti tabler-info-circle-filled icon-md text-white",tagName:"i"}});
		return;
	}

	$.ajax({
		url: '{{route("resend.message")}}',
		type: 'POST',
		data: {
			id: id,
			_token: '{{ csrf_token() }}'
		},
		success: function (res) {
			if (res.error) {
				notyf.error(res.msg);
				return;
			} else {
				notyf.success(res.msg);
				return;
			}
		},
		error: function (err) {
			notyf.error('{{__("Something went wrong")}}');
		}
	});
}
let deleteAllId = null;

function deleteAll(id) {
	deleteAllId = id;

	const myModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
	myModal.show();
}

document.getElementById('confirmDeleteButton').addEventListener('click', function () {
	$.ajax({
		url: '{{route("delete.messages")}}',
		type: 'POST',
		data: {
			id: deleteAllId,
			_token: '{{ csrf_token() }}'
		},
		success: function (res) {
			if (res.error) {
				notyf.error(res.msg);
			} else {
				notyf.success(res.msg);
				setTimeout(function () {
					location.reload();
				}, 1500);
			}
		},
		error: function (err) {
			notyf.error('{{__("Something went wrong")}}');
		},
		complete: function () {
			const myModal = bootstrap.Modal.getInstance(document.getElementById('confirmDeleteModal'));
			myModal.hide();
		}
	});
});
</script>
</x-layout-dashboard>