<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class StripeController extends AbstractController
{
    /**
     * @Route("/commande/paiement/{id}", name="app_stripe_checkout", requirements={"id"="\d+"}, methods={"GET","POST"})
     */
    public function checkout(int $id, Request $request, OrderRepository $orderRepo, EntityManagerInterface $em): Response
    {
        $order = $orderRepo->find($id);

        if (!$order || $order->getIsPaid()) {
            return $this->redirectToRoute('app_root');
        }

        // Vérifier que la commande appartient à l'utilisateur connecté (si elle en a un)
        if ($order->getUser() && $this->getUser() && $order->getUser()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            // Après paiement, la commande passe en cuisine
            $order->setStatus('En attente');
            $order->setIsPaid(true);
            $em->flush();

            return $this->redirectToRoute('app_order_confirmation', ['id' => $order->getId()]);
        }

        $user = $this->getUser();
        $walletCards = ($user && method_exists($user, 'getWalletCards')) ? ($user->getWalletCards() ?? []) : [];

        return $this->render('commande/paiement.html.twig', [
            'titre' => 'Paiement – Tropik Waffle',
            'order' => $order,
            'walletCards' => $walletCards,
        ]);
    }
}