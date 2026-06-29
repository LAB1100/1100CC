<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class ParsePHPString {

	protected static $arr_calls_allowed = [
		'explode','implode','date','time','round','trunc','rand','ceil','floor','srand','strtolower','strtoupper','substr','stristr','strpos','print_r',
		'getLabel'
	];
	protected static $arr_classes_allowed = [
		'Labels', 'SiteStartEnvironment', 'SiteEndEnvironment', 'cms_general'
	];
	protected static $arr_keywords_allowed = ['true', 'false', 'null'];
	protected static $arr_punctuation_allowed = ['(', ')', ',', '.', ';', '[', ']'];
	protected $variables;
	protected $safe;
	
	public function __construct($variables = [], $safe = true) {
		$this->variables = $variables;
		$this->safe = $safe;
	}
	
	public function parse($string) {
		return preg_replace_callback('/(\<\?=|\<\?php=|\<\?php)(.*?)\?\>/si', [&$this, 'evalBlock'], $string);
	}
	
	public function charge($string) {
	
		ob_start(); // Catch the echos
		
		eval($string);
		
		return ob_get_clean();
	}
	
	protected function evalBlock($matches) {
		
		if (is_array($this->variables)) {
			
			foreach($this->variables as $var_name => $var_value) {
				$$var_name = $var_value;
			}
		}
		
		$matches[2] = trim($matches[2]);
		$eval_end = '';
		
		if ($matches[1] == '<?=' || $matches[1] == '<?php=') { /* <?= $var ?> => <?= $var; ?> */ 
			if (substr($matches[2], -1) !== ';') {
				$eval_end = ';';
			}
		}
		
		if ($this->safe) {
			$this->checkIfSafe($matches[2].$eval_end);
		}

		$return_block = $this->charge($matches[2].$eval_end);
		
		return $return_block;
	}
	
	protected function checkIfSafe($string) {

		$tokens = token_get_all('<?php '.$string.' ?>');

		$prev = null; // Previous token (whitespace/comments skipped)

		foreach ($tokens as $token) {

			if (is_array($token)) {

				switch ($token[0]) {
					case T_OPEN_TAG: case T_OPEN_TAG_WITH_ECHO: case T_CLOSE_TAG: case T_ECHO:
					case T_LNUMBER: case T_DNUMBER: case T_CONSTANT_ENCAPSED_STRING: case T_VARIABLE:
						break; // Literals/vars: No harm here, a variable can never be *called* (see the '(' rule below)
					case T_WHITESPACE: case T_COMMENT: case T_DOC_COMMENT:
						continue 2; // Ignore, do not advance $prev
					case T_STRING:
						if (is_array($prev) && $prev[0] === T_DOUBLE_COLON) {
							break; // Method name on an already-validated class
						}
						if (array_search($token[1], self::$arr_calls_allowed) === false
							&& array_search($token[1], self::$arr_classes_allowed) === false
							&& array_search(strtolower($token[1]), self::$arr_keywords_allowed) === false) {
							error('Invalid or not allowed code found');
						}
						break;
					case T_DOUBLE_COLON:
						if (!(is_array($prev) && $prev[0] === T_STRING && array_search($prev[1], self::$arr_classes_allowed) !== false)) {
							error('Invalid or not allowed code found');
						}
						break;
					default:
						error('Invalid or not allowed code found'); // Reject every unlisted token type (backtick, new, eval, heredoc, ->, ...)
				}

				$prev = $token;
			} else {

				if ($token === '(') {
					
					// A call may ONLY directly follow an allow-listed name. Blocks "str"(), $v(), )(), (expr)(): every indirect dispatch.
					
					if (!(is_array($prev) && $prev[0] === T_STRING)) {
						error('Invalid or not allowed code found');
					}
				} else if (array_search($token, self::$arr_punctuation_allowed) === false) {
					
					error('Invalid or not allowed code found'); // Reject backtick, $, &, |, operators, etc.
				}

				$prev = $token;
			}
		}
	}
}
