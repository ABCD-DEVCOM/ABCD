/**
 * Search boxes of the loan form (inc_form_loan.php): copies by inventory
 * number or words of the title, users by code or beginning of the name.
 * Results come from item_search.php; a click (or Enter) copies the value
 * to the form. Replaces the pop-up index (capturaclaves.php) of the loan.
 *
 * 2026-12-21 rogercgui Created.
 */
(function () {
	"use strict";

	function debounce(fn, ms) {
		var t = null;
		return function () {
			var args = arguments, self = this;
			clearTimeout(t);
			t = setTimeout(function () { fn.apply(self, args); }, ms);
		};
	}

	/**
	 * box: {input, list, type, params(), render(item), choose(item), disabled(item), texts}
	 */
	function LoanSearch(box) {
		var current = [], active = -1, request = 0;

		function close() {
			box.list.innerHTML = "";
			box.list.hidden = true;
			current = [];
			active = -1;
		}

		function highlight(i) {
			var rows = box.list.querySelectorAll("li[data-i]");
			rows.forEach(function (li) { li.classList.remove("active"); });
			active = i;
			if (i >= 0 && rows[i]) {
				rows[i].classList.add("active");
				rows[i].scrollIntoView({ block: "nearest" });
			}
		}

		function choose(i) {
			var item = current[i];
			if (!item || (box.disabled && box.disabled(item))) return;
			box.choose(item);
			box.input.value = "";
			close();
		}

		function show(items) {
			current = items;
			box.list.innerHTML = "";
			if (items.length === 0) {
				var li = document.createElement("li");
				li.className = "empty";
				li.textContent = box.texts.none;
				box.list.appendChild(li);
			}
			items.forEach(function (item, i) {
				var li = document.createElement("li");
				li.setAttribute("data-i", i);
				li.setAttribute("role", "option");
				if (box.disabled && box.disabled(item)) li.className = "disabled";
				box.render(item, li);
				// mousedown: chosen before the input loses the focus
				li.addEventListener("mousedown", function (e) {
					e.preventDefault();
					choose(i);
				});
				box.list.appendChild(li);
			});
			box.list.hidden = false;
			highlight(items.length > 0 ? 0 : -1);
		}

		var search = debounce(function () {
			var q = box.input.value.trim();
			if (q === "") { close(); return; }
			var n = ++request;
			// While the server answers
			box.list.innerHTML = "";
			var wait = document.createElement("li");
			wait.className = "searching";
			wait.textContent = "\u2026";
			box.list.appendChild(wait);
			box.list.hidden = false;
			current = [];
			active = -1;
			var url = "item_search.php?type=" + box.type + "&q=" + encodeURIComponent(q) + (box.params ? box.params() : "");
			fetch(url, { credentials: "same-origin" })
				.then(function (r) { return r.json(); })
				.then(function (data) {
					if (n === request) show(data.items || []);
				})
				.catch(function () { if (n === request) close(); });
		}, 200);

		box.input.addEventListener("input", search);
		box.input.addEventListener("keydown", function (e) {
			if (e.key === "ArrowDown") {
				e.preventDefault();
				if (current.length) highlight(Math.min(active + 1, current.length - 1));
			} else if (e.key === "ArrowUp") {
				e.preventDefault();
				if (current.length) highlight(Math.max(active - 1, 0));
			} else if (e.key === "Enter") {
				// Enter never submits the loan form from the search box
				e.preventDefault();
				if (active >= 0) choose(active);
			} else if (e.key === "Escape") {
				box.input.value = "";
				close();
			}
		});
		box.input.addEventListener("blur", function () { setTimeout(close, 150); });
	}

	window.LoanSearchInit = function (texts) {
		var form = document.inventorysearch;
		if (!form) return;

		// Copies
		var itemInput = document.getElementById("item_search");
		if (itemInput) {
			LoanSearch({
				input: itemInput,
				list: document.getElementById("item_search_list"),
				type: "item",
				texts: texts,
				params: function () {
					var sel = form.db_inven;
					if (!sel || sel.selectedIndex <= 0) return "";
					return "&db=" + encodeURIComponent(sel.options[sel.selectedIndex].value.split("|")[0]);
				},
				disabled: function (item) { return item.on_loan; },
				render: function (item, li) {
					var b = document.createElement("strong");
					b.textContent = item.inventory;
					li.appendChild(b);
					li.appendChild(document.createTextNode(" " + item.title));
					if (item.on_loan) {
						var s = document.createElement("span");
						s.className = "badge";
						s.textContent = texts.loaned;
						li.appendChild(s);
					}
				},
				choose: function (item) {
					var field = document.getElementById("inventory_sel");
					if (field.tagName === "TEXTAREA") {
						var lines = field.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
						if (lines.indexOf(item.inventory) === -1) lines.push(item.inventory);
						field.value = lines.join("\n") + "\n";
					} else {
						field.value = item.inventory;
					}
				}
			});
		}

		// Users
		var userInput = document.getElementById("user_search");
		if (userInput) {
			LoanSearch({
				input: userInput,
				list: document.getElementById("user_search_list"),
				type: "user",
				texts: texts,
				render: function (item, li) {
					var b = document.createElement("strong");
					b.textContent = item.code;
					li.appendChild(b);
					li.appendChild(document.createTextNode(" " + item.name));
				},
				choose: function (item) {
					form.usuario.value = item.code;
					document.getElementById("user_search_box").hidden = true;
					if (typeof EnviarForma_status === "function") EnviarForma_status("U");
				}
			});
		}
	};

	window.LoanSearchToggleUser = function () {
		var box = document.getElementById("user_search_box");
		box.hidden = !box.hidden;
		if (!box.hidden) document.getElementById("user_search").focus();
	};
})();
