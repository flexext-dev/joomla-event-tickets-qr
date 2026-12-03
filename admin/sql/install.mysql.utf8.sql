CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) NOT NULL DEFAULT '',
  `category` varchar(80) NOT NULL DEFAULT 'Conference',
  `status` varchar(24) NOT NULL DEFAULT 'published',
  `event_date` varchar(64) NOT NULL DEFAULT '',
  `end_date` varchar(64) NOT NULL DEFAULT '',
  `doors_open` varchar(64) NOT NULL DEFAULT '',
  `venue` varchar(255) NOT NULL DEFAULT '',
  `venue_address` varchar(255) NOT NULL DEFAULT '',
  `organizer` varchar(190) NOT NULL DEFAULT '',
  `capacity` int(10) unsigned NOT NULL DEFAULT 250,
  `max_per_order` int(10) unsigned NOT NULL DEFAULT 4,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'EUR',
  `gate_pin` varchar(32) NOT NULL DEFAULT '2026',
  `accent_color` varchar(16) NOT NULL DEFAULT '#0F56B3',
  `banner_url` varchar(500) NOT NULL DEFAULT '',
  `description` text NULL,
  `ticket_note` text NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `order_ref` varchar(48) NOT NULL DEFAULT '',
  `ticket_code` varchar(48) NOT NULL,
  `tier_name` varchar(190) NOT NULL DEFAULT 'Free RSVP Pass',
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'EUR',
  `attendee_name` varchar(190) NOT NULL,
  `attendee_email` varchar(190) NOT NULL,
  `payment_status` varchar(32) NOT NULL DEFAULT 'paid',
  `payment_method` varchar(48) NOT NULL DEFAULT 'free_rsvp',
  `checked_in_at` datetime DEFAULT NULL,
  `checked_in_gate` varchar(120) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ticket_code` (`ticket_code`),
  KEY `idx_event_id` (`event_id`),
  KEY `idx_order_ref` (`order_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__flexext_evtickets_config` (
  `cfg_key` varchar(96) NOT NULL,
  `cfg_val` mediumtext NULL,
  PRIMARY KEY (`cfg_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__flexext_evtickets_config` (`cfg_key`, `cfg_val`) VALUES
('currency', 'EUR'),
('show_cut_line', '1');

INSERT IGNORE INTO `#__flexext_evtickets_events` (`id`, `title`, `subtitle`, `category`, `status`, `event_date`, `end_date`, `doors_open`, `venue`, `venue_address`, `organizer`, `capacity`, `max_per_order`, `price`, `currency`, `gate_pin`, `accent_color`, `banner_url`, `description`, `ticket_note`, `created_at`) VALUES
(1, 'European E-Commerce, AI Search & CMS Summit 2026 — Amsterdam RAI', 'AI Search, EAA Accessibility & Headless Commerce', 'Conference', 'published', '2026-12-12 09:30 CET', '2026-12-12 18:30 CET', '08:30 CET', 'Amsterdam RAI Congress Centre', 'Europaplein 24, 1078 GZ Amsterdam', 'FlexExt Live', 150, 4, 0.00, 'EUR', '2026', '#0F56B3', 'media/com_flexext_event_tickets/images/cover-conference.jpg', 'Flagship European summit for Joomla, WordPress, OpenCart & Craft CMS engineers, store owners, and AI search strategists.', 'Entrance Gate A (Main Foyer). Please present this QR code on your smartphone or 1/3 A4 printout.', '2026-11-14 12:00:00'),
(2, 'Practical WCAG 2.2 AA, EAA & AI Agent Readiness Bootcamp — Berlin', 'Intensive Full-Day Technical Workshop (Max 45 Seats)', 'Workshop', 'published', '2027-01-16 10:00 CET', '2027-01-16 17:30 CET', '09:30 CET', 'Factory Berlin Tech Campus', 'Lohmühlenstraße 65, 12435 Berlin', 'FlexExt Engineering Academy', 45, 4, 0.00, 'EUR', '2026', '#047857', 'media/com_flexext_event_tickets/images/cover-workshop.jpg', 'Hands-on audit and implementation workshop covering WCAG 2.2 AA contrast, EAA compliance, and /llms.txt architecture.', 'Please bring your own laptop. Workshop repository credentials and lunch are included with your pass.', '2026-11-14 12:00:00');

INSERT IGNORE INTO `#__flexext_evtickets_items` (`id`, `event_id`, `order_ref`, `ticket_code`, `tier_name`, `unit_price`, `currency`, `attendee_name`, `attendee_email`, `payment_status`, `payment_method`, `checked_in_at`, `checked_in_gate`, `created_at`) VALUES
(1, 1, 'ORD-2026-DEMO01', 'TKT-2026-DEMO01', 'Free RSVP Pass', 0.00, 'EUR', 'Emily Carter', 'emily.carter@demo.flexext.dev', 'paid', 'free_rsvp', NULL, '', '2026-11-14 12:00:00'),
(2, 1, 'ORD-2026-STD002', 'TKT-2026-STD002', 'Free RSVP Pass', 0.00, 'EUR', 'Michael Reynolds', 'michael.reynolds@demo.flexext.dev', 'paid', 'free_rsvp', NULL, '', '2026-11-14 12:00:00'),
(3, 2, 'ORD-2026-USED99', 'TKT-2026-USED99', 'Free RSVP Pass', 0.00, 'EUR', 'Sophie Laurent', 'sophie.laurent@demo.flexext.dev', 'paid', 'free_rsvp', '2026-11-14 08:45:00', 'Entrance Gate', '2026-11-14 12:00:00');
