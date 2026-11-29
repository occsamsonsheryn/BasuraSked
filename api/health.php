
<?php

require_once __DIR__ . "/_db.php";
require_once __DIR__ . "/_response.php";
require_once __DIR__ . "/_rules.php";

check_method(["GET"]);

respond(200, [
    "success" => true,
    "message" => "BasuraSked API is working!",
    "database" => "Connected"
]);
