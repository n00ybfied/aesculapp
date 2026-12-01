import { Routes, CanActivateFn, Router } from '@angular/router';
import { inject } from '@angular/core';
import { ThemeService } from './core/theme/theme.service';
import { authGuard, authenticatedGuard, customerSetupGuard, guestGuard } from './core/auth/auth.guards';
import { AppShellComponent } from './shared/layout/app-shell.component';

const medicineAvailabilityGuard: CanActivateFn = () =>
  inject(ThemeService).medicineAvailabilityEnabled || inject(Router).createUrlTree(['/medikamente']);

export const routes: Routes = [
  {
    path: 'login',
    canMatch: [guestGuard],
    loadComponent: () =>
      import('./features/auth/pages/login/login.page').then((module) => module.LoginPage),
    title: 'Anmelden | Aesculapp',
  },
  {
    path: 'registrierung',
    canMatch: [guestGuard],
    loadComponent: () =>
      import('./features/auth/pages/registration/registration.page').then((module) => module.RegistrationPage),
    title: 'Konto erstellen | Aesculapp',
  },
  {
    path: 'e-mail-bestaetigen',
    loadComponent: () => import('./features/auth/pages/email-verification/email-verification.page').then((module) => module.EmailVerificationPage),
    title: 'E-Mail-Adresse bestätigen | Aesculapp',
  },
  {
    path: 'e-mail-aendern',
    loadComponent: () => import('./features/auth/pages/email-change-confirm/email-change-confirm.page').then((module) => module.EmailChangeConfirmPage),
    title: 'Neue E-Mail-Adresse bestätigen | Aesculapp',
  },
  {
    path: 'bestaetigung-erneut-senden',
    canMatch: [guestGuard],
    loadComponent: () => import('./features/auth/pages/email-verification-resend/email-verification-resend.page').then((module) => module.EmailVerificationResendPage),
    title: 'Bestätigungs-E-Mail erneut senden | Aesculapp',
  },
  {
    path: 'passwort-vergessen',
    canMatch: [guestGuard],
    loadComponent: () =>
      import('./features/auth/pages/password-reset-request/password-reset-request.page').then((module) => module.PasswordResetRequestPage),
    title: 'Passwort vergessen | Aesculapp',
  },
  {
    path: 'passwort-zuruecksetzen',
    loadComponent: () =>
      import('./features/auth/pages/password-reset-confirm/password-reset-confirm.page').then((module) => module.PasswordResetConfirmPage),
    title: 'Passwort zurücksetzen | Aesculapp',
  },
  {
    path: 'einrichtung',
    canActivate: [authenticatedGuard],
    loadComponent: () => import('./features/setup/customer-setup.page').then((module) => module.CustomerSetupPage),
    title: 'App einrichten | Aesculapp',
  },
  {
    path: '',
    component: AppShellComponent,
    canActivateChild: [authGuard, customerSetupGuard],
    children: [
      { path: 'chat', loadComponent: () => import('./features/chat/chat.page').then(m => m.ChatPage), title: 'Chat | Aesculapp' },
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboard/dashboard.page').then((module) => module.DashboardPage),
        title: 'Übersicht | Aesculapp',
      },
      {
        path: 'news',
        loadComponent: () => import('./features/news/news-list.page').then((module) => module.NewsListPage),
        title: 'Alle Nachrichten | Aesculapp',
      },
      {
        path: 'news/:id',
        loadComponent: () => import('./features/news/news-detail.page').then((module) => module.NewsDetailPage),
        title: 'Apotheken-News | Aesculapp',
      },
      {
        path: 'punkte/einloesung',
        loadComponent: () =>
          import('./features/rewards/active-redemption.page').then((module) => module.ActiveRedemptionPage),
        title: 'Einlösung vorzeigen | Aesculapp',
      },
      {
        path: 'punkte/historie',
        loadComponent: () =>
          import('./features/rewards/points-history.page').then((module) => module.PointsHistoryPage),
        title: 'Alle Buchungen | Aesculapp',
      },
      {
        path: 'punkte',
        loadComponent: () =>
          import('./features/rewards/rewards.page').then((module) => module.RewardsPage),
        title: 'Punkte & Prämien | Aesculapp',
      },
      { path: 'gutscheine/einloesung', loadComponent: () => import('./features/coupons/active-coupon-redemption.page').then(m => m.ActiveCouponRedemptionPage), title: 'Gutscheine vorzeigen | Aesculapp' },
      { path: 'gutscheine/:id', loadComponent: () => import('./features/coupons/coupon-detail.page').then(m => m.CouponDetailPage), title: 'Gutschein | Aesculapp' },
      { path: 'gutscheine', loadComponent: () => import('./features/coupons/coupons.page').then(m => m.CouponsPage), title: 'Gutscheinheft | Aesculapp' },
      { path: 'gewinnspiele/gewinne/einloesung', loadComponent: () => import('./features/games/active-win-redemption.page').then(m => m.ActiveWinRedemptionPage), title: 'Gewinne vorzeigen | Aesculapp' },
      { path: 'gewinnspiele/gewinne', loadComponent: () => import('./features/games/game-wins.page').then(m => m.GameWinsPage), title: 'Meine Gewinne | Aesculapp' },
      { path: 'gewinnspiele/:id', loadComponent: () => import('./features/games/game-wheel.page').then(m => m.GameWheelPage), title: 'Glücksrad | Aesculapp' },
      { path: 'gewinnspiele', loadComponent: () => import('./features/games/games.page').then(m => m.GamesPage), title: 'Gewinnspiele | Aesculapp' },
      {
        path: 'termine',
        loadComponent: () => import('./features/appointments/appointment-tabs.page').then(m => m.AppointmentTabsPage),
        children: [
          { path: '', loadComponent: () => import('./features/appointments/appointments.page').then(m => m.AppointmentsPage), title: 'Termine | Aesculapp' },
          { path: 'meine', loadComponent: () => import('./features/appointments/my-appointments.page').then(m => m.MyAppointmentsPage), title: 'Meine Termine | Aesculapp' },
        ],
      },
      {
        path: 'punkte/praemien/:id',
        loadComponent: () => import('./features/rewards/reward-detail.page').then(module => module.RewardDetailPage),
        title: 'Prämie | Aesculapp',
      },
      {
        path: 'scanner',
        loadComponent: () =>
          import('./features/scanner/qr-scanner.page').then((module) => module.QrScannerPage),
        title: 'QR-Code scannen | Aesculapp',
      },
      {
        path: 'profil/bearbeiten',
        loadComponent: () =>
          import('./features/profile/profile.page').then((module) => module.ProfilePage),
        title: 'Profil bearbeiten | Aesculapp',
      },
      { path: 'profil/benutzername', loadComponent: () => import('./features/profile/username.page').then((module) => module.UsernamePage), title: 'Benutzernamen ändern | Aesculapp' },
      { path: 'profil/konto-loeschen', loadComponent: () => import('./features/profile/delete-account.page').then((module) => module.DeleteAccountPage), title: 'Kundenzugang löschen | Aesculapp' },
      { path: 'profil', loadComponent: () => import('./features/profile/profile-overview.page').then((module) => module.ProfileOverviewPage), title: 'Mein Konto | Aesculapp' },
      {
        path: 'trophaeen',
        loadComponent: () => import('./features/achievements/achievements.page').then((module) => module.AchievementsPage),
        title: 'Trophäen | Aesculapp',
      },
      {
        path: 'freunde-einladen',
        loadComponent: () => import('./features/referrals/referrals.page').then((module) => module.ReferralsPage),
        title: 'Freunde einladen | Aesculapp',
      },
      {
        path: 'medikamente',
        loadComponent: () => import('./features/medications/medications.page').then((module) => module.MedicationsPage),
        title: 'Medikamentenplan | Aesculapp',
      },
      { path: 'medikamente/verfuegbarkeit', canActivate: [medicineAvailabilityGuard], loadComponent: () => import('./features/medicine-availability/medicine-availability.page').then((module) => module.MedicineAvailabilityPage), title: 'Medikamentenverfügbarkeit | Aesculapp' },
      { path: 'familie', loadComponent: () => import('./features/family/family.page').then((module) => module.FamilyPage), title: 'Familienzugang | Aesculapp' },
      { path: 'kontakt', loadComponent: () => import('./features/contact/contact.page').then((module) => module.ContactPage), title: 'Kontakt | Aesculapp' },
      {
        path: 'webseite',
        loadComponent: () => import('./features/website/website.page').then((module) => module.WebsiteRoutePlaceholder),
        title: 'Webseite | Aesculapp',
      },
      { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
    ],
  },
  { path: '**', redirectTo: 'dashboard' },
];
