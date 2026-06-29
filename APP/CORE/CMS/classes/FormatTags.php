<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class FormatTags {
	
	protected static $arr_codes = [];
	protected static $arr_codes_notags = [];
	protected static $arr_codes_special = [];
	
	public static function init() {
				
		self::$arr_codes = [ // Codes using [tags]
			// [h=1]Heading[/h]
			'heading' => [
				'/\[h=([1-9])\](.+?)\[\/h\]/si',
				'<h\1>\2</h\1>'
			],
			// [header=1]Heading[/header]
			'heading_full' => [
				'/\[header=([1-9])\](.+?)\[\/header\]/si',
				'<h\1>\2</h\1>'
			],

			// [b]Bold[/b]
			'bold' => [
				'/\[b\](.+?)\[\/b\]/si',
				'<strong>\1</strong>'
			],

			// [i]Italic[/i]
			'italic' => [
				'/\[i\](.+?)\[\/i\]/si',
				'<em>\1</em>'
			],

			// [u]Underline[/u]
			'underline' => [
				'/\[u\](.+?)\[\/u\]/si',
				'<ins>\1</ins>'
			],
		
			// [s]Strikethrough text[/s]
			'strikethrough' => [
				'/\[s\](.+?)\[\/s\]/si',
				'<del>\1</del>'
			],
		
			// [center]Center[/center]
			'center' => [
				'/\[center\](.+?)\[\/center\]/si',
				'<span class="center">\1</span>'
			],
		
			// [left]Center[/left]
			'left' => [
				'/\[left\](.+?)\[\/left\]/si',
				'<aside class="left">\1</aside>'
			],
		
			// [right]Center[/right]
			'right' => [
				'/\[right\](.+?)\[\/right\]/si',
				'<aside class="right">\1</aside>'
			],

			// [img]http://www.image.gif[/img]
			'img' => [
				'/\[img(?::([0-9]*))?(?::([0-9]*))?\]([^\s"<>]+?)\[\/img\]/i',
				function($arr_matches) {
					$str_attributes = '';
					if ($arr_matches[1]) {
						$str_attributes .= ' width="'.(int)$arr_matches[1].'"';
					}
					if ($arr_matches[2]) {
						$str_attributes .= ' height="'.(int)$arr_matches[2].'"';
					}
					if ($str_attributes) {
						$str_attributes .= ' class="enlarge"';
					}
					return '<img src="'.strEscapeHTML($arr_matches[3]).'"'.$str_attributes.'alt="" />';
				}
			],

			// [img=http://www.image.gif]
			'img_attr' => [
				'/\[img=([^\s"<>]+?)\]/i',
				'<img src="\1" alt="" />'
			],
			
			// [video]http://www.video.mp4[/video]
			'video' => [
				'/\[video(?::([0-9]*))?(?::([0-9]*))?\]([^\s"<>]+?)\[\/video\]/i',
				function($arr_matches) {
					$str_attributes = '';
					if ($arr_matches[1]) {
						$str_attributes .= ' width="'.(int)$arr_matches[1].'"';
					}
					if ($arr_matches[2]) {
						$str_attributes .= ' height="'.(int)$arr_matches[2].'"';
					}
					return '<video controls="1"'.$str_attributes.'><source src="'.strEscapeHTML($arr_matches[3]).'" type="video/mp4" /></video>';
				}
			],

			// [video=http://www.video.mp4]
			'video_attr' => [
				'/\[video=([^\s"<>]+?)\]/i',
				'<video controls="1"><source src="\1" type="video/mp4" /></video>'
			],
			
			// [embed]Embedding Code[/embed]
			'embed' => [
				'/\[embed(?::([0-9]*))?(?::([0-9]*))?\](.+?)\[\/embed\]/si',
				function($arr_matches) {
					$str_attributes = '';
					if ($arr_matches[1]) {
						$str_attributes .= 'width:'.(int)$arr_matches[1].'px;';
					}
					if ($arr_matches[2]) {
						$str_attributes .= 'height:'.(int)$arr_matches[2].'px;';
					}
					if ($str_attributes) {
						$str_attributes = ' style="'.$str_attributes.'"';
					}
					return '<figure class="embed"'.$str_attributes.'>'.$arr_matches[3].'</figure>';
				}
			],

			// [color=blue/#ffcc99/rgb()]Text[/color]
			'color' => [
				'/\[color=([#a-z0-9 ,\(\)]+)\](.+?)\[\/color\]/si',
				'<span style="color: \1;">\2</span>'
			],

			// [url=http://www.example.com]Text[/url]
			'url_attr' => [
				'/\[url=([^<>"\s]+?)\](.+?)\[\/url\]/si', 
				function($arr_matches) {
					return '<a href="'.$arr_matches[1].'"'.(!uris::isURLInternal($arr_matches[1]) ? ' target="_blank"' : '').'>'.$arr_matches[2].'</a>';
				}
			],

			// [url]http://www.example.com[/url]
			'url' => [
				'/\[url\]([^<>"\s]+?)\[\/url\]/i', 
				function($arr_matches) {
					return '<a href="'.$arr_matches[1].'" class="link-only"'.(!uris::isURLInternal($arr_matches[1]) ? ' target="_blank"' : '').'>'.$arr_matches[1].'</a>';
				}
			],

			// [size=100]Text[/size]
			'size' => [
				'/\[size=([1-9][0-9]+)\](.+?)\[\/size\]/si',
				'<span style="font-size: \1%;">\2</span>'
			],

			// [font=Arial]Text[/font]
			'font' => [
				'/\[font=([a-z ,]+)\](.+?)\[\/font\]/si',
				'<span style="font-family: \1;">\2</span>'
			],
			
			// [abbr=For Your Information]FYI[/abbr]
			'abbr' => [
				'/\[abbr=(.+?)\](.+?)\[\/abbr\]/si', 
				function($arr_matches) {
					return '<abbr title="'.strEscapeHTML($arr_matches[1]).'">'.$arr_matches[2].'</abbr>';
				}
			],
			
			// [acronym=Laughing Out Loud]LOL[/acronym]
			'acronym' => [
				'/\[acronym=(.+?)\](.+?)\[\/acronym\]/si', 
				function($arr_matches) {
					return '<acronym title="'.strEscapeHTML($arr_matches[1]).'">'.$arr_matches[2].'</acronym>';
				}
			],
						
			// [spoiler]Spoiler formatted[/spoiler]
			'spoiler' => [
				'/\[spoiler\](.+?)\[\/spoiler\]/si',
				'<div style="background-color: #000000; color: #000000;">\1</div>'
			],
			
			// [code=type]Block c0d3[/code]
			'code' => [
				'/\[code(?:=([^\s"<>]+?))?\](.+?)\[\/code\]/si', 
				function($arr_matches) {
					return '<pre><code>'.$arr_matches[2].'</code></pre>';
				}
			],
			// [c]Inline c0d3[/c]
			'c' => [
				'/\[c\](.+?)\[\/c\]/si', 
				function($arr_matches) {
					return '<code>'.$arr_matches[1].'</code>';
				}
			],
			
			// [icon=name:category]
			'icon' => [
				'/\[icon=([a-z0-9_\-]+?)(?::([^\s\'"<>]+?))?\]/i', 
				function($arr_matches) {
					return '<span class="icon" data-name="'.$arr_matches[1].'"'.($arr_matches[2] ? ' data-category="'.$arr_matches[2].'"' : '').'>'.getIcon($arr_matches[1]).'</span>';
				}
			]
		];
		
		self::$arr_codes_notags = [ // Codes not using [tags]
			// URLs
			'url_raw' => [
				'/(?<=\A|[^=\]>\'"a-z0-9])((http|ftp|https|ftps|irc):\/\/[\w\-_]+(?:\.[\w\-_]+)+(?:[\w\-\.,:;@?^=%&\/~+#]*[\w\-@?^=%&\/~+#])?)/i', 
				function($arr_matches) {
					return '<a href="'.$arr_matches[1].'" class="link-only"'.(strpos($arr_matches[1], '//'.SERVER_NAME) === false ? ' target="_blank"' : '').'>'.$arr_matches[1].'</a>'; // New window, always, except when target is main site
				}
			]
		];
		
		self::$arr_codes_special = [ // Used for special for-purpose parsing
			//[quote=Author]Text[/quote]
			'quote' => [
				'/\[quote(?:=(.+?))?\]\s*([\s\S]+?)\s*\[\/quote\]\s*/i',
				function($arr_matches) {
					
					$arr_header = explode('::', $arr_matches[1]);
					$str_header = ($arr_header[0] ?? '');
					if (isset($arr_header[1])) {
						$str_header = '<a href="'.strEscapeHTML($arr_header[1]).'"'.(!uris::isURLInternal($arr_header[1]) ? ' target="_blank"' : '').'>'.$str_header.'</a>';
					}
					
					return '<blockquote>'.($str_header ? '<header>'.$str_header.'</header>' : '').$arr_matches[2].'</blockquote>';
				}
			],
			'url_raw_all' => [
				'/(?<=\A|[^=\]>\'"a-z0-9])((http|ftp|https|ftps|irc):\/\/[^<>\s]+)/i',
				function($arr_matches) {
					return '<a href="'.$arr_matches[1].'" class="link-only"'.(strpos($arr_matches[1], '//'.SERVER_NAME) === false ? ' target="_blank"' : '').'>'.$arr_matches[1].'</a>'; // New window, always, except when target is main site
				}
			]
		];
	}
	
	public static function addCode($str_name, $str_regex_code, $str_regex_return, $is_tag = true) {
		
		if ($is_tag) {
			self::$arr_codes[$str_name] = [$str_regex_code, $str_regex_return];
		} else {
			self::$arr_codes_notags[$str_name] = [$str_regex_code, $str_regex_return];
		}
	}
	
	public static function getCode($str_name) {
		
		$arr_code = (self::$arr_codes[$str_name] ?? self::$arr_codes_notags[$str_name] ?? self::$arr_codes_special[$str_name]);

		return $arr_code;
	}
	
	public static function parse($str_text) {
		
		$has_tags = (strpos($str_text, '[') !== false);
		
		if ($has_tags) {
			
			$str_text = self::formatQuotes($str_text); // Quotes first
			
			foreach (self::$arr_codes as $str_name => [$str_regex_code, $str_regex_return]) {
				
				if (is_callable($str_regex_return)) {
					$str_text = preg_replace_callback($str_regex_code, $str_regex_return, $str_text);
				} else {
					$str_text = preg_replace($str_regex_code, $str_regex_return, $str_text);
				}
			}
		}
		
		foreach (self::$arr_codes_notags as $str_name => [$str_regex_code, $str_regex_return]) {
			
			if (is_callable($str_regex_return)) {
				$str_text = preg_replace_callback($str_regex_code, $str_regex_return, $str_text);
			} else {
				$str_text = preg_replace($str_regex_code, $str_regex_return, $str_text);
			}
		}

		return $str_text;
	}
	
	protected static function formatQuotes($s) {
		
		$old_s = null;

		while ($old_s != $s) {
			
			$old_s = $s;

			//find first occurrence of [/quote]
			$pos_close = strpos($s, '[/quote]');
			if ($pos_close === false) {
				return $s;
			}

			//find last [quote] before first [/quote]
			//note that there is no check for correct syntax
			$pos_open = self::strLastPos(substr($s, 0, $pos_close), '[quote');
			if ($pos_open === false)
				return $s;

			$quote = substr($s, $pos_open, $pos_close - $pos_open + 8);

			//[quote=Author]Text[/quote]
			$arr_code = self::$arr_codes_special['quote'];
			$quote = preg_replace_callback($arr_code[0], $arr_code[1], $quote);

			$s = substr($s, 0, $pos_open).$quote.substr($s, $pos_close + 8);
		}

		return $s;
	}
	
	public static function formatURLs($s) {
		
		$arr_code = self::$arr_codes_special['url_raw_all'];
		$s = preg_replace_callback($arr_code[0], $arr_code[1], $s);
		
		return $s;
	}
	
	public static function addParagraphs($str_body) {

		// use \n for newline on all systems
		$str_body = str_replace(["\r\n", "\r"], "\n", $str_body); 
		$str_body = str_replace('<p></p>', '', '<p>'. preg_replace("/\n{2,}/si", '</p><p>', $str_body).'</p>');
		
		return $str_body;
	}
	
	public static function extractParagraphs($str_body, $num_max_p = 2) {
	
		preg_match("/^(.*?\n{2,}){0,".$num_max_p ."}/si", $str_body, $arr_extract);
		$str_body = ($arr_extract[0] ? trim($arr_extract[0]) : $str_body); // if single line return body.
		
		return $str_body;
	}
	
	public static function strip($text) {
		
		$text = preg_replace('/\[.*?\]/s', '', $text);
		
		return $text;
	}
		
	protected static function strLastPos($haystack, $needle, $offset = 0) {
		
		$len_needle = strlen($needle);
		$pos_end = $offset - $len_needle;
		
		while (true) {
			
			$pos_new = strpos($haystack, $needle, $pos_end + $len_needle);
			
			if ($pos_new === false) {
				break;
			}
			
			$pos_end = $pos_new;
		}
		
		return ($pos_end >= 0 ? $pos_end : false);
	}
}
FormatTags::init();
