# Lucinda URL Requester

Lightweight, object-oriented HTTP client built directly on PHP's cURL extension.
It supports single requests, concurrent requests, shared cURL state, file
transfers, cookies, proxies, custom TLS configuration, and transfer progress.

## Basic input and output

![HTTP client request.](docs/diagrams/readme-flow.svg)

Configure a Request and execute it to obtain a Response. HTTP 4xx/5xx remain
responses; transport and configuration failures use named exceptions.

## Requirements

- PHP 8.1 or newer
- `ext-curl`
- Composer

## Installation

```bash
composer require lucinda/requester
```

All public classes use the `Lucinda\URL` namespace.

## Quick Start

```php
<?php

use Lucinda\URL\Request;

$request = new Request("https://example.com");
$response = $request->execute();

echo $response->getStatusCode();
echo $response->getBody();
```

`Request` uses `GET` by default. `execute()` returns a `Response` for any HTTP
response, including 4xx and 5xx statuses. Transport and request-configuration
failures throw exceptions.

## Requests

### Methods and Bodies

```php
use Lucinda\URL\Request;
use Lucinda\URL\Request\Method;

$request = new Request("https://example.com/users");
$request->setMethod(Method::POST);
$request->setParameters([
    "name" => "Alice",
    "email" => "alice@example.com",
]);

$response = $request->execute();
```

For an encoded or binary body, use `setRaw()`:

```php
$request->setMethod(Method::PUT);
$request->setRaw(json_encode(["enabled" => true], JSON_THROW_ON_ERROR));
$request->setHeaders()->addCustomHeader("Content-Type", "application/json");
```

Supported methods are `GET`, `POST`, `PUT`, `DELETE`, `HEAD`, `OPTIONS`,
`CONNECT`, `TRACE`, and `PATCH`.

### Query Parameters

Query parameters can be included in the URL directly:

```php
$request = new Request("https://example.com/search?q=php&page=2");
```

### Request Headers

```php
$headers = $request->setHeaders();
$headers->setUserAgent("MyClient/1.0");
$headers->setReferer("https://example.com");
$headers->addCustomHeader("Accept", "application/json");
```

Specialized methods are available for `User-Agent`, `Referer`, conditional
request headers, and cookies. Options already covered by the API cannot be set
again through `setCustomOption()`.

### Cookies on a Request

```php
use Lucinda\URL\Cookies\Cookie;

$cookie = new Cookie("session", "token");
$request->setHeaders()->addCookie($cookie);
```

Outgoing `Cookie` headers contain only `name=value` pairs. Attributes such as
`Domain`, `Path`, `Secure`, and `HttpOnly` belong to stored cookies and
`Set-Cookie` responses; they are not sent in a request's `Cookie` header.

### Proxy

```php
$proxy = $request->setProxy();
$proxy->setHost("127.0.0.1", 8080);
$proxy->setAuthentication("username", "password");
```

### Redirects and Timeouts

```php
$response = $request->execute(
    maxRedirectionsAllowed: 5,
    timeout: 10_000
);
```

Timeouts are expressed in milliseconds. Redirects are disabled when the first
argument is zero.

### TLS and Client Certificates

HTTPS requests use libcurl's configured system trust store by default. Call
`setSSL()` only when a custom certificate authority bundle or client certificate
is required:

```php
$ssl = $request->setSSL("/path/to/ca-bundle.pem");
$ssl->setCertificate("/path/to/client.crt", "certificate-password");
$ssl->setPrivateKey("/path/to/client.key", "key-password");
```

TLS peer and host verification remain enabled.

### Custom cURL Options

Use `setCustomOption()` for an easy-handle option not represented by the API:

```php
$request->setCustomOption(CURLOPT_PRIVATE, "request-id");
```

Use `Response::getCustomOption()` for additional `CURLINFO_*` values:

```php
$contentType = $response->getCustomOption(CURLINFO_CONTENT_TYPE);
```

Covered options are rejected so their state cannot conflict with the typed API.

## Concurrent Requests

`MultiRequest` executes multiple requests through a cURL multi handle and
returns responses in insertion order.

```php
use Lucinda\URL\MultiRequest;
use Lucinda\URL\Request;
use Lucinda\URL\Request\Pipelining;

$requests = new MultiRequest(Pipelining::HTTP2);
$requests->add(new Request("https://example.com/users"));
$requests->add(new Request("https://example.com/teams"));

$responses = $requests->execute(timeout: 10_000);
```

Available pipelining modes are `DISABLED`, `HTTP1`, `HTTP2`, and `HTTP1_HTTP2`.
Multi-handle options not covered by the API can be configured with
`setCustomOption()`.

