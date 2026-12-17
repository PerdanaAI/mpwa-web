<div class="tab-pane fade show" id="buttonmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
	<input type="hidden" name="type" value="button" />
@include('theme::ajax.test._recipient')
	@include('theme::ajax.blast._tokens', ['withName' => false])
	<div class="mpwa-field">
		<label for="messageb" class="form-label"><span>{{ __('Message') }}</span><small class="text-body-secondary fw-normal"><span data-mpwa-counter>0</span> / 1024</small></label>
		<div class="mpwa-editor">
			<textarea name="message" class="form-control" id="messageb" rows="5" maxlength="1024" required></textarea>
		</div>
	</div>
	<div class="row g-3">
		<div class="col-md-6 mpwa-field">
			<label for="footer" class="form-label">{{ __('Footer message *optional') }}</label>
			<input type="text" name="footer" class="form-control" id="footer" maxlength="60">
		</div>
		<div class="col-md-6 mpwa-field">
			<label class="form-label">{{ __('Image') }} <span class="badge bg-label-secondary">{{ __('Optional') }}</span></label>
			<div class="input-group">
				<a id="image-button" data-input="thumbnail-button" data-preview="holder" class="btn btn-label-primary"><i class="icon-base ti tabler-photo me-1"></i>{{ __('Choose') }}</a>
				<input id="thumbnail-button" class="form-control" type="text" name="image" placeholder="https://">
			</div>
		</div>
	</div>
	<div class="mpwa-builder-head">
		<div><h6 class="mb-0">{{ __('Buttons') }}</h6><span class="mpwa-limit">{{ __('Up to 4 buttons. Quick replies work best on their own.') }}</span></div>
		<button type="button" id="add-button" class="btn btn-label-primary btn-sm"><i class="icon-base ti tabler-plus me-1"></i>{{ __('Add Button') }}</button>
	</div>
	<div id="buttons-area"></div>
@include('theme::ajax.test._submit')
</form>
</div>
<script>
	(function () {
		var buttonIndex = 0;
		var maxButtons = 4;

		window.mpwaButtonMarkup = function (index) {
			return '<div class="mpwa-item button-block" id="button' + index + '">' +
				'<div class="mpwa-item-head"><span class="mpwa-item-title"><span class="mpwa-index">' + (document.querySelectorAll('#buttons-area .button-block').length + 1) + '</span>{{ __("Button") }}</span>' +
				'<a class="remove-button mpwa-remove" data-id="' + index + '" role="button" aria-label="{{ __("Delete") }}"><i class="icon-base ti tabler-trash"></i></a></div>' +
				'<div class="mpwa-item-grid">' +
				'<select name="button[' + index + '][type]" class="form-select button-type" data-id="' + index + '" required>' +
				'<option value="reply">{{ __("Reply") }}</option><option value="url">{{ __("URL") }}</option><option value="call">{{ __("Call") }}</option><option value="copy">{{ __("Copy") }}</option></select>' +
				'<input type="text" name="button[' + index + '][displayText]" class="form-control" placeholder="{{ __("Display Text") }}" maxlength="25" required>' +
				'<div class="extra-field" id="extra' + index + '"></div></div></div>';
		};

		function renumber() {
			document.querySelectorAll('#buttons-area .button-block .mpwa-index').forEach(function (badge, position) { badge.textContent = position + 1; });
		}

		document.getElementById('add-button').addEventListener('click', function () {
			if (document.querySelectorAll('#buttons-area .button-block').length >= maxButtons) {
				notyf.error("{{ __('Maximal 4 button') }}");
				return;
			}
			var area = document.getElementById('buttons-area');
			while (document.getElementById('button' + buttonIndex)) buttonIndex++;
			area.insertAdjacentHTML('beforeend', window.mpwaButtonMarkup(buttonIndex));
			buttonIndex++;
		});

		document.addEventListener('click', function (event) {
			var remove = event.target.closest('.remove-button');
			if (!remove) return;
			var element = document.getElementById('button' + remove.dataset.id);
			if (element) { element.remove(); renumber(); }
		});

		document.addEventListener('change', function (event) {
			if (!event.target.classList.contains('button-type')) return;
			var id = event.target.dataset.id;
			var target = document.getElementById('extra' + id);
			if (!target) return;
			var fields = {
				url: '<input type="url" name="button[' + id + '][url]" class="form-control" placeholder="https://" required>',
				call: '<input type="tel" name="button[' + id + '][phoneNumber]" class="form-control" placeholder="+201111347197" required>',
				copy: '<input type="text" name="button[' + id + '][copyCode]" class="form-control" placeholder="{{ __("Copy Text") }}" required>'
			};
			target.innerHTML = fields[event.target.value] || '';
		});
	})();
</script>
