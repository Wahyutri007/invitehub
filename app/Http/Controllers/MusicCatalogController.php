<?php

namespace App\Http\Controllers;

use App\Services\EpidemicSound;
use App\Services\PageResponder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class MusicCatalogController extends Controller
{
    public function index(Request $request, PageResponder $pages, EpidemicSound $catalog): Response
    {
        return $pages->endpoint($request, static function () use ($request, $catalog) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            $user = current_user();
            abort_unless($user && ($user['status'] ?? '') === 'active', 401);
            $data = $request->validate(['wedding_id' => 'required|integer|min:1', 'q' => 'nullable|string|max:120', 'page' => 'nullable|integer|min:1|max:500', 'track_id' => 'required_if:action,preview|string|regex:/\A[A-Za-z0-9_-]{1,100}\z/D', 'action' => 'nullable|in:preview']);
            $wedding = find_wedding_for_current_user((int) $data['wedding_id']);
            abort_unless($wedding, 404);
            $owner = wedding_policy_user($wedding, $user);
            abort_unless(package_entitlements($owner)['music'], 403);
            if ($request->isMethod('post')) {
                verify_csrf();
                abort_unless(($data['action'] ?? '') === 'preview', 422);
            }
            try {
                if ($request->isMethod('post')) {
                    $result = ['url' => $catalog->preview($data['track_id'], (int) $owner['id'])];
                } else {
                    $result = $catalog->search((string) ($data['q'] ?? ''), (int) ($data['page'] ?? 1));
                }
                echo json_encode($result, JSON_THROW_ON_ERROR);
            } catch (RuntimeException $error) {
                http_response_code(503);
                echo json_encode(['message' => $error->getMessage()], JSON_THROW_ON_ERROR);
            }
        });
    }
}
