<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Tenant;
use App\Entity\User;
use App\Repository\TenantMembershipRepository;
use App\Service\ActiveTenantProvider;
use App\Service\RichTextSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ApiAdminBrandingController
{
    /** @var list<string> */
    private const ADMIN_ROLES = ['ROLE_TENANT_STAFF', 'ROLE_TENANT_ADMIN'];

    private readonly RichTextSanitizer $richText;

    public function __construct(private readonly ActiveTenantProvider $activeTenant, private readonly TenantMembershipRepository $memberships, private readonly Security $security, private readonly EntityManagerInterface $entityManager, private readonly string $appSecret, ?RichTextSanitizer $richText = null)
    {
        $this->richText = $richText ?? new RichTextSanitizer();
    }

    #[Route('/api/v1/admin/settings/branding', name: 'api_v1_admin_branding', methods: ['GET'])]
    public function get(Request $request): JsonResponse
    {
        if (!$this->isAdmin()) { return new JsonResponse(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN); }
        return new JsonResponse(['branding' => $this->serialize($this->activeTenant->get(), $request, true)]);
    }

    #[Route('/api/v1/branding', name: 'api_v1_branding', methods: ['GET'])]
    public function publicGet(Request $request): JsonResponse
    {
        return new JsonResponse(['branding' => $this->serialize($this->activeTenant->get(), $request)]);
    }

    #[Route('/api/v1/admin/settings/branding/smtp', name: 'api_v1_admin_branding_smtp_delete', methods: ['DELETE'])]
    public function deleteSmtp(Request $request): JsonResponse
    {
        if (!$this->isAdmin()) {
            return new JsonResponse(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $tenant = $this->activeTenant->get();
        $this->clearSmtp($tenant);
        $this->entityManager->flush();

        return new JsonResponse(['branding' => $this->serialize($tenant, $request, true)]);
    }

    #[Route('/api/v1/admin/settings/branding', name: 'api_v1_admin_branding_update', methods: ['POST'])]
    public function update(Request $request): JsonResponse
    {
        if (!$this->isAdmin()) { return new JsonResponse(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN); }
        $tenant = $this->activeTenant->get();
        $initialPoints = $request->request->get('initialPoints');
        if ($initialPoints !== null) {
            if (!is_string($initialPoints) || !ctype_digit($initialPoints) || (int) $initialPoints > 100000) { return new JsonResponse(['message' => 'Das Startguthaben muss zwischen 0 und 100.000 Punkten liegen.'], Response::HTTP_UNPROCESSABLE_ENTITY); }
            $tenant->setInitialPoints((int) $initialPoints);
        }
        $profileCompletionBonusPoints = $request->request->get('profileCompletionBonusPoints');
        if ($profileCompletionBonusPoints !== null) {
            if (!is_string($profileCompletionBonusPoints) || !ctype_digit($profileCompletionBonusPoints) || (int) $profileCompletionBonusPoints > 100000) {
                return new JsonResponse(['message' => 'Der Profilbonus muss zwischen 0 und 100.000 Punkten liegen.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $tenant->setProfileCompletionBonusPoints((int) $profileCompletionBonusPoints);
        }
        $referralBonusPoints = $request->request->get('referralBonusPoints');
        if ($referralBonusPoints !== null) {
            if (!is_string($referralBonusPoints) || !ctype_digit($referralBonusPoints) || (int) $referralBonusPoints > 100000) {
                return new JsonResponse(['message' => 'Der Einladungsbonus muss zwischen 0 und 100.000 Punkten liegen.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $tenant->setReferralBonusPoints((int) $referralBonusPoints);
        }
        foreach (['birthdayBonusPoints' => 'setBirthdayBonusPoints', 'pointsPerEuro' => 'setPointsPerEuro'] as $field => $setter) { $value = $request->request->get($field); if ($value !== null) { if ($field === 'pointsPerEuro' && $request->request->get('confirmPointsPerEuroChange') !== 'true') { return new JsonResponse(['message' => 'Bitte bestätigen Sie die Änderung des Punkteverhältnisses.'], 422); } if (!is_string($value) || !ctype_digit($value) || (int) $value > 100000) { return new JsonResponse(['message' => 'Bitte prüfen Sie die Punkte-Einstellungen.'], 422); } $tenant->$setter((int) $value); } }
        $redemptionDuration = $request->request->get('redemptionDurationMinutes');
        if ($redemptionDuration !== null) {
            if (!is_string($redemptionDuration) || !ctype_digit($redemptionDuration) || (int) $redemptionDuration < 1 || (int) $redemptionDuration > 60) {
                return new JsonResponse(['message' => 'Die Einlösezeit muss zwischen 1 und 60 Minuten liegen.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $tenant->setRedemptionDurationMinutes((int) $redemptionDuration);
        }
        foreach (['appointmentBookingFutureDays' => 'setAppointmentBookingFutureDays', 'appointmentCancellationHours' => 'setAppointmentCancellationHours'] as $field => $setter) { $value = $request->request->get($field); if (!is_string($value) || !ctype_digit($value) || (int) $value < 0 || (int) $value > 365) { return new JsonResponse(['message' => 'Bitte prüfen Sie die Termin-Einstellungen.'], 422); } $tenant->$setter((int) $value); }
        $tenant->setAppointmentStaffConfirmationEnabled($request->request->get('appointmentStaffConfirmationEnabled') === 'true');
        $tenant->setShowAppointmentStaffNames($request->request->get('showAppointmentStaffNames') === 'true');
        $tenant->setAllowDuplicateReceiptImports($request->request->get('allowDuplicateReceiptImports') === 'true');
        $tenant->setShowCustomerDebugOutput($request->request->get('showCustomerDebugOutput') === 'true');
        if ($request->request->has('medicineAvailabilityEnabled')) {
            $tenant->setMedicineAvailabilityEnabled($request->request->get('medicineAvailabilityEnabled') === 'true');
        }
        if ($request->request->has('medicineAvailabilityAssumeFreshForDebug')) {
            if (!$this->isTenantAdmin()) return new JsonResponse(['message' => 'Nur Apotheken-Admins dürfen den Medikamenten-Testmodus ändern.'], Response::HTTP_FORBIDDEN);
            $tenant->setMedicineAvailabilityAssumeFreshForDebug($request->request->get('medicineAvailabilityAssumeFreshForDebug') === 'true');
        }
        $startedGameOverride = $request->request->get('allowStartedPrizeGameEdits');
        if ($startedGameOverride !== null) {
            if (!$this->isTenantAdmin()) return new JsonResponse(['message' => 'Nur Apotheken-Admins dürfen den Gewinnspiel-Debug-Override ändern.'], Response::HTTP_FORBIDDEN);
            $tenant->setAllowStartedPrizeGameEdits($startedGameOverride === 'true');
        }
        $familyPointSharing = $request->request->get('familyPointSharingEnabled');
        if ($familyPointSharing !== null) {
            $enabled = $familyPointSharing === 'true';
            if (!$enabled && $tenant->isFamilyPointSharingLocked()) return new JsonResponse(['message' => 'Die Punkteteilung kann nicht mehr deaktiviert werden, weil bereits ein Familien-Punktepool angelegt wurde.'], 422);
            $tenant->setFamilyPointSharingEnabled($enabled);
        }
        $receiptQrPrefix = trim((string) $request->request->get('receiptQrPrefix', ''));
        if (mb_strlen($receiptQrPrefix) > 120 || str_contains($receiptQrPrefix, "\n") || str_contains($receiptQrPrefix, "\r")) {
            return new JsonResponse(['message' => 'Der Rechnungs-QR-Präfix ist ungültig.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $tenant->setReceiptQrPrefix($receiptQrPrefix === '' ? null : $receiptQrPrefix);
        $websiteUrl = trim((string) $request->request->get('websiteUrl', ''));
        if ($websiteUrl !== '') {
            $websiteParts = parse_url($websiteUrl);
            if (false === filter_var($websiteUrl, FILTER_VALIDATE_URL) || !is_array($websiteParts) || ($websiteParts['scheme'] ?? null) !== 'https' || !isset($websiteParts['host'])) { return new JsonResponse(['message' => 'Bitte hinterlegen Sie eine vollständige HTTPS-Webadresse.'], Response::HTTP_UNPROCESSABLE_ENTITY); }
        }
        $tenant->setWebsiteUrl($websiteUrl === '' ? null : $websiteUrl);
        $noticeTitle = trim((string) $request->request->get('appNoticeTitle', ''));
        $noticeHtml = $this->richText->sanitize((string) $request->request->get('appNoticeHtml', ''));
        $noticeEnabled = $request->request->get('appNoticeEnabled') === 'true';
        if (mb_strlen($noticeTitle) > 160 || ($noticeEnabled && ($noticeTitle === '' || $noticeHtml === ''))) return new JsonResponse(['message' => 'Für den aktiven App-Hinweis sind Titel und Text erforderlich.'], 422);
        $tenant->setAppNoticeEnabled($noticeEnabled); $tenant->setAppNoticeTitle($noticeTitle === '' ? null : $noticeTitle); $tenant->setAppNoticeHtml($noticeHtml === '' ? null : $noticeHtml);
        $birthdayGreetingTitle = trim((string) $request->request->get('birthdayGreetingTitle', ''));
        $birthdayGreetingText = trim((string) $request->request->get('birthdayGreetingText', ''));
        $birthdayGreetingEnabled = $request->request->get('birthdayGreetingEnabled') === 'true';
        if (mb_strlen($birthdayGreetingTitle) > 160 || mb_strlen($birthdayGreetingText) > 1_000 || ($birthdayGreetingEnabled && ($birthdayGreetingTitle === '' || $birthdayGreetingText === ''))) {
            return new JsonResponse(['message' => 'Für den aktiven Geburtstagsgruß sind Titel und Text erforderlich.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $tenant->setBirthdayGreetingEnabled($birthdayGreetingEnabled);
        $tenant->setBirthdayGreetingTitle($birthdayGreetingTitle === '' ? null : $birthdayGreetingTitle);
        $tenant->setBirthdayGreetingText($birthdayGreetingText === '' ? null : $birthdayGreetingText);
        $smtpHost = trim((string) $request->request->get('smtpHost', ''));
        $smtpFrom = trim((string) $request->request->get('smtpFrom', ''));
        $smtpPort = $request->request->get('smtpPort');
        $smtpEncryption = $request->request->get('smtpEncryption');
        if ($request->request->has('smtpHost') && $request->request->has('smtpFrom') && $smtpHost === '' && $smtpFrom === '') {
            $this->clearSmtp($tenant);
        } elseif ($smtpHost !== '' || $smtpFrom !== '') {
            if ($smtpHost === '' || false === filter_var($smtpFrom, FILTER_VALIDATE_EMAIL) || !is_string($smtpPort) || !ctype_digit($smtpPort) || (int) $smtpPort < 1 || (int) $smtpPort > 65535 || !is_string($smtpEncryption) || !in_array($smtpEncryption, ['tls', 'ssl', 'none'], true)) {
                return new JsonResponse(['message' => 'Bitte prüfen Sie die SMTP-Einstellungen.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $tenant->setSmtpHost($smtpHost);
            $tenant->setSmtpPort((int) $smtpPort);
            $tenant->setSmtpEncryption($smtpEncryption);
            $tenant->setSmtpUsername(trim((string) $request->request->get('smtpUsername', '')) ?: null);
            $tenant->setSmtpFrom($smtpFrom);
            $password = $request->request->get('smtpPassword');
            if (is_string($password) && $password !== '') {
                $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                $tenant->setSmtpPasswordEncrypted(base64_encode(sodium_crypto_secretbox($password, $nonce, hash('sha256', $this->appSecret, true))) . ':' . base64_encode($nonce));
            } elseif ($request->request->get('removeSmtpPassword') === 'true') {
                $tenant->setSmtpPasswordEncrypted(null);
            }
        }
        foreach (['logo' => 'LogoPath', 'squareLogo' => 'SquareLogoPath', 'favicon' => 'FaviconPath', 'birthdayGreetingImage' => 'BirthdayGreetingImagePath'] as $field => $property) {
            $image = $request->files->get($field);
            $getter = 'get'.$property;
            $setter = 'set'.$property;
            if (!$image instanceof UploadedFile) {
                if ($request->request->get('remove'.ucfirst($field)) === 'true') {
                    $previous = $tenant->$getter();
                    $tenant->$setter(null);
                    $this->deleteFile($previous);
                }
                continue;
            }
            $path = $this->storeImage($image, $tenant, $field === 'favicon');
            if ($path === null) { return new JsonResponse(['message' => 'Bitte verwenden Sie PNG, JPEG oder WebP; für das Favicon ist zusätzlich ICO erlaubt. Maximale Dateigröße: 5 MB.'], Response::HTTP_UNPROCESSABLE_ENTITY); }
            $previous = $tenant->$getter();
            $tenant->$setter($path);
            $this->deleteFile($previous);
        }
        $this->entityManager->flush();
        return new JsonResponse(['branding' => $this->serialize($tenant, $request, true)]);
    }

    private function isAdmin(): bool
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) { return false; }
        $membership = $this->memberships->findForUserAndTenant($user, $this->activeTenant->get());
        return $membership !== null && [] !== array_intersect(self::ADMIN_ROLES, $membership->getRoles());
    }

    private function isTenantAdmin(): bool
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) return false;
        $membership = $this->memberships->findForUserAndTenant($user, $this->activeTenant->get());
        return $membership !== null && in_array('ROLE_TENANT_ADMIN', $membership->getRoles(), true);
    }

    private function clearSmtp(Tenant $tenant): void
    {
        $tenant->setSmtpHost(null);
        $tenant->setSmtpPort(null);
        $tenant->setSmtpEncryption(null);
        $tenant->setSmtpUsername(null);
        $tenant->setSmtpPasswordEncrypted(null);
        $tenant->setSmtpFrom(null);
    }

    private function storeImage(UploadedFile $image, Tenant $tenant, bool $favicon): ?string
    {
        if ($image->getSize() > 5 * 1024 * 1024) { return null; }
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($favicon) { $extensions += ['image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico']; }
        $extension = $extensions[$image->getMimeType()] ?? null;
        if ($extension === null) { return null; }
        $relativeDirectory = '/uploads/tenant-branding/'.$tenant->getId();
        $directory = dirname(__DIR__, 2).'/public'.$relativeDirectory;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) { return null; }
        $filename = bin2hex(random_bytes(12)).'.'.$extension;
        $image->move($directory, $filename);
        return $relativeDirectory.'/'.$filename;
    }

    private function deleteFile(?string $path): void
    {
        if ($path !== null && is_file(dirname(__DIR__, 2).'/public'.$path)) { unlink(dirname(__DIR__, 2).'/public'.$path); }
    }

    /** @return array{logoUrl:?string,squareLogoUrl:?string,faviconUrl:?string,initialPoints:int} */
    private function serialize(Tenant $tenant, Request $request, bool $includeSmtp = false): array
    {
        $origin = $request->getSchemeAndHttpHost();
        $branding = ['logoUrl' => $tenant->getLogoPath() ? $origin.$tenant->getLogoPath() : null, 'squareLogoUrl' => $tenant->getSquareLogoPath() ? $origin.$tenant->getSquareLogoPath() : null, 'faviconUrl' => $tenant->getFaviconPath() ? $origin.$tenant->getFaviconPath() : null, 'initialPoints' => $tenant->getInitialPoints(), 'profileCompletionBonusPoints' => $tenant->getProfileCompletionBonusPoints(), 'referralBonusPoints' => $tenant->getReferralBonusPoints(), 'birthdayBonusPoints' => $tenant->getBirthdayBonusPoints(), 'pointsPerEuro' => $tenant->getPointsPerEuro(), 'redemptionDurationMinutes' => $tenant->getRedemptionDurationMinutes(), 'appointmentBookingFutureDays' => $tenant->getAppointmentBookingFutureDays(), 'appointmentCancellationHours' => $tenant->getAppointmentCancellationHours(), 'appointmentStaffConfirmationEnabled' => $tenant->isAppointmentStaffConfirmationEnabled(), 'showAppointmentStaffNames' => $tenant->showsAppointmentStaffNames(), 'medicineAvailabilityEnabled' => $tenant->isMedicineAvailabilityEnabled(), 'allowDuplicateReceiptImports' => $tenant->allowsDuplicateReceiptImports(), 'showCustomerDebugOutput' => $tenant->showsCustomerDebugOutput(), 'allowStartedPrizeGameEdits' => $tenant->allowsStartedPrizeGameEdits(), 'familyPointSharingEnabled' => $tenant->isFamilyPointSharingEnabled(), 'familyPointSharingLocked' => $tenant->isFamilyPointSharingLocked(), 'websiteUrl' => $tenant->getWebsiteUrl(), 'appNoticeEnabled' => $tenant->isAppNoticeEnabled(), 'appNoticeTitle' => $tenant->getAppNoticeTitle(), 'appNoticeHtml' => $this->richText->sanitize($tenant->getAppNoticeHtml() ?? ''), 'birthdayGreetingEnabled' => $tenant->isBirthdayGreetingEnabled(), 'birthdayGreetingTitle' => $tenant->getBirthdayGreetingTitle(), 'birthdayGreetingText' => $tenant->getBirthdayGreetingText(), 'birthdayGreetingImageUrl' => $tenant->getBirthdayGreetingImagePath() ? $origin.$tenant->getBirthdayGreetingImagePath() : null];
        $branding['medicineAvailabilityAssumeFreshForDebug'] = $tenant->assumesMedicineAvailabilityFreshForDebug();
        if ($includeSmtp) { $branding['receiptQrPrefix'] = $tenant->getReceiptQrPrefix(); }
        if ($includeSmtp) { $branding += ['smtpHost' => $tenant->getSmtpHost(), 'smtpPort' => $tenant->getSmtpPort(), 'smtpEncryption' => $tenant->getSmtpEncryption(), 'smtpUsername' => $tenant->getSmtpUsername(), 'smtpFrom' => $tenant->getSmtpFrom(), 'smtpPasswordConfigured' => $tenant->getSmtpPasswordEncrypted() !== null]; }
        return $branding;
    }
}
