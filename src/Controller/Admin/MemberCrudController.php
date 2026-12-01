<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Member;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class MemberCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Member::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Adhérent')
            ->setEntityLabelInPlural('Adhérents')
            ->setDefaultSort(['lastName' => 'ASC', 'firstName' => 'ASC'])
            ->setSearchFields(['firstName', 'lastName', 'email']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('firstName', 'Prénom')->setRequired(true);
        yield TextField::new('lastName', 'Nom')->setRequired(true);
        yield EmailField::new('email', 'E-mail')->setRequired(true);
        yield AssociationField::new('subscriptionPlan', 'Formule d’abonnement')->setRequired(true);
        yield AssociationField::new('homeSite', 'Site de rattachement')->setRequired(true);
        yield DateField::new('joinedAt', 'Date d’adhésion')->setRequired(true)->setFormTypeOption('input', 'datetime_immutable');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('subscriptionPlan', 'Formule d’abonnement'))
            ->add(EntityFilter::new('homeSite', 'Site de rattachement'));
    }
}
