<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

DB::setTable('TABLE_BLOG_POST_COMMENTS', DB::$database_home.'.data_blog_post_comments');

class cms_blog_post_comments extends base_module {

	public static function moduleProperties() {
		static::$label = getLabel('lbl_blog_comments');
		static::$parent_label = getLabel('ttl_data');
	}
	
	public static function widgetProperties() {
		return [
			'widgetBlogPostComments' => ['label' => getLabel('lbl_blog_comments')]
		];
	}
	
	public static function logUserLocations() {
		return [
			'TABLE_BLOG_POST_COMMENTS' => 'log_user_id'
		];
	}
	
	public static function widgetBlogPostComments() {
		
		$arr_blog_posts = self::getBlogComments(false, 10);
		$return = '';
		
		if (!$arr_blog_posts) {
			
			Labels::setVariable('name', getLabel('lbl_blog_comments'));

			$return .= '<section class="info">'.getLabel('msg_no', 'L', true).'</section>';
		} else {
					
			$return .= '<table class="list">
				<thead>
					<tr>
						<th class="limit"><span>'.getLabel('lbl_blog_post').'</span></th>
						<th class="limit"><span>'.getLabel('lbl_name').'</span></th>
						<th class="limit max"><span>'.getLabel('lbl_comment').'</span></th>
						<th><span>'.getLabel('lbl_date').'</span></th>
					</tr>
				</thead>
				<tbody>';
					foreach ($arr_blog_posts as $arr_blog_post) {
						
						$return .= '<tr id="x:cms_blog_post_comments:blog_post_comment_id-'.$arr_blog_post['id'].'" class="popup" data-method="blog_post_comment_info">
							<td>'.strEscapeHTML($arr_blog_post['blog_post_title']).'</td>
							<td>'.strEscapeHTML($arr_blog_post['name']).'</td>
							<td>'.strEscapeHTML($arr_blog_post['body']).'</td>
							<td>'.date('d-m-\'y H:i', strtotime($arr_blog_post['added'])).'</td>
						</tr>';
					}
				$return .= '</tbody>
			</table>';
		}
			
