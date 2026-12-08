// .price-note — the long part of a pricing note is hidden behind an info icon
// and revealed with a tippy.js tooltip (hover, click or keyboard focus).

export function initPriceNotes() {
	const notes = document.querySelectorAll(".price-note");

	if (!notes.length || !window.tippy) {
		return;
	}

	notes.forEach((note) => {
		const trigger = note.querySelector(".price-note__more");
		const source = note.querySelector(".price-note__tip");

		if (!trigger || !source) {
			return;
		}

		window.tippy(trigger, {
			content: source.innerHTML,
			allowHTML: true,
			theme: "price-note",
			placement: "top",
			maxWidth: 340,
			offset: [0, 8],
			trigger: "mouseenter focus click",
			interactive: true,
			hideOnClick: true,
			appendTo: () => document.body,
		});
	});
}
