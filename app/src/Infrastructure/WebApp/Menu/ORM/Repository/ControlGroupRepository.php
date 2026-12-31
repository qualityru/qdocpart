<?php

//Репозиторий для ControlGroup. Чтобы был задействовать он вместо стандартного - прописывается в XML-маппинге

namespace App\Infrastructure\WebApp\Menu\ORM\Repository;

//Наши сущности
use App\Domain\WebApp\Menu\Entity\ControlGroup;
use App\Domain\WebApp\Menu\Entity\ControlItem;
//Интерфейс для получения сущности ControlGroup
use App\Domain\WebApp\Menu\Repository\ControlGroupRepositoryInterface;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// Для доступа к переменным конфига
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;

class ControlGroupRepository extends ServiceEntityRepository implements ControlGroupRepositoryInterface
{
    public function __construct(ManagerRegistry $registry, private ContainerBagInterface $params)
    {
        parent::__construct($registry, ControlGroup::class);
    }


    //Получить массив с объектами ControlGroup с заполненным массивом $items, содержащим объекты ControlItem
    public function findAll() : array
    {
        $resultList = $this->createQueryBuilder('g')
            ->orderBy('g.order', 'ASC')
            ->getQuery()
            ->getResult();

        if ($resultList === []) {
            return [];
        }

        $groupIds = [];
        foreach ($resultList as $group) {
            $groupIds[] = $group->getId();
        }

        $controlItems = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('i')
            ->from(ControlItem::class, 'i')
            ->where('i.controlGroup IN (:groupIds)')
            ->setParameter('groupIds', $groupIds)
            ->orderBy('i.controlGroup', 'ASC')
            ->addOrderBy('i.order', 'ASC')
            ->getQuery()
            ->getResult();

        $adminDir = (string) $this->params->get('docpart_admin_dir');
        $itemsByGroup = [];
        foreach ($controlItems as $controlItem) {
            $controlItem->setResolvedUrl(str_replace('<backend>', $adminDir, $controlItem->getUrl()));
            $itemsByGroup[$controlItem->getControlGroup()][] = $controlItem;
        }

        foreach ($resultList as $controlGroup) {
            $controlGroup->setItems($itemsByGroup[$controlGroup->getId()] ?? []);
        }

        return $resultList;
    }

}

?>