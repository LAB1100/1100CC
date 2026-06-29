<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

abstract class api_io extends base_module {
	
	public static function moduleProperties() {
		static::$label = false;
		static::$parent_label = false;
	}
		
	public function api() {
		
	}
	
	public function getEndpointURL() {
		
		$arr_request_vars = SiteStartEnvironment::getRequestVariables();
		
		// Remove possible .openapi from end of array (value)
		
		$str_last = end($arr_request_vars);
		$str_last = str_replace('.openapi', '', $str_last);
		$arr_request_vars[key($arr_request_vars)] = $str_last;
		
		if ($arr_request_vars && !end($arr_request_vars)) { // Remove the last empty request variable to allow for a final '/'
			unset($arr_request_vars[key($arr_request_vars)]);
		}
		
		$str_url = URL_BASE.($arr_request_vars ? arr2String($arr_request_vars, '/').'/' : '');
		
		return $str_url;
	}
	
	public function getEndpointDescriptionOpenAPI() {

		$arr_config = [
			'openapi' => '3.1.1',
			'info' => [
				'title' => SiteStartEnvironment::getAPI('name'),
				'version' => date('Ymd.His'),
				'description' => 'General usage description for the '.SiteStartEnvironment::getAPI('name').' API.'
			],
			'externalDocs' => [
				'url' => SiteStartEnvironment::getAPI('documentation_url'),
				'description' => 'Full documentation for '.SiteStartEnvironment::getAPI('name').' API.'
			],
			'servers' => [
				[
					'url' => $this->getEndpointURL(),
					'description' => ''
				]
			],
			'paths' => [],
			'components' => [
				'schemas' => [],
				'parameters' => [],
				'requestBodies' => [],
				'securitySchemes' => [
					'bearerAuth' => [
						'type' => 'http',
						'scheme' => 'bearer',
						'bearerFormat' => 'JWT'
					]
				]				
			],
			'security' => [
				[],
				['bearerAuth' => []]
			]
		];
		
		$this->extendEndpointDescriptionOpenAPI($arr_config);
		
		Response::holdFormat(true);
		Response::setFormat(Response::OUTPUT_JSON);
		
		$arr_config = JSON2Value(Response::parse($arr_config));
		
		Response::holdFormat();
		
		$str_yaml = value2YAML($arr_config);
		
		return $str_yaml;
	}
	
	protected function extendEndpointDescriptionOpenAPI(&$arr_config) {
		
	}
	
	public function translateToMCP() {
		
		$str_host = Settings::get('api_mcp_service', 'host');
		
		if (!$str_host) {
			
			error(getLabel('msg_not_available'), TROUBLE_ERROR, LOG_CLIENT);
		} else if ($str_host == 'service') {
			
			$arr_job = cms_nodegoat_api::checkAPIMCPService();
			
			if (!$arr_job) {
				error(getLabel('msg_api_mcp_no_service'), TROUBLE_ERROR, LOG_CLIENT);
			}
			
			$str_host = $arr_job['host'];
		}
		
		$is_ai_client = SiteStartEnvironment::getRequestOutputFormat(['application/json', 'text/event-stream']);
		$str_header_accept = ($is_ai_client ? $_SERVER['HTTP_ACCEPT'] : 'application/json, text/event-stream');

		$str_endpoint = $this->getEndpointURL().'.openapi';
		$arr_headers = ['Content-Type' => 'application/json', 'Accept' => $str_header_accept, 'X-Openapi-Url' => $str_endpoint];
		$str_status_line = null;
		$str_content_type = null;
		$str_session_id = null;
		
		if ($is_ai_client) {
			
			$str_client = file_get_contents('php://input');
			
			if (!$str_client) {
				$str_client = null;
			}
		} else { // Do a dummy request to view tools
			
			$str_client = value2JSON(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => null]);
		}

		if (!empty($_SERVER['HTTP_MCP_SESSION_ID'])) {
			$arr_headers['Mcp-Session-Id'] = $_SERVER['HTTP_MCP_SESSION_ID'];
		}
		if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
			$arr_headers['Authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
		}
		
		$arr_request_settings = [
			'timeout' => 120,
			'headers' => $arr_headers,
			'post' => $str_client,
			'hosts_trusted' => true,
			'header_callback' => function($str_header) use (&$str_status_line, &$str_content_type, &$str_session_id) {
				
				if ($str_status_line === null) { // First header
					$str_status_line = $str_header;
				} else if (stripos($str_header, 'content-type:') === 0) {
					$str_content_type = trim(substr($str_header, 13));
				} elseif (stripos($str_header, 'mcp-session-id:') === 0) {
					$str_session_id = trim(substr($str_header, 15));
				}
			}
		];
		
		$data = new FileGet($str_host.'mcp/mcp', $arr_request_settings);
		
		$str_result = $data->get();
		
		if (!$str_result) {
			
			if ($data->getError()) {
				error($data->getErrorResponse(), TROUBLE_ERROR, LOG_CLIENT);
			}
		} else {
			
			if (!$is_ai_client) { // Return dummy request
				
				preg_match('/^data: (.+)$/m', $str_result, $arr_match);
				$str_result = $arr_match[1];
				
				Response::addHeaders('Content-Type: application/json;charset=utf-8');
				Response::sendHeaders();

				echo $str_result;
				
				return;
			}
			
			Response::addHeaders('Content-Type: '.$str_content_type);
		}
		
		Response::addHeaders($str_status_line);
		
		if ($str_session_id) {
			Response::addHeaders('Mcp-Session-Id: '.$str_session_id);
		}
		
		Response::sendHeaders();

		echo $str_result;
	}
}
