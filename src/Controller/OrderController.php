<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class OrderController extends AbstractController
{
    /**
     * Valide le code promo
     *
     * @Route("/api/promo/validate", name="api_promo_validate", methods={"POST"})
     */
    public function validatePromo(Request $request, \App\Repository\PromoCodeRepository $promoRepo): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $code = strtoupper(trim($data['code'] ?? ''));

        $promo = $promoRepo->findOneBy(['code' => $code, 'isActive' => true]);
        if (!$promo) {
            return $this->json(['error' => 'Code promo invalide ou expiré'], 400);
        }

        return $this->json([
            'discount' => (float) $promo->getDiscount(),
            'type' => $promo->getDiscountType()
        ]);
    }

    /**
     * Valide une commande depuis le panier (POST JSON depuis JS)
     *
     * @Route("/commande/valider", name="app_order_validate", methods={"POST"})
     */
    public function validate(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (empty($data['items']) || !is_array($data['items'])) {
            return $this->json(['error' => 'Panier vide ou invalide'], 400);
        }

        $order = new Order();
        $user = $this->getUser();
        $order->setUser($user);
        $order->setStatus('En attente');
        $order->setMode(in_array($data['mode'] ?? '', ['sur-place', 'emporter']) ? $data['mode'] : 'emporter');
        $order->setPromoCode($data['promoCode'] ?? null);
        $order->setDeliveryAddress(isset($data['deliveryAddress']) ? trim(strip_tags($data['deliveryAddress'])) ?: null : null);
        $order->setCustomerNote(isset($data['customerNote']) ? trim(strip_tags($data['customerNote'])) ?: null : null);

        $subtotal = 0.0;
        foreach ($data['items'] as $raw) {
            $name  = trim(strip_tags($raw['name'] ?? ''));
            $image = $this->sanitizeUrl($raw['image'] ?? '');
            $price = $this->parsePrice($raw['price'] ?? '0');
            $qty   = max(1, (int)($raw['qty'] ?? 1));

            if ($name === '' || $price <= 0) {
                continue;
            }

            $extras  = $this->sanitizeExtras($raw['extras'] ?? []);
            $removed = $this->sanitizeStringArray($raw['removed'] ?? []);

            $item = new OrderItem();
            $item->setProductName($name);
            $item->setProductImage($image ?: null);
            $item->setUnitPrice($price);
            $item->setQuantity($qty);
            $item->setExtras($extras ?: null);
            $item->setRemoved($removed ?: null);

            $order->addItem($item);
            $em->persist($item);

            $extrasPrice = array_sum(array_column($extras, 'price'));
            $subtotal += ($price + $extrasPrice) * $qty;
        }

        if ($order->getItems()->isEmpty()) {
            return $this->json(['error' => 'Aucun article valide dans le panier'], 400);
        }

        $discount = max(0.0, (float)($data['discount'] ?? 0));

        // Gestion de la fidélité
        $pointsUsed = max(0, (int)($data['pointsUsed'] ?? 0));
        if ($user && $pointsUsed > 0 && $user->getFidelityPoints() >= $pointsUsed) {
            $user->setFidelityPoints($user->getFidelityPoints() - $pointsUsed);
            // 100 points = 1€ de réduction
            $discount += $pointsUsed / 100;
            $em->persist($user);
        }

        $order->setDiscount($discount);
        $order->setDeliveryFee(max(0.0, (float)($data['deliveryFee'] ?? 0.99)));

        $total = max(0.0, $subtotal - $order->getDiscount()) + $order->getDeliveryFee();
        $order->setTotal(round($total, 2));

        // Ajout de nouveaux points : 1€ = 10 points
        if ($user) {
            $newPoints = (int)floor($total * 10);
            $user->setFidelityPoints($user->getFidelityPoints() + $newPoints);
            $em->persist($user);
        }

        $em->persist($order);
        $em->flush();

        return $this->json([
            'success'  => true,
            'orderId'  => $order->getId(),
            'total'    => $order->getTotal(),
            // On redirige vers la gestion du paiement (mock) plutôt que directement la confirmation
            'redirect' => $this->generateUrl('app_stripe_checkout', ['id' => $order->getId()]),
        ]);
    }

    /**
     * Page de confirmation de commande
     *
     * @Route("/commande/{id}/confirmation", name="app_order_confirmation", requirements={"id"="\d+"})
     */
    public function confirmation(int $id, OrderRepository $orderRepo): Response
    {
        $order = $orderRepo->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        if ($order->getUser() && $this->getUser() && $order->getUser()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('commande/confirmation.html.twig', [
            'titre' => 'Commande confirmée – Tropik Waffle',
            'order' => $order,
        ]);
    }

    /**
     * Suivi en direct
     *
     * @Route("/commande/{id}/suivi", name="app_order_tracking", requirements={"id"="\d+"})
     */
    public function tracking(int $id, OrderRepository $orderRepo): Response
    {
        $order = $orderRepo->find($id);
        if (!$order) throw $this->createNotFoundException('Commande introuvable.');

        if ($order->getUser() && $this->getUser() && $order->getUser()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('commande/tracking.html.twig', [
            'order' => $order,
        ]);
    }

    /**
     * Historique des commandes (utilisateur connecté)
     *
     * @Route("/commandes", name="app_order_history")
     */
    public function history(OrderRepository $orderRepo): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $orders = $orderRepo->findBy(
            ['user' => $this->getUser()],
            ['id' => 'DESC']
        );

        return $this->render('commande/historique.html.twig', [
            'titre'  => 'Mes commandes – Tropik Waffle',
            'orders' => $orders,
        ]);
    }

    /**
     * Retourne le statut des commandes actives de l'utilisateur (polling)
     *
     * @Route("/api/commandes/status", name="api_orders_status", methods={"GET"})
     */
    public function ordersStatus(OrderRepository $orderRepo): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $orders = $orderRepo->createQueryBuilder('o')
            ->select('o.id', 'o.status')
            ->where('o.user = :user')
            ->andWhere('o.status NOT IN (:done)')
            ->setParameter('user', $this->getUser())
            ->setParameter('done', ['Terminée', 'Annulée'])
            ->orderBy('o.id', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();

        return $this->json(['orders' => $orders]);
    }

    /**
     * Renvoie les articles d'une commande pour la recommander
     *
     * @Route("/api/commande/{id}/reorder", name="api_order_reorder", methods={"GET"}, requirements={"id"="\d+"})
     */
    public function reorder(int $id, OrderRepository $orderRepo): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $order = $orderRepo->find($id);
        if (!$order) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }
        if ($order->getUser() !== $this->getUser()) {
            return $this->json(['error' => 'Accès refusé'], 403);
        }

        $items = [];
        foreach ($order->getItems() as $oi) {
            $items[] = [
                'name'  => $oi->getProductName(),
                'image' => $oi->getProductImage() ?? '',
                'price' => number_format($oi->getUnitPrice(), 2, ',', '') . ' €',
                'qty'   => $oi->getQuantity(),
            ];
        }

        return $this->json(['items' => $items]);
    }

    /**
     * Soumettre un avis sur un article d'une commande
     *
     * @Route("/api/review", name="api_review_submit", methods={"POST"})
     */
    public function submitReview(Request $request, EntityManagerInterface $em, OrderRepository $orderRepo): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        $data = json_decode($request->getContent(), true);

        $orderId  = (int)($data['orderId'] ?? 0);
        $itemName = trim(strip_tags($data['itemName'] ?? ''));
        $rating   = (int)($data['rating'] ?? 0);
        $comment  = trim(strip_tags($data['comment'] ?? ''));

        if (!$orderId || !$itemName || $rating < 1 || $rating > 5) {
            return $this->json(['error' => 'Données invalides'], 400);
        }

        $order = $orderRepo->find($orderId);
        if (!$order || $order->getUser() !== $this->getUser()) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        $review = new \App\Entity\Review();
        $review->setUser($this->getUser());
        $review->setRelatedOrder($order);
        $review->setItemName($itemName);
        $review->setRating($rating);
        $review->setComment($comment ?: null);

        $em->persist($review);
        $em->flush();

        return $this->json(['success' => true]);
    }

    /**
     * Statut d'une commande individuelle (public, pour le tracking)
     *
     * @Route("/api/commande/{id}/status", name="api_order_status", methods={"GET"}, requirements={"id"="\d+"})
     */
    public function orderStatus(int $id, OrderRepository $orderRepo): JsonResponse
    {
        $order = $orderRepo->find($id);
        if (!$order) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        return $this->json([
            'id'     => $order->getId(),
            'status' => $order->getStatus(),
            'mode'   => $order->getMode(),
        ]);
    }

    // ── Helpers de sanitisation ──────────────────────────────────────────────

    private function parsePrice(string $raw): float
    {
        return max(0.0, (float)preg_replace('/[^\d.,]/', '', str_replace(',', '.', $raw)));
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        // Chemin relatif sûr commençant par / (sans traversal)
        if (str_starts_with($trimmed, '/') && !str_contains($trimmed, '..')) {
            return $trimmed;
        }
        // URL absolue http/https
        $validated = filter_var($trimmed, FILTER_VALIDATE_URL);
        if ($validated && preg_match('#^https?://#i', $validated)) {
            return $validated;
        }
        return '';
    }

    private function sanitizeExtras(array $raw): array
    {
        $clean = [];
        foreach ($raw as $extra) {
            $name  = trim(strip_tags($extra['name'] ?? ''));
            $price = max(0.0, (float)($extra['price'] ?? 0));
            if ($name !== '') {
                $clean[] = ['name' => $name, 'price' => $price];
            }
        }
        return $clean;
    }

    private function sanitizeStringArray(array $raw): array
    {
        return array_values(array_filter(array_map(fn($v) => trim(strip_tags((string)$v)), $raw)));
    }
}
