<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\User;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Enum\UserStatus;
use App\Identity\Domain\Repository\RoleRepositoryInterface;
use App\Identity\Domain\Service\RoleHierarchy;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractCrudController<User>
 */
abstract class AbstractRoleUserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly RoleHierarchy $roleHierarchy,
    ) {
    }

    abstract public static function role(): RoleCode;

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $role = static::role();

        return $crud
            ->setEntityLabelInSingular($role->label())
            ->setEntityLabelInPlural($role->pluralLabel())
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['email'])
            ->setEntityPermission(PermissionCode::ADMIN_USERS_VIEW->value);
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions
            ->setPermission(Action::INDEX, PermissionCode::ADMIN_USERS_VIEW->value)
            ->setPermission(Action::DETAIL, PermissionCode::ADMIN_USERS_VIEW->value)
            ->setPermission(Action::NEW, PermissionCode::ADMIN_USERS_CREATE->value)
            ->setPermission(Action::EDIT, PermissionCode::ADMIN_USERS_EDIT->value)
            ->setPermission(Action::DELETE, PermissionCode::ADMIN_USERS_DELETE->value)
            ->disable(Action::BATCH_DELETE);

        $currentUserId = $this->currentUser()?->getId();

        $hideSelfDelete = static fn (Action $action): Action => $action->displayIf(
            static fn (?User $user): bool => null === $user || $user->getId() !== $currentUserId
        );

        $actions->update(Crud::PAGE_INDEX, Action::DELETE, $hideSelfDelete);
        $actions->update(Crud::PAGE_DETAIL, Action::DELETE, $hideSelfDelete);

        $actor = $this->currentUser();

        if (null === $actor || !$this->roleHierarchy->canManageRole($actor, static::role())) {
            $actions->disable(Action::NEW);
        }

        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield EmailField::new('email', 'Email');

        $passwordConstraints = [
            new Assert\Length(min: 8, minMessage: 'Пароль должен содержать не менее 8 символов.'),
        ];

        if (Crud::PAGE_NEW === $pageName) {
            array_unshift($passwordConstraints, new Assert\NotBlank(message: 'Пароль обязателен.'));
        }

        $passwordField = TextField::new('plainPassword', 'Пароль')
            ->onlyOnForms()
            ->setFormType(PasswordType::class)
            ->setFormTypeOption('constraints', $passwordConstraints)
            ->setFormTypeOption('empty_data', null)
            ->setRequired(Crud::PAGE_NEW === $pageName);

        if (Crud::PAGE_NEW !== $pageName) {
            $passwordField->setHelp('Оставьте поле пустым, чтобы не менять пароль.');
        }

        yield $passwordField;

        yield ChoiceField::new('status', 'Статус')
            ->renderAsBadges([
                UserStatus::ACTIVE->value => 'success',
                UserStatus::BLOCKED->value => 'warning',
                UserStatus::DELETED->value => 'danger',
            ]);

        yield ChoiceField::new('roles', 'Роли')
            ->setChoices(RoleCode::choices())
            ->renderAsBadges()
            ->hideOnForm();

        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
    }

    public function createEntity(string $entityFqcn): ?object
    {
        return new User();
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);

        return $queryBuilder
            ->distinct()
            ->innerJoin('entity.roles', 'r')
            ->andWhere('r.code = :groupRole')
            ->andWhere('entity.status != :deletedStatus')
            ->setParameter('groupRole', static::role()->value)
            ->setParameter('deletedStatus', UserStatus::DELETED->value);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $plainPassword = $entityInstance->getPlainPassword();

        if (null === $plainPassword || mb_strlen($plainPassword) < 8) {
            throw new \InvalidArgumentException('Пароль обязателен и должен содержать не менее 8 символов.');
        }

        $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
        $entityInstance->erasePlainPassword();
        $entityInstance->addRole($this->groupRole());

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $plainPassword = $entityInstance->getPlainPassword();

        if (null !== $plainPassword) {
            if (mb_strlen($plainPassword) < 8) {
                throw new \InvalidArgumentException('Пароль должен содержать не менее 8 символов.');
            }

            $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
            $entityInstance->erasePlainPassword();
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $currentUser = $this->currentUser();

        if (null === $currentUser) {
            throw new AccessDeniedException('Требуется авторизация.');
        }

        if ($currentUser->getId() === $entityInstance->getId()) {
            throw new AccessDeniedException('Нельзя удалить собственную учётную запись.');
        }

        $entityInstance->markDeleted();
        $entityManager->flush();
    }

    public function index(AdminContext $context): KeyValueStore|Response
    {
        $this->assertCanManageGroup();

        return parent::index($context);
    }

    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $this->assertCanManageGroup();
        $this->assertEntityInGroup($context);

        return parent::detail($context);
    }

    public function new(AdminContext $context): KeyValueStore|Response
    {
        $this->assertCanManageGroup();

        return parent::new($context);
    }

    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $this->assertCanManageGroup();
        $this->assertEntityInGroup($context);

        return parent::edit($context);
    }

    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $this->assertCanManageGroup();
        $this->assertEntityInGroup($context);

        return parent::delete($context);
    }

    private function assertCanManageGroup(): void
    {
        $actor = $this->currentUser();

        if (null === $actor || !$this->roleHierarchy->canManageRole($actor, static::role())) {
            throw new AccessDeniedException('Недостаточно прав для управления этой группой пользователей.');
        }
    }

    /**
     * @param AdminContext<User> $context
     */
    private function assertEntityInGroup(AdminContext $context): void
    {
        $entity = $context->getEntity()->getInstance();

        if (!$entity instanceof User) {
            return;
        }

        foreach ($entity->getRoleEntities() as $role) {
            if ($role->getCode() === static::role()->value) {
                return;
            }
        }

        throw new NotFoundHttpException('Пользователь не найден в этой группе.');
    }

    private function groupRole(): Role
    {
        $role = $this->roles->findOneByCode(static::role()->value);

        if (null === $role) {
            throw new \RuntimeException(\sprintf('Роль "%s" не найдена. Выполните миграции.', static::role()->value));
        }

        return $role;
    }

    private function currentUser(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }
}
