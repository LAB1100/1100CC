
/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

function Feedback() {
	
	const SELF = this;
	
	let str_token = null;
	let arr_store = {};
	let arr_listeners = [];
	let do_merge = false;
	let arr_merge = [];
	
	this.CONTENT_TYPE_JSON = 'application/json; charset=utf-8';
	this.CONTENT_TYPE_FORM = 'multipart/form-data; charset=utf-8';
	
	this.setSessionToken = function(str) {

		str_token = str;
	};
	this.getSessionToken = function() {

		return str_token;
	};
	
	this.start = function(elm) {
		
		var elm = getElement(elm);

		if (elm.loading) {
			return false;
		}
		
		LOADER.start(elm);
		
		return true;
	};
	
	this.stop = function(elm) {
	
		var elm = getElement(elm);
		
		if (elm.request) {
			
			if (elm.request.call) {
				elm.request.call.abort();
			}
			
			const elm_context = elm.request.context;
			
			if (elm_context) {
				
				const pos = elm_context.arr_requests.indexOf(elm);
				elm_context.arr_requests.splice(pos, 1);
			}
		}
		
		LOADER.stop(elm);
		SELF.clearMessageIdentifiers(elm);
	};
	
	this.stopContext = function(elm_context) {
		
		var elm_context = getElement(elm_context);
		
		if (!elm_context.arr_requests) {
			return;
		}
		
		const arr_elms = [];
		
		for (let i = 0, len = elm_context.arr_requests.length; i < len; i++) {
			arr_elms.push(elm_context.arr_requests[i]);
		}
		
		for (let i = 0, len = arr_elms.length; i < len; i++) {
			SELF.stop(arr_elms[i]);
		}
	};

	this.request = function(elm, elm_context, arr_request) {
		
		var elm = getElement(elm);
		var elm_context = getElement(elm_context);
		
		arr_request.context = elm; // elm_action is the context for the request itself
		
		elm.request = {settings: arr_request, context: elm_context, is_processed: false, call: null}; // Request setting can be re-fired (e.g. stale CSRF token retry)
		
		if (do_merge) {
			
			const num_length = arr_merge.push(arr_request);
			
			if (num_length > 1) { // No need for loader other that the first (master element) request
				LOADER.stop(elm);
			}
		} else {
			
			let call = null;
			
			if (arr_request.call_xhr) { // Handle custom request; already processed (e.g. already has feedback included)
				call = doRequestNative(arr_request);
			} else {
				call = doRequest(arr_request);
			}
			
			elm.request.call = call;
		}

		if (elm_context) {
			
			if (!elm_context.arr_requests) {
				elm_context.arr_requests = [];
			}
			
			if (elm_context.arr_requests.indexOf(elm) == -1) {
				elm_context.arr_requests.push(elm);
			}
		}
	};
	
	this.callRequest = function(arr_request) {
		
		if (arr_request.call_xhr) {
			return doRequestNative(arr_request);
		}
		
		return doRequest(arr_request);
	}

	this.mergeRequests = function(do_so) {
		
		if (do_so) {
			
			do_merge = true;
			return;
		}
		
		requestMerged(arr_merge);
		
		arr_merge = [];
		do_merge = false;
	};
	
	var requestMerged = function(arr) {
		
		if (!arr.length) {
			return;
		}
		
		const arr_request_master = arr[0];
		const arr_data = {multi: []};
		
		for (let i = 0, len = arr.length; i < len; i++) {

			arr_data.multi.push(arr[i].data);
		}
		
		const func_apply_call = function(str_property, arr_arguments) {
			
			for (let i = 0, len = arr.length; i < len; i++) {
				
				const func_apply = arr[i][str_property];
				
				if (func_apply === undefined) {
					continue;
				}
				
				func_apply(...arr_arguments);
			}
		};

		const arr_request_merged = {
			type: arr_request_master.type,
			contentType: arr_request_master.contentType,
			dataType: arr_request_master.dataType,
			url: arr_request_master.url,
			data: arr_data,
			includeFeedback: arr_request_master.includeFeedback,
			processData: (arr_request_master.processData != null ? arr_request_master.processData : false),
			context: arr_request_master.context,
			async: (arr_request_master.async != null ? arr_request_master.async : true),
			beforeSend: function(xhr, settings) {
				func_apply_call('beforeSend', [xhr, settings]);
			},
			uploadProgress: function(event, position, total, percent) {
				func_apply_call('uploadProgress', [event, position, total, percent]);
			},
			success: function(json) {
				
				const do_continue = FEEDBACK.check(arr_request_master.context, json);
				
				if (!do_continue) {
					
					for (let i = 1, len = arr.length; i < len; i++) { // Start after first/master element
						FEEDBACK.stop(arr[i].context);
					}
					
					return;
				}
			
				for (let i = 0, len = arr.length; i < len; i++) {
				
					const func_success = arr[i]['success'];
					
					if (func_success === undefined) {
						continue;
					}
					
					const json_target = json.multi[i];
					
					func_success(json_target);
				}
			}
		};

		const call = doRequest(arr_request_merged);
		
		const elm_action = getElement(arr_request_master.context);
		elm_action.request.settings = arr_request_merged; // Update settings for master element to merged settings
		elm_action.request.call = call;
	};
	
	this.getRequestElementName = function(str) {
		
		if (!do_merge) {
			return str;
		}
		
		const num_length = arr_merge.length;
		const str_open = 'multi['+num_length+']'; // Upcomming position in the merged requests
		
		const num_pos = str.indexOf('[');
		let str_new = '';
		
		if (num_pos !== -1) {
			str_new = str_open+'['+str.substring(0, num_pos)+']'+str.substring(num_pos);
		} else {
			str_new = str_open+'['+str+']';
		}
		
		return str_new;
	};
	
	var doRequest = function(arr_request) {
		
		const elm_action = getElement(arr_request.context);
		
		if (elm_action.request.is_processed) {
			return $.ajax(arr_request);
		}
		
		// Handle feedback
		
		const do_feedback = (arr_request.includeFeedback == true || arr_request.includeFeedback == null);
		delete arr_request.includeFeedback;

		if (arr_request.contentType == FEEDBACK.CONTENT_TYPE_JSON) {
			
			if (do_feedback) {
				arr_request.data.feedback = SELF.getFeedback();
			}
			
			arr_request.data = JSON.stringify(arr_request.data);
		} else if (arr_request.contentType == FEEDBACK.CONTENT_TYPE_FORM) {
			
			if (do_feedback) {
				
				// Append to JSON in FormData
				
				let arr_json = {};
				if (arr_request.data.has('json')) {
					arr_json = JSON.parse(arr_request.data.get('json'));
				}
				arr_json.feedback = SELF.getFeedback();
				
				arr_request.data.set('json', JSON.stringify(arr_json));
			}
			
			arr_request.contentType = false; // Let the system determine the contentType dynamically
		}

		// Handle headers
		
		const func_beforesend = arr_request.beforeSend;

		arr_request.beforeSend = function(xhr, settings) {
			
			if (func_beforesend != null) {
				
				const result = func_beforesend.call(this, xhr, settings); // Call original beforeSend, keeping calling context (this)

				if (result === false) { // Original beforeSend calls for abort 
					return false;
				}
			}

			if (FEEDBACK.getSessionToken()) {
				xhr.setRequestHeader('1100CC-Token', FEEDBACK.getSessionToken());
			}
			xhr.setRequestHeader('1100CC-Status', '1');
		};

		elm_action.request.is_processed = true; // Update request state on context element (elm_action)

		return $.ajax(arr_request);
	};
	
	var doRequestNative = function(arr_request) {
		
		const elm_action = getElement(arr_request.context);
		
		const call = arr_request;
		call.xhr = arr_request.call_xhr();
		
		call.xhr.open('POST', arr_request.url, true);
		
		if (FEEDBACK.getSessionToken()) {
			call.xhr.setRequestHeader('1100CC-Token', FEEDBACK.getSessionToken());
		}
		
		call.xhr.send((call.data ? call.data : null));
		
		call.abort = function() { call.xhr.abort(); }; // Add top-level abort handler
		
		elm_action.request.is_processed = true;
		
		return call;
	};
	
	this.check = function(elm, json, callback) {
	
		var elm = getElement(elm);

		if (!onStage(elm) && !elm.keep_alive) {
			
			SELF.stop(elm);
			return false;
		}
		
		if (json.token !== undefined) {
			
			SELF.setSessionToken(json.token);
			
			if (json.retry_request && elm.request && !elm.request.token_retried) {

				elm.request.token_retried = true; // Retry once; a repeat failure falls through to the normal alert.
				FEEDBACK.callRequest(elm.request.settings);
				
				return false;
			}
		}
		
		if (json.timing !== undefined) {
			console.log('1100CC server-side execution time: '+json.timing+' seconds.');
		}
		
		const str_message = json.message;
		const str_message_type = json.message_type;
		const arr_message_options = (json.message_options ? json.message_options : {});
		arr_message_options.duration = (arr_message_options.duration !== undefined ? arr_message_options.duration : (str_message_type == 'status' ? 3000 : 5000));
		arr_message_options.identifier = (arr_message_options.identifier !== undefined ? arr_message_options.identifier : false);

		if (json.location) {
			
			if (json.location.reload) {
				
				LOCATION.reload(json.location.real, (str_message ? arr_message_options.duration : false));
			} else {
				
				if (json.location.replace) {
					
					LOCATION.replace(json.location.real, json.location.canonical, true);
				} else if (json.location.real) {
					
					LOCATION.push(json.location.real, json.location.canonical, true);
				}
			}
			
			if (json.location.open) {
				LOCATION.open(json.location.open);
			}
		}
		
		// Messages
		
		const is_update = (str_message_type == 'status' ? true : false); // End of request or an update
		
		if (is_update) {
			LOADER.show(elm); // Status update, show the loader immediately/no delay
		} else {
			LOADER.stop(elm);
		}
		
		MESSAGEBOX.checkSystem(json.system_message);
		
		if (arr_message_options.clear) {
			MESSAGEBOX.clear(arr_message_options.clear); // Clear messages explicitly
		}
		
		if (!is_update) {
			SELF.clearMessageIdentifiers(elm); // Clear messages automatically as the whole request has ended
		}
		
		if (str_message) {
			
			MESSAGEBOX.add({message: str_message, type: str_message_type, method: 'append', duration: arr_message_options.duration, persist: arr_message_options.persist, identifier: arr_message_options.identifier});
			SELF.addMessageIdentifier(elm, arr_message_options.identifier);
		}
		
		if (LOCATION.hasChanged() || str_message_type == 'alert') {
			
			SCRIPTER.triggerEvent(elm, 'ajaxerror');
			return false;
		}
		
		// Continue
		
		if (json.data_feedback) {
			
			SELF.setFeedback(json.data_feedback, elm);

			if (LOCATION.hasChanged()) {
				return false;
			}
		}
		
		if (is_update) {
			return true;
		}
		
		if (typeof callback === 'function') {
			callback();
		} else {
			return true;
		}
	};
	
	this.addMessageIdentifier = function(elm, str_identifier) {
		
		if (!str_identifier) {
			return;
		}
		
		var elm = getElement(elm);

		if (elm.messagebox_identifiers == null) {
			elm.messagebox_identifiers = {};
		}
				
		elm.messagebox_identifiers[str_identifier] = str_identifier;
	};
	
	this.clearMessageIdentifiers = function(elm) {
		
		var elm = getElement(elm);
		
		if (elm.messagebox_identifiers == null) {
			return;
		}

		MESSAGEBOX.clear({identifier: Object.values(elm.messagebox_identifiers)});
		
		elm.messagebox_identifiers = null;
	}
	
	this.listen = function(call, key) {
		
		if (key != null) {
			
			arr_listeners[key] = call;
		} else {
			
			for (let i = 0, len = arr_listeners.length; i <= len; i++) {
				
				if (arr_listeners[i] == null) { // Empty useable position
					
					var key = i;
					arr_listeners[key] = call;
					break;
				}
			}
		}

		return key;
	};
		
	this.setFeedback = function(data, elm) {
		
		if (data.store) {
			
			for (var variable in data.store) {
				
				SELF.setFeedbackStore(variable, data.store[variable], elm);			
			}
		}
		
		if (data.broadcast) {
			
			SELF.sendFeedbackBroadcast(data.broadcast, elm);
		}
	};
	
	this.setFeedbackStore = function(variable, data, elm) {
		
		arr_store[variable] = data;		
	};
	
	this.sendFeedbackBroadcast = function(data, elm) {
		
		if (PARSE) { // Document not officially loaded, wait before broadcast
			
			document.addEventListener("documentloaded", function(e) {
				SELF.sendFeedbackBroadcast(data, elm);
			}, {once: true});
		} else {
			
			for (let i = 0, len = arr_listeners.length; i < len; i++) {
			
				if (!arr_listeners[i]) {
					continue;
				}
				
				arr_listeners[i](data, elm);
			}
		}
	};
	
	this.getFeedback = function() {
		
		return arr_store;
	};
	
	var initValidator = function() {
			
		$.validator.classRuleSettings = []; // Ignore classes on elements.
		$.validator.setDefaults({
			onfocusout: false,
			onkeyup: false,
			onclick: false,
			ignore: '',
			errorPlacement: function(error, element) {},
			showErrors: function(errorMap, errorList) {},
			errorClass: 'input-error',
			highlight: function(element, errorClass) {
				element.classList.add(errorClass);
			},
			unhighlight: function(element, errorClass) {
				element.classList.remove(errorClass);
			},
			invalidHandler: function(e, validator) {
				
				SELF.stop(this);
				
				var num_errors = validator.numberOfInvalids();
				
				if (!num_errors) {
					return;
				}
				
				const elm_error = validator.errorList[0].element;
				
				let str_message = 'conf_form_missing_value';
				
				if (num_errors > 1) {
					str_message = 'conf_form_missing_values';
				}
				
				ASSETS.getLabels(elm_error, [str_message], function(data) {
					
					str_message = data[str_message];
					str_message = str_message.replace('[V]{errors}', num_errors);
					
					if (elm_box) {
						elm_box.find('div').html(str_message);
					}
				});
				
				var elm_box = MESSAGEBOX.add({message: '<ul><li><label></label><div>'+str_message+'</div></li></ul>', type: 'attention', method: 'append', duration: 5000});

				validator.defaultShowErrors();
								
				if (elm_error && elm_error.closest('.tabs')) {
					
					var elms_focus = $(elm_error).parents('.tabs > div');
					
					elms_focus.each(function() {
						
						var elm_content = this;
						var elm_tabs = this.parentNode;
							
						if (!elm_tabs.navigationtabs) {
							return;
						}
					
						elm_tabs.navigationtabs.focusContent(elm_content);
					});
				}
			}
		});
	};
	
	this.addValidatorClassRules = function(str_class, arr_rules) {
		
		$.validator.addClassRules(str_class, arr_rules);
	};	
	
	this.addValidatorMethod = function(identifier, func) {
		
		$.validator.addMethod(identifier, func);
	};
	
	this.runValidatorMethod = function(identifier, context, elm, value) {
		
		return $.validator.methods[identifier].call(context, (value == undefined ? '' : value), elm);
	};

	initValidator();
}
var FEEDBACK = new Feedback();

