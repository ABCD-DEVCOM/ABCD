/* Columns of the circulation lists (adm_lists.php). 2026-12-31 rogercgui Created. */
(function () {
	var form = document.getElementById("cc-form");
	var body = document.getElementById("cc-rows");
	var next = body.rows.length;

	// The format is only written by hand when it is not a field of the list
	function showFormat(row) {
		var field = row.querySelector(".cc-field");
		if (field) row.querySelector(".cc-format").hidden = field.value !== "";
	}

	document.getElementById("cc-add").addEventListener("click", function () {
		var html = document.getElementById("cc-new").innerHTML.replace(/col\[NEW\]/g, "col[" + next++ + "]");
		body.insertAdjacentHTML("beforeend", html);
		showFormat(body.lastElementChild);
		body.lastElementChild.querySelector(".cc-field").focus();
	});

	body.addEventListener("click", function (e) {
		var button = e.target.closest("button");
		if (!button) return;
		var row = button.closest("tr");
		if (button.dataset.remove) {
			row.remove();
		} else if (button.dataset.move === "-1" && row.previousElementSibling) {
			body.insertBefore(row, row.previousElementSibling);
			button.focus();
		} else if (button.dataset.move === "1" && row.nextElementSibling) {
			body.insertBefore(row.nextElementSibling, row);
			button.focus();
		}
	});

	body.addEventListener("change", function (e) {
		if (!e.target.classList.contains("cc-field")) return;
		var row = e.target.closest("tr");
		var option = e.target.selectedOptions[0];
		var label = row.querySelector("input[name$='[label]']");
		if (option.value) {
			row.querySelector(".cc-format").value = option.value;
			row.querySelector(".cc-kind").value = option.dataset.kind;
			if (label.value === "" || label.value === row.dataset.label) label.value = row.dataset.label = option.dataset.name;
		}
		showFormat(row);
	});

	form.addEventListener("submit", function (e) {
		var sure = e.submitter && e.submitter.dataset.sure;
		if (sure && !confirm(sure)) e.preventDefault();
	});

	Array.prototype.forEach.call(body.rows, showFormat);
	window.clistSave = function () { form.requestSubmit(); };
})();
