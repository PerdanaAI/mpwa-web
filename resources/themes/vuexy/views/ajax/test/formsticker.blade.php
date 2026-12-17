<div class="tab-pane fade show" id="stickermessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
<input type="hidden" name="type" value="sticker" />
<div class="mpwa-field mb-0">
	<label class="form-label">{{__('Image Url')}}</label>
	<div class="mpwa-picker media-area">
		<i class="icon-base ti tabler-sticker"></i>
		<div class="input-group">
			<a id="image-sticker" data-input="thumbnail-sticker" data-preview="holder" class="btn btn-label-primary"><i class="icon-base ti tabler-folder me-1"></i>{{__('Choose')}}</a>
			<input id="thumbnail-sticker" class="form-control" type="text" name="url" placeholder="https://">
		</div>
	</div>
	<small class="text-body-secondary d-block mt-2">{{ __('PNG, JPG or WebP. It is converted to a 512×512 sticker automatically.') }}</small>
</div>

@include('theme::ajax.test._submit')
</form>
</div>
