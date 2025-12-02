<?php
	session_id('uid');
	session_start();
	session_destroy();
	session_commit();

	header('Location:https://ferroamigos.tuingapp.com/#/login');
