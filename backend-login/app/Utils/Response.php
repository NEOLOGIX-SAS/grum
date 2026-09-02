<?php

class Response
{
    public static function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data);
        exit;
    }

    public static function success($data = [], $message = "OK", $statusCode = 200)
    {
        self::json([
            "success" => true,
            "message" => $message,
            "data" => $data
        ], $statusCode);
    }

    public static function error($message = "Error", $statusCode = 400)
    {
        self::json([
            "success" => false,
            "message" => $message
        ], $statusCode);
    }
}