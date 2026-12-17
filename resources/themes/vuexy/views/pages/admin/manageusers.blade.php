<x-layout-dashboard title="{{ __('Manage User') }}">
	<nav aria-label="breadcrumb">
		<ol class="breadcrumb breadcrumb-custom-icon">
			<li class="breadcrumb-item">
				<a href="javascript:void(0);">{{__('Admin')}}</a>
				<i class="breadcrumb-icon icon-base ti tabler-chevron-right align-middle icon-xs"></i>
			</li>
			<li class="breadcrumb-item active">{{__('Users')}}</li>
		</ol>
	</nav>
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
@php
	$totalUsers = \App\Models\User::count();
	$adminUsers = \App\Models\User::where('level', 'admin')->count();
	$expiredOnPage = $users->getCollection()->filter(fn ($u) => $u->is_expired_subscription)->count();
@endphp
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<div>
		<h4 class="mb-1">{{ __('Users') }}</h4>
		<p class="mb-0 text-body-secondary">{{ __('Create accounts, manage plans and sign in as any user.') }}</p>
	</div>
	<button class="btn btn-primary" onclick="addUser()"><i class="ti tabler-user-plus me-1"></i>{{ __('Add User') }}</button>
</div>

<div class="row g-4 mb-4">
	@foreach ([[__('Users'), $totalUsers, 'users', 'primary'], [__('Administrator'), $adminUsers, 'shield-lock', 'danger'], [__('Expired'), $expiredOnPage, 'alert-triangle', 'warning']] as [$label, $value, $glyph, $tone])
		<div class="col-md-4">
			<div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
				<span class="avatar avatar-lg"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base ti tabler-{{ $glyph }} icon-lg"></i></span></span>
				<div><small class="text-body-secondary d-block">{{ $label }}</small><h4 class="mb-0">{{ number_format($value) }}</h4></div>
			</div></div>
		</div>
	@endforeach
</div>

<div class="card">
	<div class="card-header border-bottom">
		<div class="input-group input-group-merge" style="max-width:24rem">
			<span class="input-group-text"><i class="ti tabler-search"></i></span>
			<input type="search" class="form-control" id="userSearch" placeholder="{{ __('Search...') }}" autocomplete="off">
		</div>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0" id="usersTable">
			<thead>
				<tr>
					<th>{{ __('Username') }}</th>
					<th>{{ __('Devices') }}</th>
					<th>{{ __('Plan') }}</th>
					<th>{{ __('Status') }}</th>
					<th>{{ __('Expires') }}</th>
					<th class="text-end">{{ __('Actions') }}</th>
				</tr>
			</thead>
			<tbody>
				@forelse ($users as $user)
					@php
						$expired = $user->is_expired_subscription;
						$limit = max((int) $user->limit_device, 1);
						$percent = min(100, round(((int) $user->total_device) / $limit * 100));
					@endphp
					<tr>
						<td>
							<div class="d-flex align-items-center gap-3">
								<span class="avatar"><span class="avatar-initial rounded-circle bg-label-{{ $user->level === 'admin' ? 'danger' : 'primary' }}">{{ strtoupper(mb_substr($user->username, 0, 2)) }}</span></span>
								<div class="min-w-0">
									<strong class="d-block">{{ $user->username }}</strong>
									<small class="text-body-secondary">{{ $user->email }}</small>
								</div>
								@if ($user->level === 'admin')<span class="badge bg-label-danger">{{ __('Administrator') }}</span>@endif
							</div>
						</td>
						<td style="min-width:9rem">
							<div class="d-flex justify-content-between small mb-1"><span>{{ $user->total_device }} / {{ $user->limit_device }}</span></div>
							<div class="progress" style="height:6px"><div class="progress-bar" style="width: {{ $percent }}%"></div></div>
						</td>
						<td><span class="badge bg-label-primary">{{ $user->plan_name ?? '—' }}</span></td>
						<td><span class="badge bg-label-{{ $expired ? 'danger' : 'success' }} text-capitalize">{{ $user->active_subscription }}</span></td>
						<td class="text-nowrap">
							@if ($expired || $user->active_subscription !== 'active')
								<span class="text-body-secondary">—</span>
							@else
								<span>{{ $user->subscription_expired }}</span>
							@endif
						</td>
						<td class="text-end">
							<div class="d-flex align-items-center justify-content-end gap-1">
								<a href="{{ route('admin.loginAsUser', $user->id) }}" class="btn btn-icon btn-text-warning rounded-pill" title="{{ __('Login') }}" onclick="return confirm('{{ __('Are you sure you want to login as this user?') }}')"><i class="ti tabler-login-2 icon-22px"></i></a>
								<button type="button" class="btn btn-icon btn-text-primary rounded-pill" title="{{ __('Edit') }}" onclick="editUser({{ $user->id }})"><i class="ti tabler-edit icon-22px"></i></button>
								<form method="POST" action="{{ route('user.delete', $user->id) }}" class="m-0" onsubmit="return confirm('{{ __('Are you sure you want to delete this user?') }}')">
									@csrf
									@method('DELETE')
									<button class="btn btn-icon btn-text-danger rounded-pill" title="{{ __('Delete') }}"><i class="ti tabler-trash icon-22px"></i></button>
								</form>
							</div>
						</td>
					</tr>
				@empty
					<tr><td colspan="6"><div class="mpwa-empty">{{ __('No users found') }}</div></td></tr>
				@endforelse
			</tbody>
		</table>
	</div>
	@if ($users->hasPages())
		<div class="card-footer border-top">{{ $users->links('pagination::bootstrap-5') }}</div>
	@endif