## Shared Request State

`SharedRequest` attaches requests to a cURL share handle. Each request is still
executed individually.

```php
use Lucinda\URL\Request;
use Lucinda\URL\Request\ShareType;
use Lucinda\URL\SharedRequest;

$shared = new SharedRequest(ShareType::COOKIES);

$first = new Request("https://example.com/login");
$second = new Request("https://example.com/profile");

$shared->add($first);
$shared->add($second);

$firstResponse = $first->execute();
$secondResponse = $second->execute();
```

Share types are `COOKIES`, `DNS_CACHE`, and `SSL_SESSION`.

## File Transfers

### Upload

Use `FileUpload` for POST or PUT uploads. PUT reads from a local file:

```php
use Lucinda\URL\FileUpload;
use Lucinda\URL\Request\Method;

$upload = new FileUpload("https://example.com/upload");
$upload->setMethod(Method::PUT);
$upload->setFile("/path/to/local-file.bin");
$response = $upload->execute();
```

For POST uploads, use `setRaw()` instead of `setParameters()`.

### Download

```php
use Lucinda\URL\FileDownload;

$download = new FileDownload("https://example.com/archive.zip");
$download->setFile("/path/to/archive.zip");
$response = $download->execute();
```

`FileDownload` accepts only GET requests and requires a destination file.

### Progress

Implement `Lucinda\URL\Response\Progress` and attach it with
`setProgressHandler()`:

```php
use Lucinda\URL\Response\Progress;

$progress = new class implements Progress {
    public function getBufferSize(): int
    {
        return 64 * 1024;
    }

    public function handle(int $totalSize, int $processedSize): void
    {
        // Report or persist progress.
    }
};

$download->setProgressHandler($progress);
```

## Cookie Storage

The `Cookies` class manages libcurl's in-memory cookie engine and Netscape
cookie files:

```php
use Lucinda\URL\Cookies;
use Lucinda\URL\Request;

$request = new Request("https://example.com");
$cookies = new Cookies($request->getConnection());
$cookies->setFileToRead("/path/to/cookies.txt");
$cookies->setFileToWrite("/path/to/cookies.txt");

$response = $request->execute();
$storedCookies = $cookies->getAll();
```

`CookieHeader` serializes and parses `Set-Cookie` header values. `CookieFile`
serializes and parses Netscape cookie-file entries.

## Responses

```php
$response->getStatusCode(); // int
$response->getURL();        // effective URL
$response->getDuration();   // milliseconds
$response->getBody();       // response body
$response->getHeaders();    // array<string, string|string[]>
```

Header names map to strings when they occur once. Repeated headers, including
multiple `Set-Cookie` fields, are returned as ordered string arrays.

Set `Request::setReturnTransfer(false)` when the body should be written directly
by cURL instead of returned. The same setting is available on `MultiRequest`.

## Error Handling

The API uses five exception types:

- `Lucinda\URL\Exceptions\Request\Exception` for invalid request configuration and cURL
  options.
- `Lucinda\URL\Exceptions\Response\Exception` for transport or response retrieval errors.
- `Lucinda\URL\Exceptions\FileNotFoundException` for missing local files.

HTTP error statuses are not exceptions. Inspect `Response::getStatusCode()` to
apply application-specific handling for 4xx and 5xx responses.

Malformed cookie data uses
`Lucinda\URL\Exceptions\Cookies\CookieFileException` for a Netscape cookie
file entry and `Lucinda\URL\Exceptions\Cookies\CookieHeaderException` for a
Set-Cookie response header. Both preserve the `InvalidArgumentException`
catch contract and any wrapped cause.

## Extension Policy

All concrete classes are `final` except `Lucinda\URL\Request`. `Request` remains
open because the API's `FileUpload` and `FileDownload` classes extend it.
Interfaces and enums remain available for their intended contracts and values.

## Development

```bash
composer install
php test.php
```

The integration suite starts a private local HTTP receiver. It requires the
OpenSSL command-line executable and generates a short-lived CA, client
certificate, and encrypted private key in a temporary runtime directory.
Generated credentials are deleted after the run and are not stored in the
repository.

Set `OPENSSL_BINARY` when OpenSSL is not available as `openssl` on `PATH`.

Two execution scenarios also contact external HTTPS endpoints. They need
outbound HTTPS access in addition to the local receiver. The single-request
scenario accepts `REQUESTER_TEST_HTTPS_URL` as an endpoint override.

Test classes mirror `src/` in `tests/`. Documented HTTP-server and certificate
utilities live in `tests_support/` under `Test\Lucinda\URL\Support`. Static
configuration and payloads live in `tests_config/`.
