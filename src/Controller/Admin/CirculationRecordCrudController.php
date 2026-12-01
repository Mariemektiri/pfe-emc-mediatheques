<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Loan;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Transfer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

abstract class CirculationRecordCrudController extends AbstractCrudController
{
    protected const WORKFLOW_TYPE = '';

    public function configureActions(Actions $actions): Actions
    {
        $global = Action::new('openCirculation', 'Ouvrir la circulation', 'fa fa-right-left')
            ->createAsGlobalAction()->linkToRoute('admin_circulation');
        $record = Action::new('manageCirculation', 'Traiter', 'fa fa-right-left')
            ->linkToRoute('admin_circulation', static fn (object $entity): array => [
                'type' => static::WORKFLOW_TYPE,
                'record' => $entity->getId(),
            ])
            ->displayIf(static fn (object $entity): bool => match (true) {
                $entity instanceof Loan => $entity->getReturnedAt() === null,
                $entity instanceof Reservation => in_array($entity->getStatus(), [Reservation::STATUS_WAITING, Reservation::STATUS_IN_TRANSFER, Reservation::STATUS_HELD], true),
                $entity instanceof Transfer => $entity->getReceivedAt() === null,
                $entity instanceof Penalty => $entity->getSettledAt() === null,
                default => false,
            });

        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, $global)->add(Crud::PAGE_INDEX, $record)->add(Crud::PAGE_DETAIL, $record);
    }
}
