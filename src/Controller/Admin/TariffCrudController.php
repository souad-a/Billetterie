<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Tariff;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * CRUD des tarifs — route : /admin/tariffs
 */
#[AdminRoute(path: '/tariffs', name: 'tariffs')]
class TariffCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Tariff::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->setLabel('ID')->onlyOnIndex();
        yield TextField::new('name')->setLabel('Nom')->setRequired(true);
        yield IntegerField::new('priceCents')->setLabel('Prix (centimes)')->setRequired(true)
            ->setHelp('Entier en centimes : 25000 = 250,00 MAD');
        yield BooleanField::new('active')->setLabel('Actif');
    }
}
