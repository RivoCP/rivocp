<?php

/*
	Form Definition

	Tabledefinition

	Datatypes:
	- INTEGER (Forces the input to Int)
	- DOUBLE
	- CURRENCY (Formats the values to currency notation)
	- VARCHAR (no format check, maxlength: 255)
	- TEXT (no format check)
	- DATE (Dateformat, automatic conversion to timestamps)

	Formtype:
	- TEXT (Textfield)
	- TEXTAREA (Textarea)
	- PASSWORD (Password textfield, input is not shown when edited)
	- SELECT (Select option field)
	- RADIO
	- CHECKBOX
	- CHECKBOXARRAY
	- FILE

	VALUE:
	- Wert oder Array

	Hint:
	The ID field of the database table is not part of the datafield definition.
	The ID field must be always auto incement (int or bigint).


*/

$form["title"]    = "Spamfilter policy";
$form["description"]  = "";
$form["name"]    = "spamfilter_policy";
$form["action"]   = "spamfilter_policy_edit.php";
$form["db_table"]  = "spamfilter_policy";
$form["db_table_idx"] = "id";
$form["db_history"]  = "yes";
$form["tab_default"] = "policy";
$form["list_default"] = "spamfilter_policy_list.php";
$form["auth"]   = 'yes'; // yes / no
$form["keep_stored_values"] = array('virus_quarantine_to', 'spam_quarantine_to', 'banned_quarantine_to', 'bad_header_quarantine_to', 'clean_quarantine_to', 'other_quarantine_to', 'addr_extension_virus', 'addr_extension_spam', 'addr_extension_banned', 'addr_extension_bad_header', 'newvirus_admin', 'virus_admin', 'banned_admin', 'bad_header_admin', 'spam_admin', 'banned_rulenames');

$form["auth_preset"]["userid"]  = 0; // 0 = id of the user, > 0 id must match with id of current user
$form["auth_preset"]["groupid"] = 0; // 0 = default groupid of the user, > 0 id must match with groupid of current user
$form["auth_preset"]["perm_user"] = 'riud'; //r = read, i = insert, u = update, d = delete
$form["auth_preset"]["perm_group"] = 'riud'; //r = read, i = insert, u = update, d = delete
$form["auth_preset"]["perm_other"] = 'r'; //r = read, i = insert, u = update, d = delete

$form["tabs"]['policy'] = array (
	'title'  => "Policy",
	'width'  => 100,
	'template'  => "templates/spamfilter_policy_edit.htm",
	'fields'  => array (
		//#################################
		// Begin Datatable fields
		//#################################
		'policy_name' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'TEXT',
			'default' => '',
			'validators' => array (  0 => array ( 'type' => 'NOTEMPTY',
					'errmsg'=> 'policyname_error_notempty'),
			),
			'filters'   => array(
					0 => array( 'event' => 'SAVE',
					'type' => 'STRIPTAGS'),
					1 => array( 'event' => 'SAVE',
					'type' => 'STRIPNL')
			),
			'value'  => '',
			'width'  => '30',
			'maxlength' => '255'
		),
		'virus_lover' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'SELECT',
			'default' => 'N',
			'filters'   => array( 0 => array( 'event' => 'SAVE',
					'type' => 'TOUPPER')
			),
			'value'  => array('N' => 'No', 'Y' => 'Yes')
		),
		'spam_lover' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'SELECT',
			'default' => 'N',
			'filters'   => array( 0 => array( 'event' => 'SAVE',
					'type' => 'TOUPPER')
			),
			'value'  => array('N' => 'No', 'Y' => 'Yes')
		),
		//#################################
		// END Datatable fields
		//#################################
	)
);


// Amavis tab removed (Rspamd-only)

$form["tabs"]['rspamd'] = array (
	'title'  => "Rspamd",
	'width'  => 100,
	'template'  => "templates/spamfilter_rspamd_edit.htm",
	'fields'  => array (
		//#################################
		// Begin Datatable fields
		//#################################
		'rspamd_greylisting' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'CHECKBOX',
			'default' => 'n',
			'value'  => array(0 => 'n', 1 => 'y')
		),
		'rspamd_spam_greylisting_level' => array (
			'datatype' => 'DOUBLE',
			'formtype' => 'TEXT',
			'default' => '0',
			'value'  => '',
			'width'  => '10',
			'maxlength' => '255'
		),
		'rspamd_spam_tag_level' => array (
			'datatype' => 'DOUBLE',
			'formtype' => 'TEXT',
			'default' => '0',
			'value'  => '',
			'width'  => '10',
			'maxlength' => '255'
		),
		'rspamd_spam_tag_method' => array (
			'datatype' => 'VARCHAR',
			'formtype' => 'SELECT',
			'default' => 'rewrite_subject',
			'value'  => array('add_header' => $app->lng('add_header_txt'), 'rewrite_subject' => $app->lng('rewrite_subject_txt'))
		),
		'rspamd_spam_kill_level' => array (
			'datatype' => 'DOUBLE',
			'formtype' => 'TEXT',
			'default' => '0',
			'value'  => '',
			'width'  => '10',
			'maxlength' => '255'
		),
		//#################################
		// END Datatable fields
		//#################################
	)
);
