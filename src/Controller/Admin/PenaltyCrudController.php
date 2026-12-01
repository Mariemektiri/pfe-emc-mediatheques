<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Penalty;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class PenaltyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Penalty::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Pénalité')
            ->setEntityLabelInPlural('Pénalités')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['reason', 'loan.member.firstName', 'loan.member.lastName', 'loan.copy.barcode']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('loan', 'Prêt')->autocomplete()->setRequired(true);
        yield MoneyField::new('amountCents', 'Montant')->setCurrency('MAD')->setStoredAsCents(true)->setRequired(true);
        yield TextField::new('reason', 'Motif')->setRequired(true);
        yield DateTimeField::new('createdAt', 'Appliquée le')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
        yield DateTimeField::new('settledAt', 'Réglée le')->setRequired(false)->setFormTypeOption('input', 'datetime_immutable');
    }
}
