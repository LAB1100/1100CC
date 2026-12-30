<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class SiteStartEnvironment {
	
	const REQUEST_INDEX = 1;
	const REQUEST_COMMAND = 2;
	const REQUEST_DOWNLOAD = 3;
	const REQUEST_API = 4;
	
	const DIRECTORY_LANDING = 0;
	const DIRECTORY_LOGIN = 1;
	
	const CONTEXT_USER_GROUP = 1;
	const CONTEXT_PAGE_NAME = 2;
	const CONTEXT_PAGE_KIND = 3;
	const CONTEXT_MODULE_X = 4;
	const CONTEXT_MODULE_Y = 5;
	const CONTEXT_LANGUAGE = 6;
	
	const MATERIAL_JS = 'js';
	const MATERIAL_CSS = 'css';
	
	public static $arr_material = [];
		
	protected static $arr_request_variables = [];
	protected static $arr_feedback = [];
	protected static $arr_modifier_variables = [];
	
	protected static $arr_cms_modules = [];
	protected static $arr_modules = [];
	protected static $arr_directory_landing = false;
	protected static $arr_directory_closure = [];
	protected static $arr_directory_login = false;
	protected static $num_user_group = false;
	protected static $arr_page = false;
	protected static $str_page_name = false;
	protected static $str_page_kind = false;
	protected static $num_page_module_x = false;
	protected static $num_page_module_y = false;
	protected static $str_language = false;
	
	protected static $str_language_default = false;
	
	protected static $uri_translator = false;
	protected static $api = false;
	
	protected static $do_https = null;
	protected static $do_secure = false;
	protected static $session_identifier = null;
	protected static $session_token = null;
	protected static $num_session_open = 0;
		
	public static function setPageVariables($arr_variables = null, $do_overwrite = true) {
		
		if ($do_overwrite) {
			self::$arr_request_variables = [];
		}
		
		if ($arr_variables) {
	
			$mod_id = 0; // Switchable
			$str_variable_name = null; // Switchable
			
			$func_clean_value = function($str) {
				return str_replace(['<', '>', '\'', '"', ' ', "\n", "\r"], '', $str);
			};
			
			$func_parse_variable = function($str_variable) use (&$mod_id, &$str_variable_name, $func_clean_value) {
				
				$str_variable = $func_clean_value($str_variable); // Cleanup
				preg_match('%^(\d+)\.m$%', $str_variable, $arr_match);
				
				if ($arr_match[1]) {
					
					$mod_id = (int)$arr_match[1];
					$str_variable_name = null;
				} else {
					
					if (substr($str_variable, -2) == '.v') { // Check for '.v'
						
						$str_variable_name = substr($str_variable, 0, -2);
					} else {
						
						if ($str_variable_name) {
							self::$arr_request_variables[$mod_id][$str_variable_name][] = $str_variable;
						} else {
							self::$arr_request_variables[$mod_id][] = $str_variable;
						}
					}
				}
			};

			foreach ($arr_variables as $key => $value) {
				
				if (is_array($value)) { // Could already contain parsed values; having array-ed variables
					
					$str_variable_name = $func_clean_value($key);
					
					foreach ($value as $str_variable) {
						$func_parse_variable($str_variable);
					}
					
					$str_variable_name = null;
					
					continue;
				}
				
				$func_parse_variable($value);
			}
		}
		
		SiteEndEnvironment::setRequestVariables(self::$arr_request_variables);
	}
	
	public static function setRequestVariables($arr_variables = null) {
		
		if (IS_CMS) {
			
			self::$arr_request_variables = $arr_variables;
			SiteEndEnvironment::setRequestVariables(self::$arr_request_variables);
			
			return;
		}
		
		if ($arr_variables === null) {
			unset(self::$arr_request_variables[0]);
		} else {
			self::$arr_request_variables[0] = $arr_variables;
		}
		SiteEndEnvironment::setRequestVariables($arr_variables, 0);
	}
	
	public static function getRequestVariables($num_index = null) {
		
		if (IS_CMS) {
			$arr = self::$arr_request_variables;
		} else {
			$arr = self::getModuleVariables(0);
		}
		
		return ($num_index !== null ? ($arr[$num_index] ?? null) : $arr);
	}
	
	public static function getModuleVariables($mod_id) {
	
		return (self::$arr_request_variables[$mod_id] ?? []);
	}
	
	public static function setModifierVariables($arr) {
		
		self::$arr_modifier_variables = $arr;
	}
	
	public static function getModifierVariables($str_name = null) {
		
		if ($str_name) {
			return (self::$arr_modifier_variables[$str_name] ?? null);
		}
		
		return self::$arr_modifier_variables;
	}
	
	public static function getRequestURL($is_relative = true) {
		
		return (!$is_relative ? URL_BASE : '/').ltrim((isset($_SERVER['PATH_VIRTUAL']) ? $_SERVER['PATH_VIRTUAL'] : $_SERVER['PATH_INFO']), '/');
	}
	
	public static function getRequestValue($str_identifier) {
		
		return ($_POST[$str_identifier] ?? ($_GET[$str_identifier] ?? null));
	}
	
	public static function setModules($arr_modules, $mode_target = false) {
		
		if (!$mode_target) {
			$mode_target = (IS_CMS ? DIR_CMS : DIR_HOME);
		}
		
		if ($mode_target == DIR_CMS) {
			
			self::$arr_cms_modules = $arr_modules;
			return;
		}
		
		self::$arr_modules = $arr_modules;
	}
	
	public static function getModules($str_module = null, $mode_target = false) {
		
		if (!$mode_target) {
			$mode_target = (IS_CMS ? DIR_CMS : DIR_HOME);
		}
		
		if ($mode_target == DIR_CMS) {
			
			return ($str_module ? (self::$arr_cms_modules[$str_module] ?? null) : self::$arr_cms_modules);
		}
		
		return ($str_module ? (self::$arr_modules[$str_module] ?? null) : self::$arr_modules);
	} 
	
	public static function setDirectory($arr_directory, $mode_target = self::DIRECTORY_LANDING) {
		
		if ($mode_target == self::DIRECTORY_LOGIN) {
			
			self::$arr_directory_login = $arr_directory;
			return;
		}
		
		self::$arr_directory_landing = $arr_directory;
	}
	
	public static function getDirectory($str_property = null, $mode_target = self::DIRECTORY_LANDING) {
		
		if ($mode_target == self::DIRECTORY_LOGIN) {
			return ($str_property ? (self::$arr_directory_login[$str_property] ?? null) : self::$arr_directory_login);
		}
		
		return ($str_property ? (self::$arr_directory_landing[$str_property] ?? null) : self::$arr_directory_landing);
	}
	
	public static function setDirectoryClosure($arr_directories) {
		
		self::$arr_directory_closure = $arr_directories;
	}

	public static function getDirectoryClosure() {
		
		return self::$arr_directory_closure;
	}
	
	public static function setPage($arr_page) {
		
		self::$arr_page = $arr_page;
	}
	
	public static function getPage($str_property = null) {
		
		return ($str_property ? (self::$arr_page[$str_property] ?? null) : self::$arr_page);
	}
	
	public static function setContext($mode_context, $value) {
		
		switch ($mode_context) {
			
			case self::CONTEXT_PAGE_NAME:
				self::$str_page_name = $value;
				break;
			case self::CONTEXT_PAGE_KIND:
				self::$str_page_kind = $value;
				break;
			case self::CONTEXT_MODULE_X:
				self::$num_page_module_x = (int)$value;
				break;
			case self::CONTEXT_MODULE_Y:
				self::$num_page_module_y = (int)$value;
				break;
			case self::CONTEXT_USER_GROUP:
				self::$num_user_group = (int)$value;
				break;
			case self::CONTEXT_LANGUAGE:
				self::$str_language = $value;
				break;
		}
	}
	
	public static function getContext($mode_context) {
		
		switch ($mode_context) {

			case self::CONTEXT_PAGE_NAME:
				return self::$str_page_name;
			case self::CONTEXT_PAGE_KIND:
				return self::$str_page_kind;
			case self::CONTEXT_MODULE_X:
				return self::$num_page_module_x;
			case self::CONTEXT_MODULE_Y:
				return self::$num_page_module_y;
			case self::CONTEXT_USER_GROUP:
				return self::$num_user_group;
			case self::CONTEXT_LANGUAGE:
				return self::$str_language;
		}
		
		return null;
	}
	
	public static function setAPI($arr_api) {
		
		self::$api = $arr_api;
	}
	
	public static function getAPI($str_property = null) {
		
		return ($str_property ? (self::$api[$str_property] ?? null) : self::$api);
	}
	
	public static function setURITranslator($arr_uri_translator) {
		
		self::$uri_translator = $arr_uri_translator;
	}
	
	public static function getURITranslator($str_property = null) {
		
		return ($str_property ? (self::$uri_translator[$str_property] ?? null) : self::$uri_translator);
	}
	
	public static function setFeedback($data, $str_variable = null) {
		
		if ($str_variable) { // Update/override specific value
			
			self::$arr_feedback[$str_variable] = $data;
			return;
		}
		
		self::$arr_feedback = $data;
	}
	
	public static function getFeedback($str_variable) {
		
		return (self::$arr_feedback[$str_variable] ?? null);
	}
	
	public static function getFeedbackSigned($str_variable) {
		
		// Feedback used as operational input (i.e. parsed settings/preferences) has to originate from the server: it is stored by the client as a signed package
		
		$arr_package = self::getFeedback($str_variable);
		
		if (!is_array($arr_package) || !is_string($arr_package['data'] ?? null) || !is_string($arr_package['signature'] ?? null)) {
			return null;
		}
		
		if (!hash_equals(self::getFeedbackSignature($str_variable, $arr_package['data']), $arr_package['signature'])) {
			return null;
		}
		
		return JSON2Value(base64_decode($arr_package['data']));
	}
	
	public static function signFeedback($str_variable, $data) {
		
		$str_data = base64_encode(value2JSON($data)); // Encoded, so the package remains exactly the same in the output, client, and request
		
		return ['data' => $str_data, 'signature' => self::getFeedbackSignature($str_variable, $str_data)];
	}
	
	private static function getFeedbackSignature($str_variable, $str_data) {
		
		self::checkFeedbackKey();
		
		return value2Hash($str_variable.':'.$str_data, $_SESSION['feedback']);
	}
	
	private static function checkFeedbackKey() {
		
		if (empty($_SESSION['feedback'])) {
			$_SESSION['feedback'] = generateToken(32); // Server-side only, never send to the client
		}
	}

	public static function preloadModules() {
			
		foreach (self::getModules() as $class => $arr) {
			
			if (method_exists($class, 'modulePreload')) {
				$class::modulePreload();
			}
		}
		
		Mediator::runListeners('preload.modules');
	}
	
	public static function cooldownModules() {

		foreach (self::getModules() as $class => $arr) {
			if (method_exists($class, 'moduleCooldown')) {
				$class::moduleCooldown();
			}
		}
		
		cms_jobs::callJobs();
	}

	public static function requestSecure() {
		
		self::$do_secure = true;
	}
	
	public static function inSecureContext() {
		
		return self::$do_secure;
	}
	
	public static function useHTTPS($use_request = true) {
		
		if (self::$do_https === null) {
			self::$do_https = (bool)getLabel('https', 'D', true);
		}
		
		return (self::$do_https && (!$use_request || (!SERVER_NAME_CUSTOM || self::inSecureContext()))); // Use https when explicitly requested or when no variable sub-domains are part of the request
	}
	
	public static function startSession() {
		
		if (self::$num_session_open != 0) {
			
			self::$num_session_open++;
			return;
		}
		
		$do_reopen = (self::$session_identifier !== null);
		
		if ($do_reopen) { // When reopening the session, do not send cookies

			$arr_session_options = ['use_only_cookies' => false, 'use_cookies' => false, 'use_trans_sid' => false, 'cache_limiter' => ''];
		} else {
			
			$is_secure = (SERVER_SCHEME == URI_SCHEME_HTTPS ? true : false);
			
			// See https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie for info on '__Host-' prefix and 'Partitioned'

			$arr_session_options = [];
			$arr_cookie_options = ['lifetime' => 0, 'path' => '/', 'domain' => null, 'httponly' => true, 'secure' => $is_secure, 'samesite' => ($is_secure ? 'None; Partitioned' : null)];
			
			session_set_cookie_params($arr_cookie_options);
			
			self::$session_identifier = generateToken(12); // SESSION - REQUEST: uniqueness to check multiple/parallel threads
			session_name(($is_secure ? '__Host-' : '').'1100CC');
		}
		
		try {
			session_start($arr_session_options); // SESSION - PASSPORT: 
		} catch (Exception $e) {
			// Reopening sessions is not really possible at the moment after sending output
		}
		
		self::$num_session_open = 1;
		
		$_SESSION['session'] = self::$session_identifier; // Set identifier to indicate last session request
		
		self::checkFeedbackKey();
		
		if (!$do_reopen) {
			
			$_SESSION['count'] += 1;
			
			if (!isset($_SESSION['token'])) {
				
				self::$session_token = generateToken(32); // SESSION - DNA: CSRF / test request validity 
				$_SESSION['token'] = self::$session_token;
			} else {
				
				static::checkSessionToken();
			}
		}

		ignore_user_abort(false);
	}
	
	public static function stopSession() {
		
		if (self::$num_session_open != 1) {
			
			self::$num_session_open--;
			return;
		}
		
		session_write_close();
		self::$num_session_open = 0;

		ignore_user_abort(true); // Ignore user abort so we can run our own stuff
	}
	
	public static function rotateSession($do_token = false) {
		
		session_regenerate_id(true); // Force new session ID on privilege change / login (CWE-384).
		
		if ($do_token) { // By default, do not rotate the token, it adds no CSRF protection and breaks other instances of the session.
			
			self::$session_token = generateToken(32);
			$_SESSION['token'] = self::$session_token;
		}
	}
	
	public static function terminateSession($do_destroy = false) {
		
		$_SESSION = [];
		
		if ($do_destroy) {
			session_destroy();
		}
	}
	
	public static function checkSession() {
		
		if (isset($_SESSION['session']) && $_SESSION['session'] == SiteStartEnvironment::$session_identifier) {
			return true;
		}
		
		return false;
	}
	
	public static function checkSessionToken() { // CSRF
		
		if (static::getRequestState() == static::REQUEST_INDEX && variableHasValue($_SERVER['REQUEST_METHOD'], 'GET', 'HEAD', 'OPTIONS')) { // Check token only on state change requests (i.e. not simple GET-like)
			return;
		}
		
		$str_check = ($_SERVER['HTTP_1100CC_TOKEN'] ?? $_POST['token'] ?? '');
		
		if ($str_check === '' || !hash_equals($_SESSION['token'], $str_check)) {
			
			// Send the live token back with the error. Possibly the client has: a token from an old stale/emptied session, sent two requests near simultaneously, #2 is session-blocking, request one starts fresh session with new token, request two now uses that session but already sent old token.
			$obj = Response::getObject();
			$obj->token = $_SESSION['token'];
			$obj->retry_request = true;
			
			error(Labels::getSystemLabel('msg_request_invalid_token'), TROUBLE_INVALID_REQUEST,
				(STATE == STATE_DEVELOPMENT || getLabel('show_system_errors', 'D', true) ? LOG_BOTH : LOG_CLIENT),
				'Session: '.$_SESSION['token'].EOL_1100CC.'Client: '.$str_check.EOL_1100CC.'Request: '.$_SERVER['REQUEST_METHOD']
			);
		}
	}

	public static function getSessionID($this_request = false) {
		
		if ($this_request) { // Return identifier for this request
			return self::$session_identifier;
		} else {
			return (session_id() ?: null);
		}
	}
	
	public static function getSessionToken($this_request = false) {
		
		if ($this_request) { // Return token when reset in this request
			return self::$session_token;
		} else {
			return ($_SESSION['token'] ?? null);
		}
	}

	public static function setCookie($name, $value, $include_sub_domains = false) {
		
		if (Response::isSent()) {
			return;
		}
		
		$is_secure = (SERVER_SCHEME == URI_SCHEME_HTTPS ? true : false);
		
		$arr_cookie_options = ['expires' => 0, 'path' => '/', 'domain' => ($include_sub_domains ? SERVER_NAME : null), 'httponly' => true, 'secure' => $is_secure, 'samesite' => ($is_secure ? 'None; Partitioned' : null)];
		
		setcookie($name, $value, $arr_cookie_options);
	}

	public static function setMaterial() {
		
		require('js_css.php');
		$arr_core_self = $arr;
		require(DIR_SITE.'js_css.php');
		$arr_site_self = $arr;
		
		foreach ($arr_core_self[self::MATERIAL_JS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_JS][$value] = $value;
		}
		foreach ($arr_core_self[self::MATERIAL_CSS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_CSS][$value] = $value;
		}
		if (isset($arr_core[self::MATERIAL_JS])) {
			foreach ($arr_core[self::MATERIAL_JS] as $value) { // Set in SITE
				self::$arr_material[self::MATERIAL_JS][$value] = $value;
			}
		}
		if (isset($arr_core[self::MATERIAL_CSS])) {
			foreach ($arr_core[self::MATERIAL_CSS] as $value) { // Set in SITE
				self::$arr_material[self::MATERIAL_CSS][$value] = $value;
			}
		}
		
		self::$arr_material[self::MATERIAL_CSS]['modules'] = 'modules';
		self::$arr_material[self::MATERIAL_JS]['modules'] = 'modules';
		
		foreach ($arr_site[self::MATERIAL_JS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_JS][$value] = DIR_SITE.$value;
		}
		foreach ($arr_site[self::MATERIAL_CSS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_CSS][$value] = DIR_SITE.$value;
		}
		foreach ($arr_site_self[self::MATERIAL_JS] as $value) { // Set in SITE
			self::$arr_material[self::MATERIAL_JS][$value] = DIR_SITE.$value;
		}
		foreach ($arr_site_self[self::MATERIAL_CSS] as $value) { // Set in SITE
			self::$arr_material[self::MATERIAL_CSS][$value] = DIR_SITE.$value;
		}
				
		foreach ($arr_site_storage[self::MATERIAL_JS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_JS][$value] = DIR_SITE_STORAGE.$value;
		}
		foreach ($arr_site_storage[self::MATERIAL_CSS] as $value) { // Set in CORE
			self::$arr_material[self::MATERIAL_CSS][$value] = DIR_SITE_STORAGE.$value;
		}
		if (isset($arr_site_storage_self[self::MATERIAL_JS])) {
			foreach ($arr_site_storage_self[self::MATERIAL_JS] as $value) { // Set in SITE
				self::$arr_material[self::MATERIAL_JS][$value] = DIR_SITE_STORAGE.$value;
			}
		}
		if (isset($arr_site_storage_self[self::MATERIAL_CSS])) {
			foreach ($arr_site_storage_self[self::MATERIAL_CSS] as $value) { // Set in SITE
				self::$arr_material[self::MATERIAL_CSS][$value] = DIR_SITE_STORAGE.$value;
			}
		}
		
		$arr_extra = Settings::get('material');
		
		if (isset($arr_extra)) {
			
			if (isset($arr_extra[self::MATERIAL_CSS])) {
				foreach ($arr_extra[self::MATERIAL_CSS] as $value) {
					self::$arr_material[self::MATERIAL_CSS][$value] = $value; // Here value includes path
				}
			}
			if (isset($arr_extra[self::MATERIAL_JS])) {
				foreach ($arr_extra[self::MATERIAL_JS] as $value) {
					self::$arr_material[self::MATERIAL_JS][$value] = $value; // Here value includes path
				}
			}
		}
	}
	
	public static function getMaterial($mode_material) {
		
		return self::$arr_material[$mode_material];
	}
	
	public static function checkLanguage() {
		
		if (IS_CMS) {
			
			$arr_language_default = cms_language::getDefaultLanguage();
			self::setContext(self::CONTEXT_LANGUAGE, $arr_language_default['lang_code']);
			
			return;
		}
		
		$str_language_default = Settings::getShare('language_'.SERVER_NAME_SITE_NAME);
		
		if (!$str_language_default) {
			
			$arr_language_default = cms_language::getDefaultLanguage(SERVER_NAME_SITE_NAME);
			$str_language_default = $arr_language_default['lang_code'];
			Settings::setShare('language_'.SERVER_NAME_SITE_NAME, $str_language_default, 3600);
		}
		
		self::$str_language_default = $str_language_default;
		
		if (self::getModifierVariables('language')) {
			
			$arr_language = cms_language::getLanguage(self::getModifierVariables('language'));
			$str_language_pick = ($arr_language['lang_code'] ?? null);

			if ($str_language_pick) {
				
				self::setContext(self::CONTEXT_LANGUAGE, $str_language_pick);
				SiteEndEnvironment::setModifierVariable('language', $str_language_pick);
			}
		}
		
		if (!self::getContext(self::CONTEXT_LANGUAGE)) {
			self::setContext(self::CONTEXT_LANGUAGE, $str_language_default);
		}
	}
	
	public static function checkLanguageSession() {
		
		if (IS_CMS) {
			
			if (isset($_SESSION['LANGUAGE_SYSTEM'])) {
				self::setContext(self::CONTEXT_LANGUAGE, $_SESSION['LANGUAGE_SYSTEM']);
			} else if (!empty($_SESSION['CUR_USER']['lang_code'])) {
				self::setContext(self::CONTEXT_LANGUAGE, $_SESSION['CUR_USER']['lang_code']);
			}
			
			return;
		}
		
		if (SiteEndEnvironment::getModifierVariables('language')) { // Successful override
			
			$str_language = SiteEndEnvironment::getModifierVariables('language');
			self::setLanguageSession($str_language);
			
			if ($str_language == self::$str_language_default) {
				SiteEndEnvironment::setModifierVariable('language', null);
			}
		} else if (self::getModifierVariables('language')) { // Unsuccessful override
			
			self::setLanguageSession(false);
		}
		
		if (isset($_SESSION['LANGUAGE'.($_SESSION['USER_ID'] ? '_USER' : '_SYSTEM')])) {
			self::setContext(self::CONTEXT_LANGUAGE, $_SESSION['LANGUAGE'.($_SESSION['USER_ID'] ? '_USER' : '_SYSTEM')]);
		} else if (!empty($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['lang_code'])) {
			self::setContext(self::CONTEXT_LANGUAGE, $_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['lang_code']);
		}
	}
	
	public static function setLanguageSession($str_language = false) {
		
		if (!$str_language) {
			
			unset($_SESSION['LANGUAGE'.($_SESSION['USER_ID'] ? '_USER' : '_SYSTEM')]);
			return;
		}
		
		$_SESSION['LANGUAGE'.($_SESSION['USER_ID'] ? '_USER' : '_SYSTEM')] = $str_language;
	}
	
	public static function setLanguagePreference($str_language) {
		
		// Indicate a preferred langauge, if not overidden by session
		
		if (isset($_SESSION['LANGUAGE'.($_SESSION['USER_ID'] ? '_USER' : '_SYSTEM')]) || !empty($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['lang_code'])) {
			return;
		}
		
		self::setContext(self::CONTEXT_LANGUAGE, $str_language);
	}
	
	public static function getBasePath($num_pop_length = 0, $is_relative = true) {
	
		$arr_base = ($num_pop_length && count(self::getDirectoryClosure()) ? array_slice(self::getDirectoryClosure(), 0, -$num_pop_length) : self::getDirectoryClosure());

		return (!$is_relative ? URL_BASE_HOME : '/').(count($arr_base) ? implode('/', $arr_base).'/' : '');
	}
	
	public static function getPageURL($str_name = false, $num_sub_dir = 0, $is_relative = true) {
	
		return self::getBasePath($num_sub_dir, $is_relative).($str_name ? $str_name : self::getPage('name'));
	}
			
	public static function getModuleURL($id, $str_name = false, $num_sub_dir = 0, $is_relative = true, $arr_vars_page = []) {
	
		return self::getBasePath($num_sub_dir, $is_relative).($str_name ? $str_name : self::getPage('name')).'.p/'.($arr_vars_page ? implode('/', $arr_vars_page).'/' : '').$id.'.m/';
	}
	
	public static function getShortcutURL($str_name, $is_root = true, $num_sub_dir = 0, $is_relative = true, $arr_vars_page = []) {
		
		if ($is_root) {
			return (!$is_relative ? URL_BASE_HOME : '/').$str_name.'.s/'.($arr_vars_page ? implode('/', $arr_vars_page).'/' : '');
		} else {
			return self::getBasePath($num_sub_dir, $is_relative).$str_name.'.s/'.($arr_vars_page ? implode('/', $arr_vars_page).'/' : '');
		}
	}
	
	public static function getShortestModuleURL($id, $str_name = false, $str_root_name = false, $is_root = null, $num_sub_dir = 0, $is_relative = true, $arr_vars_page = []) {
		
		if ($str_root_name) {
			return static::getShortcutURL($str_root_name, $is_root, $num_sub_dir, $is_relative, $arr_vars_page);
		} else {
			return static::getModuleURL($id, $str_name, $num_sub_dir, $is_relative, $arr_vars_page);
		}
	}
	
	public static function getCacheURL($type, $arr_options, $str_url, $target = DIR_HOME) {
	
		$cache = new FileCache($type, (array)$arr_options, $str_url, $target);
		$cache->generate();			
		
		return ($target == DIR_HOME && IS_CMS ? URL_BASE_HOME : '/').'cache/'.$type.'/'.$cache->getOptionsString().'/'.$cache->getURLString();
	}
	
	public static function checkURLLocal($str_url, $str_url_base = URL_BASE_HOME) { // URL remains on this host
		
		if (!is_string($str_url)) {
			return false;
		}
		
		if (strStartsWith($str_url, $str_url_base)) {
			return true;
		}
		
		return ($str_url === '/' || (bool)preg_match('/^\/[^\/\\\\\x00-\x20]/', $str_url)); // Also check first two possible browser-formatted characters
	}
	
	public static function isProcess() {
		
		return (PHP_SAPI == 'cli');
	}
	
	public static function checkCookieSupport() {
		
		if (isset($_SESSION['count']) && $_SESSION['count'] > 1) { // Check for cookie support
			return true;
		} else if (self::isProcess() || self::getRequestState() == SiteStartEnvironment::REQUEST_API) { // No cookie support available
			return false;
		}
		
		$str_url = '/'.str_replace(URL_BASE, '', $_SERVER['HTTP_REFERER']);
		Labels::setVariable('url', $str_url);
		
		Log::setHeader(getLabel('msg_no_cookie_support'));
		message(getLabel('msg_enable_cookies'), 'SORRY', LOG_CLIENT, false, 'mediate', 20000);
		
		Response::stop(function() {
			
				$obj = Log::addToObject(Response::getObject());
				$page = new ExitPage($obj->message, 'cookie', 'cookie');
				
				return $page->getPage();
			}, Log::addToObject(Response::getObject())
		);
	}
	
	public static function getRequestState() {

		if (SiteStartEnvironment::getAPI()) { // API calls
			return static::REQUEST_API;
		} else if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') { // Ajax and ajax file uploads
			return static::REQUEST_COMMAND;
		} else if (!empty($_FILES) || !empty($_POST['is_download'])) { // Plain file upload or download
			return static::REQUEST_DOWNLOAD;
		}
		
		return static::REQUEST_INDEX; // Direct page request
	}
	
	public static function checkRequestOptions() {
		
		if (isset($_SERVER['HTTP_ORIGIN']) && static::getRequestState() == static::REQUEST_API) {

			Response::addHeaders('Access-Control-Allow-Origin: *');
			
			if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
				
				Response::addHeaders([
					'Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS',
					'Access-Control-Allow-Headers: *'
				]);
				
				header($_SERVER['SERVER_PROTOCOL'].' 204 No Content');
				
				Response::stop('', '');
			}
		}
	}
		
	public static function getRequestOutputFormat($arr_formats) {
		
		$queue = new SplPriorityQueue();
		
		foreach (preg_split('#,\s*#', $_SERVER['HTTP_ACCEPT']) as $accept) {
			
			$arr_split = preg_split('#;\s*q=#', $accept, 2);
			
			$queue->insert($arr_split[0], isset($arr_split[1]) ? (float)$arr_split[1] : 1.0);
		}
		
		foreach ($queue as $mime) {
			
			if (in_array($mime, $arr_formats)) {
				return $mime;
			}
		}
		
		return false;
	}
}
