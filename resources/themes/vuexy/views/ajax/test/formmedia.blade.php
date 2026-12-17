<div class="tab-pane fade show" id="mediamessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
	<input type="hidden" name="type" value="media" />
	<div class="mpwa-field">
		<label class="form-label">{{__('Media Type')}}</label>
		<div class="mpwa-tiles">
			<label class="mpwa-tile"><input type="radio" name="media_type" id="customRadioInline1" value="image"><i class="icon-base ti tabler-photo"></i>{{__('Image')}}</label>
			<label class="mpwa-tile"><input type="radio" name="media_type" id="customRadioInline4" value="document" checked><i class="icon-base ti tabler-file-text"></i>{{__('Document')}}</label>
			<label class="mpwa-tile"><input type="radio" name="media_type" id="customRadioInline2" value="video"><i class="icon-base ti tabler-player-play"></i>{{__('Video')}}</label>
			<label class="mpwa-tile"><input type="radio" name="media_type" id="customRadioInline3" value="audio"><i class="icon-base ti tabler-microphone"></i>{{__('Voice Note')}}</label>
		</div>
	</div>
	<div class="mpwa-field">
		<label class="form-label">{{__('Media Url')}}</label>
		<div class="mpwa-picker media-area">
			<i class="icon-base ti tabler-cloud-upload"></i>
			<div class="input-group">
				<a id="image" data-input="thumbnail" data-preview="holder" class="btn btn-label-primary"><i class="icon-base ti tabler-folder me-1"></i>{{__('Choose')}}</a>
				<input id="thumbnail" class="form-control" type="text" name="url" placeholder="https://">
			</div>
		</div>
	</div>
	<div class="mpwa-field">
		<div class="mpwa-switch-row">
			<div>
				<strong class="d-block">{{__('View Once')}}</strong>
				<small class="text-body-secondary">{{__('Only works with images & videos')}}</small>
			</div>
			<div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
				<input class="form-check-input toggle-read" type="checkbox" name="viewonce" value="true" id="toggle-switch-once">
				<label class="form-check-label small" for="toggle-switch-once" id="toggle-label-once">{{__('No')}}</label>
			</div>
		</div>
	</div>
	@include('theme::ajax.blast._tokens', ['withName' => false])
	<div class="mpwa-field caption-area">
		<label for="caption" class="form-label">{{__('Caption')}}</label>
		<div class="mpwa-editor"><textarea name="caption" class="form-control" id="caption" rows="4" required></textarea></div>
	</div>
	<div class="mpwa-field mb-0">
		<label for="footer" class="form-label">{{__('Footer message *optional')}}</label>
		<input type="text" name="footer" class="form-control" id="footer" maxlength="60">
	</div>
@include('theme::ajax.test._submit')
</form>
</div>
<script>
	window.addEventListener('load', function () {
		var toggleSwitch = document.getElementById('toggle-switch-once');
		var toggleLabel = document.getElementById('toggle-label-once');
		toggleSwitch.addEventListener('change', function () {
			toggleLabel.textContent = this.checked ? "{{__('Yes')}}" : "{{__('No')}}";
		});
	});
</script>
