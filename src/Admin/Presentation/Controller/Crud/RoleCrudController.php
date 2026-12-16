<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\Crud;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Enum\PermissionCode;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<Role>
 */
final class RoleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Role::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $this->denyAccessUnlessGranted(PermissionCode::ROLE_VIEW->value);

        return $crud
            ->setEntityLabelInSingular('Роль')
            ->setEntityLabelInPlural('Роли')
            ->setDefaultSort(['id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Код')->setDisabled(true);
        yield TextField::new('name', 'Название');
        yield TextField::new('description', 'Описание')->hideOnIndex();

        yield ChoiceField::new('permissions', 'Права')
            ->setChoices(PermissionCode::choices())
            ->allowMultipleChoices()
            ->renderExpanded()
            ->setHelp('Отметьте права, доступные этой роли.');

        yield BooleanField::new('isSystem', 'Системная')->setDisabled(true);
        yield DateTimeField::new('createdAt', 'Создана')->hideOnForm();
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::BATCH_DELETE)
            ->setPermission(Action::EDIT, PermissionCode::ROLE_MANAGE->value)
            ->setPermission(Action::DELETE, PermissionCode::ROLE_MANAGE->value)
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $action): Action => $action->displayIf(
                static fn (Role $role): bool => !$role->isSystem()
            ));
    }
}
