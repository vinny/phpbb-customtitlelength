<?php
/**
 *
 * Custom Topic Title Length. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026 Vinny <https://github.com/vinny>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

// DEVELOPERS PLEASE NOTE
//
// All language files should use UTF-8 as their encoding and the files must not contain a BOM.
//
// Placeholders can now contain order information, e.g. instead of
// 'Page %s of %s' you can (and should) write 'Page %1$s of %2$s', this allows
// translators to re-order the output of data while ensuring it remains correct
//
// You do not need this where single placeholders are used, e.g. 'Message %d' is fine
// equally where a string contains only two placeholders which are used to wrap text
// in a url you again do not need to specify an order e.g., 'Click %sHERE%s' is fine
//
// Some characters you may want to copy&paste:
// ’ » “ ” …
//

$lang = array_merge($lang, [
	'MAX_TOPIC_TITLE_CHARS'					=> 'Máximo de caracteres por título de tópico',
	'MAX_TOPIC_TITLE_CHARS_EXPLAIN'			=> 'O número de caracteres permitidos no título de um tópico (de 1 a 250; o padrão é 120). As respostas permitem 4 caracteres extras para o prefixo “Re: ”. Títulos existentes maiores que um limite reduzido serão encurtados na próxima vez que a primeira mensagem for editada.',
	'CUSTOMTITLELENGTH_SHOW_COUNTER'		=> 'Exibir contador de caracteres do título',
	'CUSTOMTITLELENGTH_SHOW_COUNTER_EXPLAIN'=> 'Exibe um contador de caracteres em tempo real ao lado do campo de assunto durante a digitação.',
]);
