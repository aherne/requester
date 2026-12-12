<?php

session_start();
header("Content-Type: application/json");
if (isset($_GET["delay"])) {
    $delay = max(0, min(1000, (int) $_GET["delay"]));
    usleep($delay * 1000);
}
if (isset($_GET["redirect"]) && (int) $_GET["redirect"] > 0) {
    $redirectsRemaining = (int) $_GET["redirect"] - 1;
    header("X-Redirect-Hop: " . $redirectsRemaining);
    $query = ["redirect" => $redirectsRemaining];
    if (isset($_GET["duplicate_headers"])) {
        $query["duplicate_headers"] = 1;
    }
    header("Location: /receiver.php?" . http_build_query($query), true, 302);
    exit;
}
if (isset($_GET["duplicate_headers"])) {
    header("Warning: 199 requester first", false);
    header("Warning: 299 requester second", false);
}
if (!empty($_GET["newcookie"])) {
    setcookie("hello", "world", time() + 3600, "/");
}
if ($_SERVER["REQUEST_METHOD"] == "PUT") {
    $input = file_get_contents("php://input");
    $is_json = json_decode($input);
    if ($is_json) {
        file_put_contents(__DIR__ . '/upload.json', $input);
    } else {
        echo json_encode(["request" => $input, "body" => "OK"]);
    }
} elseif (
    $_SERVER["REQUEST_METHOD"] == "POST" && $input = file_get_contents(
        "php://input"
    )
) {
    file_put_contents(__DIR__ . '/upload.json', $input);
} else {
    echo json_encode(
        [
            "headers" => getallheaders(),
            "request" => $_REQUEST,
            "server" => $_SERVER,
            "files" => $_FILES,
            "session" => $_SESSION,
            "body" => "OK"
        ]
    );
}
