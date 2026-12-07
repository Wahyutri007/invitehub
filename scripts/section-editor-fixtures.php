<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_schema_write_allowed(false);
$file = storage_path('app/section-editor/fixtures.json');
$pdo = db();
if (in_array('--cleanup', $argv, true)) {
    $fixtures = is_file($file) ? json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
    $count = 0;
    foreach ($fixtures as $fixture) {
        $delete = $pdo->prepare("DELETE FROM weddings WHERE id=? AND user_id=31 AND slug=? AND title LIKE 'Uji editor bagian %'");
        $delete->execute([$fixture['id'], $fixture['slug']]);
        $count += $delete->rowCount();
    }
    if (is_file($file)) {
        unlink($file);
    }
    $remaining = 0;
    if ($fixtures) {
        $ids = array_column($fixtures, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach (['wedding_blocks', 'wedding_events', 'wedding_galleries', 'wedding_gifts'] as $table) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE wedding_id IN ({$placeholders})");
            $check->execute($ids);
            $remaining += (int) $check->fetchColumn();
        }
    }
    echo json_encode(['removed_own_disposable_invitations' => $count, 'remaining_fixture_rows' => $remaining, 'premium_account_preserved' => (bool) $pdo->query("SELECT id FROM users WHERE id=31 AND email='premium@undangan.test'")->fetchColumn(), 'original_invitation_preserved' => (bool) $pdo->query('SELECT id FROM weddings WHERE id=30 AND user_id=31')->fetchColumn()]);
    exit;
}
if (is_file($file)) {
    if (in_array('--reset', $argv, true)) {
        foreach (json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $fixture) {
            $check = $pdo->prepare("SELECT id FROM weddings WHERE id=? AND user_id=31 AND slug=? AND title LIKE 'Uji editor bagian %'");
            $check->execute([$fixture['id'], $fixture['slug']]);
            if (! $check->fetchColumn()) {
                throw new RuntimeException('Disposable fixture identity changed.');
            }
            $find = $pdo->prepare('SELECT id FROM wedding_templates WHERE slug=?');
            $find->execute([$fixture['template']]);
            save_wedding_blocks($fixture['id'], find_wedding_template((int) $find->fetchColumn())['blocks']);
        }
    }
    echo file_get_contents($file);
    exit;
}
$fixtures = [];
$owner = find_user_with_package(31);
if (! $owner || $owner['email'] !== 'premium@undangan.test') {
    throw new RuntimeException('Expected test owner was not found.');
}
foreach (['indoinvite-161', 'akaddigitech-2319', 'ourwedding-580790444'] as $slug) {
    $find = $pdo->prepare('SELECT id FROM wedding_templates WHERE slug=?');
    $find->execute([$slug]);
    $template = find_wedding_template((int) $find->fetchColumn());
    $id = create_wedding_from_template_for_user($template, $owner);
    $fixtureSlug = 'uji-bagian-'.$id.'-'.bin2hex(random_bytes(4));
    $update = $pdo->prepare('UPDATE weddings SET title=?,slug=?,bride_name=?,groom_name=?,bride_nickname=?,groom_nickname=?,bride_parent=?,groom_parent=?,seo_description=?,music_url=? WHERE id=?');
    $update->execute(['Uji editor bagian '.$slug, $fixtureSlug, 'Naya Uji', 'Arga Uji', 'Naya', 'Arga', 'Keluarga Naya', 'Keluarga Arga', 'Undangan pengujian editor bagian.', '', $id]);
    $pdo->prepare('INSERT INTO wedding_events (wedding_id,event_type,title,event_date,event_time,venue,address,map_url) VALUES (?,?,?,?,?,?,?,?)')->execute([$id, 'akad', 'Akad Uji', '2027-01-12', '10.00 WIB', 'Gedung Uji', 'Jalan Uji', 'https://maps.google.com/?q=Bandung']);
    foreach (['couple-garden', 'couple-terrace', 'couple-cover'] as $index => $photo) {
        $pdo->prepare('INSERT INTO wedding_galleries (wedding_id,image_url,caption,sort_order) VALUES (?,?,?,?)')->execute([$id, base_url('assets/images/illustrated-invitations/'.$photo.'.webp'), 'Kenangan '.($index + 1), $index * 10]);
    }
    $pdo->prepare("INSERT INTO wedding_gifts (wedding_id,gift_type,bank_name,account_number,account_name,is_active) VALUES (?,'bank','Bank Contoh','000000','Naya Uji',1)")->execute([$id]);
    $fixtures[] = ['id' => $id, 'slug' => $fixtureSlug, 'template' => $slug];
}
if (! is_dir(dirname($file))) {
    mkdir(dirname($file), 0775, true);
}
file_put_contents($file, json_encode($fixtures, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode($fixtures);
