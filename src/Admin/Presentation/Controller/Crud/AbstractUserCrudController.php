<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\Crud;

use App\Identity\Application\Service\CreateUser;
use App\Identity\Application\Service\ManageableRoles;
use App\Identity\Application\Service\SoftDeleteUser;
use App\Identity\Application\Service\UpdateUser;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Enum\UserStatus;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Общий CRUD пользователей для отдельной страницы на каждую роль.
 *
 * @extends AbstractCrudController<User>
 */
abstract class AbstractUserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ManageableRoles $manageableRoles,
        private readonly CreateUser $createUser,
        private readonly UpdateUser $updateUser,
        private readonly SoftDeleteUser $softDeleteUser,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    abstract protected static function roleCode(): RoleCode;

    abstract protected static function entityLabelSingular(): string;

    abstract protected static function entityLabelPlural(): string;

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $this->denyAccessUnlessGranted(PermissionCode::USER_VIEW->value);

        $user = $this->getUser();

        if (!$user instanceof User || !$this->manageableRoles->canManageRole($user, static::roleCode())) {
            throw new AccessDeniedHttpException('Недостаточно прав для управления этой группой ролей.');
        }

        return $crud
            ->setEntityLabelInSingular(static::entityLabelSingular())
            ->setEntityLabelInPlural(static::entityLabelPlural())
            ->setDefaultSort(['id' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'Email')
            ->setFormTypeOption('constraints', [
                new Assert\NotBlank(),
                new Assert\Email(),
                new Assert\Callback($this->validateEmailUniqueness(...)),
            ]);

        yield TextField::new('plainPassword', 'Пароль')
            ->onlyOnForms()
            ->setRequired(Crud::PAGE_NEW === $pageName)
            ->setFormTypeOption('constraints', Crud::PAGE_NEW === $pageName
                ? [
                    new Assert\NotBlank(message: 'Пароль обязателен.'),
                    new Assert\Length(min: 8, minMessage: 'Пароль должен содержать не менее 8 символов.'),
                ]
                : []);

        yield ChoiceField::new('status', 'Статус')
            ->setChoices([UserStatus::ACTIVE, UserStatus::BLOCKED])
            ->setFormTypeOption('choice_label', static fn (UserStatus $status): string => $status->label());

        yield ArrayField::new('roles', 'Роли')->hideOnForm();

        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлён')->hideOnForm();
        yield DateTimeField::new('deletedAt', 'Удалён')->hideOnForm();
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);

        $queryBuilder
            ->innerJoin('entity.roles', 'r')
            ->andWhere('r.code = :roleCode')
            ->andWhere('entity.status != :deletedStatus')
            ->setParameter('roleCode', static::roleCode()->value)
            ->setParameter('deletedStatus', UserStatus::DELETED->value);

        return $queryBuilder;
    }

    public function createEntity(string $entityFqcn): User
    {
        return new User();
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->setPermission(Action::NEW, PermissionCode::USER_CREATE->value)
            ->setPermission(Action::EDIT, PermissionCode::USER_EDIT->value)
            ->setPermission(Action::DELETE, PermissionCode::USER_DELETE->value)
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action): Action => $action->displayIf(
                fn (User $entity): bool => $entity !== $this->getUser()
            ))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, fn (Action $action): Action => $action->displayIf(
                fn (User $entity): bool => $entity !== $this->getUser()
            ));
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        ($this->createUser)($entityInstance, static::roleCode());
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        ($this->updateUser)($entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance === $this->getUser()) {
            throw new AccessDeniedHttpException('Нельзя удалить собственную учётную запись.');
        }

        ($this->softDeleteUser)($entityInstance);
    }

    private function validateEmailUniqueness(mixed $value, ExecutionContextInterface $context): void
    {
        if (!\is_string($value) || '' === $value) {
            return;
        }

        $existing = $this->users->findOneByEmail($value);

        if (null !== $existing && $existing !== $context->getObject()) {
            $context->buildViolation('Пользователь с таким email уже существует.')
                ->atPath('email')
                ->addViolation();
        }
    }
}
