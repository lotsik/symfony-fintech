<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Kernel;
use DomainException;
use PHPat\Selector\Selector;
use PHPat\Selector\SelectorInterface;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Symfony\Component\Validator\Constraint;

final class ArchitectureRules
{
    #[TestRule]
    public function classesLiveOnlyInKnownFolders(): Rule
    {
        $approvedNamespaces = Selector::inNamespace(
            '/^App\\\\(Controller|DTO|Entity|Enum|Event|EventHandler|(Exception|Gateway|Repository)\\\\(Domain|Infrastructure)|Security|Serializer|Service|Validator)(\\\\.+)?$/',
            true,
        );

        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->excluding($approvedNamespaces, Selector::classname(Kernel::class))
            ->shouldNot()
            ->exist()
            ->because(
                'Put the class into a known folder (subfolders are allowed): Controller, DTO, Entity, Enum, Event, EventHandler, Security, Serializer, Service, Validator, or Domain/Infrastructure inside Exception, Gateway, Repository.',
                'A repository from make:entity goes in two parts: its interface to Repository\Domain, the Doctrine class to Repository\Infrastructure.',
            );
    }

    #[TestRule]
    public function domainDependsOnlyOnDomain(): Rule
    {
        $allowedDependencies = [
            $this->builtIn(),
            $this->domain(),
            $this->app('DTO'),
            Selector::inNamespace('Psr'),
            Selector::inNamespace('Doctrine\\ORM\\Mapping'),
            Selector::inNamespace('Doctrine\\Common\\Collections'),
            Selector::inNamespace('Doctrine\\DBAL\\Types'),
        ];

        return PHPat::rule()
            ->classes($this->domain())
            ->canOnly()
            ->dependOn()
            ->classes(...$allowedDependencies);
    }

    #[TestRule]
    public function entityDoesNotDependOnDTO(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('Entity'))
            ->shouldNot()
            ->dependOn()
            ->classes($this->app('DTO'));
    }

    #[TestRule]
    public function applicationDoesNotDependOnInfrastructure(): Rule
    {
        return PHPat::rule()
            ->classes($this->application())
            ->shouldNot()
            ->dependOn()
            ->classes($this->infrastructure());
    }

    #[TestRule]
    public function applicationUsesDomainOnlyThroughServices(): Rule
    {
        $domainImplementations = Selector::AnyOf($this->app('Entity'), $this->port());

        return PHPat::rule()
            ->classes($this->application())
            ->shouldNot()
            ->dependOn()
            ->classes($domainImplementations);
    }

    #[TestRule]
    public function applicationDoesNotMakeBusinessDecisions(): Rule
    {
        return PHPat::rule()
            ->classes($this->application())
            ->shouldNot()
            ->construct()
            ->classes($this->app('Exception\\Domain'), $this->app('Event'));
    }

    #[TestRule]
    public function applicationDoesNotUseDoctrine(): Rule
    {
        return PHPat::rule()
            ->classes($this->application())
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('Doctrine'));
    }

    #[TestRule]
    public function portIsInterface(): Rule
    {
        return PHPat::rule()
            ->classes($this->port())
            ->should()
            ->beInterface();
    }

    #[TestRule]
    public function repositoryImplementsPort(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('Repository\\Infrastructure'))
            ->excluding(Selector::isInterface())
            ->should()
            ->implement()
            ->classes($this->app('Repository\\Domain'));
    }

    #[TestRule]
    public function infrastructureDoesNotDependOnApplication(): Rule
    {
        return PHPat::rule()
            ->classes($this->infrastructure())
            ->shouldNot()
            ->dependOn()
            ->classes($this->application());
    }

    #[TestRule]
    public function adapterDoesNotDependOnServices(): Rule
    {
        return PHPat::rule()
            ->classes($this->adapter())
            ->shouldNot()
            ->dependOn()
            ->classes($this->app('Service'));
    }

    #[TestRule]
    public function kernelOnlyBootsFramework(): Rule
    {
        $kernelDependencies = [$this->builtIn(), Selector::inNamespace('Symfony')];

        return PHPat::rule()
            ->classes(Selector::classname(Kernel::class))
            ->canOnly()
            ->dependOn()
            ->classes(...$kernelDependencies);
    }

    #[TestRule]
    public function nothingDependsOnKernel(): Rule
    {
        $kernel = Selector::classname(Kernel::class);

        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->excluding($kernel)
            ->shouldNot()
            ->dependOn()
            ->classes($kernel);
    }

    #[TestRule]
    public function srcDoesNotDependOnTests(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\\Tests'));
    }

    #[TestRule]
    public function dtoIsFinal(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('DTO'))
            ->should()
            ->beFinal();
    }

    #[TestRule]
    public function dtoIsReadonly(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('DTO'))
            ->should()
            ->beReadonly();
    }

    #[TestRule]
    public function dtoCarriesOnlyDataAndConstraints(): Rule
    {
        $applicationConstraint = Selector::AllOf(
            $this->app('Validator'),
            Selector::extends(Constraint::class),
        );
        $allowedDependencies = [
            $this->builtIn(),
            Selector::inNamespace('Symfony\\Component\\Validator\\Constraints'),
            $applicationConstraint,
            $this->app('DTO'),
            $this->app('Enum'),
        ];

        return PHPat::rule()
            ->classes($this->app('DTO'))
            ->canOnly()
            ->dependOn()
            ->classes(...$allowedDependencies);
    }

    #[TestRule]
    public function enumDependsOnNothing(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('Enum'))
            ->canOnly()
            ->dependOn()
            ->classes($this->builtIn(), $this->app('Enum'));
    }

    #[TestRule]
    public function exceptionDependsOnNothing(): Rule
    {
        $exceptions = $this->app('Exception');

        return PHPat::rule()
            ->classes($exceptions)
            ->canOnly()
            ->dependOn()
            ->classes($this->builtIn(), $exceptions);
    }

    #[TestRule]
    public function domainExceptionIsBusinessRefusal(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('Exception\\Domain'))
            ->should()
            ->extend()
            ->classes(Selector::classname(DomainException::class));
    }

    #[TestRule]
    public function infrastructureExceptionIsNotBusinessRefusal(): Rule
    {
        return PHPat::rule()
            ->classes($this->app('Exception\\Infrastructure'))
            ->shouldNot()
            ->extend()
            ->classes(Selector::classname(DomainException::class));
    }

    private function domain(): SelectorInterface
    {
        return Selector::AnyOf(
            $this->app('Service'),
            $this->app('Entity'),
            $this->app('Enum'),
            $this->app('Event'),
            $this->app('Exception\\Domain'),
            $this->port(),
        );
    }

    private function application(): SelectorInterface
    {
        $applicationFolders = ['Controller', 'EventHandler', 'Security', 'Serializer', 'Validator'];

        return Selector::AnyOf(...array_map($this->app(...), $applicationFolders));
    }

    private function infrastructure(): SelectorInterface
    {
        return Selector::AnyOf($this->adapter(), $this->app('Exception\\Infrastructure'));
    }

    private function port(): SelectorInterface
    {
        return Selector::AnyOf(
            $this->app('Repository\\Domain'),
            $this->app('Gateway\\Domain'),
        );
    }

    private function adapter(): SelectorInterface
    {
        return Selector::AnyOf(
            $this->app('Repository\\Infrastructure'),
            $this->app('Gateway\\Infrastructure'),
        );
    }

    private function app(string $folder): SelectorInterface
    {
        return Selector::inNamespace('App\\'.$folder);
    }

    private function builtIn(): SelectorInterface
    {
        return Selector::classname('/^[^\\\\]+$/', true);
    }
}