function Loader() {
	
	const SELF = this;
	
	this.start = function(elm) {
		
		var elm = getElement(elm);
		let obj_loader = elm.loader;
		
		if (!obj_loader) {
		
			obj_loader = {
				loading: false,
				elm: false,
				timeout: false,
				timer: false,
				progress: null,
				updated: 0
			};
			
			elm.loader = obj_loader;
		}
		
		if (obj_loader.loading) {
			return;
		}
		
		obj_loader.loading = true;
		elm.loading = true;
	
		obj_loader.timeout = setTimeout(function() {
			SELF.show(elm);
		}, 400);
		
		obj_loader.updated = 0;
		
		obj_loader.timer = setInterval(function() {
			
			if (!onStage(elm) && !elm.keep_alive) {
				
				FEEDBACK.stop(elm);
				return;
			}
			
			if (!elm.keep_alive) {
				
				obj_loader.updated += 1;
			}
			
			if (obj_loader.updated == 240) { // Timeout connection after x seconds
				
				FEEDBACK.stop(elm);
				FEEDBACK.check(elm, {message_type: 'alert', message: '<ul><li><label></label><div>Connection timed out.</div></li></ul>'});
			}
		}, 1000);
	};
	
	this.show = function(elm) {
		
		var elm = getElement(elm);
		const obj_loader = elm.loader;
		
		if (obj_loader.elm) {
			return;
		}
		
		if (obj_loader.timeout) {
			clearTimeout(obj_loader.timeout);			
		}
				
		obj_loader.elm = MESSAGEBOX.add({message: '<span></span>', counter: false, type: 'loading', duration: 0, persist: true, method: 'prepend'});
		
		if (obj_loader.progress !== null) {
			SELF.progress(elm, obj_loader.progress);
		}
	};
	
	this.progress = function(elm, num_progress) {
		
		var elm = getElement(elm);
		const obj_loader = elm.loader;
		
		obj_loader.progress = num_progress;
		
		if (!obj_loader.elm) {
			return;
		}
		
		obj_loader.elm[0].dataset.progress = num_progress;
		obj_loader.elm[0].style.setProperty('--progress', num_progress+'%');
	};
	
	this.stop = function(elm) {
		
		var elm = getElement(elm);
		const obj_loader = elm.loader;
		
		if (!obj_loader || !obj_loader.loading) {
			return;
		}
		
		obj_loader.loading = false;
		elm.loading = false;
		
		clearTimeout(obj_loader.timeout);
		clearInterval(obj_loader.timer);

		if (obj_loader.elm) {
			
			MESSAGEBOX.end(obj_loader.elm);
			
			obj_loader.elm = false;
		}
	};
	
	this.keepAlive = function(elm, keep_alive) {
		
		var elm = getElement(elm);
		
		elm.keep_alive = (keep_alive === false ? false : true);
	};
	
	this.reset = function(elm) {
		
		var elm = getElement(elm);
		const obj_loader = elm.loader;
		
		if (!obj_loader) {
			return;
		}
		
		obj_loader.updated = 0;
	};
}
var LOADER = new Loader();

