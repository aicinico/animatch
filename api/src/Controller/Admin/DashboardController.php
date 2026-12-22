<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Entry point of the admin area, open to ROLE_ADMIN only (see security.yaml).
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    // No home page for now: go straight to the shelters
    public function index(): Response
    {
        return $this->redirectToRoute('admin_advertiser_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Animatch');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkTo(AdvertiserCrudController::class, 'Refuges', 'fa fa-house');
    }

    // HTTP Basic has no logout: empty the menu, its "Sign out" link would crash
    public function configureUserMenu(UserInterface $user): UserMenu
    {
        return parent::configureUserMenu($user)->setMenuItems([]);
    }
}
