<?php

use Illuminate\Http\Exceptions\HttpResponseException;

function finish_response(string $content = ''): never
{
    if ($content !== '') {
        echo $content;
    }

    $status = http_response_code();
    $body = ob_get_level() > 0 ? (string) ob_get_contents() : $content;
    $response = response($body, is_int($status) && $status >= 100 ? $status : 200);

    foreach (headers_list() as $header) {
        if (!str_contains($header, ':')) {
            continue;
        }
        [$name, $value] = array_map('trim', explode(':', $header, 2));
        if ($name !== '') {
            $response->headers->set($name, $value, false);
        }
    }

    throw new HttpResponseException($response);
}
