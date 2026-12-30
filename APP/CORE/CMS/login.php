<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class CMSLogin {
	
	private static $username = null;
	private static $password = null;
	
	public static function index() {
		
		unset($_SESSION['CUR_USER']);
		
		$str_page = (SiteStartEnvironment::getRequestVariables(1) ?: '');
		
		if ($str_page == 'logout') {
			
			self::doLogout();
			return;
		} else if (!empty($_SESSION['USER_ID']) && static::$username === null && static::$password === null) {

			self::updateLogin();
			return;
		} else if (static::$username !== null && static::$password !== null) {		
		
			self::checkLogin();
			return;
		}
		
		self::toLogin();
	}
	
	public static function indexProposeUser(string $username, string $password) {
		
		static::$username = $username;
		static::$password = $password;
		
		static::index();
	}
	
	public static function indexSetDestination($str_url, $do_force = true) {
		
		if (!$do_force && isset($_SESSION['RETURN_TO'])) {
			return;
		}
		
		if (!SiteStartEnvironment::checkURLLocal($str_url, URL_BASE)) {
			return;
		}
		
		$_SESSION['RETURN_TO'] = $str_url;
	}
	
	private static function toLogin($is_error = false) {
		
		unset($_SESSION['USER_ID'], $_SESSION['CORE'], $_SESSION['IDENTIFIER']);
	
		if (!$is_error) {
			
			if (SiteStartEnvironment::getRequestURL() != '/' && SiteStartEnvironment::getRequestURL() != '/login/') {
				self::indexSetDestination(SiteStartEnvironment::getRequestURL(), false);
			}
		}
		
		Response::location('/login/'.($is_error ? 'LOGIN_INCORRECT' : ''));
	}
	
	private static function updateLogin() {
		
		$arr_user = cms_users::getCMSUsers($_SESSION['USER_ID'], $_SESSION['CORE']);
		
		if (!$arr_user || $arr_user['login_identifier'] !== $_SESSION['IDENTIFIER']) {
			
			self::toLogin();
			return;
		}
		
		$_SESSION['CUR_USER'] = $arr_user;
		unset($_SESSION['CUR_USER']['passhash']);
		
		if (strtotime($_SESSION['CUR_USER']['login_date']) < strtotime('-1 day')) {
				
			$arr_ip = Log::getIP();
			
			DB::setConnection(DB::CONNECT_CMS);

			$res = DB::query("UPDATE ".DB::getTable(($_SESSION['CORE'] ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))." SET 
					login_date = ".DBFunctions::dateTimeNow().",
					login_ip = ".($arr_ip ? DBFunctions::escapeAs(inet_pton($arr_ip[0]), DBFunctions::TYPE_BINARY) : "''").",
					login_ip_proxy = ".($arr_ip && $arr_ip[1] ? DBFunctions::escapeAs(inet_pton($arr_ip[1]), DBFunctions::TYPE_BINARY) : "''")."
				WHERE id = ".(int)$_SESSION['USER_ID']
			);
			
			DB::setConnection();
		}
	}
	
	private static function checkLogin() {
	
		SiteStartEnvironment::checkCookieSupport();
		
		$is_passing = Log::checkRequest('login_cms', Log::parseRequestIdentifier(static::$username), 10, ['identifier' => 2, 'ip' => 2, 'ip_block' => 2, 'global' => 50]);
		
		if ($is_passing !== true) {
			error(getLabel('msg_access_limit'), TROUBLE_ACCESS_DENIED, LOG_CLIENT);
		}
		
		if (Settings::get('setup_core_user')) {
			
			$res = DB::query("SELECT TRUE FROM ".DB::getTable('TABLE_CORE_USERS')." LIMIT 1");
			
			if (!$res->getRowCount() && static::$username && static::$password) {
				
				DB::setConnection(DB::CONNECT_CMS);
				
				$res = DB::query("INSERT INTO ".DB::getTable('TABLE_CORE_USERS')."
					(name, uname, lang_code, email, img, biography, passhash, labeler)
						VALUES
					('CORE Admin', '".DBFunctions::strEscape(static::$username)."', '', '', '', '', '".DBFunctions::strEscape(generateHash(static::$password))."', TRUE)
				");
				
				DB::setConnection();
			}
		}
				
		$arr_user = cms_users::getCMSUserByUsername(static::$username);
		
		if (!$arr_user) {
			$arr_user = cms_users::getCMSUserByUsername(static::$username, true);
		}
		
		$passhash = false;
		
		if ($arr_user) {
			$passhash = checkHash(static::$password, $arr_user['passhash']);
		}
		
		if ($passhash !== false) {
			
			SiteStartEnvironment::rotateSession();
			
			$_SESSION['CUR_USER'] = $arr_user;
			unset($_SESSION['CUR_USER']['passhash']);
			$_SESSION['USER_ID'] = (int)$_SESSION['CUR_USER']['id'];
			$_SESSION['CORE'] = $arr_user['core'];
			
			$_SESSION['IDENTIFIER'] = ($arr_user['login_identifier'] ?? generateRandomString(10));
			$arr_ip = Log::getIP();
			
			DB::setConnection(DB::CONNECT_CMS);

			$res = DB::query("UPDATE ".DB::getTable(($_SESSION['CORE'] ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))." SET 
					login_date = ".DBFunctions::dateTimeNow().",
					login_identifier = '".DBFunctions::strEscape($_SESSION['IDENTIFIER'])."',
					login_ip = ".($arr_ip ? DBFunctions::escapeAs(inet_pton($arr_ip[0]), DBFunctions::TYPE_BINARY) : "''").",
					login_ip_proxy = ".($arr_ip && $arr_ip[1] ? DBFunctions::escapeAs(inet_pton($arr_ip[1]), DBFunctions::TYPE_BINARY) : "''")."
					".($passhash !== $arr_user['passhash'] ? ", passhash = '".DBFunctions::strEscape($passhash)."'" : "")."
				WHERE id = ".(int)$_SESSION['USER_ID']
			);
			
			DB::setConnection();
			
			if (isset($_SESSION['RETURN_TO'])) {
				
				$str_url = $_SESSION['RETURN_TO'];
				unset($_SESSION['RETURN_TO']);
				
				Response::location($str_url);
			}
			
			return;
		}
		
		Log::logRequest('login_cms', Log::parseRequestIdentifier(static::$username));
		
		self::toLogin(true);
	}
	
	private static function doLogout() {
		
		$str_token = (SiteStartEnvironment::getRequestVariables(2) ?: '');
		
		if (!is_string($str_token) || !hash_equals(static::getLogoutToken(), $str_token)) { // Check request is by this session
			Response::location(URL_BASE.'/');
		}
		
		if (isset($_SESSION['USER_ID'])) { // Ends the login on every device
			
			DB::setConnection(DB::CONNECT_CMS);

			$res = DB::query("UPDATE ".DB::getTable(($_SESSION['CORE'] ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))." SET 
					login_identifier = NULL
				WHERE id = ".(int)$_SESSION['USER_ID']
			);
			
			DB::setConnection();
		}
		
		SiteStartEnvironment::terminateSession(true);
		
		if (isset($_SESSION['RETURN_TO'])) {
			
			$str_url = $_SESSION['RETURN_TO'];
			unset($_SESSION['RETURN_TO']);
			
			Response::location($str_url);
		} else {
			
			$str_url = URL_BASE.'/';
		}
		
		Response::location($str_url);
	}
	
	public static function getLogoutToken() {
		
		return value2Hash('logout', (string)SiteStartEnvironment::getSessionToken());
	}
	
	public static function checkPassword($str_password) {
		
		// The user proves itself before a change that could hand over an account
		
		$is_passing = Log::checkRequest('login_cms', Log::parseRequestIdentifier($_SESSION['CUR_USER']['uname']), 10, ['identifier' => 2, 'ip' => 2, 'ip_block' => 2, 'global' => 50]);
		
		if ($is_passing !== true) {
			error(getLabel('msg_access_limit'), TROUBLE_ACCESS_DENIED, LOG_CLIENT);
		}
		
		$arr_user = cms_users::getCMSUsers($_SESSION['USER_ID'], $_SESSION['CORE']);
		
		if ($arr_user && is_string($str_password) && $str_password !== '' && checkHash($str_password, $arr_user['passhash']) !== false) {
			return true;
		}
		
		Log::logRequest('login_cms', Log::parseRequestIdentifier($_SESSION['CUR_USER']['uname']));
		
		return false;
	}
	
	public static function renewLogin() {
		
		// A new password ends every session of the user, but the one that set it continues
		
		$str_identifier = generateRandomString(10);
		
		DB::setConnection(DB::CONNECT_CMS);
		
		$res = DB::query("UPDATE ".DB::getTable(($_SESSION['CORE'] ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))." SET 
				login_identifier = '".DBFunctions::strEscape($str_identifier)."'
			WHERE id = ".(int)$_SESSION['USER_ID']
		);
		
		DB::setConnection();
		
		SiteStartEnvironment::rotateSession();
		
		$_SESSION['IDENTIFIER'] = $str_identifier;
	}
}
