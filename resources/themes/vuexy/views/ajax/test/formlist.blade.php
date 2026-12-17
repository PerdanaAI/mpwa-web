<div class="tab-pane fade show" id="listmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
	<input type="hidden" name="type" value="list" />
	@include('theme::ajax.blast._tokens', ['withName' => false])
	<div class="mpwa-field">
		<label for="messagel" class="form-label"><span>{{ __('Message') }}</span><small class="text-body-secondary fw-normal"><span data-mpwa-counter>0</span> / 1024</small></label>
		<div class="mpwa-editor">
			<textarea name="message" class="form-control" id="messagel" rows="5" maxlength="1024" required></textarea>
		</div>
	</div>
	<div class="row g-3">
		<div class="col-md-6 mpwa-field">
			<label for="namelist" class="form-label">{{ __('Name List') }}</label>
			<input type="text" name="name" class="form-control" id="namelist" maxlength="60" required>
		</div>
		<div class="col-md-6 mpwa-field">
			<label for="buttonlist" class="form-label">{{ __('Button') }}</label>
			<input type="text" name="buttontext" class="form-control" id="buttonlist" maxlength="20" required>
		</div>
		<div class="col-md-6 mpwa-field">
			<label for="footer" class="form-label">{{ __('Footer') }}</label>
			<input type="text" name="footer" class="form-control" id="footer" maxlength="60">
		</div>
		<div class="col-md-6 mpwa-field">
			<label class="form-label">{{ __('Image') }} <span class="badge bg-label-secondary">{{ __('Optional') }}</span></label>
			<div class="input-group">
				<a id="image-list" data-input="thumbnail-list" data-preview="holder" class="btn btn-label-primary"><i class="icon-base ti tabler-photo me-1"></i>{{ __('Choose') }}</a>
				<input id="thumbnail-list" class="form-control" type="text" name="image" placeholder="https://">
			</div>
		</div>
	</div>
	<div class="mpwa-builder-head">
		<div><h6 class="mb-0">{{ __('Sections') }}</h6><span class="mpwa-limit">{{ __('Group your options into sections with rows.') }}</span></div>
		<button type="button" id="add-section" class="btn btn-label-primary btn-sm"><i class="icon-base ti tabler-plus me-1"></i>{{ __('Add Section') }}</button>
	</div>
	<div id="sections-area"></div>
@include('theme::ajax.test._submit')
</form>
</div>
<script>
	(function () {
		var sectionIndex = 0;

		window.mpwaSectionMarkup = function (index) {
			return '<div class="mpwa-item section" id="section' + index + '">' +
				'<div class="mpwa-item-head"><span class="mpwa-item-title"><span class="mpwa-index">' + (document.querySelectorAll('#sections-area .section').length + 1) + '</span>{{ __("Section") }}</span>' +
				'<a class="remove-section mpwa-remove" data-section="' + index + '" role="button" aria-label="{{ __("Delete") }}"><i class="icon-base ti tabler-trash"></i></a></div>' +
				'<input type="text" name="sections[' + index + '][title]" class="form-control" id="titlelist' + index + '" placeholder="{{ __("Title List") }}" maxlength="24" required>' +
				'<div class="rows-wrapper" id="rows-wrapper' + index + '" data-next="0"></div>' +
				'<div><button type="button" class="btn btn-label-secondary btn-sm add-row" data-section="' + index + '"><i class="icon-base ti tabler-plus me-1"></i>{{ __("Add Row") }}</button></div></div>';
		};

		window.mpwaRowMarkup = function (section, row) {
			return '<div class="row-input mpwa-row-line" id="row' + section + '-' + row + '">' +
				'<input type="text" name="sections[' + section + '][rows][' + row + '][title]" class="form-control" placeholder="{{ __("Row Title") }}" maxlength="24" required>' +
				'<input type="text" name="sections[' + section + '][rows][' + row + '][description]" class="form-control" placeholder="{{ __("Row Description") }}" maxlength="72">' +
				'<a class="remove-row mpwa-remove" data-section="' + section + '" data-row="' + row + '" role="button" aria-label="{{ __("Delete") }}"><i class="icon-base ti tabler-x"></i></a></div>';
		};

		document.getElementById('add-section').addEventListener('click', function () {
			while (document.getElementById('section' + sectionIndex)) sectionIndex++;
			document.getElementById('sections-area').insertAdjacentHTML('beforeend', window.mpwaSectionMarkup(sectionIndex));
			sectionIndex++;
		});

		document.addEventListener('click', function (event) {
			var removeSection = event.target.closest('.remove-section');
			if (removeSection) {
				var section = document.getElementById('section' + removeSection.dataset.section);
				if (section) section.remove();
				document.querySelectorAll('#sections-area .section .mpwa-index').forEach(function (badge, position) { badge.textContent = position + 1; });
				return;
			}
			var addRow = event.target.closest('.add-row');
			if (addRow) {
				var wrapper = document.getElementById('rows-wrapper' + addRow.dataset.section);
				var next = Number(wrapper.dataset.next || wrapper.children.length);
				wrapper.insertAdjacentHTML('beforeend', window.mpwaRowMarkup(addRow.dataset.section, next));
				wrapper.dataset.next = next + 1;
				return;
			}
			var removeRow = event.target.closest('.remove-row');
			if (removeRow) {
				var row = document.getElementById('row' + removeRow.dataset.section + '-' + removeRow.dataset.row);
				if (row) row.remove();
			}
		});
	})();
</script>
