<div class="mpwa-tokens">
	<span class="mpwa-tokens-label"><i class="icon-base ti tabler-code-variable-plus me-1"></i>{{ __('Variables') }}</span>
	@if ($withName ?? true)
	<button type="button" class="mpwa-chip" data-mpwa-token="{name}">{name}</button>
	@endif
	<button type="button" class="mpwa-chip" data-mpwa-token="{number}">{number}</button>
	<button type="button" class="mpwa-chip" data-mpwa-token="{random_text}">{random_text}</button>
	<button type="button" class="mpwa-chip" data-mpwa-token="{random_num}">{random_num}</button>
	<button type="button" class="mpwa-chip is-accent" data-mpwa-spin data-a="Hi" data-b="Hello"><i class="icon-base ti tabler-refresh me-1"></i>{{ __('Wrap {A|B}') }}</button>
	<details class="mpwa-help">
		<summary>{{ __('Spintax examples') }}</summary>
		<div class="mt-1">{{ __('Example') }}: <code>{Hi|Hello} {{ __('Mr.') }} {name}, {{ __('your number is') }} {number}</code></div>
		<div>{{ __('Samples') }}: <code>{{ __('Tag') }}: {random_text}</code> · <code>{{ __('ID') }}: {random_num}</code></div>
		<div>{{ __('{random_text} is 4 random letters, e.g.') }} kdmw {{ __('and {random_num} is 4 random digits, e.g.') }} 9392</div>
	</details>
</div>
