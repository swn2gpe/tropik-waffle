<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/cuisine", name="app_kitchen_")
 */
class KitchenController extends AbstractController
{
    /**
     * @Route("/", name="dashboard")
     */
    public function index(OrderRepository $orderRepo): Response
    {
        // On récupère les commandes du jour ou celles non terminées
        $orders = $orderRepo->createQueryBuilder('o')
            ->where('o.status IN (:status)')
            ->setParameter('status', ['En attente', 'En préparation'])
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('kitchen/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    /**
     * @Route("/status/{id}/{status}", name="update_status")
     */
    public function updateStatus(int $id, string $status, OrderRepository $orderRepo, EntityManagerInterface $em): Response
    {
        $order = $orderRepo->find($id);
        if ($order && in_array($status, ['En attente', 'En préparation', 'Prête', 'Terminée', 'Annulée'])) {
            $order->setStatus($status);
            $em->flush();
        }

        return $this->redirectToRoute('app_kitchen_dashboard');
    }
}