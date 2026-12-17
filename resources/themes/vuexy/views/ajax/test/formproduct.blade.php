<div class="tab-pane fade show" id="productmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
	<input type="hidden" name="type" value="product" />
	<div class="mpwa-field position-relative">
		<label class="form-label">{{ __('WhatsApp Product URL') }}</label>
		<div class="input-group input-group-merge">
			<span class="input-group-text"><i class="icon-base ti tabler-shopping-cart"></i></span>
			<input type="text" class="form-control" id="productUrl" placeholder="https://wa.me/p/1234567890123456/628xxxxxx" required>
		</div>
		<div id="loadingIcon" class="spinner-border text-primary position-absolute" style="right:15px;top:42px;display:none;width:1.2rem;height:1.2rem;" role="status"></div>
	</div>

	<div id="productPreview" class="mpwa-field" style="display: none;">
		<div class="mpwa-picker">
			<img id="productImage" src="" alt="" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
			<div class="min-w-0">
				<h6 id="productTitleView" class="mb-1"></h6>
				<small id="productCompany" class="text-body-secondary d-block"></small>
				<small id="productPrice" class="text-body-secondary d-block"></small>
				<small id="productDesc" class="text-body-secondary"></small>
			</div>
		</div>
		<input type="hidden" name="product_id" id="productId">
		<input type="hidden" name="phone" id="phoneNumber">
		<input type="hidden" name="product_title" id="productTitle">
		<input type="hidden" name="company_name" id="companyName">
		<input type="hidden" name="description" id="description">
		<input type="hidden" name="price" id="price">
		<input type="hidden" name="old_price" id="oldPrice">
		<input type="hidden" name="currency" id="currency">
		<input type="hidden" name="image" id="imageUrl">
	</div>

	@include('theme::ajax.blast._tokens', ['withName' => false])
	<div class="mpwa-field mb-0">
		<label class="form-label">{{ __('Message *optional') }}</label>
		<div class="mpwa-editor"><textarea name="message" class="form-control" id="message" rows="4"></textarea></div>
	</div>

@include('theme::ajax.test._submit')
</form>
</div>