<?php

declare(strict_types=1);

namespace Sylament\Tables;

use Sylament\Support\SylamentBundle;
use Sylament\Tables\Commands\MakeColumnCommand;
use Sylament\Tables\Translation\PluralSamples;
use Sylament\Tables\Twig\Extension\TableExtension;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;

class SylamentTablesBundle extends SylamentBundle
{
    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $services = $configurator->services();

        $services
            ->load(__NAMESPACE__ . '\\Columns\\', __DIR__ . '/Columns/{*,Summarizers/*}.php')
            ->autowire()
            ->autoconfigure();

        $services
            ->load(__NAMESPACE__ . '\\Filters\\', __DIR__ . '/Filters/*.php')
            ->exclude([__DIR__ . '/Filters/FilterIndicator.php'])
            ->autowire()
            ->autoconfigure();

        $services
            ->load(__NAMESPACE__ . '\\Grouping\\', __DIR__ . '/Grouping/*.php')
            ->autowire()
            ->autoconfigure();

        // `ColorManager` resolves a policy from the service container by class-string, and a
        // private service is not reachable through `Container::get()`, so both globs stay public.
        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*.php')
            ->autowire()
            ->public();

        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*/*.php')
            ->autowire()
            ->public();

        $services
            ->set(Table::class)
            ->autowire()
            ->autoconfigure();

        $services->set(PluralSamples::class);

        $services
            ->set('sylament_tables.table_extension', TableExtension::class)
            ->autowire()
            ->tag('twig.extension');

        $this->loadMakers($services, $container);
    }

    /**
     * The maker extends MakerBundle's `AbstractMaker`, so it is a service only in a kernel that runs MakerBundle, which
     * a dev-only package leaves out of `prod`.
     */
    private function loadMakers(ServicesConfigurator $services, ContainerBuilder $container): void
    {
        if (! $this->hasKernelBundle($container, MakerBundle::class)) {
            return;
        }

        $services
            ->set('sylament_tables.make_column_command', MakeColumnCommand::class)
                ->args(['$templatesDirectory' => param('twig.default_path')])
                ->tag('maker.command');
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }
}