function WebService(host, port) {
	
	const SELF = this;
	
	this.host = host;
	this.port = port;

	let is_active = false;
	let socket = false;
	let keep_connection = false;
	let timeout_keep_connection = false;
	let func_keep_connection = function(state) {
		
		if (state === true || state === false) {
			
			keep_connection = state;
			clearTimeout(timeout_keep_connection);
			timeout_keep_connection = false;
			
			return;
		}
			
		if (!keep_connection || (keep_connection && timeout_keep_connection)) {
			return;
		}
		
		timeout_keep_connection = setTimeout(function() {
			SELF.listen();
			timeout_keep_connection = false;
		}, 2000);
	};
	let interval_keep_alive = false;
	let func_keep_alive = function(state) {
		
		if (state === false) {
			
			clearInterval(interval_keep_alive);
			interval_keep_alive = false;
		}
		
		if (interval_keep_alive) {
			return;
		}
		
		interval_keep_alive = setInterval(function() {
			SELF.send({alive: true});
		}, 60000);		
	};
				
	this.listen = function() {
		
		if (socket || !SELF.host) {
			return;
		}
						
		const str_host = (window.location.protocol == 'https:' ? 'wss:' : 'ws:')+'//'+SELF.host+(SELF.port ? ':'+SELF.port : '')+'/';

		socket = new WebSocket(str_host);
		
		is_active = false;
		func_keep_connection(true);
		
		SELF.opening();
			
		socket.onopen = function(e) {
		
			SELF.log('Connected.');
			
			is_active = true;
			SELF.opened();
			
			func_keep_alive(true);
		};
		
		socket.onmessage = function(e) {
								
			const data = JSON.parse(e.data);
			
			SELF.receive(data);
		};
		
		socket.onclose = function(e) {
		
			SELF.log('Disconnected.');

			socket = false;
			func_keep_alive(false);
			SELF.closed();
			
			func_keep_connection();
		};
		
		socket.onerror = function(e) {
			
		};
	};

	window.onbeforeunload = function() {
	
		if (!socket) {
			return;
		}
		
		socket.onclose = function () {}; // Disable onclose handler first
		socket.close();
	};
	
	this.isConnected = function() {
		
		if (socket && socket.readyState === socket.OPEN) {
			return true;
		}
		
		return false;
	};
		
	this.stop = function() {
	
		func_keep_connection(false);
		
		if (socket) {
		
			socket.close();
			socket = false;
		}
	};
	
	this.send = function(data) {
		
		if (!socket || !is_active) {
			return false;
		}
		
		socket.send(JSON.stringify(data));
		
		return true;
	};
	
	this.opening = function() {};
	this.opened = function() {};
	this.receive = function(data) {};
	this.closed = function() {};
	
	this.log = function(str_message) {
		
		console.log('1100CC Webservice: '+str_message);
	};
}

