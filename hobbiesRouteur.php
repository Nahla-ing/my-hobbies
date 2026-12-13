<?php

$uri = $_SERVER['REQUEST_URI'];

if (preg_match('#^/my-hobbies/api/hobbies(?:/([0-9]+))?$#', $uri, $matches)) {
    $id = isset($matches[1]) ? (int)$matches[1] : null;
    require_once 'hobbies.php';
} else {
    http_response_code(404);
    echo json_encode(["message" => "Route introuvable"]);
}
