<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/Shared/EmailQueueRepository.php';
require_once __DIR__ . '/MailService.php';

/**
 * Services/EmailQueueService.php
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
        if (!$this->repo->isReady()) {
            return false;
        }
        $ref = sprintf('AM-%s-%03d', date('Y'), $orderId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد حجز طلب السوق #{$ref} — HB FITNESS";
            $body = "مرحبًا {$buyerName}،\n\n"
                . "تم تسجيل طلب الحجز الخاص بك في سوق HB FITNESS بنجاح.\n"
                . "مرجع الطلب: #{$ref}\n"
                . "المنتج: {$itemTitle}\n"
                . "الكمية: {$quantity}\n"
                . "الإجمالي: €{$totalPrice}\n"
                . "الحالة: قيد المعالجة\n\n"
                . "شكرًا لاختيارك HB FITNESS.";
        } else {
            $subject = "Marketplace Reservation Confirmed #{$ref} — HB FITNESS";
            $priceNote = $priceSource === 'legacy_migration' ? ' (legacy listing price)' : '';
            $body = "Hello {$buyerName},\n\n"
                . "Your HB FITNESS Marketplace reservation has been confirmed.\n"
                . "Order Reference: #{$ref}\n"
                . "Equipment: {$itemTitle}\n"
                . "Quantity: {$quantity}\n"
                . "Total: €{$totalPrice}{$priceNote}\n"
                . "Status: To process\n\n"
                . "Thank you for supporting circular-economy fitness with HB FITNESS.";
        }

        return $this->repo->enqueue(
            'marketplace_order_confirmed',
            $buyerEmail,
            $buyerName,
            $loc,
            $subject,
            $body,
            'mkt_ord_' . $orderId,
            EmailQueueRepository::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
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
        if (!$this->repo->isReady()) {
            return false;
        }
        $ref = sprintf('BK-%d', $bookingId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد حجز جلسة التدريب #{$ref} — HB FITNESS";
            $body = "مرحبًا {$memberName}،\n\n"
                . "تم تأكيد حجزك في جلسة التدريب بنجاح.\n"
                . "مرجع الحجز: #{$ref}\n"
                . "الجلسة: {$sessionTitle}\n"
                . "الموعد: {$startAt}\n"
                . "الموقع: {$location}\n\n"
                . "نتمنى لك جلسة موفقة مع HB FITNESS.";
        } else {
            $subject = "Coaching Session Booking Confirmed #{$ref} — HB FITNESS";
            $body = "Hello {$memberName},\n\n"
                . "Your HB FITNESS coaching session booking is confirmed.\n"
                . "Booking Reference: #{$ref}\n"
                . "Session: {$sessionTitle}\n"
                . "Schedule: {$startAt}\n"
                . "Location: {$location}\n\n"
                . "See you there — HB FITNESS.";
        }

        // Lifecycle-safe key: monotonic per-booking sequence inside the locked booking transaction
        // prevents same-second timestamp collisions on cancel + legitimate rebooking.
        $seq = $this->repo->nextCoachingKeySequence($bookingId);
        $idemKey = 'coach_bk_' . $bookingId . '_seq' . $seq;
        return $this->repo->enqueue(
            'coaching_booking_confirmed',
            $memberEmail,
            $memberName,
            $loc,
            $subject,
            $body,
            $idemKey,
            EmailQueueRepository::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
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
        if (!$this->repo->isReady()) {
            return false;
        }
        $ref = sprintf('EV-%d', $registrationId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد التسجيل في الفعالية #{$ref} — HB FITNESS";
            $body = "مرحبًا {$memberName}،\n\n"
                . "تم تأكيد تسجيلك في فعالية HB FITNESS بنجاح.\n"
                . "مرجع التسجيل: #{$ref}\n"
                . "الفعالية: {$eventTitle}\n"
                . "التاريخ: {$eventDate}\n"
                . "الموقع: {$location}\n\n"
                . "نرحب بك في مجتمع HB FITNESS.";
        } else {
            $subject = "Event Registration Confirmed #{$ref} — HB FITNESS";
            $body = "Hello {$memberName},\n\n"
                . "Your registration for the HB FITNESS community event is confirmed.\n"
                . "Registration Reference: #{$ref}\n"
                . "Event: {$eventTitle}\n"
                . "Date: {$eventDate}\n"
                . "Location: {$location}\n\n"
                . "Thank you for joining — HB FITNESS.";
        }

        // Event cancellation deletes the row and re-registration creates a new AUTO_INCREMENT id
        return $this->repo->enqueue(
            'event_registration_confirmed',
            $memberEmail,
            $memberName,
            $loc,
            $subject,
            $body,
            'evt_reg_' . $registrationId,
            EmailQueueRepository::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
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
