<div class="tab-pane fade show" id="vcardmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
<input type="hidden" name="type" value="vcard" />
<div class="row g-3">
	<div class="col-md-6 mpwa-field mb-0">
		<label for="name" class="form-label">{{__('Name')}}</label>
		<div class="input-group input-group-merge"><span class="input-group-text"><i class="icon-base ti tabler-user"></i></span><input type="text" name="name" class="form-control" placeholder="John Wick" id="name" required /></div>
	</div>
	<div class="col-md-6 mpwa-field mb-0">
		<label for="phone" class="form-label">{{__('Number')}}</label>
		<div class="input-group input-group-merge"><span class="input-group-text"><i class="icon-base ti tabler-phone"></i></span><input type="tel" name="phone" class="form-control" placeholder="6281xxxxxxx" id="phone" inputmode="numeric" pattern="[0-9]*" required /></div>
	</div>
</div>
@include('theme::ajax.test._submit')
</form>
</div>
<script>
    const numberInput = document.getElementById('phone');
    numberInput.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9]/g, '');
    }, { passive: true });
</script>