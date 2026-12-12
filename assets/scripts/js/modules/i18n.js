/*
	Тексты скриптов на языке страницы.

	Словари лежат в assets/dictionaries/scripts/<модуль>/<язык>.php, на страницу
	их выводит assets/scripts/php/main/script-dictionaries.php в window.MOVEAT_I18N.

	t("cart", "added")                     → «Товар добавлен в корзину»
	t("cart", "something", 5)              → %s / %d в строке заменяются по порядку
	tPlural("cart", "items_count", 5)      → ключи items_count_one / _few / _many
*/

const getDictionary = (section) => {
	const all = (typeof window !== "undefined" && window.MOVEAT_I18N) || {};
	return all[section] || {};
};

// Подставляет аргументы на места %s / %d — как sprintf в PHP-словарях.
const format = (text, args) => {
	let index = 0;
	return text.replace(/%[sd]/g, (match) =>
		index < args.length ? String(args[index++]) : match,
	);
};

/*
	Строка словаря. Ключа нет — возвращаем сам ключ: так пропущенный перевод
	видно сразу, а не пустое место на странице.
*/
export const t = (section, key, ...args) => {
	const text = getDictionary(section)[key];
	if (typeof text !== "string") return key;
	return args.length ? format(text, args) : text;
};

/*
	Форма слова по числу — правило общее для русского и украинского
	(то же, что moveat_dictionary_plural в PHP): 1, 21 — one; 2–4, 22–24 — few;
	остальное, включая 11–14, — many.
*/
export const tPlural = (section, key, count) => {
	const n = Math.abs(Number(count) || 0);
	const mod10 = n % 10;
	const mod100 = n % 100;

	let form = "many";
	if (mod10 === 1 && mod100 !== 11) {
		form = "one";
	} else if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
		form = "few";
	}

	return t(section, `${key}_${form}`, count);
};
