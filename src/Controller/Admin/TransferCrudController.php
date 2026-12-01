<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Transfer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class TransferCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Transfer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Transfert')
            ->setEntityLabelInPlural('Transferts')
            ->setDefaultSort(['requestedAt' => 'DESC'])
            ->setSearchFields(['copy.barcode', 'sourceSite.name', 'destinationSite.name']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('copy', 'Exemplaire')->autocomplete()->setRequired(true);
        yield AssociationField::new('sourceSite', 'Site de départ')->setRequired(true);
        yield AssociationField::new('destinationSite', 'Site de destination')->setRequired(true);
        yield DateTimeField::new('requestedAt', 'Demandé le')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
        yield DateTimeField::new('receivedAt', 'Reçu le')->setRequired(false)->setFormTypeOption('input', 'datetime_immutable');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('sourceSite', 'Site de départ'))
            ->add(EntityFilter::new('destinationSite', 'Site de destination'));
    }
}
