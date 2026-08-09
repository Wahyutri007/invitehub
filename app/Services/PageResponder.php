<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class PageResponder
{
    public function page(Request $request, callable $action, string $view): Response
    {
        $this->prepareRequest($request);

        ob_start();
        try {
            $data = $action();
            $prefix = (string) ob_get_clean();
            $content = $prefix . view($view, is_array($data) ? $data : [])->render();
        } catch (Throwable $error) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $error;
        }

        return $this->response($content);
    }

    public function endpoint(Request $request, callable $action): Response
    {
        $this->prepareRequest($request);

        ob_start();
        try {
            $action();
            $content = (string) ob_get_clean();
        } catch (Throwable $error) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $error;
        }

        return $this->response($content);
    }

    private function prepareRequest(Request $request): void
    {
        $_GET = $request->query->all();
        $_POST = $request->request->all();

        if (FORCE_HTTPS && !$request->isSecure() && PHP_SAPI !== 'cli') {
            $host = (string) (parse_url(BASE_URL, PHP_URL_HOST) ?: '');
            $port = parse_url(BASE_URL, PHP_URL_PORT);
            if ($host !== '') {
                $authority = $host . ($port ? ':' . (int) $port : '');
                $target = 'https://' . $authority . '/' . ltrim($request->getRequestUri(), '/');
                throw new HttpResponseException(redirect()->away($target, 301));
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            $cookieName = SESSION_COOKIE_NAME !== '' ? SESSION_COOKIE_NAME : session_name();
            if ($cookieName !== '' && session_name() !== $cookieName) {
                session_name($cookieName);
            }

            $incomingSessionId = (string) ($_COOKIE[$cookieName] ?? '');
            if ($incomingSessionId !== '' && !preg_match('/\A[A-Za-z0-9,-]{1,128}\z/D', $incomingSessionId)) {
                unset($_COOKIE[$cookieName]);
                $request->cookies->remove($cookieName);
                session_id('');
            }

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => SESSION_COOKIE_PATH ?: '/',
                'domain' => SESSION_COOKIE_DOMAIN,
                'secure' => $request->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        $_SERVER['SCRIPT_NAME'] = '/' . trim($request->path(), '/');
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        $_SERVER['REQUEST_METHOD'] = $request->method();
        $_SERVER['REQUEST_URI'] = '/' . ltrim($request->getRequestUri(), '/');
        http_response_code(200);
    }

    private function response(string $content): Response
    {
        $status = http_response_code();
        $response = response($content, is_int($status) && $status >= 100 ? $status : 200);

        foreach (headers_list() as $header) {
            if (!str_contains($header, ':')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode(':', $header, 2));
            if ($name !== '') {
                $response->headers->set($name, $value, false);
            }
        }

        return $response;
    }
}