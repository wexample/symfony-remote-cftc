<?php

namespace Wexample\SymfonyRemoteCftc\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteCftc\Service\CftcClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_cftc');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('url')->defaultValue(CftcClient::DEFAULT_URL)->info('The archive read: the legacy report, futures alone.')->end()
                ->scalarNode('user_agent')->defaultValue('generic-research-client')->info('Who asks, as the source reads it.')->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 60, retries: 3, retryDelay: 5));

        return $treeBuilder;
    }
}
