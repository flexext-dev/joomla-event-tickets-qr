<?php
/**
 * @package     FlexExt.Tickets
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use FlexExt\Component\Eventtickets\Administrator\Extension\EventticketsComponent;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\FlexExt\\Component\\Eventtickets'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\FlexExt\\Component\\Eventtickets'));
        $container->registerServiceProvider(new RouterFactory('\\FlexExt\\Component\\Eventtickets'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new EventticketsComponent($container->get(ComponentDispatcherFactoryInterface::class));
                if ($container->has(Registry::class)) {
                    $component->setRegistry($container->get(Registry::class));
                }
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                if ($container->has(RouterFactoryInterface::class)) {
                    $component->setRouterFactory($container->get(RouterFactoryInterface::class));
                }
                return $component;
            }
        );
    }
};
