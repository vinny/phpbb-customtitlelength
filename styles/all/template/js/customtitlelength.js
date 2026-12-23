(function() {
	'use strict';

	const MAX_STORE_LENGTH = 255;

	const storedLength = function(chars) {
		return chars.reduce(function(total, char) {
			const code = char.codePointAt(0);
			if (char === '&') {
				return total + 5;
			}
			if (char === '"') {
				return total + 6;
			}
			if (char === '<' || char === '>') {
				return total + 4;
			}
			return total + (code > 0xFFFF ? String(code).length + 3 : 1);
		}, 0);
	};

	document.addEventListener('DOMContentLoaded', function() {
		const markers = document.querySelectorAll('[data-customtitlelength-max]');

		markers.forEach(function(marker) {
			const max = parseInt(marker.getAttribute('data-customtitlelength-max'), 10);
			if (Number.isNaN(max) || max <= 0) {
				return;
			}

			const form = marker.closest('form');
			const subjectInput = form
				? form.querySelector('input[name="subject"]')
				: document.getElementById('subject');

			if (!subjectInput || subjectInput.dataset.customtitlelengthBound === '1') {
				return;
			}
			subjectInput.dataset.customtitlelengthBound = '1';

			subjectInput.setAttribute('maxlength', String(max * 2));

			let counter = null;
			if (marker.getAttribute('data-customtitlelength-counter') === '1') {
				counter = document.createElement('span');
				counter.className = 'customtitlelength-counter';
				counter.setAttribute('aria-atomic', 'true');
				counter.setAttribute('aria-live', 'off');
				subjectInput.insertAdjacentElement('afterend', counter);
			}

			const syncInput = function(event) {
				if (event && event.isComposing) {
					return;
				}

				// While typing, drop what was just entered before the caret; on page load, drop the end
				const caret = event ? subjectInput.selectionStart : 0;
				const head = Array.from(subjectInput.value.slice(0, caret));
				const tail = Array.from(subjectInput.value.slice(caret));
				let chars = head.concat(tail);
				const before = chars.length;

				while (chars.length && (chars.length > max || storedLength(chars) > MAX_STORE_LENGTH)) {
					(head.length ? head : tail).pop();
					chars = head.concat(tail);
				}

				if (chars.length !== before) {
					subjectInput.value = chars.join('');
					if (event) {
						const position = head.join('').length;
						subjectInput.setSelectionRange(position, position);
					}
				}

				if (counter) {
					const length = chars.length;
					const atLimit = length >= max || storedLength(chars) >= MAX_STORE_LENGTH;

					counter.textContent = length + ' / ' + max;
					counter.classList.toggle('customtitlelength-counter--limit', atLimit);
					counter.setAttribute('aria-live', atLimit ? 'polite' : 'off');
				}
			};

			subjectInput.addEventListener('input', syncInput);
			subjectInput.addEventListener('compositionend', syncInput);
			syncInput();
		});
	});
})();
