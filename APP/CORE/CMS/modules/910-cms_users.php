<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

DB::setTable('TABLE_CORE_USERS', DB::$database_core.'.core_users');
DB::setTable('TABLE_CMS_USERS', DB::$database_cms.'.cms_users');

class cms_users extends base_module {

	public static function moduleProperties() {
		static::$label = getLabel('ttl_cms_users');
		static::$parent_label = getLabel('ttl_settings');
	}
	
	public function contents() {
	
		$return = '<div class="section"><h1 id="x:cms_users:new-0"><span>'.self::$label.'</span><input type="button" class="data add popup user_add" value="add" /></h1>
		<div class="section-body">';
		
			$return .= '<table class="list">
				<thead>
					<tr>
						<th class="max"><span>'.getLabel('lbl_name').'</span></th>
						<th><span>'.getLabel('lbl_username').'</span></th>
						<th><span>'.getLabel('lbl_email').'</span></th>
						<th></th>
					</tr>
				</thead>
				<tbody>';
					
					$arr_users = self::getCMSUsers();
				
					foreach ($arr_users as $user_id => $arr_user) {
						
						$return .= '<tr id="x:cms_users:user_id-'.$user_id.'">
							<td>'.strEscapeHTML($arr_user['name']).'</td>
							<td>'.strEscapeHTML($arr_user['uname']).'</td>
							<td>'.strEscapeHTML($arr_user['email']).'</td>
							<td><input type="button" class="data edit popup user_edit" value="edit" />'.($_SESSION['CORE'] ? '<input type="button" class="data del msg user_del" value="del" />' : '').'</td>
						</tr>';
					}
				$return .= '</tbody>
			</table>';
		
		$return .= '</div></div>';
		
		return $return;
	}
	
	public static function css() {
	
		$return = '#frm-user .body-content { width: 600px; height: 175px; }
			#frm-user li.biography > label { vertical-align: middle; }';
		
		return $return;
	}
	
