<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Entity\Performance;
use App\Entity\Tariff;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Point d'entrée du back-office.
 *
 * Routes générées par EasyAdmin :
 *  - /admin              (dashboard)
 *  - /admin/events       (EventCrudController)
 *  - /admin/performances (PerformanceCrudController)
 *  - /admin/tariffs      (TariffCrudController)
 *
 * TODO (sécurité PFE) : l'accès est protégé grossièrement par le token
 * ADMIN_TOKEN via AdminTokenSubscriber. Avant toute mise en production,
 * brancher symfony/security avec une vraie authentification et des rôles.
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    /**
     * Surchargée sans attribut #[Route] : la route /admin est déjà créée
     * par le loader EasyAdmin grâce à #[AdminDashboard] (sinon doublon).
     */
    public function index(): Response
    {
        return parent::index();
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Billetterie — Administration');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Accueil', 'fa fa-home');
        // setAction('index') : précise l'action CRUD ciblé par le lien du menu
        yield MenuItem::linkTo(Event::class, 'Événements', 'fa fa-masks-theater')->setAction('index');
        yield MenuItem::linkTo(Performance::class, 'Représentations', 'fa fa-calendar-days')->setAction('index');
        yield MenuItem::linkTo(Tariff::class, 'Tarifs', 'fa fa-tags')->setAction('index');
    }
}
