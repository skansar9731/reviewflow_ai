<?php

namespace App\Services\Analytics;

/**
 * Supported review-funnel analytics events for future reporting.
 *
 * Note: COPY_AND_OPEN_GOOGLE tracks the customer's handoff click to Google
 * and must NEVER be labeled or counted as a confirmed Google review submission.
 */
enum FunnelEvent: string
{
    case QR_SCAN = 'qr_scan';
    case PUBLIC_PAGE_VIEW = 'public_page_view';
    case EXPERIENCE_SELECTED = 'experience_selected';
    case DRAFT_GENERATED = 'draft_generated';
    case COPY_AND_OPEN_GOOGLE = 'copy_and_open_google';
}

