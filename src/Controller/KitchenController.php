<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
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
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('kitchen/index.html.twig');
    }

    /**
     * API JSON pour le rafraîchissement AJAX
     *
     * @Route("/api/orders", name="api_orders", methods={"GET"})
     */
    public function apiOrders(OrderRepository $orderRepo): JsonResponse
    {
        $today = new \DateTime('today');

        // Commandes actives payées uniquement
        $active = $orderRepo->createQueryBuilder('o')
            ->where('o.status IN (:status)')
            ->andWhere('o.isPaid = :paid')
            ->setParameter('status', ['En attente', 'En préparation', 'Prête'])
            ->setParameter('paid', true)
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        // Stats du jour
        $allToday = $orderRepo->createQueryBuilder('o')
            ->where('o.createdAt >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getResult();

        $totalToday = count($allToday);
        $completedToday = 0;
        $revenueToday = 0.0;

        foreach ($allToday as $o) {
            if (in_array($o->getStatus(), ['Prête', 'Terminée', 'Payée'])) {
                $completedToday++;
            }
            if ($o->getStatus() !== 'Annulée') {
                $revenueToday += $o->getTotal();
            }
        }

        $orders = [];
        foreach ($active as $order) {
            $items = [];
            foreach ($order->getItems() as $item) {
                $extras = [];
                if ($item->getExtras()) {
                    foreach ($item->getExtras() as $ext) {
                        $extras[] = $ext['name'] ?? '';
                    }
                }
                $items[] = [
                    'quantity' => $item->getQuantity(),
                    'productName' => $item->getProductName(),
                    'extras' => array_filter($extras),
                    'removed' => $item->getRemoved() ?? [],
                ];
            }
            $orders[] = [
                'id' => $order->getId(),
                'status' => $order->getStatus(),
                'mode' => $order->getMode(),
                'isPaid' => $order->getIsPaid(),
                'createdAt' => $order->getCreatedAt()->format('c'),
                'createdAtTime' => $order->getCreatedAt()->format('H:i'),
                'total' => $order->getTotal(),
                'note' => $order->getCustomerNote(),
                'items' => $items,
            ];
        }

        return $this->json([
            'orders' => $orders,
            'stats' => [
                'totalToday' => $totalToday,
                'completedToday' => $completedToday,
                'activeCount' => count($active),
                'revenueToday' => round($revenueToday, 2),
            ],
        ]);
    }

    /**
     * @Route("/status/{id}/{status}", name="update_status")
     */
    public function updateStatus(int $id, string $status, OrderRepository $orderRepo, EntityManagerInterface $em): JsonResponse
    {
        $order = $orderRepo->find($id);
        if ($order && in_array($status, ['En attente', 'En préparation', 'Prête', 'Terminée', 'Annulée'])) {
            $order->setStatus($status);
            $em->flush();
        }

        return $this->json(['success' => true]);
    }
}