<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class FileGet {
	
	const PROTOCOL_LOCAL = 0;
	const PROTOCOL_EXTERNAL = 1;
	const PROTOCOL_DATA_URL = 2;
	
	const ASYNC_USER = 1;
	const ASYNC_CUSTOM = 2;
	
	protected $mode_async = null;
	protected $func_async = null;
	
	protected $str_url = '';
	protected $str_url_redirect = null;
	protected $has_result = null;
	protected $mode_protocol = self::PROTOCOL_LOCAL;
	
	protected $file = false;
	protected $str_filename = null;
	protected $str_path = null;
	
	protected $do_body = true;
	protected $num_redirect = 2;
	protected $arr_request = [];
	protected $num_code = null;
	protected $num_error = null;
	protected $str_error = '';
	
	protected $arr_settings = [
		'timeout' => 10,
		'timeout_connect' => 5,
		'headers' => null,
		'post' => null,
		'secure' => true,
		'redirect' => null
		//'hosts_trusted' => [127.0.0.1:8000 => true] or 'true' for fully trusted // Optional
		//'secrets' => [identifier => value] // Optional
	];
	
	protected static $arr_external_protocols = ['http', 'https', 'ftp'];
	
	const ERROR_HTTP = 'http_code';
	const ERROR_TIMEOUT = 'timeout';
	const ERROR_UNSAFE = 'unsafe';

	public function __construct($str_url, $arr_settings = [], $mode_async = null) {
	
		$this->str_url = $str_url;
		$this->mode_protocol = static::getProtocol($this->str_url);
		
		$this->setConfiguration($arr_settings);
		
		$this->mode_async = $mode_async;
	}
	
	public function load() { // Request and store result body to file

		if ($this->mode_protocol == static::PROTOCOL_EXTERNAL) {
			
			if ($this->func_async !== null) {
				
				$result = ($this->func_async)();
				
				if ($result === null) { // Asynchronous loop wait
					return null;
				}
			} else {
				
				$this->do_body = true;
				$this->str_path = $this->storeExternalSource();
			}
		} else if ($this->mode_protocol == static::PROTOCOL_DATA_URL) {
			
			$this->str_path = $this->storeDataURL();
		} else { // static::PROTOCOL_LOCAL
			
			return false;
		}
		
		if (!$this->str_path) {
			return false;
		}
		
		return true;
	}
	
	public function abort() {
		
		FileStore::deleteFile($this->str_path);
	}
	
	public function get() { // Request and return result body
		
		if ($this->mode_protocol == static::PROTOCOL_EXTERNAL) {
			
			if ($this->func_async !== null) {
				
				$result = ($this->func_async)();
				
				if ($result === null) { // Asynchronous loop wait
					return null;
				}
			} else {
		
				$this->do_body = true;
				$this->file = false;
				
				$result = $this->getExternalSource();
			}
		} else if ($this->mode_protocol == static::PROTOCOL_DATA_URL) {

			$this->file = false;
				
			$result = $this->getDataURL();
		} else { // static::PROTOCOL_LOCAL
			
			return false;
		}

		return $result;
	}
	
	public function request() { // Request but return no result body
		
		if ($this->mode_protocol == static::PROTOCOL_EXTERNAL) {
			
			if ($this->func_async !== null) {
					
				$result = ($this->func_async)();
				
				if ($result === null) { // Asynchronous loop wait
					return null;
				}
			} else {
			
				$this->do_body = false;
				$this->file = false;
		
				$result = $this->getExternalSource();
			}
		} else { // $this->mode_protocol == static::PROTOCOL_LOCAL || $this->mode_protocol == static::PROTOCOL_DATA_URL
			
			return false;
		}
		
		return $result;
	}
	
	public function setConfiguration($arr_settings = [], $do_overwrite = false) {
		
		if ($do_overwrite) {
			$this->arr_settings = $arr_settings;
		} else if ($arr_settings) {
			$this->arr_settings = array_merge($this->arr_settings, $arr_settings);
		}
		
		if (isset($this->arr_settings['redirect'])) {
			 $this->num_redirect = (int)$this->arr_settings['redirect'];
		}
	}
	
	protected function storeExternalSource() {
		
		$str_path_temp = getPathTemporary();
		$this->file = fopen($str_path_temp, 'w');
		
		$store = $this->getExternalSource();
		
		fclose($this->file);
		
		if (!$store) { // Something went wrong
			
			FileStore::deleteFile($str_path_temp);
			return false;
		}
		
		return $str_path_temp;
	}
		
	protected function getExternalSource() {
		
		$do_continue = true;
		$this->has_result = true;
		
		$str_url = $this->str_url;
		
		if ($this->str_url_redirect !== null) {
			
			$str_url = $this->str_url_redirect;
			$this->str_url_redirect = null;
		}
		
		$str_url = str_replace(' ', '%20', $str_url); // Keep possible spaces in URL
		$arr_safe = static::getURLSafe($str_url, ($this->arr_settings['hosts_trusted'] ?? null));
		
		if ($arr_safe === false) { // SSRF: never connect to internal/reserved targets (re-checked on every redirect hop)
		
			$this->num_error = static::ERROR_UNSAFE;
			$this->has_result = false;
		
			return false;
		}
		
		$str_url = $arr_safe['url']; // Use the normalised URL

		$curl = curl_init($str_url);
		
		if ($arr_safe['resolve'] !== null) {
			curl_setopt($curl, CURLOPT_RESOLVE, [$arr_safe['resolve']]);
		}
		
		$arr_proxy = Settings::get('proxy');
		
		if ($arr_proxy) {
			
			curl_setopt($curl, CURLOPT_PROXY, $arr_proxy['url']);
			curl_setopt($curl, CURLOPT_PROXYUSERPWD, (!empty($arr_proxy['user']) ? Settings::getSafeText($arr_proxy['user']).':'.Settings::getSafeText($arr_proxy['password']) : null));
			
			curl_setopt($curl, CURLOPT_HTTPPROXYTUNNEL, false);
			curl_setopt($curl, CURLOPT_SUPPRESS_CONNECT_HEADERS, true); // Suppress CONNECT response in header output
		}
		
		if ($this->arr_settings['timeout_connect']) {
			curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, $this->arr_settings['timeout_connect']);
		}
		if ($this->arr_settings['timeout']) {
			curl_setopt($curl, CURLOPT_TIMEOUT, $this->arr_settings['timeout']);
		}
		if ($this->arr_settings['headers']) {
			
			$arr_headers = [];
			
			foreach ($this->arr_settings['headers'] as $key => $value) {
				
				$key = trim($key);
				$value = trim($value);
				
				if (!$key) {
					continue;
				}
				
				if (isset($this->arr_settings['secrets'])) { // [[secret=IDENTIFIER]]
					
					$num_pos_start = strpos($value, '[[secret=');
					
					if ($num_pos_start !== false) {
						
						$num_pos_end = strpos($value, ']]', $num_pos_start);
						$str_secret = substr($value, ($num_pos_start + 9), ($num_pos_end - ($num_pos_start + 9)));
						
						$value = substr_replace($value, ($this->arr_settings['secrets'][$str_secret] ?? ''), $num_pos_start, (($num_pos_end + 2) - $num_pos_start));
					}
				}
				
				$arr_headers[] = $key.': '.$value;
			}
			
			if ($arr_headers) {
				curl_setopt($curl, CURLOPT_HTTPHEADER, $arr_headers);
			}
		}
		if ($this->arr_settings['post']) {
			
			curl_setopt($curl, CURLOPT_POST, true);
			curl_setopt($curl, CURLOPT_POSTFIELDS, $this->arr_settings['post']);
		}
		
		curl_setopt($curl, CURLOPT_ENCODING, ''); // Accept any supported encoding
		curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, (bool)$this->arr_settings['secure']);
		
		curl_setopt($curl, CURLOPT_USERAGENT, Labels::getServerVariable('user_agent'));
		
		curl_setopt($curl, CURLOPT_HEADER, false);
		curl_setopt($curl, CURLOPT_HEADERFUNCTION, function ($curl, $str_header) use (&$do_continue, $str_url) { // Check each header for errors

			if ($this->num_code === null || stripos($str_header, 'HTTP/') === 0) { // If the header line starts with HTTP/, get (new) status code
				$this->num_code = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
			}
			
			if ($this->num_code > 200) { // Should be found (200) to be stored and anything 1xx is intermediate code (continue)
				
				$do_continue = (!$this->file ? true : false); // Continue to capture possible error message or valid 2xx codes, only when not storing to file
				$this->has_result = false;
			}
			
			if ($this->num_code >= 301 && $this->num_code <= 308) { // Source is redirected/moved
				
				$do_continue = true;
				
				if (preg_match('/^(?:Location|URI):\s*(.*)$/i', trim($str_header), $arr_matches)) {
					
					$str_url_redirect = trim($arr_matches[1]);

					if (!preg_match('/^https?:\/\//i', $str_url_redirect)) { // Relative path

						$arr_url = parse_url($str_url); 
						$str_url_base = $arr_url['scheme'].'://'.$arr_url['host'].(isset($arr_url['port']) ? ':'.$arr_url['port'] : '');
						
						if (strpos($str_url_redirect, '/') === 0) { // Root-relative: /path/to/resource
							
							$str_url_redirect = $str_url_base.'/'.ltrim($str_url_redirect, '/');
						} else { // Directory-relative: subfolder/file or ./file
							
							$str_url_path = ($arr_url['path'] ?? '/');
							$str_url_directory = (substr($str_url_path, -1) === '/' ? $str_url_path : dirname($str_url_path).'/');
							$str_url_redirect = $str_url_base.$str_url_directory.preg_replace('/^\.\//', '', $str_url_redirect);
						}
					}
										
					if (parse_url($str_url_redirect)) {
						
						$do_continue = false;
						$this->str_url_redirect = $str_url_redirect;
					}
				}
			}
			
			if (!empty($this->arr_settings['header_callback'])) {
				$this->arr_settings['header_callback']($str_header);
			}
			
			return ($do_continue ? strlen($str_header) : -1);
		});
				
		if ($this->file) {
			
			curl_setopt($curl, CURLOPT_FILE, $this->file); // Return response to $file
		} else {
			
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, true); // Return response to $result
			
			if (!$this->do_body) {
				curl_setopt($curl, CURLOPT_NOBODY, true);
			}
		}
		
		curl_setopt($curl, CURLINFO_HEADER_OUT, true); // Include request header in $arr_request
		
		if ($this->mode_async) {
			
			$mh = curl_multi_init();
			curl_multi_add_handle($mh, $curl);
			
			$is_running = false;
			
			// Execute/initiate the handles
			do {
				$mrc = curl_multi_exec($mh, $is_running);
			} while ($mrc == CURLM_CALL_MULTI_PERFORM);
			
			if ($this->mode_async == static::ASYNC_USER) {
				
				$func_run = function() use (&$is_running, &$mrc, $mh) {
					
					onUserPollContinuous(function() use (&$is_running, &$mrc, $mh) {
						
						// Perform the handles' actions
						if ($is_running && $mrc == CURLM_OK) {
							
							curl_multi_select($mh, 1); // Wait for activity on the curl connection, 1 second max
								
							do {
								$mrc = curl_multi_exec($mh, $is_running);
							} while ($mrc == CURLM_CALL_MULTI_PERFORM);
						} else {
							
							$is_running = false;
						}
						
						return !$is_running;
					}, function() {
						
						$this->has_result = false;
					});
				};
				
				$func_run(); // Will await
				
				return $this->getExternalSourceAsynchronous($curl, $mh);
			} else { // ASYNC_CUSTOM
				
				$this->func_async = function() use (&$is_running, &$mrc, $mh, $curl) {

					if ($is_running && $mrc == CURLM_OK) {
						
						curl_multi_select($mh, 0); // Check for activity on the curl connection, return immediately
							
						do {
							$mrc = curl_multi_exec($mh, $is_running);
						} while ($mrc == CURLM_CALL_MULTI_PERFORM);
					} else {
						
						$is_running = false;
					}
					
					if ($is_running) {
						return null; // Wait in asynchronous loop
					}
					
					$this->func_async = null;
					
					return $this->getExternalSourceAsynchronous($curl, $mh);
				};
				
				return null; // Start asynchronous loop
			}
		} else {
		
			return $this->getExternalSourceLinear($curl);
		}
	}
	
	protected function getExternalSourceLinear($curl) {
		
		$result = curl_exec($curl);
		
		$this->num_error = (curl_errno($curl) ?: ($this->num_code != 200 && $this->num_code != 202 ? static::ERROR_HTTP : false));
		
		if ($this->num_error) {
			
			$this->str_error = $result;
			$result = false;
		}
		
		$this->arr_request = curl_getinfo($curl);
		
		curl_close($curl);
		
		if ($this->str_url_redirect !== null && $this->num_redirect > 0) {
			$result = $this->checkExternalSourceRedirect();
		}

		if (!$this->has_result) {
			return false;
		}

		if ($this->file) {
			return true;
		} else {
			return $result;
		}
	}
	
	protected function getExternalSourceAsynchronous($curl, $mh) {
		
		$result = (!$this->file ? curl_multi_getcontent($curl) : false);
		
		$arr_info = curl_multi_info_read($mh);
		$this->num_error = ($arr_info['result'] ?: ($this->num_code != 200 && $this->num_code != 202 ? static::ERROR_HTTP : false));
		
		if ($this->num_error) {
			
			$this->str_error = $result;
			$result = false;
		}
		
		$this->arr_request = curl_getinfo($curl);
		
		curl_multi_remove_handle($mh, $curl);
		
		curl_close($curl);
		
		curl_multi_close($mh);
		
		if ($this->str_url_redirect !== null && $this->num_redirect > 0) {
			
			$result = $this->checkExternalSourceRedirect();
			
			if ($result === null) { // New asynchronous loop
				return null;
			}
		}
		
		if (!$this->has_result) {
			return false;
		}

		if ($this->file) {
			return true;
		} else {
			return $result;
		}
	}
	
	protected function checkExternalSourceRedirect() {

		$this->num_redirect--;

		$result = $this->getExternalSource();
		
		return $result;
	}
	
	protected function storeDataURL() {
				
		$str_path_temp = getPathTemporary();
		$this->file = fopen($str_path_temp, 'w');
		
		$store = $this->getDataURL();
		
		if (!$store) { // Something went wrong
			FileStore::deleteFile($str_path_temp);
			return false;
		}
		
		return $str_path_temp;
	}
	
	protected function getDataURL() {
		
		$arr_data_url = static::getProtocolDataURL($this->str_url);
				
		$data = substr($this->str_url, strlen($arr_data_url['protocol']) + 5 + 1); // Add back 'data:[protocol],'

		if ($arr_data_url['encoding'] == 'base64') {
			$data = base64_decode($data);
		} else {
			$data = rawurldecode($data);
		}
		
		$this->str_filename = 'dataurl.'.FileStore::getMIMETypeExtension($arr_data_url['mime']);
		
		if ($this->file) {
			
			fwrite($this->file, $data);
			return true;
		} else {
			
			return $data;
		}
	}
	
	public static function getProtocol($str_url) {

		$mode_protocol = (static::getProtocolExternal($str_url) ? static::PROTOCOL_EXTERNAL : null);
		
		if (!$mode_protocol) {
			$mode_protocol = (static::getProtocolDataURL($str_url, true) ? static::PROTOCOL_DATA_URL : null);
		}
		
		return ($mode_protocol ?: static::PROTOCOL_LOCAL);
	}

	public static function getProtocolExternal($str_url) {
		
		if (strpos($str_url, '://') === false) {
			return false;
		}
		
		$arr_protocol_url = explode('://', $str_url);
		$str_protocol = $arr_protocol_url[0];
		
		if (!in_array($str_protocol, static::$arr_external_protocols) || empty($arr_protocol_url[1])) {
			return false;
		}
		
		return $str_protocol;
	}
	
	public static function getProtocolDataURL($str_url, $do_check = false) {
		
		if (!strStartsWith($str_url, 'data:')) {
			return false;
		}
		
		if ($do_check) {
			return true;
		}
		
		$num_pos_data = strpos($str_url, ',');
		
		$str_type = substr($str_url, 5, $num_pos_data - 5);
		$arr_type = str2Array($str_type, ';');
		$str_mime = ($arr_type[0] ?? '');
		$str_encoding = end($arr_type);
		
		return ['protocol' => $str_type, 'mime' => $str_mime, 'encoding' => $str_encoding];
	}
	
	public static function getURLSafe($str_url, $arr_hosts_trusted = null) { // SSRF: block internal/reserved targets, allow any public (or explicitly trusted) host

		$arr_url = parse_url($str_url);
		$str_host = ($arr_url['host'] ?? null);
	
		if (!$str_host || empty($arr_url['scheme'])) {
			return false;
		}

		$str_port = (isset($arr_url['port']) ? ':'.$arr_url['port'] : '');
		$str_url = $arr_url['scheme'].'://'.$str_host.$str_port.($arr_url['path'] ?? '').(isset($arr_url['query']) ? '?'.$arr_url['query'] : ''); // Normalised URL to be used by any request. Userinfo and fragment are dropped.
		$str_host = trim($str_host, '[]'); // Strip possible IPv6 brackets
	
		if ($arr_hosts_trusted) { // Trusted hosts, e.g. service '127.0.0.1:8000'
			
			if ($arr_hosts_trusted === true || !empty($arr_hosts_trusted[$str_host]) || !empty($arr_hosts_trusted[$str_host.$str_port])) {
				return ['url' => $str_url, 'resolve' => null]; // Trusted: connect normally, no IP resolve needed
			}
		}
	
		$arr_ips = [];
	
		if (filter_var($str_host, FILTER_VALIDATE_IP)) { // Literal IP
			
			$arr_ips[] = $str_host;
		} else { // Resolve host to all its addresses (IPv4 + IPv6)
			
			$arr_records = dns_get_record($str_host, DNS_A | DNS_AAAA);
			
			foreach (($arr_records ?: []) as $arr_record) {
				
				$str_ip = ($arr_record['ip'] ?? $arr_record['ipv6'] ?? null);
				
				if ($str_ip === null) {
					continue;
				}
				
				$arr_ips[] = $str_ip;
			}
		}
	
		if (!$arr_ips) { // Cannot resolve at all
			return false;
		}
	
		foreach ($arr_ips as $str_ip) {
	
			if (!filter_var($str_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
				return false; // Private, reserved, loopback or link-local (incl. cloud metadata 169.254.169.254)
			}
		}
		
		static $arr_ports = ['https' => 443, 'http' => 80, 'ftp' => 21];
		$str_port_resolve = ($arr_url['port'] ?? ($arr_ports[$arr_url['scheme']] ?? 80));
		
		// Return array with IP(s) HOST:PORT:RESOLVED_IP

		return ['url' => $str_url, 'resolve' => $str_host.':'.$str_port_resolve.':'.implode(',', $arr_ips)];
	}
	
	public function getSource() {
				
		return ($this->str_filename ?: $this->str_url);
	}
	
	public function getPath() {
				
		return ($this->mode_protocol == static::PROTOCOL_LOCAL ? $this->str_url : $this->str_path);
	}
	
	public function getRequest() {
		
		return $this->arr_request;
	}
	
	public function getResponseCode() {
		
		return $this->num_code;
	}
	
	public function getError() {
		
		if ($this->num_error === static::ERROR_HTTP) {
			return static::ERROR_HTTP;
		} else if ($this->num_error === static::ERROR_UNSAFE) {
			return static::ERROR_UNSAFE;
		} else if ($this->num_error === 28) {
			return static::ERROR_TIMEOUT;
		} else {
			return $this->num_error;
		}
	}
	
	public function getErrorResponse($num_snippet = true) {
		
		if (!$this->num_error) {
			return '';
		}
		
		if (!$num_snippet) {
			return $this->str_error;
		}
		
		$str_error = trim($this->str_error);
		
		if ($str_error) {
			
			$num_snippet = ($num_snippet === true ? 250 : $num_snippet);
			
			$str_error = strEscapeHTML((mb_strlen($str_error) > $num_snippet ? mb_substr($str_error, 0, $num_snippet).' [...]' : $str_error));
		} else {
			
			$str_error = $this->getError();
			
			if (!is_numeric($str_error)) {
				
				if ($str_error == static::ERROR_HTTP) {
					Labels::setVariable('code', $this->num_code);
				}
				
				$str_error = getLabel('msg_file_get_error_'.$str_error);
			} else {
				
				$str_error = getLabel('msg_file_get_error');
			}
		}
		
		return $str_error;
	}
}
