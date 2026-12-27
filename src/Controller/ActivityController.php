<?php

namespace App\Controller;

use App\Entity\SiteActivity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ActivityController extends AbstractController
{
    #[Route('/activite', name: 'app_activite', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER')) {
            throw $this->createAccessDeniedException();
        }

        $query = mb_substr(trim($request->query->getString('q')), 0, 100);
        $pageSize = 30;
        $page = max(1, $request->query->getInt('page', 1));
        $repository = $entityManager->getRepository(SiteActivity::class);

        $countQuery = $repository->createQueryBuilder('activity')->select('COUNT(activity.id)');
        $listQuery = $repository->createQueryBuilder('activity')->orderBy('activity.createdAt', 'DESC');
        if ($query !== '') {
            $countQuery->andWhere('activity.description LIKE :query')->setParameter('query', '%'.$query.'%');
            $listQuery->andWhere('activity.description LIKE :query')->setParameter('query', '%'.$query.'%');
        }

        $total = (int) $countQuery->getQuery()->getSingleScalarResult();
        $pageCount = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pageCount);
        $activities = $listQuery->setFirstResult(($page - 1) * $pageSize)->setMaxResults($pageSize)->getQuery()->getResult();

        return $this->render('activity/index.html.twig', [
            'activities' => $activities,
            'query' => $query,
            'page' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
        ]);
    }
}
