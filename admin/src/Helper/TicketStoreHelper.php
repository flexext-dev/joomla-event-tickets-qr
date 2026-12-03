<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

class TicketStoreHelper
{
    public const EDITION = 'free';

    public static function isPro(): bool
    {
        return false;
    }

    public static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    public static function ensureSchema(): void
    {
        $db     = self::db();
        $prefix = $db->getPrefix();
        $tables = $db->getTableList();

        if (!in_array($prefix . 'flexext_evtickets_events', $tables, true)) {
            $db->setQuery(
                'CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_events` (
                  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                  `title` varchar(255) NOT NULL,
                  `subtitle` varchar(255) NOT NULL DEFAULT \'\',
                  `category` varchar(80) NOT NULL DEFAULT \'Conference\',
                  `status` varchar(24) NOT NULL DEFAULT \'published\',
                  `event_date` varchar(64) NOT NULL DEFAULT \'\',
                  `end_date` varchar(64) NOT NULL DEFAULT \'\',
                  `doors_open` varchar(64) NOT NULL DEFAULT \'\',
                  `venue` varchar(255) NOT NULL DEFAULT \'\',
                  `venue_address` varchar(255) NOT NULL DEFAULT \'\',
                  `organizer` varchar(190) NOT NULL DEFAULT \'\',
                  `capacity` int(10) unsigned NOT NULL DEFAULT 250,
                  `max_per_order` int(10) unsigned NOT NULL DEFAULT 4,
                  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
                  `currency` varchar(10) NOT NULL DEFAULT \'EUR\',
                  `gate_pin` varchar(32) NOT NULL DEFAULT \'2026\',
                  `accent_color` varchar(16) NOT NULL DEFAULT \'#0F56B3\',
                  `banner_url` varchar(500) NOT NULL DEFAULT \'\',
                  `description` text NULL,
                  `ticket_note` text NULL,
                  `created_at` datetime NOT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            )->execute();
        }

        if (!in_array($prefix . 'flexext_evtickets_items', $tables, true)) {
            $db->setQuery(
                'CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_items` (
                  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                  `event_id` int(10) unsigned NOT NULL,
                  `order_ref` varchar(48) NOT NULL DEFAULT \'\',
                  `ticket_code` varchar(48) NOT NULL,
                  `tier_name` varchar(190) NOT NULL DEFAULT \'Free RSVP Pass\',
                  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
                  `currency` varchar(10) NOT NULL DEFAULT \'EUR\',
                  `attendee_name` varchar(190) NOT NULL,
                  `attendee_email` varchar(190) NOT NULL,
                  `payment_status` varchar(32) NOT NULL DEFAULT \'paid\',
                  `payment_method` varchar(48) NOT NULL DEFAULT \'free_rsvp\',
                  `checked_in_at` datetime DEFAULT NULL,
                  `checked_in_gate` varchar(120) NOT NULL DEFAULT \'\',
                  `created_at` datetime NOT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `idx_ticket_code` (`ticket_code`),
                  KEY `idx_event_id` (`event_id`),
                  KEY `idx_order_ref` (`order_ref`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            )->execute();
        }

        if (!in_array($prefix . 'flexext_evtickets_config', $tables, true)) {
            $db->setQuery(
                'CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_config` (
                  `cfg_key` varchar(96) NOT NULL,
                  `cfg_val` mediumtext NULL,
                  PRIMARY KEY (`cfg_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            )->execute();
        }

        $qCnt = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__flexext_evtickets_events'));
        $cnt  = (int) $db->setQuery($qCnt)->loadResult();
        if ($cnt === 0) {
            self::seedDemoData();
        }

        self::ensureDefaultConfigs();
        self::ensureSiteMenuItems();
    }

    public static function ensureSiteMenuItems(): void
    {
        try {
            $db     = self::db();
            $prefix = $db->getPrefix();
            $tables = $db->getTableList();
            if (!in_array($prefix . 'menu', $tables, true) || !in_array($prefix . 'extensions', $tables, true)) {
                return;
            }

            $qExt = $db->getQuery(true)
                ->select($db->quoteName('extension_id'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_flexext_event_tickets'));
            $extId = (int) $db->setQuery($qExt, 0, 1)->loadResult();
            if ($extId <= 0) {
                return;
            }

            $qPro = $db->getQuery(true)
                ->select($db->quoteName('extension_id'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_flexext_tickets'))
                ->where($db->quoteName('enabled') . ' = 1');
            $proId = (int) $db->setQuery($qPro, 0, 1)->loadResult();
            if ($proId > 0) {
                return;
            }

            $routes = [
                [
                    'alias' => 'event-tickets-qr-scanner',
                    'title' => 'Event Tickets & QR Scanner',
                    'link'  => 'index.php?option=com_flexext_event_tickets&view=events',
                ],
                [
                    'alias' => 'qr-ticket-scanner',
                    'title' => 'Mobile QR Gate Ticket Scanner',
                    'link'  => 'index.php?option=com_flexext_event_tickets&view=scanner',
                ],
            ];

            $qMt = $db->getQuery(true)
                ->select($db->quoteName('menutype'))
                ->from($db->quoteName('#__menu'))
                ->where($db->quoteName('client_id') . ' = 0')
                ->where($db->quoteName('published') . ' = 1')
                ->where($db->quoteName('id') . ' > 1')
                ->order($db->quoteName('home') . ' DESC, ' . $db->quoteName('id') . ' ASC');
            $menutype = (string) $db->setQuery($qMt, 0, 1)->loadResult();
            if ($menutype === '') {
                $menutype = 'mainmenu';
            }

            foreach ($routes as $rt) {
                $qChk = $db->getQuery(true)
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__menu'))
                    ->where($db->quoteName('client_id') . ' = 0')
                    ->where($db->quoteName('alias') . ' = ' . $db->quote($rt['alias']));
                $menuId = (int) $db->setQuery($qChk, 0, 1)->loadResult();
                if ($menuId > 0) {
                    continue;
                }

                $qMax = $db->getQuery(true)
                    ->select('MAX(' . $db->quoteName('rgt') . ')')
                    ->from($db->quoteName('#__menu'))
                    ->where($db->quoteName('id') . ' = 1');
                $rootRgt = (int) $db->setQuery($qMax)->loadResult();
                if ($rootRgt < 2) {
                    $rootRgt = 2;
                }

                $db->setQuery('UPDATE `#__menu` SET `rgt` = `rgt` + 2 WHERE `id` = 1')->execute();

                $row = (object) [
                    'menutype'          => $menutype,
                    'title'             => $rt['title'],
                    'alias'             => $rt['alias'],
                    'note'              => '',
                    'path'              => $rt['alias'],
                    'link'              => $rt['link'],
                    'type'              => 'component',
                    'published'         => 1,
                    'parent_id'         => 1,
                    'level'             => 1,
                    'component_id'      => $extId,
                    'checked_out'       => null,
                    'checked_out_time'  => null,
                    'browserNav'        => 0,
                    'access'            => 1,
                    'img'               => '',
                    'template_style_id' => 0,
                    'params'            => '{"menu_show":0}',
                    'lft'               => $rootRgt,
                    'rgt'               => $rootRgt + 1,
                    'home'              => 0,
                    'language'          => '*',
                    'client_id'         => 0,
                ];
                $db->insertObject('#__menu', $row);
            }
        } catch (\Throwable $e) {
            return;
        }
    }

    public static function resolveSiteRoute(string $option, string $view, string $extraQuery = ''): string
    {
        $db    = self::db();
        $alias = ($view === 'scanner') ? 'qr-ticket-scanner' : 'event-tickets-qr-scanner';
        $qMenu = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__menu'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->where(
                '(' . $db->quoteName('link') . ' LIKE ' . $db->quote('%option=' . $option . '&view=' . $view . '%')
                . ' OR ' . $db->quoteName('alias') . ' = ' . $db->quote($alias) . ')'
            );
        $itemId = (int) $db->setQuery($qMenu, 0, 1)->loadResult();

        $raw = 'index.php?option=' . $option . '&view=' . $view;
        if ($itemId > 0) {
            $raw .= '&Itemid=' . $itemId;
        }
        if ($extraQuery !== '') {
            $raw .= (strpos($extraQuery, '&') === 0 ? '' : '&') . $extraQuery;
        }
        if (Factory::getApplication()->isClient('administrator')) {
            try {
                return Route::link('site', $raw, false);
            } catch (\Throwable $e) {
                return rtrim(Uri::root(), '/') . '/' . $raw;
            }
        }
        return Route::_($raw, false);
    }

    public static function ensureDefaultConfigs(): void
    {
        if (self::getConfig('currency', '') === '') {
            self::setConfig('currency', 'EUR');
        }
        if (self::getConfig('show_cut_line', '') === '') {
            self::setConfig('show_cut_line', '1');
        }
    }

    public static function seedDemoData(): void
    {
        $db  = self::db();
        $now = gmdate('Y-m-d H:i:s');

        $events = [
            [
                'title'         => 'European E-Commerce, AI Search & CMS Summit 2026 — Amsterdam RAI',
                'subtitle'      => 'AI Search, EAA Accessibility & Headless Commerce',
                'category'      => 'Conference',
                'status'        => 'published',
                'event_date'    => '2026-12-12 09:30 CET',
                'end_date'      => '2026-12-12 18:30 CET',
                'doors_open'    => '08:30 CET',
                'venue'         => 'Amsterdam RAI Congress Centre',
                'venue_address' => 'Europaplein 24, 1078 GZ Amsterdam',
                'organizer'     => 'FlexExt Live',
                'capacity'      => 150,
                'max_per_order' => 4,
                'price'         => 0.00,
                'currency'      => 'EUR',
                'gate_pin'      => '2026',
                'accent_color'  => '#0F56B3',
                'banner_url'    => 'media/com_flexext_event_tickets/images/cover-conference.jpg',
                'description'   => 'Flagship European summit for Joomla, WordPress, OpenCart & Craft CMS engineers, store owners, and AI search strategists.',
                'ticket_note'   => 'Entrance Gate A (Main Foyer). Please present this QR code on your smartphone or 1/3 A4 printout.',
                'created_at'    => $now,
            ],
            [
                'title'         => 'Practical WCAG 2.2 AA, EAA & AI Agent Readiness Bootcamp — Berlin',
                'subtitle'      => 'Intensive Full-Day Technical Workshop (Max 45 Seats)',
                'category'      => 'Workshop',
                'status'        => 'published',
                'event_date'    => '2027-01-16 10:00 CET',
                'end_date'      => '2027-01-16 17:30 CET',
                'doors_open'    => '09:30 CET',
                'venue'         => 'Factory Berlin Tech Campus',
                'venue_address' => 'Lohmühlenstraße 65, 12435 Berlin',
                'organizer'     => 'FlexExt Engineering Academy',
                'capacity'      => 45,
                'max_per_order' => 4,
                'price'         => 0.00,
                'currency'      => 'EUR',
                'gate_pin'      => '2026',
                'accent_color'  => '#047857',
                'banner_url'    => 'media/com_flexext_event_tickets/images/cover-workshop.jpg',
                'description'   => 'Hands-on audit and implementation workshop covering WCAG 2.2 AA contrast, EAA compliance, and /llms.txt architecture.',
                'ticket_note'   => 'Please bring your own laptop. Workshop repository credentials and lunch are included with your pass.',
                'created_at'    => $now,
            ],
        ];

        $eventIds = [];
        foreach ($events as $ev) {
            $obj = (object) $ev;
            $db->insertObject('#__flexext_evtickets_events', $obj);
            $eventIds[] = (int) $db->insertid();
        }

        if (!empty($eventIds)) {
            $ev1     = $eventIds[0];
            $ev2     = $eventIds[1] ?? $ev1;
            $samples = [
                [
                    'event_id'        => $ev1,
                    'order_ref'       => 'ORD-2026-DEMO01',
                    'ticket_code'     => 'TKT-2026-DEMO01',
                    'tier_name'       => 'Free RSVP Pass',
                    'unit_price'      => 0.00,
                    'currency'        => 'EUR',
                    'attendee_name'   => 'Emily Carter',
                    'attendee_email'  => 'emily.carter@demo.flexext.dev',
                    'payment_status'  => 'paid',
                    'payment_method'  => 'free_rsvp',
                    'checked_in_at'   => null,
                    'checked_in_gate' => '',
                    'created_at'      => $now,
                ],
                [
                    'event_id'        => $ev1,
                    'order_ref'       => 'ORD-2026-STD002',
                    'ticket_code'     => 'TKT-2026-STD002',
                    'tier_name'       => 'Free RSVP Pass',
                    'unit_price'      => 0.00,
                    'currency'        => 'EUR',
                    'attendee_name'   => 'Michael Reynolds',
                    'attendee_email'  => 'michael.reynolds@demo.flexext.dev',
                    'payment_status'  => 'paid',
                    'payment_method'  => 'free_rsvp',
                    'checked_in_at'   => null,
                    'checked_in_gate' => '',
                    'created_at'      => $now,
                ],
                [
                    'event_id'        => $ev2,
                    'order_ref'       => 'ORD-2026-USED99',
                    'ticket_code'     => 'TKT-2026-USED99',
                    'tier_name'       => 'Free RSVP Pass',
                    'unit_price'      => 0.00,
                    'currency'        => 'EUR',
                    'attendee_name'   => 'Sophie Laurent',
                    'attendee_email'  => 'sophie.laurent@demo.flexext.dev',
                    'payment_status'  => 'paid',
                    'payment_method'  => 'free_rsvp',
                    'checked_in_at'   => '2026-11-14 08:45:00',
                    'checked_in_gate' => 'Entrance Gate',
                    'created_at'      => $now,
                ],
            ];
            foreach ($samples as $sm) {
                $obj = (object) $sm;
                $db->insertObject('#__flexext_evtickets_items', $obj);
            }
        }
    }

    public static function getConfig(string $key, string $default = ''): string
    {
        $db = self::db();
        $q  = $db->getQuery(true)
            ->select($db->quoteName('cfg_val'))
            ->from($db->quoteName('#__flexext_evtickets_config'))
            ->where($db->quoteName('cfg_key') . ' = ' . $db->quote($key));
        $val = $db->setQuery($q)->loadResult();
        return $val !== null ? (string) $val : $default;
    }

    public static function setConfig(string $key, string $val): void
    {
        $db   = self::db();
        $qDel = $db->getQuery(true)
            ->delete($db->quoteName('#__flexext_evtickets_config'))
            ->where($db->quoteName('cfg_key') . ' = ' . $db->quote($key));
        $db->setQuery($qDel)->execute();

        $obj = (object) [
            'cfg_key' => $key,
            'cfg_val' => $val,
        ];
        $db->insertObject('#__flexext_evtickets_config', $obj);
    }

    public static function resolvePublicGraphicUrl(string $pathOrUrl): string
    {
        $val = trim($pathOrUrl);
        if ($val === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $val) || strpos($val, '/') === 0) {
            return $val;
        }
        return rtrim(Uri::root(), '/') . '/' . ltrim($val, '/');
    }

