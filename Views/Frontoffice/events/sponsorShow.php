<?php

$escape = static fn(string $value): string =>
    htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>

<div class="container py-5">

    <article class="hb-card mx-auto hb-mw-850">

        <div class="text-center mb-4">

            <?php if ($sponsor->getLogo() !== null): ?>
                <img
                    src="<?= $escape($sponsor->getLogo()) ?>"
                    alt="<?= $escape($sponsor->getName()) ?> logo"
                    class="mb-3 hb-sponsor-logo-card"
                >
            <?php endif; ?>

            <h1><?= $escape(tr_content($sponsor->getName(), false)) ?></h1>

            <p class="text-silver">
                <?= tr('Official Sponsor of HB FITNESS') ?>
            </p>

        </div>

        <hr>

        <div class="mb-4">

            <h2 class="h5"><?= tr('Contact Information') ?></h2>

            <?php if ($sponsor->getWebsite() !== null): ?>
                <p>
                    <?= tr('Website:') ?>
                    <a
                        href="<?= $escape($sponsor->getWebsite()) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <?= tr('Visit Website') ?>
                    </a>
                </p>
            <?php endif; ?>

            <?php if ($sponsor->getContactEmail() !== null): ?>
                <p>
                    <?= tr('Email:') ?>
                    <a href="mailto:<?= $escape($sponsor->getContactEmail()) ?>" class="hb-ltr-value">
                        <?= $escape($sponsor->getContactEmail()) ?>
                    </a>
                </p>
            <?php endif; ?>

        </div>

        <hr>

        <div class="mt-4">

            <h2 class="h4 mb-3"><?= tr('Sponsored Events') ?></h2>

            <?php if ($events === []): ?>

                <p class="text-silver">
                    <?= tr('No events are currently associated with this sponsor.') ?>
                </p>

            <?php else: ?>

                <div class="row g-3">

                    <?php foreach ($events as $event): ?>

                        <div class="col-md-6">

                            <div class="hb-card h-100">

                                <h3 class="h5">
                                    <?= $escape(tr_content($event['title'])) ?>
                                </h3>

                                <p>
                                    <?= $escape(tr_content($event['location'], false)) ?>
                                </p>

                                <p class="text-silver">
                                    <?= $escape($event['event_date']) ?>
                                </p>

                                <a
                                    href="index.php?action=event&id=<?= (int) $event['id'] ?>"
                                    class="btn btn-hb-primary"
                                >
                                    <?= tr('View event') ?>
                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

        <div class="text-center mt-4">

            <a href="index.php?action=events" class="btn btn-hb-dark">
                <?= tr('Explore All Events') ?>
            </a>

        </div>

    </article>

</div>

<?php

$content = (string) ob_get_clean();

$title = tr_content($sponsor->getName(), false) . ' — ' . tr('HB FITNESS');

$currentPage = 'sponsor';

require __DIR__ . '/../../layout.php';