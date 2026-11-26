(function () {
	"use strict";

	const storageKey = "ggcms.lastAssociations." + location.hostname;
	const rowSelector = "[data-ggcms-association]";
	const chosenSelector = '[name="ChosenEntryid[]"]';

	function readLast() {
		try {
			const rows = JSON.parse(localStorage.getItem(storageKey));
			return Array.isArray(rows) ? rows.filter(row => row && /^[1-9]\d*$/.test(row.ChosenEntryid)) : [];
		} catch (error) {
			return [];
		}
	}

	function allRows() {
		return Array.from(document.querySelectorAll(rowSelector)).filter(row => row.querySelector(chosenSelector));
	}

	function fill(associations) {
		const add = document.getElementById("add-association-button");
		const list = document.getElementById("association-list");
		const rows = allRows();
		if (!add || !list || !rows.length || !Array.isArray(associations)) return;

		const empty = rows.filter(row => !row.dataset.associationEdited && Array.from(row.querySelectorAll("input, select"))
			.every(field => field.matches(chosenSelector) ? !field.value : field.value === field.defaultValue));
		for (const association of associations) {
			if (!association || !/^[1-9]\d*$/.test(association.ChosenEntryid)) continue;
			const id = String(association.ChosenEntryid);
			const template = document.querySelector('#hidden-association-input [name="ChosenEntryid-Hidden"]');
			if (template && template.tagName === "SELECT" && !Array.from(template.options).some(option => option.value === id)) continue;
			let row = empty.shift();
			if (!row) {
				const previous = list.lastElementChild;
				$(add).trigger($.Event("mousedown", {which: 1}));
				if (list.lastElementChild === previous) break;
				row = list.lastElementChild?.querySelector(rowSelector);
				if (!row) break;
			}
			row.querySelector(chosenSelector).value = id;
			row.querySelector(".association_Type").value = association.Type ?? "";
			row.querySelector(".association_SubType").value = association.SubType ?? "";
		}
	}

	window.ggcmsFillAssociations = fill;

	$(function () {
		const saved = document.getElementById("ggcms-saved-associations");
		if (saved) {
			try {
				localStorage.setItem(storageKey, JSON.stringify(JSON.parse(saved.textContent)));
			} catch (error) {
				// Blocked storage must never interfere with the save.
			}
		}

		const button = document.getElementById("reuse-last-association");
		if (!button) return;

		const last = readLast();
		const options = allRows()[0]?.querySelector(chosenSelector)?.options || [];
		const labels = new Map(Array.from(options, option => [option.value, option.textContent.trim()]));
		const names = new Map(last.map(row => [String(row.ChosenEntryid), row.Title]));
		const form = button.closest("form");

		if (form) {
			for (const eventName of ["input", "change"]) {
				form.addEventListener(eventName, event => {
					const row = event.target.closest(rowSelector);
					if (row) row.dataset.associationEdited = "true";
				});
			}
			form.addEventListener("formdata", event => {
				const titles = {};
				for (const row of allRows()) {
					const field = row.querySelector(chosenSelector);
					const title = field.selectedOptions?.[0]?.textContent.trim() || names.get(field.value);
					if (/^[1-9]\d*$/.test(field.value) && title) titles[field.value] = title;
				}
				event.formData.set("ggcms_association_titles", JSON.stringify(titles));
			});
		}

		if (last.length) {
			button.disabled = false;
			button.title = "Reuse: " + last.map(row => {
				const title = row.Title || labels.get(String(row.ChosenEntryid)) || "#" + row.ChosenEntryid;
				const role = [row.Type, row.SubType].filter(Boolean).join(": ");
				return role ? title + " (" + role + ")" : title;
			}).join(", ");
			button.addEventListener("click", () => fill(last));
		}
	});
}());