function WebServices() {
	
	const SELF = this;
	
	var obj_webservices = {};
	var obj_webservice_tasks = {};
	var obj_tasks_callbacks = {};
	
	this.register = function(host, port, task, arr_callbacks) {
		
		const webservice = getWebService(host, port, task);
		
		obj_tasks_callbacks[task] = arr_callbacks;
				
		obj_tasks_callbacks[task].send = function(data) {
			
			const arr_data = {arr_tasks: {}};
			arr_data.arr_tasks[task] = data;
			
			return webservice.send(arr_data);
		};
		
		if (!webservice.isConnected()) {
			
			webservice.listen();
		} else {
			
			registerTask(task);
		}
		
		return obj_tasks_callbacks[task].send;
	};
	
	this.unregister = function(host, port, task) {
		
		const str_identifier = host+'_'+port;
		
		const webservice = obj_webservices[str_identifier];
		
		if (webservice === undefined) {
			return;
		}
						
		if (obj_tasks_callbacks[task].closed) {
			obj_tasks_callbacks[task].closed();
		}
		
		delete obj_tasks_callbacks[task];
		delete obj_webservice_tasks[str_identifier][task];
				
		if (Object.keys(obj_webservice_tasks[str_identifier]).length === 0) {
			
			webservice.stop();
			delete obj_webservices[str_identifier];
		}
	}
	
	var registerTask = function(task) {
				
		var arr_task = obj_tasks_callbacks[task];
				
		arr_task.send({arr_options: {}}); // Register task at the server
					
		if (arr_task.opened) {
			arr_task.opened();
		}
	};
	
	var getWebService = function(host, port, task) {
		
		var str_identifier = host+'_'+port;
		var webservice = obj_webservices[str_identifier];
				
		if (webservice !== undefined) {
			
			obj_webservice_tasks[str_identifier][task] = true;
			
			return webservice;
		}

		webservice = new WebService(host, port);
		
		webservice.opening = function() {
						
			for (const task in obj_tasks_callbacks) {
				
				const callback = obj_tasks_callbacks[task].opening;
				
				if (callback) {
					callback();
				}
			}
		};
		
		webservice.opened = function() {
						
			for (const task in obj_tasks_callbacks) {
				
				registerTask(task);				
			}
		};
		
		webservice.receive = function(data) {
						
			for (const task in data) {
				
				const callback = obj_tasks_callbacks[task].receive;
				
				if (callback) {
					callback(data[task]);
				}
			}
		};
		
		webservice.closed = function() {
						
			for (const task in obj_tasks_callbacks) {
				
				const callback = obj_tasks_callbacks[task].closed;
				
				if (callback) {
					callback();
				}
			}			
		};
		
		obj_webservices[str_identifier] = webservice;
		
		obj_webservice_tasks[str_identifier] = {};
		obj_webservice_tasks[str_identifier][task] = true;
		
		return webservice;
	};
}
var WEBSERVICES = new WebServices();

