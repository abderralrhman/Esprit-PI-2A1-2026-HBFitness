<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="hb-card">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h1 class="h4 mb-0"><?= tr('Events') ?></h1>
        <a class="btn btn-hb-primary" href="index.php?action=admin_create_event"><?= tr('Add event') ?></a>
    </div>

    <?php if ($events === []): ?>
        <p class="mb-0"><?= tr('No events have been added yet.') ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark align-middle">
                <thead>
                    <tr>
                        <th scope="col"><?= tr('Event') ?></th><th scope="col"><?= tr('Date (Tunis)') ?></th><th scope="col"><?= tr('Sponsor') ?></th>
                        <th scope="col"><?= tr('Registrations / capacity') ?></th><th scope="col"><?= tr('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $details): ?>
                        <?php $event = $details['event']; ?>
                        <tr>
                            <th scope="row"><?= $escape($event->getTitle()) ?></th>
                            <td><?= $escape($event->getEventDate()) ?></td>
                            <td><?= $escape($details['sponsorName'] ?? '—') ?></td>
                            <td><?= $details['registrationsCount'] ?> / <?= $event->getCapacity() ?></td>
                            <td>
                                <a class="btn btn-hb-dark btn-sm" href="index.php?action=admin_update_event&amp;id=<?= $event->getId() ?>"><?= tr('Edit') ?></a>
                                <a class="btn btn-hb-dark btn-sm" href="index.php?action=admin_event_registrations&amp;id=<?= $event->getId() ?>"><?= tr('Participants') ?></a>
                                <?php if ($details['registrationsCount'] === 0): ?>
                                    <details class="mt-2">
                                        <summary><?= tr('Delete') ?></summary>
                                        <form class="mt-2" method="post" action="index.php?action=admin_delete_event&amp;id=<?= $event->getId() ?>">
                                            <p class="mb-1"><?= tr('Delete') ?> <?= $escape($event->getTitle()) ?>?</p>
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <button class="btn btn-outline-danger btn-sm" type="submit"><?= tr('Confirm deletion') ?></button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <span class="d-block small text-silver mt-1"><?= tr('Events with registrations cannot be deleted.') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
$pageHeading = 'Events';
$title = $pageHeading . ' — HB FITNESS';
require __DIR__ . '/../../layout_admin.php';
