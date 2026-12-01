import { DOCUMENT } from '@angular/common';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { inject, Injectable, signal } from '@angular/core';
import { firstValueFrom, timeout } from 'rxjs';
import { AdminAuthService } from '../auth/admin-auth.service';

export interface TenantBranding { readonly logoUrl: string | null; readonly squareLogoUrl: string | null; readonly faviconUrl: string | null; readonly initialPoints: number; readonly profileCompletionBonusPoints: number; readonly referralBonusPoints: number; readonly birthdayBonusPoints: number; readonly pointsPerEuro: number; readonly redemptionDurationMinutes: number; readonly appointmentBookingFutureDays: number; readonly appointmentCancellationHours: number; readonly appointmentStaffConfirmationEnabled: boolean; readonly showAppointmentStaffNames: boolean; readonly allowDuplicateReceiptImports: boolean; readonly showCustomerDebugOutput: boolean; readonly medicineAvailabilityEnabled: boolean; readonly medicineAvailabilityAssumeFreshForDebug: boolean; readonly allowStartedPrizeGameEdits: boolean; readonly familyPointSharingEnabled: boolean; readonly familyPointSharingLocked: boolean; readonly receiptQrPrefix: string | null; readonly websiteUrl: string | null; readonly appNoticeEnabled: boolean; readonly appNoticeTitle: string | null; readonly appNoticeHtml: string; readonly birthdayGreetingEnabled: boolean; readonly birthdayGreetingTitle: string | null; readonly birthdayGreetingText: string | null; readonly birthdayGreetingImageUrl: string | null; readonly smtpHost: string | null; readonly smtpPort: number | null; readonly smtpEncryption: 'tls' | 'ssl' | 'none' | null; readonly smtpUsername: string | null; readonly smtpFrom: string | null; readonly smtpPasswordConfigured: boolean; }

export type ContactDay = 'monday' | 'tuesday' | 'wednesday' | 'thursday' | 'friday' | 'saturday' | 'sunday';
export type OpeningHours = Record<ContactDay, string>;
export interface TenantContact { readonly address: string | null; readonly phone: string | null; readonly email: string | null; readonly openingHours: OpeningHours; readonly latitude: number | null; readonly longitude: number | null; readonly mapZoom: number; readonly googleMapsUrl: string | null; readonly additionalHtml: string; }

@Injectable({ providedIn: 'root' })
export class TenantBrandingService {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AdminAuthService);
  private readonly document = inject(DOCUMENT);
  private readonly brandingState = signal<TenantBranding>({ logoUrl: null, squareLogoUrl: null, faviconUrl: null, initialPoints: 0, profileCompletionBonusPoints: 0, referralBonusPoints: 0, birthdayBonusPoints: 200, pointsPerEuro: 10, redemptionDurationMinutes: 5, appointmentBookingFutureDays: 28, appointmentCancellationHours: 24, appointmentStaffConfirmationEnabled: false, showAppointmentStaffNames: false, showCustomerDebugOutput: false, medicineAvailabilityEnabled: false, medicineAvailabilityAssumeFreshForDebug: false, allowDuplicateReceiptImports: false, allowStartedPrizeGameEdits: false, familyPointSharingEnabled: false, familyPointSharingLocked: false, receiptQrPrefix: null, websiteUrl: null, appNoticeEnabled: false, appNoticeTitle: null, appNoticeHtml: '', birthdayGreetingEnabled: false, birthdayGreetingTitle: null, birthdayGreetingText: null, birthdayGreetingImageUrl: null, smtpHost: null, smtpPort: 587, smtpEncryption: 'tls', smtpUsername: null, smtpFrom: null, smtpPasswordConfigured: false });

  readonly branding = this.brandingState.asReadonly();

  async get(): Promise<TenantBranding> {
    return this.store(await firstValueFrom(this.http.get<{ branding: TenantBranding }>(this.api() + '/admin/settings/branding', { headers: this.headers() })));
  }

  async getPublic(): Promise<TenantBranding> {
    return this.store(await firstValueFrom(this.http.get<{ branding: TenantBranding }>(this.api() + '/branding').pipe(timeout(3500))));
  }

  async initializePublicBranding(): Promise<void> {
    try {
      await this.getPublic();
    } catch {
      // The local favicon in index.html remains the fallback while the public branding API is unavailable.
    }
  }

  async update(data: FormData): Promise<TenantBranding> {
    return this.store(await firstValueFrom(this.http.post<{ branding: TenantBranding }>(this.api() + '/admin/settings/branding', data, { headers: this.headers() })));
  }

  async clearSmtp(): Promise<TenantBranding> {
    return this.store(await firstValueFrom(this.http.delete<{ branding: TenantBranding }>(this.api() + '/admin/settings/branding/smtp', { headers: this.headers() })));
  }

  async getContact(): Promise<TenantContact> { return (await firstValueFrom(this.http.get<{ contact: TenantContact }>(this.api() + '/admin/settings/contact', { headers: this.headers() }))).contact; }
  async updateContact(contact: TenantContact): Promise<TenantContact> { return (await firstValueFrom(this.http.put<{ contact: TenantContact }>(this.api() + '/admin/settings/contact', contact, { headers: this.headers() }))).contact; }

  private headers(): HttpHeaders { return new HttpHeaders({ Authorization: 'Bearer ' + this.auth.accessToken() }); }
  private store(response: { readonly branding: TenantBranding }): TenantBranding {
    this.brandingState.set(response.branding);
    this.applyFavicon(response.branding.faviconUrl);
    return response.branding;
  }

  private applyFavicon(faviconUrl: string | null): void {
    this.document.querySelector<HTMLLinkElement>('#app-favicon')?.setAttribute('href', faviconUrl ?? 'data:,');
  }

  private api(): string { return location.hostname === 'localhost' || location.hostname === '127.0.0.1' ? 'http://localhost:6080/api/v1' : 'https://api.aesculapp.floatbox.at/api/v1'; }
}
