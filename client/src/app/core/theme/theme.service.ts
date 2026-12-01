import { DOCUMENT } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom, timeout } from 'rxjs';
import { API_BASE_URL } from '../api/api.config';
import { activeTheme, type ThemeDefinition } from './theme.config';

interface BrandingResponse {
  readonly branding: {
    readonly logoUrl: string | null;
    readonly squareLogoUrl: string | null;
    readonly faviconUrl: string | null;
    readonly pointsPerEuro: number;
    readonly redemptionDurationMinutes: number;
    readonly allowDuplicateReceiptImports: boolean;
    readonly showCustomerDebugOutput: boolean;
    readonly medicineAvailabilityEnabled: boolean;
    readonly medicineAvailabilityAssumeFreshForDebug: boolean;
    readonly websiteUrl: string | null;
    readonly appNoticeEnabled: boolean;
    readonly appNoticeTitle: string | null;
    readonly appNoticeHtml: string;
    readonly birthdayGreetingEnabled: boolean;
    readonly birthdayGreetingTitle: string | null;
    readonly birthdayGreetingText: string | null;
    readonly birthdayGreetingImageUrl: string | null;
  };
}

@Injectable({ providedIn: 'root' })
export class ThemeService {
  private readonly document = inject(DOCUMENT);
  private readonly http = inject(HttpClient);
  private readonly apiBaseUrl = inject(API_BASE_URL);
  private theme: ThemeDefinition = { ...activeTheme };

  get activeTheme(): ThemeDefinition {
    return this.theme;
  }

  get pointsPerEuro(): number {
    return this.theme.pointsPerEuro;
  }

  get redemptionDurationMinutes(): number {
    return this.theme.redemptionDurationMinutes;
  }

  get allowDuplicateReceiptImports(): boolean {
    return this.theme.allowDuplicateReceiptImports;
  }

  get showCustomerDebugOutput(): boolean {
    return this.theme.showCustomerDebugOutput;
  }

  get medicineAvailabilityEnabled(): boolean {
    return this.theme.medicineAvailabilityEnabled;
  }

  get medicineAvailabilityAssumeFreshForDebug(): boolean {
    return this.theme.medicineAvailabilityAssumeFreshForDebug;
  }

  async initialize(): Promise<void> {
    this.document.documentElement.dataset['theme'] = this.theme.id;

    try {
      const { branding } = await firstValueFrom(
        this.http.get<BrandingResponse>(`${this.apiBaseUrl}/branding`).pipe(timeout(3500)),
      );
      Object.assign(this.theme, {
        ...activeTheme,
        logoPath: branding.logoUrl ?? activeTheme.logoPath,
        squareLogoPath: branding.squareLogoUrl ?? activeTheme.squareLogoPath,
        faviconPath: branding.faviconUrl ?? activeTheme.faviconPath,
        pointsPerEuro: branding.pointsPerEuro,
        redemptionDurationMinutes: branding.redemptionDurationMinutes ?? activeTheme.redemptionDurationMinutes,
        allowDuplicateReceiptImports: branding.allowDuplicateReceiptImports,
        showCustomerDebugOutput: branding.showCustomerDebugOutput,
        medicineAvailabilityEnabled: branding.medicineAvailabilityEnabled ?? false,
        medicineAvailabilityAssumeFreshForDebug: branding.medicineAvailabilityAssumeFreshForDebug ?? false,
        websiteUrl: branding.websiteUrl,
        appNoticeEnabled: branding.appNoticeEnabled,
        appNoticeTitle: branding.appNoticeTitle,
        appNoticeHtml: branding.appNoticeHtml,
        birthdayGreetingEnabled: branding.birthdayGreetingEnabled,
        birthdayGreetingTitle: branding.birthdayGreetingTitle,
        birthdayGreetingText: branding.birthdayGreetingText,
        birthdayGreetingImageUrl: branding.birthdayGreetingImageUrl,
      });
    } catch {
      // The shipped fallback branding keeps the app usable while the API is unavailable.
      Object.assign(this.theme, activeTheme);
    }

    this.applyThemeIcons();
  }

  private applyThemeIcons(): void {
    const favicon = this.document.querySelector<HTMLLinkElement>('#app-favicon');
    const appleTouchIcon = this.document.querySelector<HTMLLinkElement>('#app-apple-touch-icon');

    favicon?.setAttribute('href', this.theme.faviconPath);
    appleTouchIcon?.setAttribute('href', this.theme.squareLogoPath);
  }
}
