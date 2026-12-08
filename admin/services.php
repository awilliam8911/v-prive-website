<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
$user = velora_admin_require('services.manage');
$pdo = velora_db();

function admin_services_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$errors = [];
$notice = '';
$statuses = ['draft', 'published', 'archived'];
$editingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$form = ['name' => '', 'slug' => '', 'description' => '', 'image_path' => '', 'category_id' => '', 'sort_order' => '0', 'status' => 'draft'];

if ($editingId > 0) {
    $stmt = $pdo->prepare('SELECT id,name,slug,description,image_path,category_id,sort_order,status FROM services WHERE id=:id LIMIT 1');
    $stmt->execute(['id' => $editingId]);
    $record = $stmt->fetch();
    if (!$record) {
        http_response_code(404);
        exit('Service not found.');
    }
    $form = array_merge($form, $record);
    $form['category_id'] = $record['category_id'] === null ? '' : (string)$record['category_id'];
    $form['sort_order'] = (string)$record['sort_order'];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? 'save');
        $id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $description = trim((string)($_POST['description'] ?? ''));
        $imagePath = trim((string)($_POST['image_path'] ?? ''));
        $categoryRaw = (string)($_POST['category_id'] ?? '');
        $categoryId = $categoryRaw === '' ? null : filter_var($categoryRaw, FILTER_VALIDATE_INT);
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $status = (string)($_POST['status'] ?? 'draft');

        if ($action === 'archive' && is_int($id) && $id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE services SET status='archived' WHERE id=:id");
                $stmt->execute(['id' => $id]);
                if ($stmt->rowCount() > 0) velora_admin_audit((int)$user['id'], 'service.archived', 'service', (string)$id, 'success');
                header('Location: /admin/services.php?archived=1', true, 303);
                exit;
            } catch (Throwable $e) {
                error_log('Velora service archive failed: ' . $e->getMessage());
                $errors[] = 'The service could not be archived.';
            }
        } else {
            if ($name === '' || strlen($name) > 160) $errors[] = 'Enter a service name (maximum 160 characters).';
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 160) $errors[] = 'Use a URL slug containing lowercase letters, numbers and single hyphens.';
            if (strlen($description) > 60000) $errors[] = 'The description is too long.';
            if (preg_match('/[$€£][[:space:]]*[0-9]|[0-9][[:space:]]*(USD|EUR|GBP)/i',$description)) $errors[] = 'Public service descriptions must not contain currency amounts or published rates.';
            if ($imagePath !== '') { $decodedImagePath=rawurldecode($imagePath); $projectRoot=realpath(dirname(__DIR__)); $imageRealPath=realpath(dirname(__DIR__).$decodedImagePath); $imageInfo=$imageRealPath?@getimagesize($imageRealPath):false; if ((!str_starts_with($imagePath,'/assets/') && !str_starts_with($imagePath,'/uploads/')) || str_contains($decodedImagePath,'..') || !$projectRoot || !$imageRealPath || !str_starts_with($imageRealPath,$projectRoot.DIRECTORY_SEPARATOR) || !is_file($imageRealPath) || !$imageInfo || !in_array($imageInfo['mime'],['image/jpeg','image/png','image/webp'],true)) $errors[] = 'Choose an existing JPEG, PNG or WebP image under the assets or uploads directory.'; }
            if ($categoryRaw !== '' && (!is_int($categoryId) || $categoryId < 1)) $errors[] = 'Choose a valid category.';
            if (!is_int($sortOrder) || $sortOrder < 0 || $sortOrder > 100000) $errors[] = 'Sort order must be between 0 and 100000.';
            if (!in_array($status, $statuses, true)) $errors[] = 'Choose a valid publication status.';
            if (is_int($id) && $id < 0) $errors[] = 'Invalid service identifier.';

            if ($categoryId !== null && is_int($categoryId)) {
                $check = $pdo->prepare('SELECT 1 FROM service_categories WHERE id=:id LIMIT 1');
                $check->execute(['id' => $categoryId]);
                if (!$check->fetchColumn()) $errors[] = 'The selected category does not exist.';
            }

            if ($errors === []) {
                try {
                    if (is_int($id) && $id > 0) {
                        $stmt = $pdo->prepare('UPDATE services SET category_id=:category,slug=:slug,name=:name,description=:description,image_path=:image_path,sort_order=:sort_order,status=:status WHERE id=:id');
                        $stmt->execute(['category' => $categoryId, 'slug' => $slug, 'name' => $name, 'description' => $description !== '' ? $description : null, 'image_path' => $imagePath !== '' ? $imagePath : null, 'sort_order' => $sortOrder, 'status' => $status, 'id' => $id]);
                        $savedId = $id;
                        $event = 'service.updated';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO services (category_id,slug,name,description,image_path,sort_order,status) VALUES (:category,:slug,:name,:description,:image_path,:sort_order,:status)');
                        $stmt->execute(['category' => $categoryId, 'slug' => $slug, 'name' => $name, 'description' => $description !== '' ? $description : null, 'image_path' => $imagePath !== '' ? $imagePath : null, 'sort_order' => $sortOrder, 'status' => $status]);
                        $savedId = (int)$pdo->lastInsertId();
                        $event = 'service.created';
                    }
                    velora_admin_audit((int)$user['id'], $event, 'service', (string)$savedId, 'success', ['status' => $status]);
                    header('Location: /admin/services.php?saved=1', true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ((string)$e->getCode() === '23000') $errors[] = 'That URL slug is already in use.';
                    else {
                        error_log('Velora service save failed: ' . $e->getMessage());
                        $errors[] = 'The service could not be saved.';
                    }
                } catch (Throwable $e) {
                    error_log('Velora service save failed: ' . $e->getMessage());
                    $errors[] = 'The service could not be saved.';
                }
            }
            $editingId = is_int($id) && $id > 0 ? $id : 0;
            $form = ['name' => $name, 'slug' => $slug, 'description' => $description, 'image_path' => $imagePath, 'category_id' => $categoryRaw, 'sort_order' => (string)$sortOrder, 'status' => $status];
        }
    }
}

