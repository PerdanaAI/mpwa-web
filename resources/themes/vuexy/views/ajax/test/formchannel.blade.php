<div class="tab-pane fade show" id="channelmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
<div class="mpwa-field">
	<label class="form-label">{{ __('Sender') }}</label>
	<div class="d-flex align-items-center gap-3 p-3 border rounded">
		<span class="avatar"><span class="avatar-initial rounded-circle bg-label-success"><i class="icon-base ti tabler-brand-whatsapp icon-md"></i></span></span>
		<div class="flex-grow-1"><strong>+{{ session('selectedDevice')['device_body'] ?? '' }}</strong></div>
	</div>
	<input name="sender" value="{{ session('selectedDevice')['device_body'] ?? '' }}" type="hidden">
	<input type="hidden" name="type" value="textchannel" />
</div>
<div class="mpwa-field position-relative">
	<label class="form-label">{{ __('Channel URL') }}</label>
	<div class="input-group input-group-merge"><span class="input-group-text"><i class="icon-base ti tabler-speakerphone"></i></span>
	<input type="text" class="form-control" id="channelUrl" placeholder="https://whatsapp.com/channel/0029Vxxxxxxx" required></div>
	<div id="loadingIconChannel" class="spinner-border text-primary position-absolute" style="right:15px;top:42px;display:none;width:1.2rem;height:1.2rem;" role="status"></div>
</div>
<input type="hidden" name="number" id="channelId">
<div id="channelPreview" class="mpwa-field" style="display: none;">
	<div class="mpwa-picker">
		<img id="channelImage" src="" alt="" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
		<div class="min-w-0">
			<h6 id="channelName" class="mb-1"></h6>
			<small id="channelDescription" class="text-body-secondary d-block mb-1"></small>
			<small id="channelCreatedAt" class="text-body-secondary"><i class="ti tabler-calendar me-1"></i></small>
		</div>
	</div>
</div>
@include('theme::ajax.blast._tokens', ['withName' => false])
<div class="mpwa-field">
	<label for="inputText1" class="form-label">{{ __('Text Message') }}</label>
	<div class="mpwa-editor"><textarea id="inputText1" name="message" placeholder="{{ __('Example : {Hi|Hello} your number is {number}') }}" class="form-control" rows="5" required></textarea></div>
</div>
<div class="mpwa-field mb-0">
	<label for="footer" class="form-label">{{ __('Footer message *optional') }}</label>
	<input type="text" name="footer" class="form-control" id="footer">
</div>

@include('theme::ajax.test._submit')
</form>
</div>

<script>
		function insertAtCursor(field, text) {
			var start = field.selectionStart || 0
			var end = field.selectionEnd || 0
			var val = field.value
			field.value = val.substring(0, start) + text + val.substring(end)
			var pos = start + text.length
			field.setSelectionRange(pos, pos)
			field.focus()
		}
		document.querySelectorAll('.insert-token').forEach(function(el){
			el.addEventListener('click', function(e){
				e.preventDefault()
				var ta = document.getElementById('inputText1')
				if (!ta) return
				insertAtCursor(ta, this.dataset.token)
			})
		})
		document.querySelectorAll('.wrap-spintax').forEach(function(el){
			el.addEventListener('click', function(e){
				e.preventDefault()
				var ta = document.getElementById('inputText1')
				if (!ta) return
				var start = ta.selectionStart || 0
				var end = ta.selectionEnd || 0
				var selected = ta.value.substring(start, end)
				var a = selected && selected.trim().length ? selected : (this.dataset.a || 'Hi')
				var b = this.dataset.b || 'Hello'
				var text = '{' + a + '|' + b + '}'
				insertAtCursor(ta, text)
			})
		})
document.getElementById('channelUrl').addEventListener('input', function () {
    const url = this.value.trim();
    if (!url.includes('whatsapp.com/channel/')) {
        notyf.error('{{ __("Make sure you are using the correct link (whatsapp.com/channel/)") }}');
        return;
    }

    const input = this;
    const loader = document.getElementById('loadingIconChannel');
    input.disabled = true;
    loader.style.display = 'inline-block';

    fetch(`{{ route('fetch.channel') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ url })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status && res.data) {
            const data = res.data;
            const name = data.thread_metadata?.name?.text || '-';
            const desc = data.thread_metadata?.description?.text || '-';
            const img = data.thread_metadata?.preview?.direct_path 
                ? "https://pps.whatsapp.net" + data.thread_metadata.preview.direct_path 
                : '';
            const created = data.thread_metadata?.creation_time 
                ? new Date(data.thread_metadata.creation_time * 1000).toLocaleString()
                : '-';

            document.getElementById('channelName').textContent = name;
            document.getElementById('channelDescription').textContent = desc;
            document.getElementById('channelImage').src = img;
            document.getElementById('channelCreatedAt').textContent = '{{ __("Created at:") }} ' + created;
            document.getElementById('channelId').value = data.id.replace('@newsletter', '') || '';

            document.getElementById('channelPreview').style.display = 'block';
        } else {
            notyf.error('{{ __("Failed to fetch channel data") }}');
        }
    })
    .catch(() => notyf.error('{{ __("Failed to fetch channel data") }}'))
    .finally(() => {
        input.disabled = false;
        loader.style.display = 'none';
    });
});
</script>
