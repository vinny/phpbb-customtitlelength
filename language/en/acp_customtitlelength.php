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
	'MAX_TOPIC_TITLE_CHARS'					=> 'Maximum characters per topic title',
	'MAX_TOPIC_TITLE_CHARS_EXPLAIN'			=> 'The number of characters allowed in a topic title (from 1 to 250; default is 120). Replies allow 4 extra characters for the “Re: ” prefix. Existing titles longer than a lowered limit are shortened the next time their first post is edited.',
	'CUSTOMTITLELENGTH_SHOW_COUNTER'		=> 'Show topic title character counter',
	'CUSTOMTITLELENGTH_SHOW_COUNTER_EXPLAIN'=> 'Display a live character counter next to the subject field while typing.',
]);
