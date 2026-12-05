

import Alpine from 'alpinejs';
import { createWeeklyAvailability } from './weekly-availability.js';
import '../css/weekly-availability.css';
import { createAgenda } from './agenda.js';
import { createDashboardRefresh } from './dashboard.js';
import { createServiceCatalog } from './services-filters.js';
import '../css/agenda.css';
import '../css/tenant-branding.css';
import '../css/public-booking.css';
import '../css/public-booking-auth.css';
import { createTenantBrandingEditor } from './tenant-branding.js';
import { createSessionMonitor } from './session-monitor.js';
import { createPlatformSidebar } from './platform-sidebar.js';
import { initializePasswordFeedback } from './password-feedback.js';
import { initializeRecaptchaModal } from './recaptcha-modal.js';

window.Alpine = Alpine;

Alpine.data('weeklyAvailability', createWeeklyAvailability);
Alpine.data('operationalAgenda', createAgenda);
Alpine.data('dashboardRefresh', root => createDashboardRefresh({ root, document, window }));
Alpine.data('serviceCatalog', root => createServiceCatalog({ root, document, window }));
Alpine.data('platformSidebar', createPlatformSidebar);
Alpine.data('tenantBrandingEditor', (root, initial, drafts) => createTenantBrandingEditor({ root, initial, drafts }));
Alpine.start();
initializePasswordFeedback(document);
initializeRecaptchaModal(document, window);

if (document.querySelector('[data-booking-auth-dialog]')) {
    import('./public-booking-auth.js').then(({ initializeBookingAuthentication }) => initializeBookingAuthentication(document, window));
}

if (document.querySelector('[data-public-booking]')) {
    import('./public-booking.js').then(({ initializePublicBooking }) => initializePublicBooking(document));
}

document.querySelectorAll('[data-session-monitor]').forEach((element) => {
    createSessionMonitor({
        window,
        document,
        accountId: element.dataset.accountId,
        endpoint: element.dataset.statusUrl,
        revokedLoginUrl: element.dataset.loginRevokedUrl,
        expiredLoginUrl: element.dataset.loginExpiredUrl,
        passwordRenewalUrl: element.dataset.passwordRenewalUrl,
        twoFactorChallengeUrl: element.dataset.twoFactorChallengeUrl,
        twoFactorSettingsUrl: element.dataset.twoFactorSettingsUrl,
    }).start();
});

if (document.querySelector('[data-audit-poller]')) {
    import('./security-audit-poller.js').then(({ createSecurityAuditPoller }) => {
        document.querySelectorAll('[data-audit-poller]').forEach((root) => {
            createSecurityAuditPoller({ root, window, document }).start();
        });
    });
}
