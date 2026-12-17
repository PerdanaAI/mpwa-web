<div class="mpwa-field">
	<label class="form-label">{{__('Sender')}}</label>
	<div class="d-flex align-items-center gap-3 p-3 border rounded">
		<span class="avatar"><span class="avatar-initial rounded-circle bg-label-success"><i class="icon-base ti tabler-brand-whatsapp icon-md"></i></span></span>
		<div class="flex-grow-1"><strong>+{{ session()->get('selectedDevice')['device_body'] ?? '' }}</strong><small class="d-block text-body-secondary">{{ __('Messages will be sent from this device') }}</small></div>
		<span class="badge bg-label-success">{{ __('Connected') }}</span>
	</div>
	<input name="sender" value="{{ session()->get('selectedDevice')['device_body'] ?? '' }}" type="hidden">
</div>
<div class="mpwa-field">
	<label class="form-label">{{__('Receiver Number')}} *</label>
	<div class="input-group input-group-merge">
		<span class="input-group-text"><i class="icon-base ti tabler-users"></i></span>
		<textarea placeholder="628xxx|628xxx|628xxx" class="form-control" name="number" cols="20" rows="2" required></textarea>
	</div>
	<small class="text-body-secondary">{{ __('Separate up to 10 numbers with |') }}</small>
</div>
