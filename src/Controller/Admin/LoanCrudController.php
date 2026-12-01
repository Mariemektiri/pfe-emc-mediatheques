<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Loan;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NullFilter;

final class LoanCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Loan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Prêt')
            ->setEntityLabelInPlural('Prêts')
            ->setDefaultSort(['borrowedAt' => 'DESC'])
            ->setSearchFields(['copy.barcode', 'member.firstName', 'member.lastName', 'member.email']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('copy', 'Exemplaire')->autocomplete()->setRequired(true);
        yield AssociationField::new('member', 'Adhérent')->autocomplete()->setRequired(true);
        yield DateTimeField::new('borrowedAt', 'Début du prêt')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
        yield DateTimeField::new('dueAt', 'Retour prévu')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
        yield DateTimeField::new('returnedAt', 'Retour effectif')->setRequired(false)->setFormTypeOption('input', 'datetime_immutable');
        yield IntegerField::new('renewalCount', 'Prolongations')->setRequired(true)->setHtmlAttribute('min', '0');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(NullFilter::new('returnedAt', 'État du prêt')->setChoiceLabels('En cours', 'Retourné'));
    }
}
