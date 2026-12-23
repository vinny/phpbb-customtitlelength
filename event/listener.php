<?php
/**
 *
 * Custom Topic Title Length. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026 Vinny <https://github.com/vinny>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace vinny\customtitlelength\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	public const DEFAULT_MAX_CHARS = 120;
	public const MIN_CHARS = 1;
	public const MAX_CHARS = 250;
	public const MAX_STORE_LENGTH = 255;
	public const REPLY_PREFIX_LENGTH = 4;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string|null */
	protected $custom_subject;

	/** @var string|null */
	protected $custom_topic_title;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config		Config object
	 * @param \phpbb\language\language	$language	Language object
	 * @param \phpbb\template\template	$template	Template object
	 */
	public function __construct(
		\phpbb\config\config $config,
		\phpbb\language\language $language,
		\phpbb\template\template $template
	)
	{
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return [
			'core.acp_board_config_edit_add'	=> 'add_acp_post_config',
			'core.page_header'					=> 'assign_template_vars',
			'core.modify_submit_post_data'		=> 'capture_subject_before_truncate',
			'core.submit_post_modify_sql_data'	=> 'apply_custom_title_length',
			'core.pm_modify_message_subject'	=> 'shorten_pm_subject',
		];
	}

	/**
	 * Return the configured maximum topic title length clamped to [1, 250].
	 *
	 * @return int
	 */
	public function get_max_chars()
	{
		$max_chars = isset($this->config['customtitlelength_max_chars'])
			? (int) $this->config['customtitlelength_max_chars']
			: self::DEFAULT_MAX_CHARS;

		return max(self::MIN_CHARS, min(self::MAX_CHARS, $max_chars));
	}

	/**
	 * Add maximum topic title length and character counter settings to ACP Post settings.
	 *
	 * @param \phpbb\event\data $event Event data
	 * @return void
	 */
	public function add_acp_post_config($event)
	{
		if ($event['mode'] !== 'post' || !isset($event['display_vars']['vars']['max_post_chars']))
		{
			return;
		}

		$this->language->add_lang('acp_customtitlelength', 'vinny/customtitlelength');

		$add_config_vars = [
			'customtitlelength_max_chars' => [
				'lang'		=> 'MAX_TOPIC_TITLE_CHARS',
				'validate'	=> 'int:' . self::MIN_CHARS . ':' . self::MAX_CHARS,
				'type'		=> 'number:' . self::MIN_CHARS . ':' . self::MAX_CHARS,
				'explain'	=> true,
			],
			'customtitlelength_show_counter' => [
				'lang'		=> 'CUSTOMTITLELENGTH_SHOW_COUNTER',
				'validate'	=> 'bool',
				'type'		=> 'radio:yes_no',
				'explain'	=> true,
			],
		];

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array(
			$display_vars['vars'],
			$add_config_vars,
			['before' => 'max_post_chars']
		);
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Assign maximum topic and reply title length variables to the template.
	 *
	 * @return void
	 */
	public function assign_template_vars()
	{
		$max_chars = $this->get_max_chars();

		$this->template->assign_vars([
			'MAX_TOPIC_TITLE_LENGTH'			=> $max_chars,
			'MAX_REPLY_TITLE_LENGTH'			=> $max_chars + self::REPLY_PREFIX_LENGTH,
			'S_CUSTOMTITLELENGTH_SHOW_COUNTER'	=> !empty($this->config['customtitlelength_show_counter']),
		]);
	}

	/**
	 * Capture and truncate the post subject and topic title according to the
	 * configured ACP limit before submit_post() applies its hardcoded 120 limit.
	 *
	 * @param \phpbb\event\data $event Event data
	 * @return void
	 */
	public function capture_subject_before_truncate($event)
	{
		$this->custom_subject = null;
		$this->custom_topic_title = null;

		$mode = (string) $event['mode'];
		if ($mode === 'delete')
		{
			return;
		}

		$data = $event['data'];
		$subject = (string) $event['subject'];
		$topic_title = isset($data['topic_title']) ? (string) $data['topic_title'] : '';

		$max_chars = $this->get_max_chars();

		if ($this->is_first_post($mode, $data))
		{
			$this->custom_subject = $this->truncate_title($subject, $max_chars);
		}
		else if (strpos($subject, 'Re: ') === 0)
		{
			$this->custom_subject = $this->truncate_title($subject, $max_chars, true);
		}
		else
		{
			$this->custom_subject = $this->truncate_title($subject, $max_chars + self::REPLY_PREFIX_LENGTH);
		}

		$this->custom_topic_title = $this->truncate_title($topic_title, self::MAX_CHARS);

		// Hand core a subject that already fits its own limit, so truncate_string() has nothing to cut
		$event['subject'] = $this->truncate_title($this->custom_subject, self::DEFAULT_MAX_CHARS);
		$data['topic_title'] = $this->truncate_title($this->custom_topic_title, self::DEFAULT_MAX_CHARS);
		$event['data'] = $data;
	}

	/**
	 * Restore the custom-truncated subject and topic title before SQL queries run.
	 *
	 * @param \phpbb\event\data $event Event data
	 * @return void
	 */
	public function apply_custom_title_length($event)
	{
		if ($this->custom_subject === null)
		{
			return;
		}

		$event['subject'] = $this->custom_subject;

		$post_mode = isset($event['post_mode']) ? (string) $event['post_mode'] : '';
		$is_topic_title_update = ($post_mode === 'post' || $post_mode === 'edit_topic' || $post_mode === 'edit_first_post');

		$data = $event['data'];
		$data['topic_title'] = (!$is_topic_title_update && $this->custom_topic_title !== null && $this->custom_topic_title !== '')
			? $this->custom_topic_title
			: $this->custom_subject;
		$event['data'] = $data;

		$sql_data = $event['sql_data'];

		if (isset($sql_data[POSTS_TABLE]['sql']['post_subject']))
		{
			$sql_data[POSTS_TABLE]['sql']['post_subject'] = $this->custom_subject;
		}

		if (isset($sql_data[TOPICS_TABLE]['sql']['topic_title']))
		{
			$sql_data[TOPICS_TABLE]['sql']['topic_title'] = $this->custom_subject;
		}

		$event['sql_data'] = $sql_data;

		$this->custom_subject = null;
		$this->custom_topic_title = null;
	}

	/**
	 * Shorten the subject offered for a private message that quotes a post with a long title.
	 *
	 * @param \phpbb\event\data $event Event data
	 * @return void
	 */
	public function shorten_pm_subject($event)
	{
		$event['message_subject'] = $this->truncate_title(
			$event['message_subject'],
			self::DEFAULT_MAX_CHARS + self::REPLY_PREFIX_LENGTH
		);
	}

	/**
	 * Truncate a title/subject to the configured character limit while preserving
	 * phpBB's UCR/NCR encoding for 4-byte UTF-8 characters (e.g. emoji) and
	 * staying within the 255-character database column limit.
	 *
	 * @param string	$string			Input title or subject
	 * @param int		$max_length		Maximum number of visible characters
	 * @param bool		$allow_reply	Whether to preserve a leading "Re: " prefix outside $max_length
	 * @return string
	 */
	protected function truncate_title($string, $max_length, $allow_reply = false)
	{
		$prefix = '';
		if ($allow_reply && strpos($string, 'Re: ') === 0)
		{
			$prefix = 'Re: ';
			$string = substr($string, self::REPLY_PREFIX_LENGTH);
		}

		$chars = array_slice(utf8_str_split(html_entity_decode($string, ENT_COMPAT, 'UTF-8')), 0, $max_length);
		$room = self::MAX_STORE_LENGTH - strlen($prefix);

		do
		{
			$string = utf8_encode_ucr(utf8_htmlspecialchars(implode('', $chars)));
			array_pop($chars);
		}
		while (utf8_strlen($string) > $room);

		return $prefix . $string;
	}

	/**
	 * Determine whether the post being submitted is a new topic or the first post of a topic.
	 *
	 * @param string	$mode	Posting mode
	 * @param array		$data	Post data array
	 * @return bool
	 */
	protected function is_first_post($mode, array $data)
	{
		if ($mode === 'post')
		{
			return true;
		}

		if ($mode !== 'edit')
		{
			return false;
		}

		if (isset($data['topic_posts_approved'], $data['topic_posts_unapproved'], $data['topic_posts_softdeleted']))
		{
			$total_posts = (int) $data['topic_posts_approved']
				+ (int) $data['topic_posts_unapproved']
				+ (int) $data['topic_posts_softdeleted'];

			if ($total_posts === 1)
			{
				return true;
			}
		}

		return isset($data['topic_first_post_id'], $data['post_id'])
			&& (int) $data['topic_first_post_id'] === (int) $data['post_id'];
	}
}
