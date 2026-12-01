<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Edition;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class EditionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Edition::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Édition')
            ->setEntityLabelInPlural('Éditions')
            ->setDefaultSort(['work.title' => 'ASC', 'publicationYear' => 'DESC'])
            ->setSearchFields(['work.title', 'publisher', 'isbn']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('work', 'Œuvre')->autocomplete()->setRequired(true);
        yield TextField::new('publisher', 'Maison d’édition')->setRequired(true);
        yield IntegerField::new('publicationYear', 'Année de publication')->setRequired(true)->setHtmlAttribute('min', '1');
        yield TextField::new('language', 'Langue')->setRequired(true);
        yield TextField::new('isbn', 'ISBN')->setRequired(false)->setHelp('Laissez ce champ vide si l’édition n’a pas d’ISBN.');
    }
}
