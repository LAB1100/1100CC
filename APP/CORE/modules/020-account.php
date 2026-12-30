<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class account extends base_module {

	public static function moduleProperties() {
		static::$label = getLabel('lbl_account');
		static::$parent_label = getLabel('lbl_users');
	}
	
	public static function moduleVariables() {
		
		$return = '<input type="checkbox" name="allow_name" value="1" title="'.getLabel('lbl_allow').' '.getLabel('lbl_name').'" />';
		$return .= '<input type="checkbox" name="allow_uname" value="1" title="'.getLabel('lbl_allow').' '.getLabel('lbl_uname').'" />';
		
		return $return;
	}
	
	public static $arr_external_modules = [];
	
	public function getExternalModule($module) {
		
		getModuleConfiguration('accountSettings');
				
		return self::$arr_external_modules[$module];
	}
	
	public function contents() {
		
		$return = '';
	
		if ($this->arr_query[0] == 'update') {
		
			user_management::confirmUser('update', $this->arr_query[1], $this->arr_query[2]);
					
			$return .= '<h1>'.getLabel('lbl_account').'</h1>';
			
			$return .= '<section class="info attention">'.getLabel('msg_account_update_confirmed').'</section>';
			
		} else {
			
			$arr_languages = cms_language::getLanguageSelectable();
						
			$arr_settings = getModuleConfiguration('accountSettings');
				
			$return .= '<h1>Account Setup</h1>
			<form id="f:account:account_update-0" autocomplete="on">
				<fieldset><ul>
					<li><label>'.getLabel('lbl_name_display').'</label>'.($this->arr_variables['allow_name'] ? '<input name="name" type="text" value="'.strEscapeHTML($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['name']).'" />' : '<span>'.strEscapeHTML($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['name']).'</span>').'</li>
					<li><label>'.getLabel('lbl_username').'</label>'.($this->arr_variables['allow_uname'] ? '<input name="uname" type="text" value="'.strEscapeHTML($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['uname']).'" />' : '<span>'.strEscapeHTML($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['uname']).'</span>').'</li>
					<li><label>'.getLabel('lbl_email').'</label><input name="email" type="text" value="'.strEscapeHTML($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['email']).'" /></li>
					<li><label>'.getLabel('lbl_password_current').'</label><input name="password_current" type="password" autocomplete="current-password" /></li>
					'.($arr_languages ? '<li><label>'.getLabel('lbl_language').'</label>'.self::createLanguageMenu($arr_languages, $_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['lang_code']).'</li>' : '').'
					<li><label>'.getLabel('lbl_password').'</label><input name="password" id="password" type="password" autocomplete="off" /></li>
					<li><label>'.getLabel('lbl_confirmation').'</label><input name="password_confirm" type="password" /></li>';
				
					foreach ($arr_settings as $arr_setting) {
						foreach ($arr_setting['values']() as $label => $html) {
							$return .= '<li><label>'.$label.'</label><div>'.$html.'</div></li>';
						}
					}
					
					$return .= '<li><label></label><input type="submit" value="'.getLabel('lbl_update').'" /></li>
				</ul></fieldset>
			</form>';
			
			$this->validate = ['name' => 'required', 'uname' => 'required', 'email' => 'required', 'password_confirm' => ['equalTo' => '#password']];
		}
		
		return $return;
	}
	
	public static function css() {
	
		$return = '.account .select input[name=lang_code] + span > img { margin-right: 4px; }';
		
		return $return;
	}
	
	public static function js() {
	
		$return = "";
		
		return $return;
	}

	public function commands($method, $id, $value = "") {
	
		// QUERY
		
		if ($method == "account_update") {
			
			$arr_user = $_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')];
			
			$is_identity_change = ($_POST['password'] || $_POST['email'] != $arr_user['email'] || ($this->arr_variables['allow_uname'] && $_POST['uname'] != $arr_user['uname']));
			
			if ($is_identity_change && !HomeLogin::checkPassword($_POST['password_current'])) {
				error(getLabel('msg_account_password_current_incorrect'), TROUBLE_ERROR, LOG_CLIENT);
			}
			
			if ($_POST['password']) {
				
				if ($_POST['password'] != $_POST['password_confirm']) {
					error(getLabel('msg_missing_information'));
				}
				
				static::checkPasswordStrength($_POST['password']);
			}
						
			$arr_update = ['email' => $_POST['email']];
			if ($this->arr_variables['allow_name']) {
				$arr_update['name'] = $_POST['name'];
			}
			if ($this->arr_variables['allow_uname']) {
				$arr_update['uname'] = $_POST['uname'];
			}
			
			$str_url = SiteStartEnvironment::getModuleURL($this->mod_id, false, 0, false).'update/';
									
			$update_user = user_management::updateUser($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['id'], true, $arr_update, $_POST['password'], $str_url);
			
			if ($_POST['password']) {
				HomeLogin::renewLogin();
			}
			
			if ($_POST['lang_code']) {
				
				$arr_language = cms_language::getLanguage($_POST['lang_code']);
				
				if ($arr_language['is_user_selectable']) {
					user_management::updateUserData($_SESSION['CUR_USER'][DB::getTableName('TABLE_USERS')]['id'], ['lang_code' => $_POST['lang_code']]);
				}
			}
			
			foreach (getModuleConfiguration('accountSettings') as $arr_setting) {
				$arr_setting['update']($_POST);
			}
					
			$this->message = true;
		}
	}
	
	public static function createLanguageMenu($arr_languages, $selected = '') {
	
		$return = '<ul class="select">';
		
			foreach($arr_languages as $lang_code => $arr_language) {	
					
				$return .= '<li><label><input type="radio" name="lang_code" value="'.$arr_language['lang_code'].'"'.($lang_code == $selected ? ' checked="checked"' : '').' /><span>'.$arr_language['label'].'</span></label></li>';
			}
			
		$return .= '</ul>';
		
		return $return;
	}
	
	public static function checkPasswordStrength($str_password) {
		
		$has_strength = Settings::get('hook_user_password_strength', null, [$str_password]);
		
		if ($has_strength !== null) {
			
			if (!$has_strength) { // Errors can also be thrown in the hook
				error(getLabel('msg_account_password_weak'), TROUBLE_ERROR, LOG_CLIENT);
			}
			
			return true;
		}
		
		$has_strength = checkPasswordStrength($str_password);
		
		if (!$has_strength) {
			error(getLabel('msg_account_password_weak'), TROUBLE_ERROR, LOG_CLIENT);
		}
		
		return true;
	}
	
	public static function findAccount() {
	
		return pages::getClosestModule('account', SiteStartEnvironment::getDirectory('id'), SiteStartEnvironment::getPage('id'));
	}
}
