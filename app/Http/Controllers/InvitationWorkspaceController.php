<?php

namespace App\Http\Controllers;

use App\Services\EpidemicSound;
use App\Services\InvitationMusic;
use App\Services\PageResponder;
use App\Support\ImportedTemplateCatalog;
use App\Support\InvitationSectionCatalog;
use App\Support\InvitationSectionEditor;
use App\Support\InvitationWorkspace;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InvitationWorkspaceController extends Controller
{
    public function pick(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, static function () {
            require_login();
            $template = getv('template') ? find_wedding_template((int) getv('template')) : null;
            $query = $template ? http_build_query(['q' => $template['name'], 'type' => $template['event_type'] ?? 'wedding']) : '';
            app_redirect('dashboard/templates.php'.($query !== '' ? '?'.$query : ''));
        });
    }

    public function legacy(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, static function () use ($request) {
            require_login();
            $tab = match (true) {
                str_contains($request->path(), 'guests') => 'guests',
                str_contains($request->path(), 'media') => 'media',
                default => 'share',
            };
            app_redirect('dashboard/weddings/edit.php?id='.(int) getv('wedding_id', getv('id')).'&tab='.$tab);
        });
    }

    public function edit(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function () use ($request) {
            require_login();
            $user = current_user();
            $id = (int) getv('id');
            $wedding = find_wedding_for_current_user($id);
            abort_unless($wedding, 404, 'Undangan tidak ditemukan.');
            $owner = wedding_policy_user($wedding, $user);
            ensure_guest_rsvp_schema();
            ensure_media_schema();
            ensure_share_center_schema();
            $tabs = ['details' => 'Isi undangan', 'events' => 'Acara', 'media' => 'Foto & musik', 'components' => 'Edit teks', 'design' => 'Bagian & animasi', 'gifts' => 'Hadiah', 'guests' => 'Tamu', 'share' => 'Bagikan'];
            $tab = isset($tabs[getv('tab')]) ? getv('tab') : 'details';
            $errors = [];
            $input = [];
            if ($request->isMethod('post')) {
                verify_csrf();
                try {
                    $this->save($request, $wedding, $owner);
                    flash('success', 'Perubahan berhasil disimpan.');
                    app_redirect('dashboard/weddings/edit.php?id='.$id.'&tab='.$tab);
                } catch (ValidationException $error) {
                    $errors = $error->validator->errors()->all();
                    $input = $request->all();
                    http_response_code(422);
                } catch (HttpResponseException|HttpException|\PDOException $error) {
                    throw $error;
                } catch (RuntimeException $error) {
                    $errors = [$error->getMessage()];
                    $input = $request->all();
                    http_response_code(422);
                }
            }
            $wedding = find_wedding_for_current_user($id);
            $meta = decode_builder_json($wedding['invitation_meta'] ?? '');
            $events = $this->rows('wedding_events', $id);
            $eventsByType = array_column($events, null, 'event_type');
            $gallery = $this->rows('wedding_galleries', $id);
            $guests = $this->rows('wedding_guests', $id);
            $gifts = $this->rows('wedding_gifts', $id);
            $blocks = get_wedding_blocks($id);
            $definitions = default_wedding_blocks();
            $template = ! empty($wedding['selected_template_id']) ? find_wedding_template((int) $wedding['selected_template_id']) : null;
            if (! $template) {
                foreach ($blocks as $block) {
                    $sourceId = (int) ($block['style']['sourceTemplate'] ?? 0);
                    $provider = $block['style']['sourceProvider'] ?? 'indoinvite';
                    if ($sourceId && in_array($provider, ImportedTemplateCatalog::PROVIDERS, true)) {
                        $query = db()->prepare('SELECT id FROM wedding_templates WHERE slug=? LIMIT 1');
                        $query->execute([$provider.'-'.$sourceId]);
                        $template = find_wedding_template((int) $query->fetchColumn());
                        break;
                    }
                }
            }
            $caps = package_entitlements($owner);
            $savedMusic = $tab === 'media' && $caps['music'] ? (new InvitationMusic(db(), app(EpidemicSound::class)))->saved($id) : [];
            $catalogAvailable = app(EpidemicSound::class)->available();
            $previewUrl = preview_wedding_url($wedding['slug']);
            $publicUrl = public_wedding_url($wedding['slug']);
            $editGuestId = (int) getv('guest');
            $editGuest = collect($guests)->firstWhere('id', $editGuestId);
            $guestSearch = mb_strtolower(trim((string) getv('q')));
            $sectionItems = $sectionGroups = [];
            if ($tab === 'design') {
                $sectionCatalog = InvitationSectionCatalog::load();
                $sectionItems = $sectionCatalog->items($owner);
                $sectionGroups = $sectionCatalog->groups($owner);
            }
            if ($guestSearch !== '') {
                $guests = array_values(array_filter($guests, static fn ($guest) => str_contains(mb_strtolower($guest['guest_name'].' '.($guest['guest_group'] ?? '')), $guestSearch)));
            }

            return compact('user', 'owner', 'id', 'wedding', 'meta', 'events', 'eventsByType', 'gallery', 'guests', 'gifts', 'blocks', 'definitions', 'template', 'caps', 'previewUrl', 'publicUrl', 'tab', 'tabs', 'errors', 'input', 'editGuest', 'guestSearch', 'sectionItems', 'sectionGroups', 'savedMusic', 'catalogAvailable');
        }, 'workspace.editor');
    }

    private function rows(string $table, int $id): array
    {
        $stmt = db()->prepare("SELECT * FROM {$table} WHERE wedding_id=? ORDER BY id ASC");
        $stmt->execute([$id]);

        return $stmt->fetchAll();
    }

    private function save(Request $request, array $wedding, array $owner): void
    {
        $id = (int) $wedding['id'];
        $input = $request->all();
        $caps = package_entitlements($owner);
        switch ($request->input('action')) {
            case 'section_design':
                InvitationWorkspace::withMeta(db(), $id, static function ($meta) use ($request, $id, $owner) {
                    $currentBlocks = get_wedding_blocks($id);
                    if (! hash_equals(InvitationSectionEditor::revision($currentBlocks), (string) $request->input('section_revision'))) {
                        throw ValidationException::withMessages(['sections' => 'Undangan berubah di sesi lain. Muat ulang halaman sebelum menyimpan agar perubahan tersebut tetap terjaga.']);
                    }
                    $sections = (new InvitationSectionEditor(InvitationSectionCatalog::load()))->update($currentBlocks, (array) $request->input('sections', []), $owner);
                    save_wedding_blocks($id, array_map(static fn ($block) => ['uid' => $block['block_uid'], 'type' => $block['block_type'], 'visible' => (bool) $block['is_visible'], 'content' => $block['content'], 'style' => $block['style']], $sections));

                    return $meta;
                });

                return;
            case 'details':
                $rules = [
                    'title' => 'required|string|max:180', 'bride_name' => 'required|string|max:160',
                    'groom_name' => (($wedding['invitation_type'] ?? 'wedding') === 'wedding' ? 'required' : 'nullable').'|string|max:160',
                    'bride_nickname' => 'nullable|string|max:80', 'groom_nickname' => 'nullable|string|max:80',
                    'bride_parent' => 'nullable|string|max:220', 'groom_parent' => 'nullable|string|max:220',
                ];
                $data = Validator::make($input, $rules, ['required' => ':attribute wajib diisi.'], ['title' => 'Judul', 'bride_name' => 'Nama perempuan / nama utama', 'groom_name' => 'Nama laki-laki'])->validate();
                InvitationWorkspace::withMeta(db(), $id, static function ($meta) use ($data, $id) {
                    $fields = ['title', 'bride_name', 'groom_name', 'bride_nickname', 'groom_nickname', 'bride_parent', 'groom_parent'];
                    $values = array_map(static fn ($key) => trim((string) ($data[$key] ?? '')), $fields);
                    db()->prepare('UPDATE weddings SET '.implode('=?,', $fields).'=? WHERE id=?')->execute([...$values, $id]);

                    return array_replace($meta, ['primary_name' => $data['bride_name'], 'secondary_name' => $data['groom_name'] ?? '']);
                });

                return;
            case 'events':
                InvitationWorkspace::saveEvents(db(), $id, $input);

                return;
            case 'components':
                $blocks = InvitationWorkspace::updateComponents(get_wedding_blocks($id), (array) ($input['components'] ?? []));
                save_wedding_blocks($id, array_map(static fn ($block) => ['uid' => $block['block_uid'], 'type' => $block['block_type'], 'visible' => (bool) $block['is_visible'], 'content' => $block['content'], 'style' => $block['style']], $blocks));

                return;
            case 'photo':
                $role = $request->input('role') === 'gallery' ? 'gallery' : 'cover';
                if ($role === 'gallery' && ! is_super_admin($owner) && count($this->rows('wedding_galleries', $id)) >= (int) ($owner['max_gallery'] ?? 5)) {
                    throw new RuntimeException('Batas foto galeri paket Anda sudah tercapai.');
                }
                $file = $request->file('photo');
                if (! $file || ! $file->isValid()) {
                    throw new RuntimeException('Pilih foto JPG, PNG, atau WebP yang valid.');
                }
                $asset = upload_wedding_media($wedding, $owner, ['tmp_name' => $file->getPathname(), 'name' => $file->getClientOriginalName(), 'size' => $file->getSize(), 'error' => UPLOAD_ERR_OK], 'image');
                if ($role === 'cover') {
                    db()->prepare('UPDATE weddings SET cover_photo=? WHERE id=?')->execute([$asset['url'], $id]);
                } else {
                    db()->prepare('INSERT INTO wedding_galleries (wedding_id,image_url,caption,sort_order) VALUES (?,?,?,?)')->execute([$id, $asset['url'], mb_substr((string) $request->input('caption'), 0, 180), count($this->rows('wedding_galleries', $id)) * 10]);
                }

                return;
            case 'delete_photo':
                db()->prepare('DELETE FROM wedding_galleries WHERE id=? AND wedding_id=?')->execute([(int) $request->input('photo_id'), $id]);

                return;
            case 'music':
                if (! $caps['music']) {
                    throw new RuntimeException('Musik tersedia sesuai paket akun Anda.');
                }
                $url = '';
                if ($file = $request->file('music_file')) {
                    $asset = upload_wedding_media($wedding, $owner, ['tmp_name' => $file->getPathname(), 'name' => $file->getClientOriginalName(), 'size' => $file->getSize(), 'error' => $file->getError()], 'audio');
                    $url = $asset['url'];
                    $selection = ['provider' => 'upload', 'asset_id' => (int) $asset['id'], 'title' => $asset['original_name']];
                } else {
                    $url = InvitationWorkspace::validateMusicUrl($request->input('music_url'));
                    if ($request->input('music_intent') === 'upload' && $url === '') {
                        throw new RuntimeException('Pilih file musik atau isi link audio terlebih dahulu.');
                    }
                    $selection = $url !== '' ? ['provider' => 'link', 'title' => 'Musik dari link audio'] : [];
                }
                (new InvitationMusic(db(), app(EpidemicSound::class)))->activate($id, $owner, $url, $selection);

                return;
            case 'music_saved':
                $data = $request->validate(['asset_id' => 'required|integer|min:1']);
                (new InvitationMusic(db(), app(EpidemicSound::class)))->selectSaved($id, $owner, (int) $data['asset_id']);

                return;
            case 'music_online':
                $data = $request->validate(['track_id' => 'required|string|regex:/\A[A-Za-z0-9_-]{1,100}\z/D']);
                (new InvitationMusic(db(), app(EpidemicSound::class)))->selectOnline($id, $owner, $data['track_id']);

                return;
            case 'music_clear':
                (new InvitationMusic(db(), app(EpidemicSound::class)))->activate($id, $owner, '', []);

                return;
            case 'guest':
            case 'delete_guest':
                $guestId = (int) $request->input('guest_id');
                $guest = $guestId ? collect($this->rows('wedding_guests', $id))->firstWhere('id', $guestId) : null;
                abort_if($guestId && ! $guest, 404);
                if ($request->input('action') === 'delete_guest') {
                    InvitationWorkspace::withMeta(db(), $id, static function ($meta) use ($guestId, $id) {
                        db()->prepare('DELETE FROM wedding_guests WHERE id=? AND wedding_id=?')->execute([$guestId, $id]);
                        unset($meta['guest_sides'][(string) $guestId]);

                        return $meta;
                    });

                    return;
                }
                $data = Validator::make($input, ['guest_name' => 'required|string|max:160', 'guest_phone' => 'nullable|string|max:40', 'guest_group' => 'nullable|string|max:80', 'side' => 'required|in:both,bride,groom', 'max_pax' => 'required|integer|min:1|max:20'])->validate();
                InvitationWorkspace::withMeta(db(), $id, static function ($meta) use ($guestId, $data, $id) {
                    if ($guestId) {
                        db()->prepare('UPDATE wedding_guests SET guest_name=?,guest_phone=?,guest_group=?,max_pax=? WHERE id=? AND wedding_id=?')->execute([$data['guest_name'], $data['guest_phone'] ?? '', $data['guest_group'] ?? '', $data['max_pax'], $guestId, $id]);
                    } else {
                        db()->prepare('INSERT INTO wedding_guests (wedding_id,guest_name,guest_phone,guest_group,max_pax,personal_slug,is_invited) VALUES (?,?,?,?,?,?,1)')->execute([$id, $data['guest_name'], $data['guest_phone'] ?? '', $data['guest_group'] ?? '', $data['max_pax'], bin2hex(random_bytes(20))]);
                        $guestId = (int) db()->lastInsertId();
                    }
                    $meta['guest_sides'][(string) $guestId] = $data['side'];

                    return $meta;
                });

                return;
            case 'gift':
                if (! $caps['gift']) {
                    throw new RuntimeException('Hadiah digital tersedia sesuai paket akun Anda.');
                }
                $data = Validator::make($input, ['bank_name' => 'required|string|max:80', 'account_number' => 'required|string|max:80', 'account_name' => 'required|string|max:120'])->validate();
                if ($giftId = (int) $request->input('gift_id')) {
                    db()->prepare('UPDATE wedding_gifts SET bank_name=?,account_number=?,account_name=? WHERE id=? AND wedding_id=?')->execute([$data['bank_name'], $data['account_number'], $data['account_name'], $giftId, $id]);
                } else {
                    db()->prepare("INSERT INTO wedding_gifts (wedding_id,gift_type,bank_name,account_number,account_name,is_active) VALUES (?,'bank',?,?,?,1)")->execute([$id, $data['bank_name'], $data['account_number'], $data['account_name']]);
                }

                return;
            case 'delete_gift':
                db()->prepare('DELETE FROM wedding_gifts WHERE id=? AND wedding_id=?')->execute([(int) $request->input('gift_id'), $id]);

                return;
            case 'privacy':
                $data = Validator::make($input, ['access_mode' => 'required|in:public,guest_only,pin', 'access_pin' => 'nullable|regex:/^[0-9]{4,8}$/', 'seo_description' => 'required|string|max:320'])->validate();
                $pin = $wedding['access_pin_hash'] ?? null;
                if ($data['access_mode'] === 'pin') {
                    $pin = ! empty($data['access_pin']) ? password_hash($data['access_pin'], PASSWORD_DEFAULT) : $pin;
                    if (! $pin) {
                        throw new RuntimeException('Isi PIN 4–8 digit untuk melindungi undangan.');
                    }
                } else {
                    $pin = null;
                }
                db()->prepare('UPDATE weddings SET access_mode=?,access_pin_hash=?,seo_description=?,allow_indexing=0 WHERE id=?')->execute([$data['access_mode'], $pin, $data['seo_description'], $id]);

                return;
            case 'publish':
                $checklist = wedding_publish_checklist($wedding);
                $visibleEvents = InvitationWorkspace::eventsForSide($this->rows('wedding_events', $id), decode_builder_json($wedding['invitation_meta'] ?? ''), 'both');
                if (! $checklist['ready'] || ! $visibleEvents) {
                    throw new RuntimeException('Lengkapi nama, acara, foto cover, dan deskripsi undangan sebelum menerbitkan. Periksa juga pengaturan privasi serta paket template.');
                }
                db()->prepare("UPDATE weddings SET status='published',published_at=COALESCE(published_at,?) WHERE id=?")->execute([date('Y-m-d H:i:s'), $id]);

                return;
            case 'unpublish':
                db()->prepare("UPDATE weddings SET status='draft' WHERE id=?")->execute([$id]);

                return;
        }
        abort(400, 'Aksi tidak dikenal.');
    }
}
