<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

$proUrl = 'https://flexext.dev/en-gb/product/joomla-event-tickets-qr-scanner-pro';

$totalEvents = count($this->events);
$totalSold   = 0;
foreach ($this->events as $ev) {
    $totalSold += (int) ($ev->sold_count ?? 0);
}
$totalCheckedIn = 0;
foreach ($this->tickets as $t) {
    if (!empty($t->checked_in_at)) {
        $totalCheckedIn++;
    }
}

$baseAdmin = Route::_('index.php?option=com_flexext_event_tickets', false);
$siteBase  = rtrim(Uri::root(), '/') . '/index.php?option=com_flexext_event_tickets';
$token     = Session::getFormToken();
?>
<div class="flexevtl-wrap">
    <!-- UPGRADE TO PRO PROMO BANNER -->
    <div class="flexevtp-upgrade-banner">
        <div>
            <h3><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FREE_BANNER_TITLE'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FREE_BANNER_DESC'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <span class="flexevtp-coupon-pill">COUPON: <strong>UPGRADE15</strong> (-15%)</span>
            <a class="flexevtp-upgrade-cta" href="<?php echo htmlspecialchars($proUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FREE_UPGRADE_CTA'), ENT_QUOTES, 'UTF-8'); ?> &rarr;
            </a>
        </div>
    </div>

    <!-- HEADER -->
    <div class="flexevtp-studio-header">
        <div>
            <h2>
                <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS'), ENT_QUOTES, 'UTF-8'); ?>
                <span class="flexevtl-badge flexevtl-badge-ok" style="margin-left:8px;">Free Edition v1.3.5</span>
            </h2>
            <p><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_STUDIO_SUBTITLE'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="flexevtp-header-actions">
            <a class="flexevtl-btn flexevtl-btn-secondary flexevtl-btn-sm" href="<?php echo htmlspecialchars(TicketStoreHelper::resolveSiteRoute('com_flexext_event_tickets', 'events'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_VIEW_FRONT'), ENT_QUOTES, 'UTF-8'); ?></a>
            <a class="flexevtl-btn flexevtl-btn-secondary flexevtl-btn-sm" href="<?php echo htmlspecialchars(TicketStoreHelper::resolveSiteRoute('com_flexext_event_tickets', 'scanner'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_OPEN_SCANNER'), ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
    </div>

    <!-- KPI STRIP -->
    <div class="flexevtp-kpi-grid">
        <div class="flexevtp-kpi-card">
            <div class="flexevtp-kpi-label"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_EVENTS'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="flexevtp-kpi-val"><?php echo (int) $totalEvents; ?> / 2</div>
            <div class="flexevtp-kpi-sub"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_FREE_MAX'), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <div class="flexevtp-kpi-card">
            <div class="flexevtp-kpi-label"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_PASSES'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="flexevtp-kpi-val"><?php echo (int) $totalSold; ?></div>
            <div class="flexevtp-kpi-sub"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_PDF_QR'), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <div class="flexevtp-kpi-card">
            <div class="flexevtp-kpi-label"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_CHECKINS'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="flexevtp-kpi-val"><?php echo (int) $totalCheckedIn; ?></div>
            <div class="flexevtp-kpi-sub"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_KPI_VERIFIED'), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </div>

    <!-- TABS NAV (4 CLEAN FREE TABS) -->
    <div class="flexevtp-tabs" role="tablist">
        <button type="button" class="flexevtp-tab-btn <?php echo $this->activeTab === 'events' ? 'is-active' : ''; ?>" data-tab="events"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_EVENTS'), ENT_QUOTES, 'UTF-8'); ?></button>
        <button type="button" class="flexevtp-tab-btn <?php echo $this->activeTab === 'editor' ? 'is-active' : ''; ?>" data-tab="editor"><?php echo htmlspecialchars($this->editEvent ? Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_EDIT_EVENT') : Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_NEW_EVENT'), ENT_QUOTES, 'UTF-8'); ?></button>
        <button type="button" class="flexevtp-tab-btn <?php echo $this->activeTab === 'tickets' ? 'is-active' : ''; ?>" data-tab="tickets"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_TICKETS'), ENT_QUOTES, 'UTF-8'); ?></button>
        <button type="button" class="flexevtp-tab-btn <?php echo $this->activeTab === 'settings' ? 'is-active' : ''; ?>" data-tab="settings"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_SETTINGS_FREE'), ENT_QUOTES, 'UTF-8'); ?></button>
    </div>

    <!-- TAB 1: EVENTS -->
    <div class="flexevtp-tab-pane <?php echo $this->activeTab === 'events' ? 'is-active' : ''; ?>" data-pane="events">
        <div class="flexevtl-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
                <h3 style="margin:0;"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_EVENTS_LIST_TITLE'), ENT_QUOTES, 'UTF-8'); ?></h3>
                <a class="flexevtl-btn flexevtl-btn-sm" href="<?php echo htmlspecialchars($baseAdmin . '&tab=editor', ENT_QUOTES, 'UTF-8'); ?>">+ <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_NEW_EVENT'), ENT_QUOTES, 'UTF-8'); ?></a>
            </div>
            <div class="flexevtl-table-wrap">
                <table class="flexevtl-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_EVENT'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_DATE_VENUE'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_CAPACITY'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_ACTIONS'), ENT_QUOTES, 'UTF-8'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($this->events as $ev) :
                        $sold = (int) ($ev->sold_count ?? 0);
                        $cap  = max(1, (int) $ev->capacity);
                        $pct  = min(100, (int) round(($sold / $cap) * 100));
                    ?>
                        <tr>
                            <td><strong>#<?php echo (int) $ev->id; ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars((string) $ev->title, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <div class="flexevtl-muted" style="font-size:12px;"><?php echo htmlspecialchars((string) $ev->category, ENT_QUOTES, 'UTF-8'); ?> • General Admission RSVP • Gate PIN: <code><?php echo htmlspecialchars((string) ($ev->gate_pin ?? '2026'), ENT_QUOTES, 'UTF-8'); ?></code></div>
                            </td>
                            <td>
                                <div><?php echo htmlspecialchars((string) $ev->event_date, ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="flexevtl-muted" style="font-size:12px;"><?php echo htmlspecialchars((string) $ev->venue, ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td style="min-width:150px;">
                                <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;">
                                    <span><?php echo $sold . ' / ' . $cap; ?></span>
                                    <span><?php echo $pct; ?>%</span>
                                </div>
                                <div class="flexevtp-progress"><div class="flexevtp-progress-bar" style="width:<?php echo $pct; ?>%;"></div></div>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($baseAdmin . '&tab=editor&edit_event=' . (int) $ev->id, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Text::_('JACTION_EDIT'), ENT_QUOTES, 'UTF-8'); ?></a>
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-danger" href="<?php echo htmlspecialchars($baseAdmin . '&task=deleteEvent&event_id=' . (int) $ev->id . '&' . $token . '=1', ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('Delete this event and its passes?');"><?php echo htmlspecialchars(Text::_('JACTION_DELETE'), ENT_QUOTES, 'UTF-8'); ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: EVENT BUILDER (GENERAL ADMISSION RSVP) -->
    <?php $ed = $this->editEvent; ?>
    <div class="flexevtp-tab-pane <?php echo $this->activeTab === 'editor' ? 'is-active' : ''; ?>" data-pane="editor">
        <div class="flexevtl-card">
            <h3 style="margin-top:0;"><?php echo htmlspecialchars($ed ? (Text::_('COM_FLEXEXT_EVENT_TICKETS_EDITING_EVENT') . ' #' . (int) $ed->id) : Text::_('COM_FLEXEXT_EVENT_TICKETS_CREATE_EVENT'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <form method="post" action="<?php echo htmlspecialchars(Route::_('index.php?option=com_flexext_event_tickets&task=saveEvent', false), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
                <input type="hidden" name="event_id" value="<?php echo $ed ? (int) $ed->id : 0; ?>">

                <div class="flexevtp-grid-3">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_TITLE'), ENT_QUOTES, 'UTF-8'); ?> *</label>
                        <input type="text" class="flexevtl-input" name="title" required value="<?php echo htmlspecialchars((string) ($ed->title ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="European E-Commerce & AI Summit 2026">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_SUBTITLE'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="subtitle" value="<?php echo htmlspecialchars((string) ($ed->subtitle ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Keynotes, Expo & Networking">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_CATEGORY'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="category" value="<?php echo htmlspecialchars((string) ($ed->category ?? 'Conference'), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <?php
                $parseDtAttr = static function (string $str, string $defDate, string $defTime): array {
                    $str = trim($str);
                    $d   = $defDate;
                    $t   = $defTime;
                    if (preg_match('/(\d{4}-\d{2}-\d{2})/', $str, $mD)) {
                        $d = $mD[1];
                    }
                    if (preg_match('/(\d{2}:\d{2})/', $str, $mT)) {
                        $t = $mT[1];
                    }
                    return ['d' => $d, 't' => $t];
                };
                $evDateStr = (string) ($ed->event_date ?? '2026-12-12 09:30 CET');
                $enDateStr = (string) ($ed->end_date ?? '2026-12-12 18:30 CET');
                $doOpenStr = (string) ($ed->doors_open ?? '08:30 CET');
                $stParts   = $parseDtAttr($evDateStr, '2026-12-12', '09:30');
                $enParts   = $parseDtAttr($enDateStr, $stParts['d'], '18:30');
                $doParts   = $parseDtAttr($doOpenStr, $stParts['d'], '08:30');
                $curVal    = strtoupper((string) ($ed->currency ?? $this->currency));
                $curList   = [
                    'EUR' => 'EUR (€) — Euro',
                    'USD' => 'USD ($) — US Dollar',
                    'GBP' => 'GBP (£) — British Pound',
                    'PLN' => 'PLN (zł) — Polish Złoty',
                    'CHF' => 'CHF (Fr) — Swiss Franc',
                    'CZK' => 'CZK (Kč) — Czech Koruna',
                    'SEK' => 'SEK (kr) — Swedish Krona',
                    'NOK' => 'NOK (kr) — Norwegian Krone',
                    'DKK' => 'DKK (kr) — Danish Krone',
                    'CAD' => 'CAD ($) — Canadian Dollar',
                    'AUD' => 'AUD ($) — Australian Dollar',
                    'JPY' => 'JPY (¥) — Japanese Yen',
                ];
                ?>
                <div class="flexevtp-grid-3">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_START_DT'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <div class="flexevtl-dt-picker-group" data-dt-target="jfree-event-date">
                            <input type="date" class="flexevtl-input flexevtl-dt-date" value="<?php echo htmlspecialchars($stParts['d'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="Start Date">
                            <input type="time" class="flexevtl-input flexevtl-dt-time" value="<?php echo htmlspecialchars($stParts['t'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="Start Time">
                            <input type="hidden" id="jfree-event-date" name="event_date" value="<?php echo htmlspecialchars($evDateStr, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_END_DT'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <div class="flexevtl-dt-picker-group" data-dt-target="jfree-end-date">
                            <input type="date" class="flexevtl-input flexevtl-dt-date" value="<?php echo htmlspecialchars($enParts['d'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="End Date">
                            <input type="time" class="flexevtl-input flexevtl-dt-time" value="<?php echo htmlspecialchars($enParts['t'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="End Time">
                            <input type="hidden" id="jfree-end-date" name="end_date" value="<?php echo htmlspecialchars($enDateStr, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_DOORS'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <div class="flexevtl-dt-picker-group" data-dt-target="jfree-doors-open" data-time-only="1">
                            <input type="time" class="flexevtl-input flexevtl-dt-time" value="<?php echo htmlspecialchars($doParts['t'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="Doors Open Time">
                            <input type="hidden" id="jfree-doors-open" name="doors_open" value="<?php echo htmlspecialchars($doOpenStr, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                </div>

                <div class="flexevtp-grid-3">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_VENUE'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="venue" value="<?php echo htmlspecialchars((string) ($ed->venue ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Amsterdam RAI Congress Centre">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_ADDRESS'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="venue_address" value="<?php echo htmlspecialchars((string) ($ed->venue_address ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Europaplein 24, 1078 GZ Amsterdam">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_ORGANIZER'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="organizer" value="<?php echo htmlspecialchars((string) ($ed->organizer ?? 'FlexExt Live'), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="flexevtp-grid-4">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_CAPACITY'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="number" min="1" class="flexevtl-input" name="capacity" value="<?php echo (int) ($ed->capacity ?? 150); ?>">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_MAX_ORDER'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="number" min="1" max="10" class="flexevtl-input" name="max_per_order" value="<?php echo (int) ($ed->max_per_order ?? 4); ?>">
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_CURRENCY'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <select class="flexevtl-select" name="currency">
                            <?php foreach ($curList as $cCode => $cLabel) : ?>
                                <option value="<?php echo htmlspecialchars($cCode, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $curVal === $cCode ? 'selected' : ''; ?>><?php echo htmlspecialchars($cLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_ACCENT'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="accent_color" value="<?php echo htmlspecialchars((string) ($ed->accent_color ?? '#0F56B3'), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="flexevtp-grid-2">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_GATE_PIN'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <input type="text" class="flexevtl-input" name="gate_pin" value="<?php echo htmlspecialchars((string) ($ed->gate_pin ?? '2026'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="2026">
                    </div>
                    <div class="flexevtl-field">
                        <label>Cover Image URL (optional)</label>
                        <input type="text" class="flexevtl-input" name="banner_url" value="<?php echo htmlspecialchars((string) ($ed->banner_url ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://example.com/images/event-cover.jpg">
                    </div>
                </div>

                <div class="flexevtp-grid-2">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_DESC'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <textarea class="flexevtl-textarea" name="description"><?php echo htmlspecialchars((string) ($ed->description ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_PDF_NOTE'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <textarea class="flexevtl-textarea" name="ticket_note"><?php echo htmlspecialchars((string) ($ed->ticket_note ?? 'Please present this QR code on your phone or printout at the entrance gate.'), ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>

                <div style="margin-top:16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                    <button type="submit" class="flexevtl-btn"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_SAVE_EVENT'), ENT_QUOTES, 'UTF-8'); ?></button>
                    <a class="flexevtl-btn flexevtl-btn-secondary" href="<?php echo htmlspecialchars($proUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Unlock Numbered Auditorium Seat Map &amp; Multi-Tier Pricing in PRO &rarr;</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 3: ISSUED PASSES & CSV EXPORT -->
    <div class="flexevtp-tab-pane <?php echo $this->activeTab === 'tickets' ? 'is-active' : ''; ?>" data-pane="tickets">
        <div class="flexevtl-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <h3 style="margin:0;"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_TAB_TICKETS'), ENT_QUOTES, 'UTF-8'); ?></h3>
                <a class="flexevtl-btn flexevtl-btn-secondary flexevtl-btn-sm" href="<?php echo htmlspecialchars($baseAdmin . '&task=exportCsv&' . $token . '=1', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_EXPORT_CSV'), ENT_QUOTES, 'UTF-8'); ?></a>
            </div>
            <div class="flexevtl-table-wrap">
                <table class="flexevtl-table">
                    <thead>
                        <tr>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_CODE_REF'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_EVENT'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_ATTENDEE'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_CHECKIN'), ENT_QUOTES, 'UTF-8'); ?></th>
                            <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_COL_PASS_FILES'), ENT_QUOTES, 'UTF-8'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($this->tickets as $t) :
                        $sig    = TicketStoreHelper::signTicket((string) $t->ticket_code, (int) $t->event_id);
                        $pdfUrl = $siteBase . '&task=pdf&format=raw&code=' . rawurlencode((string) $t->ticket_code) . '&sig=' . rawurlencode($sig);
                        $qrUrl  = $siteBase . '&task=qrsvg&format=raw&code=' . rawurlencode((string) $t->ticket_code) . '&sig=' . rawurlencode($sig);
                    ?>
                        <tr>
                            <td>
                                <code><strong><?php echo htmlspecialchars((string) $t->ticket_code, ENT_QUOTES, 'UTF-8'); ?></strong></code>
                                <div class="flexevtl-muted" style="font-size:11.5px;"><?php echo htmlspecialchars((string) $t->order_ref, ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string) ($t->event_title ?? ('#' . $t->event_id)), ENT_QUOTES, 'UTF-8'); ?></strong>
                                <div class="flexevtl-muted" style="font-size:12px;">General Admission RSVP</div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string) $t->attendee_name, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <div class="flexevtl-muted" style="font-size:12px;"><?php echo htmlspecialchars((string) $t->attendee_email, ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <?php if (!empty($t->checked_in_at)) : ?>
                                    <span class="flexevtl-badge flexevtl-badge-warn"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_STATUS_USED') . ' • ' . $t->checked_in_at, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else : ?>
                                    <span class="flexevtl-badge flexevtl-badge-ok"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_STATUS_READY'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">PDF Pass</a>
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">QR SVG</a>
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-secondary" href="<?php echo htmlspecialchars($baseAdmin . '&task=toggleCheckin&ticket_id=' . (int) $t->id . '&' . $token . '=1', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_TOGGLE_SCAN'), ENT_QUOTES, 'UTF-8'); ?></a>
                                    <a class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-danger" href="<?php echo htmlspecialchars($baseAdmin . '&task=deleteTicket&ticket_id=' . (int) $t->id . '&' . $token . '=1', ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('Delete this ticket?');">&times;</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: PDF SETTINGS & PRO COMPARISON -->
    <div class="flexevtp-tab-pane <?php echo $this->activeTab === 'settings' ? 'is-active' : ''; ?>" data-pane="settings">
        <div class="flexevtl-card">
            <h3 style="margin-top:0;"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_PDF_SETTINGS_TITLE'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <form method="post" action="<?php echo htmlspecialchars(Route::_('index.php?option=com_flexext_event_tickets&task=saveSettings', false), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
                <div class="flexevtp-grid-2">
                    <div class="flexevtl-field">
                        <label><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_DEF_CUR'), ENT_QUOTES, 'UTF-8'); ?></label>
                        <?php
                        $defCur  = strtoupper($this->currency);
                        $defList = [
                            'EUR' => 'EUR (€) — Euro',
                            'USD' => 'USD ($) — US Dollar',
                            'GBP' => 'GBP (£) — British Pound',
                            'PLN' => 'PLN (zł) — Polish Złoty',
                            'CHF' => 'CHF (Fr) — Swiss Franc',
                            'CZK' => 'CZK (Kč) — Czech Koruna',
                            'SEK' => 'SEK (kr) — Swedish Krona',
                            'NOK' => 'NOK (kr) — Norwegian Krone',
                            'DKK' => 'DKK (kr) — Danish Krone',
                            'CAD' => 'CAD ($) — Canadian Dollar',
                            'AUD' => 'AUD ($) — Australian Dollar',
                            'JPY' => 'JPY (¥) — Japanese Yen',
                        ];
                        ?>
                        <select class="flexevtl-select" name="currency">
                            <?php foreach ($defList as $cCode => $cLabel) : ?>
                                <option value="<?php echo htmlspecialchars($cCode, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $defCur === $cCode ? 'selected' : ''; ?>><?php echo htmlspecialchars($cLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flexevtl-field" style="padding-top:26px;">
                        <label><input type="checkbox" name="show_cut_line" value="1" <?php echo $this->showCutLine ? 'checked' : ''; ?>> <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_FLD_SHOW_CUT_LINE'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <button type="submit" class="flexevtl-btn"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_EVENT_TICKETS_BTN_SAVE_PDF_SETTINGS'), ENT_QUOTES, 'UTF-8'); ?></button>
            </form>
        </div>

        <div class="flexevtl-card">
            <h3 style="margin-top:0;">Free Edition vs. FlexExt Event Tickets PRO ($39.00 Promo)</h3>
            <p class="flexevtl-muted">Compare the open-source General-Admission RSVP edition with the full commercial multi-event Box Office and Numbered Auditorium Seating Studio:</p>
            <div class="flexevtl-table-wrap">
                <table class="flexevtl-table">
                    <thead>
                        <tr>
                            <th>Capability</th>
                            <th>Free Edition (Active)</th>
                            <th>PRO Edition ($39.00 Promo)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Active Events &amp; Ticket Tiers</strong></td>
                            <td>Up to 2 general-admission RSVP events</td>
                            <td><strong>Unlimited events</strong> + Multi-Tier VIP / Early-Bird / Standard pools</td>
                        </tr>
                        <tr>
                            <td><strong>Seating Modes</strong></td>
                            <td>General Admission (unnumbered RSVP only)</td>
                            <td><strong>Interactive Numbered Auditorium Seat Map</strong> (Row &amp; Seat picker) + General Admission mode</td>
                        </tr>
                        <tr>
                            <td><strong>Venue Floorplan &amp; PDF Logo</strong></td>
                            <td>Standard PDF pass + cover URL</td>
                            <td><strong>Expandable Hall Floorplan upload (5 MB)</strong> + embedded Organizer Brand Logo in PDF header</td>
                        </tr>
                        <tr>
                            <td><strong>Bulk PDFs, Coupons &amp; Multi-Gate VIP</strong></td>
                            <td>Single PDF pass + single Entrance Gate PIN</td>
                            <td><strong>3-per-A4 bulk order PDFs</strong>, Mobile Wallet pass, Promo Coupons, VAT Invoices &amp; VIP FastTrack Gate PINs</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:16px;">
                <a class="flexevtl-btn" href="<?php echo htmlspecialchars($proUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Get FlexExt Event Tickets PRO for Joomla ($39.00) &rarr;</a>
            </div>
        </div>
    </div>
</div>
