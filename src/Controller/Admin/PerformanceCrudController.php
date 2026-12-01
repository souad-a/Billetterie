<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Performance;
use App\Enum\PerformanceStatus;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/**
 * CRUD des représentations — route : /admin/performances
 */
#[AdminRoute(path: '/performances', name: 'performances')]
class PerformanceCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Performance::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->setLabel('ID')->onlyOnIndex();
        yield AssociationField::new('event')->setLabel('Spectacle')->setRequired(true);
        yield DateTimeField::new('startsAt')->setLabel('Début')->setRequired(true);
        yield ChoiceField::new('status')->setLabel('Statut')->setRequired(true)->setChoices([
            'Programmée' => PerformanceStatus::Scheduled,
            'Annulée' => PerformanceStatus::Cancelled,
        ]);
    }
}
