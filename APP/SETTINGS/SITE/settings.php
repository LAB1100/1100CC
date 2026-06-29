<?php
	
	if (DB::ENGINE == DB::ENGINE_POSTGRESQL) {
		
		DB::setConnectionDetails('localhost', 'postgres', './database_postgresql.pass', DB::CONNECT_CMS, 'CC1100');
		DB::setConnectionDetails('localhost', 'postgres', './database_postgresql.pass', DB::CONNECT_HOME, 'CC1100');
		
		DB::setConnectionAlias(false, 'CC1100');
	} else {
		
		DB::setConnectionDetails('localhost', '1100CC_cms', './database_cms.pass', DB::CONNECT_CMS);
		DB::setConnectionDetails('localhost', '1100CC_home', './database_home.pass', DB::CONNECT_HOME);
	}
	
	//Settings::set('setup_core_user', true);

	/*Settings::set('webservice', [
		'server_name' => 'ws',
		'ports' => [
			URI_SCHEME_HTTP => 80,
			URI_SCHEME_HTTPS => 443
		]
	]);*/
	
	//$_SERVER['HTTPS'] = true; // When 443 is served by proxy, and 80 is requested

	//Settings::set('proxy_hosts_trusted', ['203.0.113.10', '2001:db8::/32']);
	//Settings::set('request_hosts_blocked', ['URL', 'URL']);
	
	/*Settings::set('proxy', [
		'url' => 'URL',
		'user' => 'USER',
		'password' => 'PASSWORD'
	]);*/
	
	/*Settings::set('cache_image', [
		'type' => 'webp',
		'quality' => ImageResize::IMAGE_QUALITY_BEST
	]);*/
	
	//Settings::set('material', function() { return [SiteStartEnvironment::MATERIAL_JS => [], SiteStartEnvironment::MATERIAL_CSS => []]; });
	
	//Settings::set('mail_eol', "\n");
	//Settings::set('input_passthrough', false);
	
	/*Settings::set('api_mcp_service', [
		'name' => '1100CC',
		'host' => 'service',
		'docker' => '/CONTAINER/',
	]);*/
