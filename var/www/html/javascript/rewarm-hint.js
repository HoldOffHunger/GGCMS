	// modify.php: when a change also shows on the entries beside this one, say which Rewarm choice covers them.

$(document).ready(function() {
	var fields = $('input[name="Title"], input[name="ListTitle"], input[name="ListTitleSortKey"], input[name="Code"], input[name="Publish"]');

	function state(field) {
		return field.type === 'checkbox' ? String(field.checked) : field.value;
	}

	fields.each(function() {
		$(this).data('rewarm-start', state(this));
	});

	function hint() {
		var changed = fields.filter(function() {
			return state(this) !== $(this).data('rewarm-start');
		}).length > 0;

		var narrow = $.inArray($('#Rewarm').val(), ['parents', 'entry', 'nothing']) !== -1;

		$('#rewarm-hint').toggle(changed && narrow);
	}

	fields.on('input change', hint);
	$('#Rewarm').on('change', hint);
});
