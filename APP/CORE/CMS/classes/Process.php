<?php

/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

class Process {
	
	protected $str_command;
	protected $str_user_host;
	protected $pid;

	public function __construct($arr_command = null, $str_user_host = null) {
		
		if ($arr_command == null) {
			return;
		}
		
		if (is_string($arr_command)) { // Only when command is escaped properly!
			$this->str_command = $arr_command;
		} else {
			$this->str_command = arr2String(arrParseRecursive($arr_command, 'escapeshellarg'), ' ');
		}
		
		$this->str_user_host = $str_user_host;
		
		$this->open();
	}
	
	protected function open() {
		
		/*
		* Do no wait/block (nohub) command
		* Redirect standard output (stdout) to /dev/null
		* Redirect standard error (2) to standard output (1) (2>&1) 
		* Return process ID by shell ($!)
		*/
		
		$str_command = 'nohup '.$this->str_command.' > /dev/null 2>&1 & echo $!';
		exec($str_command, $op);
		
		$this->setPID((int)$op[0]);
	}

	public function setPID($pid) {
		
		$this->pid = $pid;
	}

	public function getPID() {
		
		return $this->pid;
	}

	public function status() {
		
		$str_command = 'ps -p '.$this->pid;
		
		exec($str_command, $op);
		
		if (!isset($op[1])) {
			return false;
		} else {
			return true;
		}
	}

	public function start() {
		
		if ($this->str_command != '') {
			$this->open();
		} else {
			return true;
		}
	}

	public function close() {
		
		$str_command = 'kill '.$this->pid;
		exec($str_command);
		
		if ($this->status() == false) {
			return true;
		} else {
			return false;
		}
	}
}