function ProcessResponse(elm, xhr_use) {
	
	const SELF = this;
	
	let xhr = xhr_use;
	let is_buffering = true;
	let str_response = '';
	let num_pos_processed = 0;
	let str_processed = '';
	
	SELF.setXHR = function(xhr_use) {
		xhr = xhr_use;
	};
	
	SELF.check = function() {

		if (!is_buffering) {
			
			func_update();
			return;
		}

		// Make sure we have a fully processed first response and no buffer issues (IE)
		
		const str_check = xhr.responseText;
		
		if (!str_check) {
			return;
		}
		
		if (str_check.indexOf('[-PROCESS]') !== -1) {
			is_buffering = false;
		} else if (str_check.indexOf('{') !== -1) { 
			is_buffering = false;
		}
		
		if (!is_buffering) {
			
			func_update();
			return;
		}
			
		setTimeout(function() { // Wait a bit for the first response to get ready
			func_update();
		}, 50);
	};
	
	var func_update = function() {
		
		LOADER.reset(elm);

		if (!xhr.responseText || (xhr.responseText.length <= str_response.length)) {
			return;
		}
		
		str_response = xhr.responseText;
		
		func_parse();
	};
	
	SELF.checkDone = function(str_data) {
		
		if (!str_data) {
			return false;
		}
		
		str_response = str_data+'[PROCESS][-PROCESS]'; // Trigger and parse until the end
		
		func_parse();
		
		return str_processed;
	};
	
	var func_parse = function() {
		
		const arr_pos_delimiters = [];
		
		let num_pos_search = num_pos_processed;
		let num_pos_delimiter_found = str_response.indexOf('[-PROCESS]', num_pos_search);
		
		while (num_pos_delimiter_found !== -1) {
			
			const num_pos_delimiter_open = str_response.indexOf('[PROCESS]', num_pos_search);
			
			arr_pos_delimiters.push([num_pos_delimiter_open, num_pos_delimiter_found + 10]);
			
			num_pos_search = num_pos_delimiter_found + 10;
			num_pos_delimiter_found = str_response.indexOf('[-PROCESS]', num_pos_search);
		}
		
		for (let i = 0, len = arr_pos_delimiters.length; i < len; i++) {
			
			const arr_pos_delimiter = arr_pos_delimiters[i];
			
			const num_pos_start = arr_pos_delimiter[0];
			const num_pos_stop = arr_pos_delimiter[1];
			
			if (num_pos_start > num_pos_processed) {
				str_processed += str_response.substring(num_pos_processed, num_pos_start);
			}
			
			const str = str_response.substring(num_pos_start + 9, num_pos_stop - 10);
			
			num_pos_processed = num_pos_stop;
			
			let json = null;
			
			try {
				json = JSON.parse(str);
			} catch(e) { }
			
			if (json) {
				FEEDBACK.check(elm, json);
			}
		}
	};
	
	SELF.checkError = function(exception) {
		
		if (exception == 'abort') { // Abort is invoked client side, already handled
			return;
		}
		
		if (xhr.responseText) {
			
			let json = null;
			
			try {
				json = JSON.parse(xhr.responseText);
			} catch(e) { }
			
			if (json) {
				FEEDBACK.check(elm, json);
				return;
			}
		}
		
		let str_message = '<ul><li><label></label><div>Connection lost.</div></li></ul>';
		if (exception) {
			str_message = '<ul><li><label></label><div>Connection error: '+exception+'.</div></li></ul>';
		}
		
		FEEDBACK.check(elm, {message_type: 'alert', message: str_message});
	};
	
	SELF.checkUpload = function(e, callback) {
		
		const num_loaded = e.loaded;
		const num_total = e.total;
		const num_percent = (num_loaded / num_total) * 100;
		
		LOADER.reset(elm);
		
		callback(e, num_loaded, num_total, num_percent);
	};
}

