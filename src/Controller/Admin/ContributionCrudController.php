<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Contribution;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

final class ContributionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Contribution::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Contribution')
            ->setEntityLabelInPlural('Contributions')
            ->setSearchFields(['work.title', 'contributor.name']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('work', 'Œuvre')->autocomplete()->setRequired(true);
        yield AssociationField::new('contributor', 'Contributeur')->autocomplete()->setRequired(true);
        yield ChoiceField::new('role', 'Rôle')->setRequired(true)->setChoices([
            'Auteur' => Contribution::ROLE_AUTHOR,
            'Traducteur' => Contribution::ROLE_TRANSLATOR,
            'Illustrateur' => Contribution::ROLE_ILLUSTRATOR,
        ]);
    }
}
