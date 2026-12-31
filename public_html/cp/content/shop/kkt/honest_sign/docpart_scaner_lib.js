var result_km = '';

//Основной флаг включения перехвата
var catch_all_press = true;

//Настройки
//Игнорируем эти клавиши
const ignoreKeys = ['Enter','Shift', 'Control', 'Alt', 'CapsLock'];

//Замена тегов для добавления в результирующую строку
const replacements = {
	'<F8>': '<GS>',
	'<F12>': '<GS>'
};

//Карта спецклавиш
const specialMap = {
	'Enter': '<ENTER>',
	'Shift': '<SHIFT>',
	'Control': '<CONTROL>',
	'CapsLock': '<CAPSLOCK>',
	'Alt': '<ALT>',
	'Tab': '<TAB>',
	'Backspace': '<BACKSPACE>',
	'Escape': '<ESC>',
	'ArrowUp': '<ARROW_UP>',
	'ArrowDown': '<ARROW_DOWN>',
	'ArrowLeft': '<ARROW_LEFT>',
	'ArrowRight': '<ARROW_RIGHT>',
	'Delete': '<DEL>',
	'Insert': '<INS>',
	'Home': '<HOME>',
	'End': '<END>',
	'PageUp': '<PGUP>',
	'PageDown': '<PGDN>',
	'Pause': '<PAUSE>',
	'ContextMenu': '<MENU>',
	' ' : '<SPACE>'
};
//Добавляем клавиши F1-F12 в карту
for (var i = 1; i <= 12; i++ ) 
{
	specialMap['F' + i] = `<F${i}>`;
}

//Функции
function keyToToken(e)
{
	const k = e.key;
	if (specialMap.hasOwnProperty(k)) return specialMap[k];
	if (k === 'Unidentified') return '<UNIDENTIFIED>';
	if (k.length === 1) return k;
	return `<${k}>`;
}

function applyReplacements(text)
{
	var res = text;
	for (const [from, to] of Object.entries(replacements))
	{
		res = res.split(from).join(to);
	}
	return res;
}

function onKeyDown(e)
{
	//Если режим отключен — не вмешиваемся
	if (!catch_all_press) return;
	if (e.repeat) return;
	if (ignoreKeys.includes(e.key)) return;

	const token = keyToToken(e);
	e.preventDefault();//Чтобы не вставлялись реальные символы

	result_km += token;
	result_km = applyReplacements(result_km);
}