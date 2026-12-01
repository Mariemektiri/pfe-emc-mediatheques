<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Copy;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class CopyCrudController extends AbstractCrudController
{
    private const STATUSES = [
        'Disponible' => Copy::STATUS_AVAILABLE,
        'En prêt' => Copy::STATUS_ON_LOAN,
        'En transfert' => Copy::STATUS_IN_TRANSFER,
        'Perdu' => Copy::STATUS_LOST,
        'Abîmé' => Copy::STATUS_DAMAGED,
    ];

    public static function getEntityFqcn(): string
    {
        return Copy::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Exemplaire')
            ->setEntityLabelInPlural('Exemplaires')
            ->setDefaultSort(['barcode' => 'ASC'])
            ->setSearchFields(['barcode', 'edition.work.title', 'edition.isbn']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('barcode', 'Code-barres')->setRequired(true);
        yield AssociationField::new('edition', 'Édition')->autocomplete()->setRequired(true);
        yield AssociationField::new('site', 'Site')->setRequired(true);
        yield ChoiceField::new('status', 'État')
            ->setChoices(self::STATUSES)
            ->setRequired(true)
            ->renderAsBadges([
                Copy::STATUS_AVAILABLE => 'success',
                Copy::STATUS_ON_LOAN => 'primary',
                Copy::STATUS_IN_TRANSFER => 'info',
                Copy::STATUS_LOST => 'danger',
                Copy::STATUS_DAMAGED => 'warning',
            ]);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('site', 'Site'))
            ->add(ChoiceFilter::new('status', 'État')->setChoices(self::STATUSES));
    }
}
