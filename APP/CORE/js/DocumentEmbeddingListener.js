
/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

function DocumentEmbedding() {
	
	// Communicate with embedded 1100CC documents (DocumentEmbedded), include this file in the embedding document
	// Only use vanilla JavaScript for cross-framework support
	
	const SELF = this;
	
	let str_selector_frame = 'iframe.resize, iframe.embed';
	let num_height_window = window.innerHeight;
	let is_checking_visible = false;
	
	window.addEventListener('message', function(e) { // Handshake with embedded documents, everything else goes through a port per frame
		
		if (!e.data || e.data.embedded !== 'hello') {
			return;
		}
		
		const elm_frame = getFrame(e.source);
		
		if (!elm_frame) {
			return;
		}
		
		connect(elm_frame, e.origin);
	});
	
	var getFrame = function(source) {
		
		const elms = document.querySelectorAll(str_selector_frame);
		
		for (let i = 0, len = elms.length; i < len; i++) {
			
			if (elms[i].contentWindow === source) {
				return elms[i];
			}
		}
		
		return false;
	};
	
	var connect = function(elm_frame, str_origin) {
		
		if (elm_frame.embedding_port) {
			elm_frame.embedding_port.close();
		}
		
		if (elm_frame.height_default === undefined) { // Do not redetermine default height for a following document
			
			let num_height = elm_frame.getAttribute('height');
			
			if (num_height && num_height != 'auto' && num_height != '100%') {
				
				const arr_style = window.getComputedStyle(elm_frame);
				num_height = parseInt(arr_style['height']);
			} else {
				
				num_height = false;
			}
			
			elm_frame.height_default = num_height;
		}
		
		const channel = new MessageChannel();
		
		elm_frame.embedding_port = channel.port1;
		elm_frame.embedding_port.onmessage = function(e) {
			receive(elm_frame, e.data);
		};
		
		elm_frame.contentWindow.postMessage({embedding: 'connect'}, (str_origin == 'null' ? '*' : str_origin), [channel.port2]); // Only to the document that said hello
		
		elm_frame.visible_top = null; // A new document
		
		SELF.setEmbeddedSize(elm_frame);
		SELF.setEmbeddedLocation(elm_frame);
		SELF.setEmbeddedVisible(elm_frame);
	};
	
	var receive = function(elm_frame, arr) {
		
		if (arr.height != undefined) {
			useEmbeddedSize(elm_frame, arr.height);
		}
		
		if (arr.location != undefined) {
			useEmbeddedLocation(elm_frame, arr.location);
		}
	};
	
	this.getSelector = function() {
		
		return str_selector_frame;
	};
	
	this.setSelector = function(str_selector) {
		
		str_selector_frame = str_selector;
	};
	
	this.setEmbeddedSize = function(elm_frame) {
		
		if (!elm_frame.embedding_port) {
			return;
		}
		
		const num_height_view = (!elm_frame.height_default ? num_height_window : elm_frame.height_default);
		
		elm_frame.embedding_port.postMessage({height: num_height_view});
	};
	
	this.setEmbeddedLocation = function(elm_frame, str_location) {
		
		if (!elm_frame.embedding_port) {
			return;
		}
		
		if (str_location == undefined) {
			str_location = window.location.pathname+window.location.search; // Only relative path of the location and no client-side hash
		}
		
		elm_frame.embedding_port.postMessage({location: str_location});
	};
	
	this.setEmbeddedVisible = function(elm_frame) { // Message the part of the frame that is in view
		
		if (!elm_frame.embedding_port) {
			return;
		}
		
		const arr_rect = elm_frame.getBoundingClientRect();
		const num_top = arr_rect.top + elm_frame.clientTop;
		const num_bottom = num_top + elm_frame.clientHeight;
		
		const num_visible_top = Math.round(Math.max(0, -num_top));
		const num_visible_height = Math.round(Math.max(0, Math.min(num_bottom, window.innerHeight) - Math.max(num_top, 0)));
		
		if (elm_frame.visible_top === num_visible_top && elm_frame.visible_height === num_visible_height) {
			return;
		}
		
		elm_frame.visible_top = num_visible_top;
		elm_frame.visible_height = num_visible_height;
		
		elm_frame.embedding_port.postMessage({visible: {top: num_visible_top, height: num_visible_height}});
	};
	
	this.requestEmbedded = function(elm_frame) { // An embedded document that is ready answers with its hello
		
		elm_frame.contentWindow.postMessage({embedding: 'hello'}, '*');
	};
	
	this.requestEmbeddedAll = function() {
		
		const elms = document.querySelectorAll(str_selector_frame);
		
		for (let i = 0, len = elms.length; i < len; i++) {
			
			SELF.requestEmbedded(elms[i]);
		}
	};
	
	this.setEmbeddedAllSize = function() { // Message size to embedded documents
		
		if (num_height_window == window.innerHeight) {
			return;
		}
		
		num_height_window = window.innerHeight;
		
		const elms = document.querySelectorAll(str_selector_frame);
		
		for (let i = 0, len = elms.length; i < len; i++) {
			
			SELF.setEmbeddedSize(elms[i]);
		}
	};
	
	this.setEmbeddedAllVisible = function() {
		
		const elms = document.querySelectorAll(str_selector_frame);

		for (let i = 0, len = elms.length; i < len; i++) {
			
			SELF.setEmbeddedVisible(elms[i]);
		}
	};
	
	var checkVisible = function() { // Once per frame
		
		if (is_checking_visible) {
			return;
		}
		
		is_checking_visible = true;
		
		window.requestAnimationFrame(function() {
			
			is_checking_visible = false;
			SELF.setEmbeddedAllVisible();
		});
	};
	
	this.setEmbeddedAllLocation = function(str_location) { // Message location to embedded documents
		
		const elms = document.querySelectorAll(str_selector_frame);
		
		for (let i = 0, len = elms.length; i < len; i++) {
			
			SELF.setEmbeddedLocation(elms[i], str_location);
		}
	};
	
	this.checkLocationEmbed = function(arr_location, elm_frame) { // Default solution for 1100CC, override checkLocation() for custom procedures
		
		const is_1100cc = (typeof LOCATION != 'undefined');
		const str_host = (is_1100cc ? LOCATION.getHost() : window.location.origin);
		
		const arr_url = new URL((is_1100cc ? LOCATION.getURL() : window.location.pathname+window.location.search), str_host);
		
		let str_location = arr_url.pathname; // Only need the path
		const regex_embed = new RegExp('(/\\d+\.m)?/embed.v/([^/]*)');
		
		if (arr_location.client && arr_location.client != '/') {
			
			const arr_url_client = new URL(arr_location.client, str_host);
			
			let str_location_client = arr_url_client.pathname; // Only need the path, no passing of search/hash
			str_location_client = str_location_client.replace(new RegExp('^/+'), ''); // Trim left '/'
			str_location_client = str_location_client.replaceAll('/', '|'); // Replace '/' with '|', the safe path separators
			
			if (regex_embed.test(str_location)) {
				str_location = str_location.replace(regex_embed, '$1/embed.v/'+str_location_client);
			} else {
				str_location = str_location.replace(new RegExp('/+$'), ''); // Trim right '/'
				str_location = str_location+'/0.m/embed.v/'+str_location_client;
			}
		} else {
			
			if (regex_embed.test(str_location)) {
				str_location = str_location.replace(regex_embed, '');
			}
		}
		
		arr_location.client = str_location+arr_url.search+arr_url.hash;
		
		return arr_location;
	};
	
	this.checkLocation = (typeof LOCATION != 'undefined' ? this.checkLocationEmbed : false); // Elsewhere the embedding document opts in
	
	SELF.requestEmbeddedAll(); // Embedded documents that said hello before this file was loaded
	
	window.addEventListener('resize', function(e) {
		SELF.setEmbeddedAllSize();
		checkVisible();
	});
	document.addEventListener('scroll', checkVisible, {capture: true, passive: true}); // Any scroller that moves a frame
	new ResizeObserver(checkVisible).observe(document.documentElement); // Content that moves a frame
	window.addEventListener('location', function(e) { // 1100CC
		SELF.setEmbeddedAllLocation(e.detail.client);
	});
	
	// Apply returned values
	
	var useEmbeddedSize = function(elm_frame, num_height) {
		
		const num_height_embedded = (!elm_frame.height_default || num_height > elm_frame.height_default ? num_height : elm_frame.height_default);
		
		elm_frame.style.height = num_height_embedded+'px';
		
		SELF.setEmbeddedVisible(elm_frame);
	};
	
	var useEmbeddedLocation = function(elm_frame, arr_location) {
		
		if (!SELF.checkLocation) {
			return;
		}
		
		const do_location = SELF.checkLocation(arr_location, elm_frame);
		
		if (!do_location) {
			return;
		}
		
		const str_location = arr_location.client;
		
		if (arr_location.replace) {
			window.history.replaceState('', '', str_location);
		} else {
			window.history.pushState('', '', str_location);
		}
	};
}
var DOCUMENTEMBEDDING = new DocumentEmbedding();
