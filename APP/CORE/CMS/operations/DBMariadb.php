<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

namespace DBBase\Mariadb;

require_once('DBMysql.php');

class DB extends \DBBase\Mysql\DB {
	
	const ENGINE = parent::ENGINE_MARIADB;
	
	const ENGINE_IS_MARIADB = true;
}

class DBFunctions extends \DBBase\Mysql\DBFunctions {
	
	public static function onConflict($key, $arr_values, $sql_other = false, $do_values_alias = false) {
		
		$sql = 'ON DUPLICATE KEY UPDATE';
		$sql_affix = '';
		
		if (!$arr_values && !$sql_other) {
			
			$arr_key = explode(',', $key);
			
			$sql_affix = ' '.$arr_key[0].' = VALUE('.$arr_key[0].')'; // Select the first field of the key constraint and dummy-update that one
		} else {
		
			if ($arr_values) {
				
				foreach ($arr_values as &$value) {
					$value = $value.' = VALUE('.$value.')';
				}
				
				$sql_affix .= ' '.implode(',', $arr_values);
			}
			
			if ($sql_other) {
				
				$sql_other = preg_replace_callback('/\[(.*?)\]/', fn($arr_matches) => 'VALUE('.$arr_matches[1].')', $sql_other); // [fieldname]
				
				$sql_affix .= ($sql_affix ? ',' : '').' '.$sql_other;
			}
		}
		
		return $sql.$sql_affix;
	}
	
	public static function searchRegularExpression($sql_field, $sql_expression, $str_flags = false) {
		
		$sql_field = static::sqlFieldLiteral($sql_field);
		$sql_expression = static::sqlFieldLiteral($sql_expression, true);
		$is_literal_expression = ($sql_expression['type'] === static::SQL_IS_LITERAL);
		$sql_expression = $sql_expression['sql'];
		
		$str_flags = parseRegularExpressionFlags($str_flags, [REGEX_NOFLAG.REGEX_CASE_INSENSITIVE => '(?-i)', REGEX_CASE_INSENSITIVE => '(?i)', REGEX_LINE => '(?m)', REGEX_NOFLAG.REGEX_DOT_SPECIAL => '(?s)']);
		$sql = '';
		
		if ($is_literal_expression) {
			$sql = $sql_field.' REGEXP \''.$str_flags.$sql_expression.'\'';
		} else {
			$sql = $sql_field.' REGEXP CONCAT(\''.$str_flags.'\', '.$sql_expression.')';
		}
		
		return $sql;
	}
}

class DBStatement extends \DBBase\Mysql\DBStatement {}
class DBResult extends \DBBase\Mysql\DBResult {}
class DBTrouble extends \DBBase\Mysql\DBTrouble {}
class DBSetup extends \DBBase\Mysql\DBSetup {}