	public static function js() {
	
		$return = "$(document).on('click', '[id^=y\\\:cms_users\\\:my_edit]', function() {
				COMMANDS.popupCommand(this);
			});";
		
		return $return;
	}

	public function commands($method, $id, $value = "") {
	
		// POPUP
		
		if ($method == "user_edit" || $method == "user_add" || $method == "my_edit") {
			
			if ($method == 'my_edit') {
				
				$arr_user = self::getCMSUsers($_SESSION['USER_ID'], $_SESSION['CORE']);
				
				$mode = 'my_update';
			} else if ($id > 0) {
				
				$arr_user = self::getCMSUsers($id);

				$mode = 'user_update';
			} else {
				$mode = 'user_insert';
			}
			
			$default_lang = cms_language::getDefaultLanguage();
						
			$this->html = '<form id="frm-user" data-method="'.$mode.'">
				<fieldset><ul>
					<li>
						<label>'.getLabel('lbl_name').'</label>
						<div><input type="text" name="name" value="'.strEscapeHTML($arr_user['name']).'" /></div>
					</li>
					<li>
						<label>'.getLabel('lbl_username').'</label>
						<div><input type="text" name="uname" value="'.strEscapeHTML($arr_user['uname']).'" /></div>
					</li>
					<li>
						<label>'.getLabel('lbl_image').'</label>
						<div>'.cms_general::createImageSelector($arr_user['img']).'</div>
					</li>
					<li>
						<label>'.getLabel('lbl_language').'</label>
						<div><select name="lang_code">'.cms_general::createDropdown(cms_language::getLanguage(), ($arr_user['lang_code'] ?: $default_lang['lang_code']), false, 'label', 'lang_code').'</select></div>
					</li>
					<li>
						<label>'.getLabel('lbl_email').'</label>
						<div><input type="text" name="email" value="'.strEscapeHTML($arr_user['email']).'" /></div>
					</li>
					'.($mode == 'my_update' || ($mode == 'user_update' && !$_SESSION['CORE']) ? '<li>
						<label>'.getLabel('lbl_password_current').'</label>
						<div><input type="password" name="password_current" value="" autocomplete="current-password" /></div>
					</li>' : '').'
					<li>
						<label>'.getLabel('lbl_password').'</label>
						<div><input type="password" id="password" name="password" value="" /></div>
					</li>
					<li>
						<label>'.getLabel('lbl_confirmation').'</label>
						<div><input type="password" name="password_confirm" value="" /></div>
					</li>
				</ul>
				<hr />
				<ul>
					<li class="biography">
						<label>'.getLabel('lbl_biography').'</label>
						<div>'.cms_general::editBody($arr_user['biography'], 'biography').'</div>
					</li>
				</ul>
				<hr />
				<ul>
					<li>
						<label>'.getLabel('lbl_labeler').'</label>
						<div><input type="checkbox" name="labeler" value="1"'.($arr_user['labeler'] ? ' checked="checked"' : '').' /></div>
					</li>
				</ul></fieldset>
			</form>';
			
			$this->validate = ['name' => 'required', 'uname' => 'required', 'email' => 'required', 'password_confirm' => ['equalTo' => '#password']];
		}
				
		// QUERY
		
		if ($method == "user_del" && $id > 0) {
			
			if (!$_SESSION['CORE']) { // Core users look after everyone else
				error(getLabel('msg_not_allowed'), TROUBLE_ACCESS_DENIED, LOG_CLIENT);
			}
			
			$res = DB::query("DELETE FROM ".DB::getTable('TABLE_CMS_USERS')." WHERE id = ".(int)$id." LIMIT 1");
			
			$this->message = true;
		}
		
		if (($method == "user_update" && $id > 0) || $method == "my_update") {
		
			if (!$_POST['name'] || !$_POST['uname'] || $_POST['password'] != $_POST['password_confirm']) {
				error(getLabel('msg_missing_information'));
			}
			
			$id = ($id ?: $_SESSION['USER_ID']);
			
			$is_core = ($method == 'my_update' && $_SESSION['CORE']);
			$is_self = ($method == 'my_update' || (!$_SESSION['CORE'] && $id == $_SESSION['USER_ID'])); // Core and CMS users are numbered apart
			$arr_user = static::getCMSUsers($id, $is_core);
			
			if (!$arr_user) {
				error(getLabel('msg_missing_information'));
			}
			
			$is_identity_change = ($_POST['password'] || $_POST['uname'] != $arr_user['uname'] || $_POST['email'] != $arr_user['email']);
			
			if ($is_identity_change && ($is_self || !$_SESSION['CORE']) && !CMSLogin::checkPassword($_POST['password_current'])) { // Core users look after everyone else
				error(getLabel('msg_account_password_current_incorrect'), TROUBLE_ERROR, LOG_CLIENT);
			}
			
			if ($_POST['password'] && !checkPasswordStrength($_POST['password'])) {
				error(getLabel('msg_account_password_weak'), TROUBLE_ERROR, LOG_CLIENT);
			}
			
			$res = DB::query("UPDATE ".DB::getTable(($is_core ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))." SET
					name = '".DBFunctions::strEscape($_POST['name'])."',
					uname = '".DBFunctions::strEscape($_POST['uname'])."',
					lang_code = '".DBFunctions::strEscape($_POST['lang_code'])."',
					email = '".DBFunctions::strEscape($_POST['email'])."',
					img = '".DBFunctions::strEscape($_POST['img'])."',
					biography = '".DBFunctions::strEscape($_POST['biography'])."',
					".($_POST['password'] ? "passhash = '".DBFunctions::strEscape(generateHash($_POST['password']))."', login_identifier = NULL," : "")."
					labeler = ".DBFunctions::escapeAs($_POST['labeler'], DBFunctions::TYPE_BOOLEAN)."
				WHERE id = ".(int)$id);
			
			if ($_POST['password'] && $is_self) {
				CMSLogin::renewLogin();
			}
			
			if ($method == "user_update") {
				$this->refresh = true;
			}
			
			$this->message = true;
		}
		
		if ($method == "user_insert") {
		
			if (!$_POST['password'] || $_POST['password'] != $_POST['password_confirm'] || !$_POST['name'] || !$_POST['uname']) {
				error(getLabel('msg_missing_information'));
			}
			
			if (!checkPasswordStrength($_POST['password'])) {
				error(getLabel('msg_account_password_weak'), TROUBLE_ERROR, LOG_CLIENT);
			}
		
			$res = DB::query("INSERT INTO ".DB::getTable('TABLE_CMS_USERS')."
				(name, uname, lang_code, email, img, biography, passhash, labeler)
					VALUES
				('".DBFunctions::strEscape($_POST['name'])."', '".DBFunctions::strEscape($_POST['uname'])."', '".DBFunctions::strEscape($_POST['lang_code'])."', '".DBFunctions::strEscape($_POST['email'])."', '".DBFunctions::strEscape($_POST['img'])."', '".DBFunctions::strEscape($_POST['biography'])."', '".DBFunctions::strEscape(generateHash($_POST['password']))."', ".DBFunctions::escapeAs($_POST['labeler'], DBFunctions::TYPE_BOOLEAN).")
			");
		
			$this->refresh = true;
			$this->message = true;
		}
	}
	
	public static function getCMSUsers($cms_user_id = 0, $is_core = false) {

		$arr = [];

		$res = DB::query("SELECT *
				FROM ".DB::getTable(($is_core ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))."
			".($cms_user_id ? "WHERE id = ".(int)$cms_user_id."" : "ORDER BY id")
		);
		
		while ($arr_row = $res->fetchAssoc()) {
			
			$arr_row['labeler'] = DBFunctions::unescapeAs($arr_row['labeler'], DBFunctions::TYPE_BOOLEAN);
			
			$arr[$arr_row['id']] = $arr_row;
		}
		
		return ($cms_user_id ? current($arr) : $arr);
	}
	
	public static function getCMSUserByUsername($username, $is_core = false) {
		
		$res = DB::query("SELECT *
				FROM ".DB::getTable(($is_core ? 'TABLE_CORE_USERS' : 'TABLE_CMS_USERS'))."
			WHERE uname = '".DBFunctions::strEscape($username)."'
		");
		
		$arr = $res->fetchAssoc();
		
		if ($arr) {
			
			$arr['labeler'] = DBFunctions::unescapeAs($arr['labeler'], DBFunctions::TYPE_BOOLEAN);
			$arr['core'] = $is_core;
		}
		
		return $arr;
	}
}