(function($) {
	
	$(document).ajaxError(function(e, xhr, settings, exception) {
		
		const process_response = new ProcessResponse(settings.context, xhr);
		
		process_response.checkError(exception);
	});
	    
    const orgXHR = $.ajaxSettings.xhr;
    
    $.ajaxSetup({
		xhr: function() {
			
			// Patch ajax settings to call a progress callback
			
			const xhr = orgXHR();
			
			if (xhr instanceof window.XMLHttpRequest) {
				xhr.addEventListener('progress', this.progress, false);
			}
			
			if (xhr.upload) {
				xhr.upload.addEventListener('progress', this.uploadProgress, false);
			}
			
			return xhr;
		}
    });

	$.ajaxPrefilter(function(options, options_original, jqXHR) {
		
		const process_response = new ProcessResponse(options.context);
		
		// Processing: XHR.readyState = 2/3 (parsing request) or 4 (full request)
		
		options.progress = function(e) {
			
			if (!(e.currentTarget instanceof window.XMLHttpRequest)) { // The send request progress
				return;
			}
			
			process_response.setXHR(e.currentTarget);
			process_response.check();
		};
		
		// Processed: XHR.readyState = 4
		
		options.dataFilter = function(data, type) {
			
			return process_response.checkDone(data);
		};
		
		// Track upload
		
		options.uploadProgress = function(e) {
			
			if (!options_original.uploadProgress) {
				return;
			}
			
			process_response.checkUpload(e, options_original.uploadProgress);
		};
	});
})(jQuery);
