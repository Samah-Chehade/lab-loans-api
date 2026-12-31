<?php
// GET with the X-Session-Token header: who is logged in?
// The app asks this when it opens, to know which panel to show.

require_once __DIR__ . '/auth.php';
require_method('GET');

reply(['user' => public_user(require_login())]);
