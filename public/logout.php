<?php
// public/logout.php

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';

Auth::logout();
redirect('/login.php');
