<div class="tab-pane fade show active" id="textmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
	@include('theme::ajax.blast._tokens', ['withName' => false])
	<div class="mpwa-field">
		<label class="form-label" for="inputText">
			<span>{{__('Text Message')}}</span>
			<small class="text-body-secondary fw-normal"><span data-mpwa-counter>0</span> / 4096</small>
		</label>
		<div class="mpwa-editor">
			<div class="mpwa-bar" role="toolbar" aria-label="{{ __('Text formatting') }}">
				<button type="button" class="mpwa-tool" data-mpwa-wrap="*" title="{{ __('Bold') }} *text*"><i class="icon-base ti tabler-bold"></i></button>
				<button type="button" class="mpwa-tool" data-mpwa-wrap="_" title="{{ __('Italic') }} _text_"><i class="icon-base ti tabler-italic"></i></button>
				<button type="button" class="mpwa-tool" data-mpwa-wrap="~" title="{{ __('Strikethrough') }} ~text~"><i class="icon-base ti tabler-strikethrough"></i></button>
				<button type="button" class="mpwa-tool" data-mpwa-wrap="```" title="{{ __('Monospace') }}"><span class="font-monospace fw-bold">M</span></button>
				<span class="mpwa-bar-sep"></span>
				<button type="button" class="mpwa-tool" data-mpwa-prefix="bullet" title="{{ __('Bulleted list') }}"><i class="icon-base ti tabler-list"></i></button>
				<button type="button" class="mpwa-tool" data-mpwa-prefix="number" title="{{ __('Numbered list') }}"><span class="fw-bold">1.</span></button>
				<button type="button" class="mpwa-tool" data-mpwa-prefix="quote" title="{{ __('Quote') }}"><span class="fw-bold fs-5">&ldquo;</span></button>
				<span class="mpwa-bar-sep"></span>
				<div class="dropdown">
					<button type="button" class="mpwa-tool has-label" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span style="font-size:1.1rem">𝒯</span>{{ __('Fonts') }}</button>
					<div class="dropdown-menu p-0" style="min-width:19rem">
						<div class="mpwa-fonts">
							<button type="button" class="mpwa-tool" data-ra-title="Bold" title="Bold" data-option="bold">𝐁</button>
							<button type="button" class="mpwa-tool" data-ra-title="Italic" title="Italic" data-option="italic">𝐼</button>
							<button type="button" class="mpwa-tool" data-ra-title="Underline" title="Underline" data-option="underline">U̲</button>
							<button type="button" class="mpwa-tool" data-ra-title="Strikethrough" title="Strikethrough" data-option="strikeThrough">S̶</button>
							<button type="button" class="mpwa-tool" data-ra-title="Sans Serif" title="Sans Serif" data-option="sansserif">𝖳</button>
							<button type="button" class="mpwa-tool" data-ra-title="Cursive" title="Cursive" data-option="cursive">𝒯</button>
							<button type="button" class="mpwa-tool" data-ra-title="Doublestruck" title="Doublestruck" data-option="doublestruck">𝕋</button>
							<button type="button" class="mpwa-tool" data-ra-title="Doublestruck 2" title="Doublestruck 2" data-option="doublestruckAlt">⍑</button>
							<button type="button" class="mpwa-tool" data-ra-title="Gothic" title="Gothic" data-option="gothic">𝔗</button>
							<button type="button" class="mpwa-tool" data-ra-title="Circled" title="Circled" data-option="circled">Ⓣ</button>
							<button type="button" class="mpwa-tool" data-ra-title="Circled Negative" title="Circled Negative" data-option="circledDark">🅣</button>
							<button type="button" class="mpwa-tool" data-ra-title="Squared" title="Squared" data-option="squared">🅃</button>
							<button type="button" class="mpwa-tool" data-ra-title="Squared Negative" title="Squared Negative" data-option="squaredDark">🆃</button>
						</div>
					</div>
				</div>
				<button type="button" class="mpwa-tool" id="emoji-btn" title="{{ __('Emoji') }}"><i class="icon-base ti tabler-mood-smile"></i></button>
			</div>
			<textarea id="inputText" name="message" class="form-control" rows="8" maxlength="4096" placeholder="{{ __('Type your message ...') }}" required></textarea>
			<div class="mpwa-editor-foot"><span><i class="ti tabler-brand-whatsapp me-1"></i>*{{ __('Bold') }}* _{{ __('Italic') }}_ ~{{ __('Strikethrough') }}~</span></div>
		</div>
	</div>
	<div class="mpwa-field mb-0">
		<label for="footer" class="form-label">{{__('Footer message *optional')}}</label>
		<input type="text" name="footer" class="form-control" id="footer" maxlength="60">
	</div>
	<input type="hidden" name="type" value="text" />

@include('theme::ajax.test._submit')
</form>
</div>
<script src="{{ asset('js/text-editor.js') }}?v={{ @filemtime(public_path('themes/vuexy/js/text-editor.js')) }}"></script>
