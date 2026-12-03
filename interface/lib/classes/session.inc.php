<?php

/*
Copyright (c) 2010, Till Brehm, projektfarm Gmbh
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

class session implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {

	private $session_array = array();
	private $db;
	private $timeout = 0;
	private $permanent = false;
	private $lock_name = '';

	function __construct($session_timeout = 0) {
		try {
			$this->db = new db;
		} catch (Exception $e) {
			$this->db = false;
		}
		$this->timeout = $session_timeout;
	}
	
	function set_timeout($session_timeout = 0) {
		$old_timeout = $this->timeout;
		$this->timeout = $session_timeout;
		return $old_timeout;
	}
	
	function set_permanent($value = false) {
		$this->permanent = $value;
	}

	//* The table stores a hash of the session ID, never the ID itself
	public function hash_id($session_id) {
		return hash('sha256', (string)$session_id);
	}

	#[\ReturnTypeWillChange]
	public function create_sid() {
		return bin2hex(random_bytes(32));
	}

	//* Strict mode: only IDs of stored sessions that have not timed out are accepted
	public function validate_sid($session_id) {
		if($this->timeout > 0) {
			$rec = $this->db->queryOneRecord("SELECT session_id FROM sys_session WHERE session_id = ? AND (`permanent` = 'y' OR last_updated >= DATE_SUB(NOW(), INTERVAL ? MINUTE))", $this->hash_id($session_id), $this->timeout);
		} else {
			$rec = $this->db->queryOneRecord("SELECT session_id FROM sys_session WHERE session_id = ?", $this->hash_id($session_id));
		}
		return is_array($rec);
	}

	#[\ReturnTypeWillChange]
	public function validateId($session_id) {
		return $this->validate_sid($session_id);
	}

	#[\ReturnTypeWillChange]
	public function updateTimestamp($session_id, $session_data) {
		return $this->write($session_id, $session_data);
	}

	#[\ReturnTypeWillChange]
	public function open ($save_path, $session_name) {
		return true;
	}

	//* One request per session at a time, like the file sessions of PHP; after 10 seconds the request goes on without the lock
	private function lock($session_id) {
		$lock_name = 'ispc_session_'.substr($this->hash_id($session_id), 0, 48);
		if($lock_name == $this->lock_name) return;
		$this->unlock();
		$this->db->queryOneRecord('SELECT GET_LOCK(?, 10) AS locked', $lock_name);
		$this->lock_name = $lock_name;
	}

	private function unlock() {
		if($this->lock_name == '') return;
		$this->db->queryOneRecord('SELECT RELEASE_LOCK(?) AS released', $this->lock_name);
		$this->lock_name = '';
	}

	#[\ReturnTypeWillChange]
	public function close () {

		$this->unlock();
		if (!empty($this->session_array)) {
			// Run probabilistic GC (1% of requests) instead of executing two DELETEs on every single HTTP request
			try {
				$run_gc = (random_int(1, 100) === 1);
			} catch (Exception $e) {
				$run_gc = (mt_rand(1, 100) === 1);
			}
			if ($run_gc) {
				$this->gc((int)ini_get('session.gc_maxlifetime'));
			}
			return true;
		}
		return true;
	}

	#[\ReturnTypeWillChange]
	public function read ($session_id) {

		$this->lock($session_id);
		if($this->timeout > 0) {
			$rec = $this->db->queryOneRecord("SELECT * FROM sys_session WHERE session_id = ? AND (`permanent` = 'y' OR last_updated >= DATE_SUB(NOW(), INTERVAL ? MINUTE))", $this->hash_id($session_id), $this->timeout);
		} else {
			$rec = $this->db->queryOneRecord("SELECT * FROM sys_session WHERE session_id = ?", $this->hash_id($session_id));
		}

		if (is_array($rec)) {
			$this->session_array = $rec;
			return $this->session_array['session_data'];
		} else {
			return '';
		}
	}

	#[\ReturnTypeWillChange]
	public function write ($session_id, $session_data) {

		if (!empty($this->session_array) && $this->session_array['session_id'] != $this->hash_id($session_id)) {
			$this->session_array = array();
		}

		// Dont write session_data to DB if session data has not been changed after reading it.
		if(isset($this->session_array['session_data']) && $this->session_array['session_data'] != '' && $this->session_array['session_data'] == $session_data) {
			// Throttle last_updated timestamp writes to at most once every 60 seconds when unchanged
			$last_ts = isset($this->session_array['last_updated']) ? strtotime($this->session_array['last_updated']) : 0;
			if (!$last_ts || (time() - $last_ts) >= 60) {
				$this->db->query("UPDATE sys_session SET last_updated = NOW() WHERE session_id = ?", $this->hash_id($session_id));
			}
			return true;
		}


		if (@$this->session_array['session_id'] == '') {
			$sql = "REPLACE INTO sys_session (session_id,date_created,last_updated,session_data,permanent) VALUES (?,NOW(),NOW(),?,?)";
			$this->db->query($sql, $this->hash_id($session_id), $session_data, ($this->permanent ? 'y' : 'n'));

		} else {
			$sql = "UPDATE sys_session SET last_updated = NOW(), session_data = ?" . ($this->permanent ? ", `permanent` = 'y'" : "") . " WHERE session_id = ?";
			$this->db->query($sql, $session_data, $this->hash_id($session_id));

		}

		return true;
	}

	#[\ReturnTypeWillChange]
	public function destroy ($session_id) {

		$sql = "DELETE FROM sys_session WHERE session_id = ?";
		$this->db->query($sql, $this->hash_id($session_id));

		return true;
	}

	#[\ReturnTypeWillChange]
	public function gc ($max_lifetime) {

		$sql = "DELETE FROM sys_session WHERE last_updated < DATE_SUB(NOW(), INTERVAL ? SECOND) AND `permanent` != 'y'";
		$this->db->query($sql, intval($max_lifetime));
			
		/* delete very old even if they are permanent */
		$sql = "DELETE FROM sys_session WHERE last_updated < DATE_SUB(NOW(), INTERVAL 1 YEAR)";
		$this->db->query($sql);

		return 0;

	}

	function __destruct () {
		@session_write_close();

	}

}

?>
