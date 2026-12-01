<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\SubscriptionPlan;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class SubscriptionPlanCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return SubscriptionPlan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Formule d’abonnement')
            ->setEntityLabelInPlural('Formules d’abonnement')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom')->setRequired(true);
        yield IntegerField::new('maxLoans', 'Prêts simultanés maximum')->setRequired(true)->setHtmlAttribute('min', '1');
        yield IntegerField::new('loanDays', 'Durée du prêt (jours)')->setRequired(true)->setHtmlAttribute('min', '1');
    }
}