if (isset($_GET['saved'])) $notice = 'Service saved.';
if (isset($_GET['archived'])) $notice = 'Service archived. It has not been permanently deleted.';

$categories = $pdo->query("SELECT id,name FROM service_categories WHERE status <> 'archived' ORDER BY sort_order,name")->fetchAll();
$services = $pdo->query('SELECT s.id,s.name,s.slug,s.status,s.sort_order,c.name AS category_name FROM services s LEFT JOIN service_categories c ON c.id=s.category_id ORDER BY s.sort_order,s.name')->fetchAll();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Services | Velora Privé Administration</title>
<link rel="stylesheet" href="/assets/theme/admin.css?v=20261208">
</head>
<body class="admin-body">
<header class="admin-topbar">
<a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a>
<div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_services_h((string)$user['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div>
</header>
<main class="admin-main">
<p class="admin-eyebrow">Catalogue</p><h1>Services</h1><p><a class="admin-button admin-button--quiet" href="/admin/import-content.php">Import existing services</a> <a class="admin-button admin-button--quiet" href="/admin/media.php">Open Media Library</a></p>
<p class="admin-intro">Create and maintain service records. New records start as drafts unless you explicitly publish them.</p>
<?php if ($notice !== ''): ?><p class="admin-alert admin-alert--success" role="status"><?=admin_services_h($notice)?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="admin-alert" role="alert"><?=admin_services_h($error)?></p><?php endforeach; ?>
<section class="admin-panel" aria-labelledby="service-form-title">
<h2 id="service-form-title"><?=$editingId > 0 ? 'Edit service' : 'Add a service'?></h2>
<form class="admin-form admin-service-form" method="post">
<input type="hidden" name="csrf_token" value="<?=admin_services_h(velora_admin_csrf())?>">
<input type="hidden" name="id" value="<?=$editingId > 0 ? (int)$editingId : 0?>">
<label>Service name<input name="name" maxlength="160" value="<?=admin_services_h((string)$form['name'])?>" required></label>
<label>URL slug<input name="slug" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=admin_services_h((string)$form['slug'])?>" required></label>
<label>Category<select name="category_id"><option value="">Uncategorised</option><?php foreach ($categories as $category): ?><option value="<?=(int)$category['id']?>"<?=((string)$form['category_id'] === (string)$category['id']) ? ' selected' : ''?>><?=admin_services_h((string)$category['name'])?></option><?php endforeach; ?></select></label>
<label>Description<textarea name="description" rows="5" maxlength="60000"><?=admin_services_h((string)$form['description'])?></textarea></label>
<label>Image path<input name="image_path" maxlength="500" value="<?=admin_services_h((string)$form['image_path'])?>" placeholder="/assets/uploads/service-image.webp"></label><p class="admin-muted-note">Upload an image in the Media Library and paste its local path here. Only files under assets/ or uploads/ are accepted.</p>
<div class="admin-form-row">
<label>Sort order<input type="number" name="sort_order" min="0" max="100000" value="<?=admin_services_h((string)$form['sort_order'])?>"></label>
<label>Status<select name="status"><?php foreach ($statuses as $status): ?><option value="<?=admin_services_h($status)?>"<?=((string)$form['status'] === $status) ? ' selected' : ''?>><?=admin_services_h(ucfirst($status))?></option><?php endforeach; ?></select></label>
</div>
<button class="admin-button" type="submit" name="action" value="save"><?=$editingId > 0 ? 'Save changes' : 'Create service'?></button>
<?php if ($editingId > 0): ?><a class="admin-button admin-button--quiet" href="/admin/services.php">Cancel edit</a><?php endif; ?>
</form>
</section>
<section class="admin-panel admin-service-list" aria-labelledby="service-list-title">
<h2 id="service-list-title">Stored services <span class="admin-count"><?=count($services)?></span></h2>
<?php if ($services === []): ?><p>No service records have been created yet. Existing public website content has not been imported automatically.</p><?php else: ?>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th scope="col">Service</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Order</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($services as $service): ?><tr><td><strong><?=admin_services_h((string)$service['name'])?></strong><small><?=admin_services_h((string)$service['slug'])?></small></td><td><?=admin_services_h((string)($service['category_name'] ?? '—'))?></td><td><span class="admin-status admin-status--<?=admin_services_h((string)$service['status'])?>"><?=admin_services_h(ucfirst((string)$service['status']))?></span></td><td><?=(int)$service['sort_order']?></td><td class="admin-table-actions"><a href="/admin/services.php?id=<?=(int)$service['id']?>">Edit</a><?php if ($service['status'] !== 'archived'): ?><form method="post" onsubmit="return confirm('Archive this service?');"><input type="hidden" name="csrf_token" value="<?=admin_services_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$service['id']?>"><button class="admin-link-button" type="submit" name="action" value="archive">Archive</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
<p class="admin-footer">Changes are stored in the database and recorded in the administrator audit log. Archiving is reversible; records are not hard-deleted here.</p>
</main>
</body></html>