    public static function buildEventsSchemaJson(array $events): string
    {
        if (empty($events)) {
            return '';
        }
        $root  = rtrim(Uri::root(), '/');
        $graph = [];
        foreach ($events as $ev) {
            $rawDate = trim((string) ($ev->event_date ?? ''));
            if (!preg_match('/^(\d{4}-\d{2}-\d{2})[T\s](\d{2}:\d{2})(?:\s+([A-Za-z]+))?$/', $rawDate, $m)) {
                continue;
            }
            $offsets  = ['CET' => '+01:00', 'CEST' => '+02:00', 'UTC' => '+00:00', 'GMT' => '+00:00'];
            $tz       = !empty($m[3]) ? strtoupper($m[3]) : 'CET';
            $startIso = $m[1] . 'T' . $m[2] . ':00' . ($offsets[$tz] ?? '+01:00');
            $evUrl    = $root . '/index.php?option=com_flexext_event_tickets&view=events&event_id=' . (int) $ev->id;
            $imgUrl   = self::resolvePublicGraphicUrl((string) ($ev->banner_url ?? ''));
            $rem      = max(0, (int) ($ev->capacity ?? 0) - (int) ($ev->sold_count ?? 0));

            $item = [
                '@type'               => 'Event',
                'name'                => (string) $ev->title,
                'description'         => !empty($ev->description) ? (string) $ev->description : (string) $ev->title,
                'startDate'           => $startIso,
                'isAccessibleForFree' => true,
                'eventStatus'         => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'url'                 => $evUrl,
                'location'            => [
                    '@type'   => 'Place',
                    'name'    => !empty($ev->venue) ? (string) $ev->venue : 'Main Venue',
                    'address' => [
                        '@type'         => 'PostalAddress',
                        'streetAddress' => !empty($ev->venue_address) ? (string) $ev->venue_address : (string) ($ev->venue ?? ''),
                    ],
                ],
                'organizer'           => [
                    '@type' => 'Organization',
                    'name'  => !empty($ev->organizer) ? (string) $ev->organizer : 'Event Organizer',
                    'url'   => $root . '/',
                ],
                'offers'              => [
                    '@type'         => 'Offer',
                    'name'          => 'Free RSVP Pass',
                    'price'         => '0.00',
                    'priceCurrency' => !empty($ev->currency) ? (string) $ev->currency : 'EUR',
                    'availability'  => $rem > 0 ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                    'url'           => $evUrl,
                ],
            ];
            if ($imgUrl !== '') {
                $item['image'] = [$imgUrl];
            }
            $graph[] = $item;
        }
        if (empty($graph)) {
            return '';
        }
        return (string) json_encode([
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function parseTiers(object $ev): array
    {
        return [
            [
                'name'   => 'Free RSVP Pass',
                'price'  => 0.00,
                'quota'  => max(1, (int) $ev->capacity),
                'sector' => 'General Admission',
                'perks'  => 'General Admission RSVP',
                'is_vip' => 0,
            ],
        ];
    }

    public static function signTicket(string $ticketCode, int $eventId): string
    {
        $secret = (string) Factory::getApplication()->get('secret', 'flexext_joomla_salt');
        return strtoupper(substr(hash_hmac('sha256', $ticketCode . '|' . $eventId, $secret), 0, 12));
    }

    public static function buildQrPayload(string $ticketCode, int $eventId): string
    {
        return 'FLXTKT1:' . $ticketCode . ':' . self::signTicket($ticketCode, $eventId);
    }

    public static function buildTicketPdfRecord(object $row, object $ev): array
    {
        $code = (string) $row->ticket_code;
        return [
            'ticket_code'    => $code,
            'order_ref'      => (string) ($row->order_ref ?? ''),
            'event_id'       => (int) $ev->id,
            'event_title'    => (string) $ev->title,
            'event_subtitle' => (string) ($ev->subtitle ?? ''),
            'event_date'     => (string) $ev->event_date,
            'doors_open'     => (string) ($ev->doors_open ?? ''),
            'venue'          => (string) $ev->venue,
            'venue_address'  => (string) ($ev->venue_address ?? ''),
            'organizer'      => (string) ($ev->organizer ?? ''),
            'attendee_name'  => (string) $row->attendee_name,
            'attendee_email' => (string) $row->attendee_email,
            'tier_name'      => (string) ($row->tier_name ?? 'Free RSVP Pass'),
            'sector'         => 'General Admission',
            'seat_id'        => '',
            'seat_label'     => '',
            'is_vip'         => 0,
            'price'          => '0.00',
            'currency'       => (string) ($row->currency ?? $ev->currency),
            'payment_status' => (string) ($row->payment_status ?? 'paid'),
            'accent_color'   => (string) ($ev->accent_color ?? '#0F56B3'),
            'ticket_note'    => (string) ($ev->ticket_note ?? ''),
            'show_cut_line'  => (int) self::getConfig('show_cut_line', '1') === 1,
            'qr_payload'     => self::buildQrPayload($code, (int) $ev->id),
        ];
    }

    public static function sendTicketConfirmationEmail(array $ticketObjs, object $ev): bool
    {
        if (empty($ticketObjs)) {
            return false;
        }
        $first = $ticketObjs[0];
        $to    = trim((string) ($first->attendee_email ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');

        $orderRef = (string) ($first->order_ref ?? $first->ticket_code ?? '');
        $evTitle  = (string) ($ev->title ?? 'Event');
        $subject  = '[' . $evTitle . '] ' . Text::_('COM_FLEXEXT_EVENT_TICKETS_EMAIL_SUBJECT') . ' (' . $orderRef . ')';

        $pdfData  = self::buildTicketPdfRecord($first, $ev);
        $pdfBytes = TicketPdfHelper::generatePdf($pdfData);
        $pdfName  = 'ticket-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $first->ticket_code) . '.pdf';

        $icsBytes = TicketPdfHelper::generateIcs([
            'ticket_code'   => (string) $first->ticket_code,
            'event_title'   => $evTitle,
            'event_date'    => (string) ($ev->event_date ?? ''),
            'venue'         => (string) ($ev->venue ?? ''),
            'venue_address' => (string) ($ev->venue_address ?? ''),
            'tier_name'     => (string) ($first->tier_name ?? 'Free RSVP Pass'),
        ]);
        $icsName = 'event-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $first->ticket_code) . '.ics';

        $dlPdfUrl = rtrim(Uri::root(), '/') . '/index.php?option=com_flexext_event_tickets&task=pdf&format=raw&code=' . rawurlencode((string) $first->ticket_code) . '&sig=' . rawurlencode(self::signTicket((string) $first->ticket_code, (int) $ev->id));

        $lines   = [];
        $lines[] = Text::_('COM_FLEXEXT_EVENT_TICKETS_EMAIL_GREETING') . ' ' . (string) $first->attendee_name . ',';
        $lines[] = '';
        $lines[] = Text::_('COM_FLEXEXT_EVENT_TICKETS_EMAIL_INTRO');
        $lines[] = '';
        $lines[] = 'Event: ' . $evTitle;
        $lines[] = 'Date & Time: ' . (string) ($ev->event_date ?? '');
        $lines[] = 'Venue: ' . (string) ($ev->venue ?? '') . (!empty($ev->venue_address) ? ' — ' . (string) $ev->venue_address : '');
        $lines[] = 'Reference: ' . $orderRef;
        $lines[] = '';
        foreach ($ticketObjs as $tk) {
            $lines[] = '• ' . (string) $tk->ticket_code . ' — ' . (string) ($tk->tier_name ?? 'Free RSVP Pass');
        }
        $lines[] = '';
        $lines[] = 'Download PDF Ticket Pass: ' . $dlPdfUrl;
        $lines[] = '';
        $lines[] = Text::_('COM_FLEXEXT_EVENT_TICKETS_EMAIL_GATE_NOTE');
        $plainBody = implode("\r\n", $lines);

        $tmpFiles = [];
        try {
            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $app    = Factory::getApplication();
            $from   = (string) $app->get('mailfrom', '');
            $fromNm = (string) $app->get('fromname', (string) ($ev->organizer ?? 'Event Box Office'));
            if ($from !== '') {
                $mailer->setSender([$from, $fromNm]);
            }
            $mailer->addRecipient($to, (string) $first->attendee_name);
            $mailer->setSubject($subject);
            $mailer->isHtml(false);
            $mailer->setBody($plainBody);

            $tmpDir = (string) $app->get('tmp_path', sys_get_temp_dir());
            if (!is_dir($tmpDir) || !is_writable($tmpDir)) {
                $tmpDir = sys_get_temp_dir();
            }

            if ($pdfBytes !== '') {
                $pdfFile = rtrim($tmpDir, '/\\') . '/' . uniqid('flxtkt_', true) . '_' . $pdfName;
                if (@file_put_contents($pdfFile, $pdfBytes) !== false) {
                    $tmpFiles[] = $pdfFile;
                    $mailer->addAttachment($pdfFile, $pdfName, 'base64', 'application/pdf');
                }
            }
            if ($icsBytes !== '') {
                $icsFile = rtrim($tmpDir, '/\\') . '/' . uniqid('flxics_', true) . '_' . $icsName;
                if (@file_put_contents($icsFile, $icsBytes) !== false) {
                    $tmpFiles[] = $icsFile;
                    $mailer->addAttachment($icsFile, $icsName, 'base64', 'text/calendar');
                }
            }

            $sent = (bool) $mailer->Send();
        } catch (\Throwable $e) {
            $sent = false;
        }

        foreach ($tmpFiles as $tf) {
            if (is_file($tf)) {
                @unlink($tf);
            }
        }
        return $sent;
    }
}
