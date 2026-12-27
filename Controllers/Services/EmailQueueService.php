<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Shared/EmailQueueRepository.php';
require_once __DIR__ . '/MailService.php';

/**
 * Controllers/Services/EmailQueueService.php
 * Builds localized (EN/AR) transactional email jobs for the three approved modules
 * (Marketplace, Coaching, Events) and coordinates worker delivery via MailService.
 * Never enqueues Password Reset emails (which remain synchronous).
 */
final class EmailQueueService
{
    public function __construct(
        private EmailQueueRepository $repo,
        private ?MailService $mailer = null
    ) {
        $this->mailer = $mailer ?? new MailService();
    }

    public function getRepository(): EmailQueueRepository
    {
        return $this->repo;
    }

    public function enqueueMarketplaceOrderConfirmation(
        int $orderId,
        string $buyerEmail,
        string $buyerName,
        string $itemTitle,
        int $quantity,
        string $totalPrice,
        string $priceSource = 'checkout',
        string $locale = 'en'
    ): bool {
        return $this->repo->enqueueMarketplaceOrderConfirmation(
            $orderId,
            $buyerEmail,
            $buyerName,
            $itemTitle,
            $quantity,
            $totalPrice,
            $priceSource,
            $locale
        );
    }

    public function enqueueCoachingBookingConfirmation(
        int $bookingId,
        string $bookedAt,
        string $memberEmail,
        string $memberName,
        string $sessionTitle,
        string $startAt,
        string $location,
        string $locale = 'en'
    ): bool {
        return $this->repo->enqueueCoachingBookingConfirmation(
            $bookingId,
            $bookedAt,
            $memberEmail,
            $memberName,
            $sessionTitle,
            $startAt,
            $location,
            $locale
        );
    }

    public function enqueueEventRegistrationConfirmation(
        int $registrationId,
        string $memberEmail,
        string $memberName,
        string $eventTitle,
        string $eventDate,
        string $location,
        string $locale = 'en'
    ): bool {
        return $this->repo->enqueueEventRegistrationConfirmation(
            $registrationId,
            $memberEmail,
            $memberName,
            $eventTitle,
            $eventDate,
            $location,
            $locale
        );
    }

    /**
     * Processes up to $limit eligible jobs in one bounded batch.
     *
     * @return array{claimed:int, sent:int, retried:int, failed:int, recovered:int, expired:int}
     */
    public function processBatch(int $limit = 20, int $leaseMinutes = EmailQueueRepository::DEFAULT_LEASE_MINUTES): array
    {
        $stats = ['claimed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0, 'recovered' => 0, 'expired' => 0];
        if (!$this->repo->isReady()) {
            return $stats;
        }

        $stats['expired'] = $this->repo->expireOverdueJobs();
        $stats['recovered'] = $this->repo->recoverStaleLocks($leaseMinutes);

        $max = max(1, min(100, $limit));
        for ($i = 0; $i < $max; $i++) {
            $job = $this->repo->claimNextJob();
            if ($job === null) {
                break;
            }
            $stats['claimed']++;
            $lockToken = (string)$job->getLockToken();
            $body = (string)($job->getBodyText() ?? '');
            $stableId = 'hbq-' . $job->getId() . '-' . substr(sha1($job->getIdempotencyKey()), 0, 12);

            $res = $this->mailer->sendPlainText(
                $job->getRecipientEmail(),
                (string)($job->getRecipientName() ?? ''),
                $job->getSubject(),
                $body,
                $stableId
            );

            if ($res['ok']) {
                if ($this->repo->markSent($job->getId(), $lockToken)) {
                    $stats['sent']++;
                }
            } else {
                $updated = $this->repo->markFailure(
                    $job->getId(),
                    $lockToken,
                    $res['error'],
                    $res['permanent'],
                    $job->getAttempts(),
                    $job->getMaxAttempts()
                );
                if ($updated) {
                    if ($res['permanent'] || $job->getAttempts() >= $job->getMaxAttempts()) {
                        $stats['failed']++;
                    } else {
                        $stats['retried']++;
                    }
                }
            }
        }

        return $stats;
    }
}