</div>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		var search = document.getElementById('userSearch');
		search.addEventListener('input', function () {
			var term = search.value.trim().toLowerCase();
			document.querySelectorAll('#usersTable tbody tr').forEach(function (row) {
				row.classList.toggle('d-none', term !== '' && row.textContent.toLowerCase().indexOf(term) === -1);
			});
		});
	});
</script>

<div class="offcanvas offcanvas-end" id="userOffcanvas" tabindex="-1" data-bs-backdrop="static" aria-labelledby="offcanvasLabel" aria-hidden="true" style="width: 600px;"
    <div class="position-relative h-100">
		<div id="modalOverlay" style="
		   position: absolute;
		   top: 0; left: 0;
		   width: 100%; height: 100%;
		   background: rgba(255,255,255,0.75);
		   display: none;
		   justify-content: center;
		   align-items: center;
		   z-index: 9999;
		 ">
		<div class="spinner-border text-primary" role="status">
		  <span class="visually-hidden">{{ __('Loading...') }}</span>
		</div>
	  </div>
        <form id="formUser" method="POST" enctype="multipart/form-data" class="d-flex flex-column h-100">
            @csrf
            <input type="hidden" name="id" id="iduser">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="modalLabel">
                    <i class="ti tabler-user-cog"></i> {{ __('User Details') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="offcanvas-body flex-grow-1">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Username') }}</label>
                        <input type="text" class="form-control" name="username" id="username" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Email') }}</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>
                    <div class="col-md-6">
                        <label id="labelpassword" class="form-label">{{ __('Password') }}</label>
                        <input type="password" class="form-control" name="password" id="password">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Message Limit') }}</label>
                        <input type="number" class="form-control" name="messages_limit" id="messages_limit" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Limit Device') }}</label>
                        <input type="number" class="form-control" name="limit_device" id="limit_device" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Active Subscription') }}</label>
                        <select class="form-select" name="active_subscription" id="active_subscription">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="inactive">{{ __('Inactive') }}</option>
                            <option value="lifetime">{{ __('Lifetime') }}</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Subscription Expired') }}</label>
                        <input type="datetime-local" class="form-control" name="subscription_expired" id="subscription_expired">
                    </div>
					<div class="col-md-6">
                        <label class="form-label">{{ __('Level') }}</label>
                        <select class="form-select" name="level" id="level">
                            <option value="user" class="text-success">{{ __('User') }}</option>
                            <option value="admin" class="text-danger">{{ __('Admin') }}</option>
                        </select>
                    </div>
					<div class="col-md-12">
						<label class="form-label">{{ __('Plan') }}</label>
						<select class="form-select" id="plan_selector">
							<option value="">{{ __('-- Custom --') }}</option>
							@foreach($plans as $p)
								<option value="{{ $p->id }}">{{ $p->title }}</option>
							@endforeach
						</select>
					</div>
					<input type="hidden" name="plan_name" id="plan_name">
                    <div class="col-12">
                        <label class="form-label">{{ __('Plan Features') }}</label>
                        <div class="row g-2">
							@php
							$features = [
									'ai_message' => __('AI Message'),
									'schedule_message' => __('Schedule Message'),
									'bulk_message' => __('Bulk Message'),
									'autoreply' => __('Auto Reply'),
									'send_message' => __('Send Message'),
									'send_media' => __('Send Media'),
									'send_product' => __('Send Product'),
									'send_text_channel' => __('Text To Channel'),
									'send_list' => __('Send List'),
									'send_button' => __('Send Button'),
									'send_location' => __('Send Location'),
									'send_poll' => __('Send Poll'),
									'send_sticker' => __('Send Sticker'),
									'send_vcard' => __('Send VCard'),
									'webhook' => __('Webhook'),
									'api' => __('API')
								];
							@endphp
                            @foreach ($features as $key => $label)
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" name="plan_data[{{ $key }}]" id="{{ $key }}">
                                        <label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-3 border-top d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">{{ __('Close') }}</button>
                <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>
</div>
<script>
const PLANS = @json($plansJson);
let userOffcanvas;

function setFeatures(features) {
    $('input[type=checkbox][name^="plan_data["]').each(function(){
        const key = $(this).attr('name').replace('plan_data[','').replace(']','');
        const val = !!(features && features[key] === true);
        $(this).prop('checked', val);
    });
    if (features && typeof features.messages_limit !== 'undefined') $('#messages_limit').val(features.messages_limit);
    if (features && typeof features.device_limit !== 'undefined') $('#limit_device').val(features.device_limit);
}

document.addEventListener('DOMContentLoaded', function() {
    userOffcanvas = new bootstrap.Offcanvas(document.getElementById('userOffcanvas'));
    
    $('#plan_selector').on('change', function(){
        const id = parseInt($(this).val() || 0);
        const p = PLANS.find(x => x.id === id);
        if (p) {
            setFeatures(p.data || {});
            $('#plan_name').val(p.title);
        } else {
            $('#plan_name').val('');
        }
    });
});

function addUser() {
    $('#modalLabel').html('{{ __("Add User") }}');
    $('#formUser').attr('action', '{{ route('user.store') }}');
    $('#formUser').trigger('reset');
    $('input[type=checkbox]').prop('checked', false);
    $('#plan_selector').val('');
    $('#plan_name').val('');
    userOffcanvas.show();
}
function editUser(id) {
  $('#modalLabel').text('{{ __("Edit User") }}');
  $('#formUser').attr('action', '{{ route("user.update") }}');
  $('#modalOverlay').css('display','flex');
  userOffcanvas.show();
  $.ajax({
    url: "{{ route('user.edit') }}",
    type: "GET",
    data: { id: id },
    dataType: "JSON",
    success: function(data) {
      const features = data.plan_data || {};
      $('#username').val(data.username);
      $('#email').val(data.email);
      $('#password').val('');
      $('#messages_limit').val(features.messages_limit ?? 0);
      $('#limit_device').val(features.device_limit ?? 0);
      $('#active_subscription').val(data.active_subscription);
      $('#level').val(data.level);
      if (data.subscription_expired) {
        $('#subscription_expired').val(data.subscription_expired.substring(0,16));
      }
      $('#iduser').val(data.id);
      $('input[type=checkbox][name^="plan_data["]').each(function(){
        const name = $(this).attr('name').replace('plan_data[','').replace(']','');
        $(this).prop('checked', features[name] === true);
      });
      $('#plan_name').val(data.plan_name || '');
      let matched = '';
      if (data.plan_name) {
        const m = PLANS.find(p => p.title === data.plan_name);
        if (m) matched = String(m.id);
      }
      $('#plan_selector').val(matched);
      $('#modalOverlay').css('display','none');
    },
    error: function(){
      $('#modalOverlay').css('display','none');
      notyf.error('{{ __("Failed to load user data.") }}');
    }
  });
}
</script>
</x-layout-dashboard>