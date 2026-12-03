<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FlexExt\Component\Eventtickets\Site\View\Scanner;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketPdfHelper;
use FlexExt\Component\Eventtickets\Administrator\Helper\TicketStoreHelper;

class HtmlView extends BaseHtmlView
{
    public array $events = [];
    public string $flxLang = '';
    public string $htmlLang = 'en';
    public string $catalogUrl = '';
    public string $cssUrl = '';
    public string $jsqrUrl = '';
    public string $frontJsUrl = '';
    public string $cfgJson = '{}';
    public int $totalTickets = 0;
    public int $checkedInTickets = 0;
    public bool $isDemoHost = false;
    public array $sampleTickets = [];

    public function display($tpl = null): void
    {
        TicketPdfHelper::loadRequestedLang('com_flexext_event_tickets');
        $app              = Factory::getApplication();
        $input            = $app->getInput();
        $this->flxLang    = strtolower(substr((string) $input->getCmd('flx_lang', ''), 0, 2));
        $activeTag        = strtolower((string) $app->getLanguage()->getTag());
        $this->htmlLang   = $this->flxLang !== '' ? $this->flxLang : (substr($activeTag, 0, 2) ?: 'en');
        $langSuffix       = $this->flxLang !== '' ? '&flx_lang=' . rawurlencode($this->flxLang) : '';
        $this->catalogUrl = TicketStoreHelper::resolveSiteRoute('com_flexext_event_tickets', 'events', $langSuffix);

        $host = strtolower((string) Uri::getInstance()->getHost());
        $this->isDemoHost = in_array($host, [
            'j5-demo.flexext.dev',
            'j6-demo.flexext.dev',
            'wp-demo.flexext.dev',
            'demo.flexext.dev',
            'localhost',
            '127.0.0.1',
        ], true);

        $rootUrl          = rtrim(Uri::root(), '/');
        $this->cssUrl     = $rootUrl . '/media/com_flexext_event_tickets/css/tickets.css?v=1.3.5';
        $this->jsqrUrl    = $rootUrl . '/media/com_flexext_event_tickets/js/vendor/jsQR.js?v=1.4.0';
        $this->frontJsUrl = $rootUrl . '/media/com_flexext_event_tickets/js/tickets-front.js?v=1.3.5';

        $ajaxUrl       = $rootUrl . '/index.php?option=com_flexext_event_tickets&task=ajaxDispatch&format=raw';
        $this->cfgJson = (string) json_encode([
            'ajaxUrl'  => $ajaxUrl,
            'csrfName' => Session::getFormToken(),
            'flxLang'  => $this->flxLang,
        ], JSON_UNESCAPED_SLASHES);

        $db  = TicketStoreHelper::db();
        $qEv = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__flexext_evtickets_events'))
            ->where($db->quoteName('status') . ' = ' . $db->quote('published'))
            ->order('id ASC');
        $this->events = (array) $db->setQuery($qEv)->loadObjectList();

        $qTot = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__flexext_evtickets_items'));
        $this->totalTickets = (int) $db->setQuery($qTot)->loadResult();

        $qIn = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__flexext_evtickets_items'))->where('checked_in_at IS NOT NULL');
        $this->checkedInTickets = (int) $db->setQuery($qIn)->loadResult();

        if ($this->isDemoHost) {
            $qSm = $db->getQuery(true)
                ->select('ticket_code, tier_name, checked_in_at')
                ->from($db->quoteName('#__flexext_evtickets_items'))
                ->order('id ASC')
                ->setLimit(3);
            $this->sampleTickets = (array) $db->setQuery($qSm)->loadObjectList();
        }

        $standaloneHtml = $this->loadTemplate($tpl);
        $app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $app->sendHeaders();
        echo $standaloneHtml;
        $app->close();
    }
}
