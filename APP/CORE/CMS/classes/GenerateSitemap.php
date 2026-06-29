<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class GenerateSitemap {
	
	const TARGET_ROBOTS = 'robots';
	const TARGET_LLMS = 'llms';
	
	protected $str_directory = false;
	protected $mode_format_robots = Response::OUTPUT_TEXT;
	protected $str_host_name = false;
	protected $uri_translator = false;
	protected $do_encode_url = true;
	
	protected $arr_resources = [];
	protected $arr_files = [];
	protected $arr_files_descriptions = [];
	
	protected static $num_entries_max = 20000;

	public function __construct($str_directory) {
		
		$this->str_directory = $str_directory;
	}
	
	public function setFormatMode($mode_target, $mode) {
		
		if ($mode_target == static::TARGET_ROBOTS) {
			$this->mode_format_robots = $mode;
		}
	}
	
	public function setHostName($str_host_name) {
		
		$this->str_host_name = $str_host_name;
	}
	
	public function addEntries($iterator, $str_identifier_module) {
				
		foreach ($iterator as $arr_entry) {
			
			$arr_group = null;
			$str_text = null;
			
			if (is_array($arr_entry)) {
				
				/*entry = [
					'location' => URL for robots,
					'text' => Text body for llms,
					'group' => [
						'name' => Name/label of the module/grouped module,
						'description' => Text description of the module/grouped module,
					]
				]*/
				
				$str_location = $arr_entry['location'];
				$str_text = $arr_entry['text'];
				$arr_group = $arr_entry['group'];
			} else {
				
				$str_location = $arr_entry;
			}
			
			$str_url = $this->getURL($str_location);
			
			$str_identifier = $str_identifier_module.(isset($arr_group['name']) ? '-'.$arr_group['name'] : '');
			
			if ($arr_group && !isset($this->arr_files_descriptions[$str_identifier])) {
				$this->arr_files_descriptions[$str_identifier] = $arr_group;
			}
			
			$this->writeData($str_identifier, static::TARGET_ROBOTS, $str_url.EOL_1100CC);
			
			if ($str_text) {
				$this->writeData($str_identifier, static::TARGET_LLMS, $str_text.EOL_1100CC.EOL_1100CC);
			}
		}
		
		foreach ($this->arr_resources as $str_key => $arr_resource) {
			
			$this->handleResource($arr_resource);
			unset($this->arr_resources[$str_key]);
		}
	}
	
	public function generateIndex() {
		
		if (!$this->arr_files) {
			return;
		}
		
		if (isset($this->arr_files[static::TARGET_ROBOTS])) {
			
			$str_index = '';
			
			foreach ($this->arr_files[static::TARGET_ROBOTS] as $str_identifier => $arr_identifier_files) {
				
				foreach ($arr_identifier_files as $str_filename) {
					
					$str_url = SERVER_SCHEME.($this->str_host_name ?: SERVER_NAME_1100CC).'/sitemap/'.static::TARGET_ROBOTS.'/'.$str_filename;
					
					$str_index .= 'Sitemap: '.$str_url.EOL_1100CC;
				}
			}
			
			FileStore::storeFile($this->str_directory.static::TARGET_ROBOTS.'/index.txt', $str_index);
			
			$this->arr_files[static::TARGET_ROBOTS]['index'][] = 'index.txt';
		}
		
		if (isset($this->arr_files[static::TARGET_LLMS])) {
			
			$str_index = '# '.getLabel('name', 'D').EOL_1100CC.EOL_1100CC
				.'> '.getLabel('description', 'D').EOL_1100CC.EOL_1100CC
				.'This file contains links to different sections that are made available to LLMs for direct use.'.EOL_1100CC.EOL_1100CC
				.'## List of Sections'.EOL_1100CC.EOL_1100CC;
			
			foreach ($this->arr_files[static::TARGET_LLMS] as $str_identifier => $arr_identifier_files) {
				
				foreach ($arr_identifier_files as $str_filename) {

					$str_url = SERVER_SCHEME.($this->str_host_name ?: SERVER_NAME_1100CC).'/sitemap/'.static::TARGET_LLMS.'/'.$str_filename;
					
					$str_name = ($this->arr_files_descriptions[$str_identifier]['name'] ?? $str_filename);
					$str_description = ($this->arr_files_descriptions[$str_identifier]['description'] ?? 'Link');
					
					$str_index .= '- ['.$str_name.']('.$str_url.'): '.$str_description.'.'.EOL_1100CC;
				}
			}
			
			Response::holdFormat(true);
			Response::setFormat(Response::OUTPUT_TEXT | Response::RENDER_TEXT);
			
			$str_index = Response::parse($str_index);
			
			FileStore::storeFile($this->str_directory.static::TARGET_LLMS.'/index.txt', $str_index);
			
			Response::holdFormat();
			
			$this->arr_files[static::TARGET_LLMS]['index'][] = 'index.txt';
		}
	}
		
	protected function writeData($str_identifier, $mode_target, $str_data) {
		
		$s_arr_resource =& $this->arr_resources[$str_identifier.$mode_target];
		
		if (!isset($s_arr_resource)) { // New memory and file
			
			$num_filename = 0;
			
			if (isset($this->arr_files[$mode_target][$str_identifier])) {
				$num_filename = (count($this->arr_files[$mode_target][$str_identifier]) + 1);
			}
			
			$s_arr_resource = [
				'stream' => getStreamMemory(),
				'count' => 0,
				'identifier' => $str_identifier,
				'mode' => $mode_target,
				'filename' => str2URL($str_identifier).($num_filename > 0 ? '-'.$num_filename : '').'.txt',
			];
		}
		
		fwrite($s_arr_resource['stream'], $str_data);
		$s_arr_resource['count']++;
		
		if ($s_arr_resource['count'] == static::$num_entries_max) {
			
			$this->handleResource($s_arr_resource);
			unset($this->arr_resources[$str_identifier.$mode_target]);
		}
	}
		
	protected function handleResource($arr_resource) {
		
		// Copy memory to file
		
		Response::holdFormat(true);
		
		if ($arr_resource['mode'] == static::TARGET_LLMS) {
			Response::setFormat(Response::OUTPUT_TEXT | Response::RENDER_HTML);
		} else {
			Response::setFormat($this->mode_format_robots);
		}
		
		rewind($arr_resource['stream']);
		FileStore::storeFile($this->str_directory.$arr_resource['mode'].'/'.$arr_resource['filename'], Response::parse(read($arr_resource['stream'])));
		fclose($arr_resource['stream']);
		
		Response::holdFormat();
		
		$this->arr_files[$arr_resource['mode']][$arr_resource['identifier']][] = $arr_resource['filename'];
	}
	
	protected function getURL($str_location) {
		
		if ($this->uri_translator) {
			
			$str_location_use = substr($str_location, 1); // Identifier does not contain any leading path's '/'
			$arr_uri = uris::getURI($this->uri_translator['id'], uris::MODE_OUT, $str_location_use);
				
			if ($arr_uri && uris::isURLInternal($arr_uri['url'], $this->uri_translator['host_name'])) {
				
				$str_location = $arr_uri['url'];
			}
		}
		
		if ($this->do_encode_url) {
			$str_location = implode('/', array_map('rawurlencode', explode('/', $str_location)));
		}
			
		$str_url = SERVER_SCHEME.($this->str_host_name ?: SERVER_NAME_1100CC).$str_location;
		
		return $str_url;
	}
	
	public function setURITranslator($arr_uri_translator) {
		
		$this->uri_translator = $arr_uri_translator;
	}
	
	public function get() {
		
		return $this->arr_files;
	}
}
