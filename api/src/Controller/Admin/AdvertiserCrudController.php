<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Advertiser;
use App\Entity\AdvertiserStatus;
use App\Mailer\ShelterDecisionMailer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Shelters in the admin area: list them, then validate or reject them.
 *
 * @extends AbstractCrudController<Advertiser>
 */
final class AdvertiserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ShelterDecisionMailer $shelterDecisionMailer,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Advertiser::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('refuge')
            ->setEntityLabelInPlural('Refuges')
            ->setPageTitle(Crud::PAGE_EDIT, static fn (Advertiser $advertiser): string => $advertiser->getName())
            ->setSearchFields(['name', 'legalId', 'city', 'user.email'])
            ->setDefaultSort(['id' => 'DESC']); // latest registrations first
    }

    // Shelters register themselves: here we only read and decide
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        // Read only: shown in the list
        yield TextField::new('name', 'Nom')->hideOnForm();
        yield TextField::new('legalId', 'SIRET / RNA')->hideOnForm();
        yield TextField::new('city', 'Ville')->hideOnForm();
        yield TextField::new('phone', 'Téléphone')->hideOnForm();
        yield TextField::new('user.email', 'E-mail')->hideOnForm();

        // The only two editable fields
        yield ChoiceField::new('status', 'Statut')->setChoices([
            'En attente' => AdvertiserStatus::Pending,
            'Validé' => AdvertiserStatus::Validated,
            'Refusé' => AdvertiserStatus::Rejected,
        ]);
        yield TextareaField::new('rejectionReason', 'Motif du refus')
            ->setHelp('Obligatoire en cas de refus, envoyé au refuge par e-mail.')
            ->hideOnIndex();
    }

    // Called when the edit form is saved and valid
    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        // An old reason makes no sense once the shelter is no longer rejected
        if (AdvertiserStatus::Rejected !== $entityInstance->getStatus()) {
            $entityInstance->setRejectionReason(null);
        }

        // Compare with the database before saving: did the status change?
        $unitOfWork = $entityManager->getUnitOfWork();
        $unitOfWork->computeChangeSets();
        $statusChanged = isset($unitOfWork->getEntityChangeSet($entityInstance)['status']);

        parent::updateEntity($entityManager, $entityInstance);

        if ($statusChanged && AdvertiserStatus::Pending !== $entityInstance->getStatus()) {
            $this->shelterDecisionMailer->send($entityInstance);
        }
    }
}
