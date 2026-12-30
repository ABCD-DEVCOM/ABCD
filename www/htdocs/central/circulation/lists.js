/* Lists of the circulation (browse.php). 2026-12-30 rogercgui Created. */
(function () {
	var form = document.getElementById("cl-form");
	var open = null;

	function close(focus) {
		if (!open) return;
		var button = open;
		document.getElementById(button.dataset.pop).hidden = true;
		button.setAttribute("aria-expanded", "false");
		open = null;
		if (focus) button.focus();
	}

	function show(button) {
		var pop = document.getElementById(button.dataset.pop);
		close(false);
		pop.hidden = false;
		var r = button.getBoundingClientRect();
		// Inside the window, also in the last columns
		pop.style.left = Math.max(8, Math.min(r.left, document.documentElement.clientWidth - pop.offsetWidth - 8)) + "px";
		pop.style.top = (r.bottom + 4) + "px";
		pop.style.maxHeight = Math.max(180, window.innerHeight - r.bottom - 16) + "px";
		button.setAttribute("aria-expanded", "true");
		open = button;
		var field = pop.querySelector("input");
		if (field) field.focus({ preventScroll: true });
	}

	document.querySelectorAll(".cl-head").forEach(function (button) {
		button.addEventListener("click", function () {
			if (open === button) close(true); else show(button);
		});
	});
	document.addEventListener("click", function (e) {
		if (open && !e.target.closest(".cl-pop") && !e.target.closest(".cl-head")) close(false);
	});
	document.addEventListener("keydown", function (e) {
		if (e.key === "Escape") close(true);
		// Enter in a filter applies it; the first button of the form is another one
		if (e.key === "Enter" && e.target.closest(".cl-pop input")) {
			e.preventDefault();
			form.requestSubmit();
		}
	});
	window.addEventListener("scroll", function (e) {
		if (open && !(e.target.closest && e.target.closest(".cl-pop"))) close(false);
	}, true);

	// Short address: empty fields are not sent
	form.addEventListener("submit", function (e) {
		var sort = e.submitter && e.submitter.name === "sort";
		form.querySelectorAll("input,select").forEach(function (field) {
			if (field.value === "" && field.name !== "view" || sort && field.name === "sort" && field.type === "hidden") field.disabled = true;
		});
	});
	window.addEventListener("pageshow", function () {
		form.querySelectorAll("input,select").forEach(function (field) { field.disabled = false; });
	});

	window.clistShow = function (mfn) {
		var dialog = document.getElementById("cl-dialog");
		dialog.querySelector("iframe").src = "show_record.php?base=" + clistConfig.base + "&Mfn=" + mfn;
		dialog.showModal();
	};
	window.clistEdit = function (mfn) {
		var f = document.forms.clist_edit;
		f.Mfn.value = mfn;
		f.Opcion.value = mfn === "New" ? "nuevo" : "editar";
		f.submit();
	};
	window.clistDelete = function (mfn, button) {
		var text = clistConfig.sure + "\n\n" + button.dataset.who;
		if (clistConfig.loan) text += "\n\n" + clistConfig.loan;
		if (!confirm(text)) return;
		var f = document.forms.clist_delete;
		f.Mfn.value = mfn;
		f.submit();
	};
})();