		return $return;
	}
	
	public function contents() {
		
		$return = '<div class="section"><h1>'.self::$label.'</h1>
			<div>';
					
			$return .= '<form class="options">
				<label>'.getLabel('lbl_blog').':</label><select name="blog" id="y:cms_blog_post_comments:get_blog_posts-0">'.cms_general::createDropdown(cms_blogs::getBlogs(), 0, true, 'name').'</select>
				<label>'.getLabel('lbl_blog_post').':</label><select name="post"></select>
			</form>';

			$return .= '<table class="display" id="d:cms_blog_post_comments:data_blog_post_comments-0">
				<thead> 
					<tr>				
						<th class="limit"><span>'.getLabel('lbl_blog').'</span></th>
						<th class="limit"><span>'.getLabel('lbl_blog_post').'</span></th>
						<th class="limit max"><span>'.getLabel('lbl_name').'</span></th>
						<th class="limit"><span>'.getLabel('lbl_comment').'</span></th>
						<th data-sort="desc-0"><span>'.getLabel('lbl_date').'</span></th>
						<th class="disable-sort menu" id="x:cms_blog_post_comments:comment_id-0" title="'.getLabel('lbl_multi_select').'">'
							.'<input type="button" class="data del msg del_blog_post_comment" value="del" />'
							.'<input type="checkbox" class="multi all" value="" />'
						.'</th>
					</tr> 
				</thead>
				<tbody>
					<tr>
						<td colspan="6" class="empty">'.getLabel('msg_loading_server_data').'</td>
					</tr>
				</tbody>
			</table>';
						
			$return .= '</div>
		</div>';
		
		return $return;
	}
		
	public static function css() {
	
		$return = '.blog-post-comment textarea[name=body] { width: 400px; height: 250px; background-color: #ffffff; }
					.blog-post-comment dl .body { padding: 10px; background-color: #f5f5f5; max-width: 1000px; overflow: auto; }';
		
		return $return;
	}
	
	public static function js() {
	
		$return = "SCRIPTER.static('#mod-cms_blog_post_comments', function(elm_scripter) {
		
			elm_scripter.on('change', 'select[name=blog]', function() {
					
				var elm_target = $('[id=d\\\:cms_blog_post_comments\\\:data_blog_post_comments-0]');
				
				COMMANDS.setData(elm_target, {blog: $(this).val()});
				$(this).quickCommand($(this).nextAll('select'));
				elm_target.dataTable('refresh');
			}).on('change', 'select[name=post]', function() {
				
				var elm_target = $('[id=d\\\:cms_blog_post_comments\\\:data_blog_post_comments-0]');
				
				COMMANDS.setData(elm_target, {blog: elm_scripter.find('select[name=blog]').val(), post: $(this).val()});
				elm_target.dataTable('refresh');
			});
		});";
		
		return $return;
	}

	public function commands($method, $id, $value = "") {
	
		// MAIN PAGE
				
		if ($method == "get_blog_posts") {
			
			$this->html .= cms_general::createDropdown(cms_blog_posts::getBlogPosts($value), 0, true, 'title');
		}
		
		// POPUP
				
		if ($method == "blog_post_comment_info" && $id) {
			
			$arr_blog_post_comment = self::getBlogPostCommentSet($id);
			
			$html_comment = strEscapeHTML($arr_blog_post_comment['body']);
			$html_comment = parseBody($html_comment);
			
			$return = '<div class="blog-post-comment">
				<div class="record"><dl>
					<div>
						<dt>'.getLabel('lbl_blog_post').'</dt>
						<dd><strong>'.strEscapeHTML($arr_blog_post_comment['blog_post_title']).'</strong></dd>
					</div>
					<div>
						<dt>'.getLabel('lbl_blog').'</dt>
						<dd>'.strEscapeHTML($arr_blog_post_comment['blog_names']).'</dd>
					</div>
					<div>
						<dt>'.getLabel('lbl_name').'</dt>
						<dd>'.strEscapeHTML($arr_blog_post_comment['name']).'</dd>
					</div>
					<div>
						<dt>'.getLabel('lbl_date').'</dt>
						<dd>'.date('d-m-Y h:i', strtotime($arr_blog_post_comment['added'])).'</dd>
					</div>
					<div>
						<dt>'.getLabel('lbl_comment').'</dt>
						<dd><div class="body">'.$html_comment.'</div></dd>
					</div>
				</dl></div>
			</div>';
			
			$this->html = $return;
		}
		
		if ($method == "edit_blog_post_comment" && $id) {
			
			$arr_blog_post_comment = self::getBlogPostCommentSet($id);
			
			$mode = "update_blog_post_comment";
														
			$return = '<form class="blog-post-comment" data-method="'.$mode.'">
				<fieldset><ul>
					<li>
						<label>'.getLabel('lbl_blog_post').'</label>
						<div><strong>'.strEscapeHTML($arr_blog_post_comment['blog_post_title']).'</strong></div>
					</li>
					<li>
						<label>'.getLabel('lbl_blog').'</label>
						<div>'.strEscapeHTML($arr_blog_post_comment['blog_names']).'</div>
					</li>
					<li>
						<label>'.getLabel('lbl_name').'</label>
						<div><input type="text" name="name" value="'.strEscapeHTML($arr_blog_post_comment['name']).'" /></div>
					</li>
					<li>
						<label>'.getLabel('lbl_date').'</label>
						<div>'.cms_general::createDefineDate($arr_blog_post_comment['added'], 'added', false).'</div>
					</li>
					<li>
						<label>'.getLabel('lbl_comment').'</label>
						<div><textarea name="body">'.strEscapeHTML($arr_blog_post_comment['body']).'</textarea></div>
					</li>
				</ul></fieldset>
			</form>';
			
			$this->html = $return;
			$this->validate = ['name' => 'required', 'added' => 'required', 'body' => 'required'];
		}
		
		// POPUP INTERACT
						
		// DATATABLE
					
		if ($method == "data_blog_post_comments") {
			
			$arr_sql_columns = [DBFunctions::group2String('b.name'), 'p.title', 'c.name', 'c.body', 'c.added'];
			$arr_sql_columns_search = ['b.name', 'p.title', 'c.name', 'c.body', DBFunctions::castAs('c.added', DBFunctions::CAST_TYPE_STRING)];
			$arr_sql_columns_as = [DBFunctions::group2String('b.name').' AS blog_names', 'p.title', 'c.name', 'c.body', 'c.added', 'c.id'];
			
			$sql_table = DB::getTable('TABLE_BLOG_POST_COMMENTS')." c";
			$sql_where = '';
			
			if ($value) {
				if ($value['post']) {
					$sql_where = "c.blog_post_id = ".(int)$value['post'];
				} else if ($value['blog']) {
					$sql_table .= " JOIN ".DB::getTable('TABLE_BLOG_POST_LINK')." lsel ON (lsel.blog_post_id = c.blog_post_id AND lsel.blog_id = ".(int)$value['blog'].")";
				}
			}

			$sql_index = 'c.id';
			$sql_index_body = 'c.id, p.id';
			
			$sql_table .= "
				LEFT JOIN ".DB::getTable('TABLE_BLOG_POSTS')." p ON (p.id = c.blog_post_id)
				LEFT JOIN ".DB::getTable('TABLE_BLOG_POST_LINK')." l ON (l.blog_post_id = p.id)
				LEFT JOIN ".DB::getTable('TABLE_BLOGS')." b ON (b.id = l.blog_id)
			";
			
			$arr_datatable = cms_general::prepareDataTable($arr_sql_columns, $arr_sql_columns_search, $arr_sql_columns_as, $sql_table, $sql_index, '', $sql_index_body, $sql_where);
			
			while ($arr_row = $arr_datatable['result']->fetchAssoc())	{

				$arr_data = [];
				
				$arr_data['id'] = 'x:cms_blog_post_comments:blog_post_comment_id-'.$arr_row['id'];
				$arr_data['class'] = 'popup';
				$arr_data['attr']['data-method'] = 'blog_post_comment_info';
				
				$arr_data[] = strEscapeHTML($arr_row['blog_names']);
				$arr_data[] = strEscapeHTML($arr_row['title']);
				$arr_data[] = strEscapeHTML($arr_row['name']);
				$arr_data[] = strEscapeHTML($arr_row['body']);
				$arr_data[] = date('d-m-Y h:i', strtotime($arr_row['added']));
				$arr_data[] = '<input type="button" class="data edit popup edit_blog_post_comment" value="edit" /><input type="button" class="data del msg del_blog_post_comment" value="del" /><input class="multi" value="'.$arr_row['id'].'" type="checkbox" />';
				
				$arr_datatable['output']['data'][] = $arr_data;
			}
			
			$this->data = $arr_datatable['output'];
		}
							
		// QUERY
			
		if ($method == "update_blog_post_comment" && $id) {
			
			if (!$_POST['name'] || !$_POST['added'] || !$_POST['body']) {
				error(getLabel('msg_missing_information'));
			}
			
			$res = DB::query("UPDATE ".DB::getTable('TABLE_BLOG_POST_COMMENTS')."
				SET name = '".DBFunctions::strEscape($_POST['name'])."', body = '".DBFunctions::strEscape($_POST['body'])."', added = '".date('Y-m-d H:i:s', strtotime($_POST['added'].' '.$_POST['added_t']))."'
				WHERE id = ".(int)$id."
			");
			
			$this->refresh_table = true;
			$this->message = true;
		}
			
		if ($method == "del_blog_post_comment" && $id) {
			
			$arr_ids = arrParseRecursive((array)$id, TYPE_INTEGER);
			
			$res = DB::query("DELETE FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')."
				WHERE id IN (".arr2String($arr_ids, ',').")
			");
		
			$this->refresh_table = true;
			$this->message = true;
		}
	}
	
	public static function getBlogComments($blog_id = 0, $limit = false) {
	
		$arr = [];
		
		if ($blog_id) {
			
			$res = DB::query("SELECT
				c.id, c.blog_post_id, c.name, c.body, c.added, p.title AS blog_post_title
					FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')." c
					JOIN ".DB::getTable('TABLE_BLOG_POST_LINK')." l ON (l.blog_post_id = c.blog_post_id AND l.blog_id = ".(int)$blog_id.")
					LEFT JOIN ".DB::getTable('TABLE_BLOG_POSTS')." p ON (p.id = c.blog_post_id)
				ORDER BY c.added DESC
				".($limit ? "LIMIT ".(int)$limit : "")."
			");
		} else {
			
			$res = DB::query("SELECT
				c.id, c.blog_post_id, c.name, c.body, c.added, p.title AS blog_post_title, ".DBFunctions::group2String('b.name')." AS blog_names
					FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')." c
					LEFT JOIN ".DB::getTable('TABLE_BLOG_POSTS')." p ON (p.id = c.blog_post_id)
					LEFT JOIN ".DB::getTable('TABLE_BLOG_POST_LINK')." l ON (l.blog_post_id = c.blog_post_id)
					LEFT JOIN ".DB::getTable('TABLE_BLOGS')." b ON (b.id = l.blog_id)
				GROUP BY c.id, p.id
				ORDER BY c.added DESC
				".($limit ? "LIMIT ".(int)$limit : "")."
			");
		}
							
		while ($arr_row = $res->fetchAssoc()) {
			
			$arr[$arr_row['id']] = $arr_row;
		}
		
		return $arr;
	}
				
	public static function getBlogPostComments($blog_post_id) {
	
		$arr = [];
		
		$res = DB::query("SELECT
			c.id, c.blog_post_id, c.name, c.body, c.added
				FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')." c
			WHERE c.blog_post_id = ".(int)$blog_post_id."
			ORDER BY c.added DESC
		");
							
		while ($arr_row = $res->fetchAssoc()) {
			
			$arr[$arr_row['id']] = $arr_row;
		}
		
		return $arr;
	}
	
	public static function getBlogPostCommentSet($blog_post_comment_id) {
		
		$res = DB::query("SELECT
			c.*,
			p.title AS blog_post_title,
			".DBFunctions::group2String('b.name')." AS blog_names
				FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')." c
				LEFT JOIN ".DB::getTable('TABLE_BLOG_POSTS')." p ON (p.id = c.blog_post_id)
				LEFT JOIN ".DB::getTable('TABLE_BLOG_POST_LINK')." l ON (l.blog_post_id = p.id)
				LEFT JOIN ".DB::getTable('TABLE_BLOGS')." b ON (b.id = l.blog_id)
			WHERE c.id = ".(int)$blog_post_comment_id."
			GROUP BY c.id, p.id
		");
		
		$arr_row = $res->fetchAssoc();
		
		return $arr_row;
	}
	
	public static function getBlogPostComment($blog_post_comment_id) {
	
		$res = DB::query("SELECT c.*
				FROM ".DB::getTable('TABLE_BLOG_POST_COMMENTS')." c
			WHERE c.id = ".(int)$blog_post_comment_id."
		");
								
		$arr_row = $res->fetchAssoc();
	
		return $arr_row;
	}
}
