-- v1.3.4 update: set real photographic cover images on seeded sample events when empty
UPDATE `#__flexext_evtickets_events` SET `banner_url` = 'media/com_flexext_event_tickets/images/cover-conference.jpg' WHERE `id` = 1 AND `banner_url` = '';
UPDATE `#__flexext_evtickets_events` SET `banner_url` = 'media/com_flexext_event_tickets/images/cover-workshop.jpg' WHERE `id` = 2 AND `banner_url` = '';
