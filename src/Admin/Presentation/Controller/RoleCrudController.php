<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Enum\PermissionCode;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Role>
 */
#[AdminRoute(path: '/roles', name: 'roles')]
#[IsGranted('admin.roles.manage')]
final class RoleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Role::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Роль')
            ->setEntityLabelInPlural('Роли и права')
            ->setDefaultSort(['id' => 'ASC'])
            ->setSearchFields(['code', 'name']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('code', 'Код')->setDisabled(true);
        yield TextField::new('name', 'Название')->setDisabled(true);
        yield TextareaField::new('description', 'Описание')
            ->setDisabled(true)
            ->hideOnIndex();
        yield BooleanField::new('isSystem', 'Системная')->hideOnForm();
        yield ChoiceField::new('permissions', 'Права')
            ->setChoices(PermissionCode::choices())
            ->allowMultipleChoices()
            ->renderExpanded()
            ->renderAsBadges();
        yield DateTimeField::new('createdAt', 'Создана')->hideOnForm();
    }
}
