(() => {
	"use strict";

	function shuffled(items) {
		const result = items.slice();
		for (let i = result.length - 1; i > 0; i--) {
			const j = Math.floor(Math.random() * (i + 1));
			[result[i], result[j]] = [result[j], result[i]];
		}
		return result;
	}

	function lessonPairs() {
		return Array.from(document.querySelectorAll("#words .word-card"), (card) => {
			const word = card.querySelector(".word-card-word");
			const meaning = card.querySelector(".word-card-gloss");
			return {
				word: word?.textContent.trim(),
				meaning: meaning?.textContent.trim(),
				language: word?.lang
			};
		}).filter(pair => pair.word && pair.meaning);
	}

	function unambiguousPairs(pairs) {
		const words = new Set();
		const meanings = new Set();
		return shuffled(pairs).filter(pair => {
			const word = pair.word.normalize();
			const meaning = pair.meaning.normalize();
			if (words.has(word) || meanings.has(meaning)) return false;
			words.add(word);
			meanings.add(meaning);
			return true;
		});
	}

	function mount() {
		const game = document.getElementById("lesson-match");
		if (!game) return;

		const source = lessonPairs();
		if (!source.length) return;

		const start = game.querySelector(".match-start");
		const board = game.querySelector(".match-board");
		const status = game.querySelector(".match-status");
		const columns = Array.from(game.querySelectorAll(".match-options"));
		let selected, started, matched, attempts, total;

		function select(button, column, keyboard) {
			const previous = selected[column];
			if (previous) previous.setAttribute("aria-pressed", "false");
			selected[column] = previous === button ? null : button;
			if (previous === button) return;
			button.setAttribute("aria-pressed", "true");

			const opposite = columns[1 - column];
			if (!selected[1 - column]) {
				if (keyboard) opposite.querySelector("button:not(:disabled)")?.focus();
				return;
			}

			attempts++;
			const correct = selected[0].value === selected[1].value;
			for (const choice of selected) {
				choice.setAttribute("aria-pressed", "false");
				choice.disabled = correct;
				choice.classList.toggle("match-correct", correct);
				choice.classList.remove("match-wrong");
				if (!correct) {
					// Restart the feedback if the same pair is tried again immediately.
					void choice.offsetWidth;
					choice.classList.add("match-wrong");
				}
			}
			selected = [null, null];
			if (!correct) {
				status.textContent = `No match. Try again. ${matched} of ${total} matched.`;
				return;
			}

			matched++;
			if (matched === total) {
				const seconds = Math.round((performance.now() - started) / 1000);
				status.textContent = `Matched all ${total} in ${seconds} seconds. Attempts: ${attempts}.`;
				window.LearningStreak?.practised();	// J-634: a finished game counts today
				start.textContent = "Play again";
				start.focus();
			} else {
				status.textContent = `Correct. ${matched} of ${total} matched.`;
				columns[0].querySelector("button:not(:disabled)")?.focus();
			}
		}

		start.addEventListener("click", () => {
			const pairs = unambiguousPairs(source);
			total = pairs.length;
			started = performance.now();
			matched = attempts = 0;
			selected = [null, null];
			for (const [column, options] of columns.entries()) {
				const buttons = pairs.map((pair, index) => {
					const button = document.createElement("button");
					button.type = "button";
					button.className = "match-choice";
					button.value = String(index);
					button.textContent = column ? pair.meaning : pair.word;
					button.lang = column ? "en" : pair.language || "";
					button.dir = "auto";
					button.setAttribute("aria-pressed", "false");
					button.addEventListener("click", event => select(button, column, event.detail === 0));
					return button;
				});
				options.replaceChildren(...shuffled(buttons));
			}
			board.hidden = false;
			start.textContent = "Restart matching";
			status.textContent = `0 of ${total} matched.`;
			columns[0].querySelector("button").focus();
		});
		game.hidden = false;
	}

	if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", mount);
	else mount();
})();
