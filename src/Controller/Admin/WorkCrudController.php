<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Work;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

final class WorkCrudController extends AbstractCrudController
{
    private const TYPES = [
        'Livre' => Work::TYPE_BOOK,
        'Bande dessinée' => Work::TYPE_COMIC,
        'DVD' => Work::TYPE_DVD,
    ];

    public static function getEntityFqcn(): string
    {
        return Work::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Œuvre')
            ->setEntityLabelInPlural('Œuvres')
            ->setDefaultSort(['title' => 'ASC'])
            ->setSearchFields(['title']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre')->setRequired(true);
        yield ChoiceField::new('type', 'Type')->setChoices(self::TYPES)->setRequired(true);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('type', 'Type')->setChoices(self::TYPES));
    }
}
