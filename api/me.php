
<?php

require_once __DIR__ . "/_response.php";
require_once __DIR__ . "/_auth.php";
require_once __DIR__ . "/_rules.php";

check_method(["GET"]);

$user = currentUser();

success([
    "user" => $user
]);
