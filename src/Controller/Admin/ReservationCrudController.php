<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Reservation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class ReservationCrudController extends CirculationRecordCrudController
{
    protected const WORKFLOW_TYPE = 'reservation';

    private const STATUSES = [
        'En attente' => Reservation::STATUS_WAITING,
        'En transfert' => Reservation::STATUS_IN_TRANSFER,
        'Mise de côté' => Reservation::STATUS_HELD,
        'Honorée' => Reservation::STATUS_FULFILLED,
        'Annulée' => Reservation::STATUS_CANCELLED,
        'Expirée' => Reservation::STATUS_EXPIRED,
    ];

    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réservation')
            ->setEntityLabelInPlural('Réservations')
            ->setDefaultSort(['requestedAt' => 'ASC'])
            ->setSearchFields(['work.title', 'member.lastName', 'member.firstName']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('work', 'Œuvre')->autocomplete()->setRequired(true);
        yield AssociationField::new('member', 'Adhérent')->autocomplete()->setRequired(true);
        yield AssociationField::new('pickupSite', 'Site de retrait')->setRequired(true);
        yield DateTimeField::new('requestedAt', 'Demandée le')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
        yield ChoiceField::new('status', 'Statut')
            ->setRequired(true)
            ->setChoices(self::STATUSES)
            ->renderAsBadges([
                Reservation::STATUS_WAITING => 'warning',
                Reservation::STATUS_IN_TRANSFER => 'info',
                Reservation::STATUS_HELD => 'primary',
                Reservation::STATUS_FULFILLED => 'success',
            ]);
        yield DateTimeField::new('heldUntil', 'Mise de côté jusqu’au')->setRequired(false)->setFormTypeOption('input', 'datetime_immutable');
        yield AssociationField::new('assignedCopy', 'Exemplaire attribué');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('pickupSite', 'Site de retrait'))
            ->add(ChoiceFilter::new('status', 'Statut')->setChoices(self::STATUSES));
    }
}
