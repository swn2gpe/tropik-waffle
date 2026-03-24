<?php

namespace App\Controller;

use App\Repository\BoissonRepository;
use App\Repository\BokitRepository;
use App\Repository\DessertRepository;
use App\Repository\MenuRepository;
use App\Repository\OfferRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="app_root")
     * @Route("/home/index", name="app_home")
     */
    public function index(): Response
    {    cd C:\Users\swann\mon_projet
    git init
    git add .
    git commit -m "Initial commit - Tropik Waffle"
    git branch -M main
    git remote add origin https://github.com/swn2gpe/tropik-waffle.git
    git push -u origin main
        return $this->redirectToRoute('app_menu');
    }

    /**
     * @Route("/menu", name="app_menu")
     */
    public function menu(BokitRepository $bokitRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo, MenuRepository $menuRepo, OfferRepository $offerRepo): Response
    {
        return $this->render('menu.html.twig', [
            'titre' => 'Menu - Tropik Waffle',
            'categories' => [
                ['name' => 'Tous',     'icon' => '🏝️', 'slug' => 'tous'],
                ['name' => 'Gauffres Salées',   'icon' => '🥙',  'slug' => 'gauffres-salees'],
                ['name' => 'Waffles',  'icon' => '🧇',  'slug' => 'bokits'],
                ['name' => 'Menus',    'icon' => '🍱',  'slug' => 'menus'],
                ['name' => 'Boissons', 'icon' => '🥤',  'slug' => 'boissons'],
                ['name' => 'Desserts', 'icon' => '🍰',  'slug' => 'desserts'],
            ],
            'heroTitle'    => 'Une envie subite ?',
            'heroSubtitle' => 'Régalez-vous de suite.',
            'heroDesc'     => 'Recherchez un waffle, un supplément ou une boisson.',

            'sectionSaleeTitle'          => 'Nos Gaufres Sandwich Salées',
            'saleeItems'                 => $bokitRepo->findBy(['category' => 'salee']),

            'sectionMixteTitle'          => 'Gaufres Sucrées-Salées',
            'mixteItems'                 => $bokitRepo->findBy(['category' => 'sucree_salee']),


            'sectionMenusTitle'          => 'Nos Menus Complets',
            'menusItems'                 => $menuRepo->findAll(),

            'sectionBoissonsTitle'       => 'Boissons des îles',
            'boissonsItems'              => $boissonRepo->findAll(),

            'sectionDessertTitle'        => 'Gaufres Sucrées & Desserts des îles',
            'dessertItems'               => $dessertRepo->findAll(),
            'offersItems'                => $offerRepo->findAll(),
        ]);
    }

    /**
     * @Route("/panier", name="app_panier")
     */
    public function panier(): Response
    {
        return $this->render('panier.html.twig', [
            'titre' => 'Mon Panier - Tropik Waffle',
        ]);
    }
}
