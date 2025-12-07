(function ($) {

	const iframe = document.getElementById('wbff-preview-frame');

	function loadPreview() {
		$.ajax({
			url: WBFF_PREVIEW.ajax,
			type: 'POST',
			data: {
				action: 'wbff_admin_preview',
				nonce: WBFF_PREVIEW.nonce
			},
			success(res) {
				const doc = iframe.contentDocument || iframe.contentWindow.document;
				doc.open();
				doc.write(res);
				doc.close();
			}
		});
	}

	// Curcor fires change events on input
	document.addEventListener('input', () => {
		loadPreview();
	});

	// initial load
	window.addEventListener('load', loadPreview);

})(jQuery);

