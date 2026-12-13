<?php

header("Content-Type: application/json; charset=UTF-8");

session_start();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/my-hobbies/api/(hobbies|users|stats|login|logout|me|selections)(?:/([0-9]+))?/?$#', $uri, $matches)) {

    $resource = $matches[1];
    $id = isset($matches[2]) ? (int)$matches[2] : null;

    require_once 'hobbies.php';

} else {
    http_response_code(404);
    echo json_encode(["message" => "Route introuvable"]);
}

