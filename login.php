<?php
/**
 * login.php — Handles POST from index.php (legacy redirect support)
 * The login logic is now in index.php. This file just redirects.
 */
header("Location: index.php");
exit();
