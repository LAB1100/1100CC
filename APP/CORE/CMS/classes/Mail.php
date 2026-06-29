<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class Mail {
	
	private $str_from_1100cc = '';
	private $str_from_name = '';
	private $str_header = '';
	private $str_footer = '';
	
	private $str_from = '';
	private $str_subject = '';
	private $str_message = '';
	private $str_tag = '';
	private $arr_headers = [];
	private $arr_to = [];
	private $arr_to_variables = [];
	private $arr_attachments = [];
	
	public function __construct($email = false, $str_subject = false, $str_message = false) {
		
		if ($email) {
			$this->to($email);
		}
		if ($str_subject) {
			$this->subject($str_subject);
		}
		if ($str_message) {
			$this->message($str_message);
		}
		
		$this->str_from_1100cc = getLabel('email_1100cc', 'D');
		$this->str_from = $this->str_from_1100cc;
		$this->str_from_name = getLabel('name', 'D');
		
		$this->str_header = getLabel('email_header', 'D');
		$this->str_footer = getLabel('email_footer', 'D');
	}

	public function subject($str_subject) {
		
		$this->str_subject = Labels::parseTextVariables($str_subject);
	}
	
	public function message($str_message) {
		
		$this->str_message = Labels::parseTextVariables($str_message);
	}
	
	public function to($to, $arr_to_variables = false) {
		
		if (is_array($to)) {
			
			$this->arr_to = array_merge($this->arr_to, $to);
			
			if ($arr_to_variables) {
				$this->arr_to_variables = array_merge($this->arr_to_variables, $arr_to_variables);
			}
		} else {
			
			$this->arr_to[] = Labels::printLabels(Labels::parseTextVariables($to));
			
			if ($arr_to_variables) {
				$this->arr_to_variables[] = $arr_to_variables;
			}
		}
		
		if ($this->arr_to_variables) { // Set variable to a default empty value to make it renderable
			
			$arr_collect = [];
			
			foreach ($this->arr_to_variables as $to => $arr_variables) {
				
				foreach ($arr_variables as $variable => $value) {
					$arr_collect[$variable] = $variable;
				}
			}
			
			foreach ($arr_collect as $variable) {
				Labels::setVariable($variable, false);
			}
		}
	}

	public function from($str_from) {
		
		$this->str_from = Labels::parseTextVariables($str_from);
	}

	public function attachment($arr_attachments) {
		
		// $arr_attachments = array("filename" => file/string)
		
		$this->arr_attachments = array_merge($this->arr_attachments, $arr_attachments);
	}
	
	public function header($arr_headers) {
		
		$this->arr_headers = array_merge($this->arr_headers, $arr_headers);
	}
	
	public function tag($str_tag) {
		
		$this->str_tag = $str_tag;
	}

	public function send() {
		
		$EOL = (Settings::get('mail_eol') ?? EOL_EXCHANGE);
		
		$str_from_1100cc = static::cleanHeader(Labels::printLabels($this->str_from_1100cc));
		$str_from = static::cleanHeader(Labels::printLabels($this->str_from));
		$str_from_name = static::cleanHeader(Labels::printLabels($this->str_from_name));
		$str_subject = static::cleanHeader(Labels::printLabels($this->str_subject));
		$str_message_header = Labels::printLabels($this->str_header);
		$str_message_footer = Labels::printLabels($this->str_footer);
		
		$str_headers_raw = 'From: '.$str_from_name.' <'.$str_from.'>'.$EOL;
		$str_headers_raw .= 'X-Priority: Normal'.$EOL;
		foreach ($this->arr_headers as $header => $value) {
			$str_headers_raw .= self::cleanHeader($header.': '.$value).$EOL;
		}
		$str_headers_raw .= 'MIME-Version: 1.0'.$EOL;
		
		$str_message_raw = $str_message_header.$this->str_message.$str_message_footer;
		$str_message_raw = parseBody($str_message_raw);
		
		$cur_format = Response::getFormat();
		Response::setFormat(Response::OUTPUT_XML | Response::RENDER_HTML);
		
		$str_message_raw = Response::parse($str_message_raw);
		
		Response::setFormat($cur_format); // Restore output format
		
		$str_token = generateToken(16);
		$str_boundary_mixed = '==_MESSAGE_BOUNDARY_MIXED_'.$str_token.'_'.$this->str_tag;
		$str_boundary_alt = '==_MESSAGE_BOUNDARY_'.$str_token.'_'.$this->str_tag;

		if ($this->arr_attachments) {
			
			$str_attachments = '';
		
			foreach ($this->arr_attachments as $key => $value) {
						
				$data = (is_file($value) ? file_get_contents($value) : $value);
				$data_encoded = chunk_split(base64_encode($data));
				
				$str_attachments .= '--'.$str_boundary_mixed.$EOL;
				$str_attachments .= 'Content-Type: application/octet-stream; name="'.$key.'"'.$EOL;
				$str_attachments .= 'Content-Disposition: attachment; filename="'.$key.'"'.$EOL;
				$str_attachments .= 'Content-Transfer-Encoding: base64'.$EOL.$EOL;
				
				$str_attachments .= $data_encoded.$EOL.$EOL;
			}
			
			$str_attachments .= '--'.$str_boundary_mixed.'--'.$EOL.$EOL;
		}

		foreach ($this->arr_to as $key => $email) {
			
			$str_headers = $str_headers_raw;
			$str_message = $str_message_raw;
			
			if (isset($this->arr_to_variables[$key])) {
				
				foreach ($this->arr_to_variables[$key] as $variable => $value) {
					Labels::setVariable($variable, (is_string($value) ? self::cleanHeader($value) : $value));
				}
				
				$str_headers = Labels::printLabels(Labels::parseTextVariables($str_headers));
				$str_message = Labels::printLabels(Labels::parseTextVariables($str_message));
			}
			
			$message_text = new FormatHTML2Text($str_message, ['width' => 70, 'break' => $EOL, 'cut' => true]);
			$str_message_text = $message_text->getText();
			
			$str_message_html = strWrap($str_message, 70, $EOL, true);

			$str_body = '';

			if ($this->arr_attachments) {
				
				$str_headers .= 'Content-Type: multipart/mixed; boundary="'.$str_boundary_mixed.'"'.$EOL.$EOL;
				$str_body .= '--'.$str_boundary_mixed.$EOL;
				$str_body .= 'Content-Type: multipart/alternative; boundary="'.$str_boundary_alt.'"'.$EOL.$EOL;
			} else {
				
				$str_headers .= 'Content-Type: multipart/alternative; boundary="'.$str_boundary_alt.'"'.$EOL.$EOL;
			}
		
			$str_body .= '--'.$str_boundary_alt.$EOL;
			$str_body .= 'Content-Type: text/plain; charset=UTF-8'.$EOL;
			$str_body .= 'Content-Transfer-Encoding: 8bit'.$EOL.$EOL;
		
			$str_body .= $str_message_text.$EOL.$EOL;
			
			$str_body .= '--'.$str_boundary_alt.$EOL;
			$str_body .= 'Content-Type: text/html; charset=UTF-8'.$EOL;
			$str_body .= 'Content-Transfer-Encoding: 8bit'.$EOL.$EOL;
			
			$str_body .= $str_message_html.$EOL.$EOL;

			$str_body .= '--'.$str_boundary_alt.'--'.$EOL.$EOL;
			
			$str_body .= ($str_attachments ?: '');
			
			try {
				
				mail(static::cleanHeader($email), $str_subject, $str_body, $str_headers, '-f'.$str_from_1100cc); //  Last parameter, set the Return-Path
			} catch (Exception $e) {
				
				error('Mail ERROR: '.$e->getTroubleMessage(), TROUBLE_NOTICE, LOG_BOTH, null, $e); // Make notice
			}
		}
	}
	
	protected static function cleanHeader($str) {
		
		static $arr_strip = ["\r", "\n", "\0"];
		
		return str_replace($arr_strip, '', $str); // Header values are single-line
	}
}
