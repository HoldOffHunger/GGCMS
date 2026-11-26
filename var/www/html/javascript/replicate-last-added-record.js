$(function () {
	$("#ReplicateLastAddedOptions").on("click", function (event) {
		event.preventDefault();
		const last = window.ReplicateLastAddedOptions;
		if (!last) return;

		const source = last.textbody?.[0]?.Source;
		const sourceField = document.querySelector(".textbody_Source");
		if (source != null && sourceField) sourceField.value = source;
		if (window.ggcmsFillAssociations) window.ggcmsFillAssociations(last.association);
	});
});
