<?php

namespace App\Http\Controllers;

use App\Services\PageResponder;
use App\Support\InvitationSectionCatalog;
use App\Support\InvitationSectionComposer;
use App\Support\InvitationWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class InvitationSectionController extends Controller
{
    public function preview(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function () use ($request) {
            require_login();
            send_private_page_headers();
            $wedding = find_wedding_for_current_user((int) $request->query('id'));
            abort_unless($wedding, 404, 'Undangan tidak ditemukan.');
            $owner = wedding_policy_user($wedding, current_user());
            $preset = InvitationSectionCatalog::load()->resolve((string) $request->query('preset'), $owner);
            $block = ['block_uid' => 'section-preview', 'block_type' => $preset['type'], 'content' => $preset['block']['content'], 'style' => []];
            foreach (get_wedding_blocks((int) $wedding['id']) as $existing) {
                if ($existing['block_uid'] === $request->query('uid') && $existing['block_type'] === $preset['type']) {
                    $block = $existing;
                    break;
                }
            }
            $rows = static function ($table) use ($wedding): array {
                $query = db()->prepare("SELECT * FROM {$table} WHERE wedding_id=? ORDER BY id");
                $query->execute([$wedding['id']]);

                return $query->fetchAll();
            };
            $caps = package_entitlements($owner);
            $events = InvitationWorkspace::eventsForSide($rows('wedding_events'), decode_builder_json($wedding['invitation_meta'] ?? ''), 'both');
            echo InvitationSectionComposer::frame($preset, $block, [
                'wedding' => $wedding, 'guest' => null, 'guestRsvp' => null, 'events' => $events,
                'gallery' => $rows('wedding_galleries'), 'gifts' => $caps['gift'] ? $rows('wedding_gifts') : [],
                'comments' => [], 'runtimeCaps' => $caps, 'isPreview' => true,
            ]);
        });
    }
}
