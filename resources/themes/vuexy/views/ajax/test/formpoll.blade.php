<div class="tab-pane fade show" id="pollmessage" role="tabpanel">
<form class="mpwa-test-form" action="{{ route('messagetest') }}" method="POST">
@csrf
@include('theme::ajax.test._recipient')
<input type="hidden" name="type" value="poll" />
<div class="mpwa-field">
	<label for="name" class="form-label">{{__('Name / Question')}}</label>
	<div class="mpwa-editor"><textarea type="text" name="name" class="form-control" id="name" rows="3" required></textarea></div>
</div>
<div class="mpwa-field">
	<div class="mpwa-switch-row">
		<div><strong class="d-block">{{__('Only one answer per number')}}</strong></div>
		<select class="form-select w-auto" id="countable" name="countable"><option selected value="1">{{__('Yes')}}</option><option value="0">{{__('No')}}</option></select>
	</div>
</div>
<div class="mpwa-builder-head"><div><h6 class="mb-0">{{__('Option')}}</h6><span class="mpwa-limit">{{ __('Maximal 5 option') }}</span></div>
	<div class="d-flex gap-2">
		<button type="button" id="reduceoption" class="btn btn-label-danger btn-sm"><i class="ti tabler-minus me-1"></i>{{__('Option')}}</button>
		<button type="button" id="addoption" class="btn btn-label-primary btn-sm"><i class="ti tabler-plus me-1"></i>{{__('Option')}}</button>
	</div>
</div>
<div class="poll-area"></div>

@include('theme::ajax.test._submit')
</form>
</div>

<script>
	window.addEventListener('load', function() {
	    $(document).ready(function() {
	      
	        var max_fields = 5;
	        var wrapper = $(".poll-area");
	        var add_button = $("#addoption");
	        var x = 0;
	        $(add_button).click(function(e) {
	            e.preventDefault();
	            if (x < max_fields) {
	                x++;
	
	                $(wrapper).append('<div class="form-group optioninput"><label for="option[' + x + ']" class="form-label">{{__("Option")}} ' + x + '</label><input type="text" name="option[' + x + ']" class="form-control" id="option[' + x + ']" required></div>'); //add input box
	            } else {
	                toastr['warning']('{{__("Maximal 5 option")}}');
	            }
	        });
	        $(document).on('click', '#reduceoption', function(e) {
	            e.preventDefault();
	           if(x > 0){
	
	            $('.optioninput').last().remove();
	            x--;
	           }
	        });
	       
	    });
	});
	
</script>